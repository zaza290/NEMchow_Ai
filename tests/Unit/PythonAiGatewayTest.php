<?php

namespace Tests\Unit;

use App\Services\PythonAiGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class PythonAiGatewayTest extends TestCase
{
    protected function configureGateway(
        string $url = 'http://127.0.0.1:8002/generate-prepared',
        ?string $key = 'unit-test-key',
        int $timeout = 18
    ): void {
        config([
            'services.ai.python_gateway_url' => $url,
            'services.ai.python_api_key' => $key,
            'services.ai.python_timeout' => $timeout,
        ]);
    }

    public function test_gateway_is_configured_only_when_url_and_key_are_present(): void
    {
        $this->configureGateway();

        $this->assertTrue(app(PythonAiGateway::class)->isConfigured());

        config(['services.ai.python_api_key' => '']);

        $this->assertFalse(app(PythonAiGateway::class)->isConfigured());

        config([
            'services.ai.python_gateway_url' => '',
            'services.ai.python_api_key' => 'unit-test-key',
        ]);

        $this->assertFalse(app(PythonAiGateway::class)->isConfigured());
    }

    public function test_gateway_sends_prepared_prompt_and_returns_answer(): void
    {
        $this->configureGateway();

        Http::fake([
            '*' => Http::response([
                'answer' => 'Prepared answer from the test gateway.',
            ], 200),
        ]);

        $answer = app(PythonAiGateway::class)->generatePrepared(
            'Explain a PHP function.'
        );

        $this->assertSame(
            'Prepared answer from the test gateway.',
            $answer
        );

        Http::assertSent(function ($request) {
            return $request->url() === 'http://127.0.0.1:8002/generate-prepared'
                && $request->hasHeader('X-API-Key', 'unit-test-key')
                && $request->hasHeader('Accept', 'application/json')
                && $request['prompt'] === 'Explain a PHP function.';
        });

        Http::assertSentCount(1);
    }

    public function test_gateway_rejects_missing_configuration_without_sending_request(): void
    {
        $this->configureGateway(
            'http://127.0.0.1:8002/generate-prepared',
            null
        );

        Http::fake();

        try {
            app(PythonAiGateway::class)->generatePrepared('Test prompt.');
            $this->fail('Expected missing configuration exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Python AI gateway is not configured.',
                $exception->getMessage()
            );
        }

        Http::assertNothingSent();
    }

    public function test_gateway_rejects_unsuccessful_http_response(): void
    {
        $this->configureGateway();

        Http::fake([
            '*' => Http::response(['detail' => 'Private server detail'], 503),
        ]);

        try {
            app(PythonAiGateway::class)->generatePrepared('Test prompt.');
            $this->fail('Expected unsuccessful response exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Python AI gateway returned an unsuccessful response.',
                $exception->getMessage()
            );

            $this->assertStringNotContainsString(
                'Private server detail',
                $exception->getMessage()
            );
        }

        Http::assertSentCount(1);
    }

    public function test_gateway_rejects_empty_answer(): void
    {
        $this->configureGateway();

        Http::fake([
            '*' => Http::response(['answer' => '   '], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Python AI gateway returned an empty answer.'
        );

        app(PythonAiGateway::class)->generatePrepared('Test prompt.');
    }
}