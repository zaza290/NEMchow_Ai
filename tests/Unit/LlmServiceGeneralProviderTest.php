<?php

namespace Tests\Unit;

use App\Exceptions\AiGenerationException;
use App\Services\AI\Contracts\LlmProvider;
use App\Services\AI\LlmProviderRouter;
use App\Services\AI\Providers\CloudflareLlmProvider;
use App\Services\LlmService;
use App\Services\OllamaService;
use Mockery;
use Tests\TestCase;

class LlmServiceGeneralProviderTest extends TestCase
{
    public function test_general_generation_uses_the_resolved_provider(): void
    {
        $provider = Mockery::mock(LlmProvider::class);

        $provider->shouldReceive('complete')
            ->once()
            ->with('general prompt')
            ->andReturn('A general answer.');

        $router = Mockery::mock(LlmProviderRouter::class);

        $router->shouldReceive('resolve')
            ->once()
            ->andReturn($provider);

        $service = new LlmService($router);

        $this->assertSame(
            'A general answer.',
            $service->generateGeneral(' general prompt ')
        );
    }

    public function test_unknown_provider_is_rejected_without_network_access(): void
    {
        config()->set('services.ai.llm_provider', 'unknown');

        $cloudflare = Mockery::mock(CloudflareLlmProvider::class);
        $ollama = Mockery::mock(OllamaService::class);

        $router = new LlmProviderRouter($cloudflare, $ollama);
        $service = new LlmService($router);

        $this->expectException(AiGenerationException::class);

        $service->generateGeneral('general prompt');
    }
}