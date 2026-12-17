<?php

namespace Tests\Feature;

use App\Exceptions\AiGenerationException;
use App\Services\LlmService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class InternalAiGenerationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ai.python_gateway_key', 'test-gateway-key');
        config()->set('services.ai.llm_provider', 'cloudflare');
        config()->set('services.cloudflare.account_id', 'test-account');
        config()->set('services.cloudflare.api_token', 'test-token');
        config()->set('services.groq.api_key', '');
    }

    public function test_missing_gateway_configuration_returns_sanitized_error(): void
    {
        config()->set('services.ai.python_gateway_key', '');

        $this->postJson('/api/internal/ai/generate', ['prompt' => 'hello'])
            ->assertServiceUnavailable()
            ->assertJsonPath('error_code', 'gateway_not_configured')
            ->assertJsonMissingPath('errors')
            ->assertHeader('X-Request-ID');
    }

    public function test_invalid_gateway_key_is_rejected(): void
    {
        $this->withHeader('X-NEMChow-Gateway-Key', 'wrong-key')
            ->postJson('/api/internal/ai/generate', ['prompt' => 'hello'])
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'unauthorized');
    }

    public function test_valid_prompt_returns_mocked_generation_and_correlation_id(): void
    {
        $requestId = str_repeat('a', 32);
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()->with('hello')->andReturn('Hi there.');
        $llm->shouldReceive('provider')->once()->andReturn('cloudflare');
        $this->app->instance(LlmService::class, $llm);

        $this->withHeaders([
            'X-NEMChow-Gateway-Key' => 'test-gateway-key',
            'X-Request-ID' => $requestId,
        ])->postJson('/api/internal/ai/generate', ['prompt' => 'hello'])
            ->assertOk()
            ->assertJsonPath('answer', 'Hi there.')
            ->assertJsonPath('request_id', $requestId)
            ->assertHeader('X-Request-ID', $requestId);
    }

    public function test_empty_and_oversized_prompts_are_rejected_before_generation(): void
    {
        $this->withHeader('X-NEMChow-Gateway-Key', 'test-gateway-key')
            ->postJson('/api/internal/ai/generate', ['prompt' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'invalid_request');

        $this->withHeader('X-NEMChow-Gateway-Key', 'test-gateway-key')
            ->postJson('/api/internal/ai/generate', ['prompt' => str_repeat('x', 12001)])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'invalid_request');
    }

    public function test_provider_failure_keeps_safe_code_and_hides_exception_details(): void
    {
        Log::spy();

        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()
            ->andThrow(new AiGenerationException('provider_timeout'));
        $this->app->instance(LlmService::class, $llm);

        $this->withHeader('X-NEMChow-Gateway-Key', 'test-gateway-key')
            ->postJson('/api/internal/ai/generate', ['prompt' => 'private test prompt'])
            ->assertStatus(504)
            ->assertJsonPath('error_code', 'provider_timeout')
            ->assertJsonPath('message', 'AI generation is temporarily unavailable.')
            ->assertDontSee('private test prompt')
            ->assertHeader('X-Request-ID');
    }

    public function test_cloudflare_http_error_does_not_leak_provider_body(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response(['secret' => 'provider-private-detail'], 401),
        ]);

        $llm = app(LlmService::class);

        try {
            $llm->generateGeneral('safe test prompt');
            $this->fail('Expected a sanitized provider exception.');
        } catch (AiGenerationException $exception) {
            $this->assertSame('provider_auth_failed', $exception->errorCode);
            $this->assertSame(503, $exception->httpStatus);
            $this->assertStringNotContainsString('provider-private-detail', $exception->getMessage());
            $this->assertStringNotContainsString('safe test prompt', $exception->getMessage());
        }

        Http::assertSent(fn ($request) => str_contains($request->url(), '/ai/run/'));
    }

    public function test_cloudflare_connection_timeout_maps_to_sanitized_timeout(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: token-like-private-value');
        });

        try {
            app(LlmService::class)->generateGeneral('safe test prompt');
            $this->fail('Expected a sanitized timeout exception.');
        } catch (AiGenerationException $exception) {
            $this->assertSame('provider_timeout', $exception->errorCode);
            $this->assertSame(504, $exception->httpStatus);
            $this->assertStringNotContainsString('token-like-private-value', $exception->getMessage());
        }
    }

    public function test_cloudflare_rate_limit_uses_groq_backup(): void
    {
        config()->set('services.groq.api_key', 'test-groq-key');
        config()->set('services.groq.llm_model', 'qwen/qwen3.8-27b');

        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'success' => false,
                'errors' => [['message' => 'Rate limited']],
            ], 429),

            'api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => 'Groq fallback answer.',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $answer = app(LlmService::class)->generateGeneral('safe test prompt');

        $this->assertSame('Groq fallback answer.', $answer);

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), 'api.cloudflare.com')
            && str_contains($request->url(), '/ai/run/')
        );

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), 'api.groq.com')
            && $request->hasHeader('Authorization', 'Bearer test-groq-key')
        );
    }

    public function test_empty_cloudflare_answer_maps_to_invalid_provider_response(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response(['result' => ['response' => '  ']], 200),
        ]);

        try {
            app(LlmService::class)->generateGeneral('safe test prompt');
            $this->fail('Expected an invalid provider response exception.');
        } catch (AiGenerationException $exception) {
            $this->assertSame('provider_invalid_response', $exception->errorCode);
            $this->assertSame(502, $exception->httpStatus);
        }
    }
}
