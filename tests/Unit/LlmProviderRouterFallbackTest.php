<?php

namespace Tests\Unit;

use App\Exceptions\AiGenerationException;
use App\Services\AI\LlmProviderRouter;
use App\Services\AI\Providers\CloudflareLlmProvider;
use App\Services\AI\Providers\GroqLlmProvider;
use App\Services\OllamaService;
use Mockery;
use Tests\TestCase;

class LlmProviderRouterFallbackTest extends TestCase
{
    private $cloudflare;
    private $groq;
    private $ollama;
    private LlmProviderRouter $router;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ai.llm_provider', 'cloudflare');

        $this->cloudflare = Mockery::mock(CloudflareLlmProvider::class);
        $this->groq = Mockery::mock(GroqLlmProvider::class);
        $this->ollama = Mockery::mock(OllamaService::class);

        $this->cloudflare->shouldReceive('provider')
            ->andReturn('cloudflare');


        $this->router = new LlmProviderRouter(
            $this->cloudflare,
            $this->groq,
            $this->ollama
        );
    }

    public function test_cloudflare_success_does_not_call_groq(): void
    {
        $this->cloudflare->shouldReceive('complete')
            ->once()
            ->with('test prompt')
            ->andReturn('Cloudflare answer.');

        $this->groq->shouldNotReceive('isAvailable');
        $this->groq->shouldNotReceive('complete');

        $this->assertSame(
            'Cloudflare answer.',
            $this->router->complete('test prompt')
        );
    }

    public function test_cloudflare_rate_limit_uses_groq_backup(): void
    {
        $this->cloudflare->shouldReceive('complete')
            ->once()
            ->andThrow(new AiGenerationException('provider_rate_limited'));

        $this->groq->shouldReceive('isAvailable')
            ->once()
            ->andReturn(true);

        $this->groq->shouldReceive('complete')
            ->once()
            ->with('test prompt')
            ->andReturn('Groq backup answer.');

        $this->assertSame(
            'Groq backup answer.',
            $this->router->complete('test prompt')
        );
    }

    public function test_invalid_request_does_not_use_groq_backup(): void
    {
        $this->cloudflare->shouldReceive('complete')
            ->once()
            ->andThrow(new AiGenerationException('invalid_request'));

        $this->groq->shouldNotReceive('isAvailable');
        $this->groq->shouldNotReceive('complete');

        try {
            $this->router->complete('invalid prompt');
            $this->fail('Expected invalid request exception.');
        } catch (AiGenerationException $exception) {
            $this->assertSame('invalid_request', $exception->errorCode);
        }
    }

    public function test_unavailable_groq_does_not_receive_generation_request(): void
    {
        $this->cloudflare->shouldReceive('complete')
            ->once()
            ->andThrow(new AiGenerationException('provider_timeout'));

        $this->groq->shouldReceive('isAvailable')
            ->once()
            ->andReturn(false);

        $this->groq->shouldNotReceive('complete');

        try {
            $this->router->complete('test prompt');
            $this->fail('Expected Cloudflare exception.');
        } catch (AiGenerationException $exception) {
            $this->assertSame('provider_timeout', $exception->errorCode);
        }
    }

    public function test_groq_failure_returns_sanitized_backup_error(): void
    {
        $this->cloudflare->shouldReceive('complete')
            ->once()
            ->andThrow(new AiGenerationException('provider_rate_limited'));

        $this->groq->shouldReceive('isAvailable')
            ->once()
            ->andReturn(true);

        $this->groq->shouldReceive('complete')
            ->once()
            ->andThrow(new AiGenerationException('provider_unavailable'));

        try {
            $this->router->complete('test prompt');
            $this->fail('Expected backup provider exception.');
        } catch (AiGenerationException $exception) {
            $this->assertSame('provider_unavailable', $exception->errorCode);
            $this->assertStringNotContainsString('test prompt', $exception->getMessage());
        }
    }
}