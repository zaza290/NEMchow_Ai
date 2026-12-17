<?php

namespace Tests\Unit;

use App\Exceptions\AiGenerationException;
use App\Services\AI\Contracts\LlmProvider;
use App\Services\AI\LlmProviderRouter;
use App\Services\AI\Providers\CloudflareLlmProvider;
use App\Services\AI\Providers\GroqLlmProvider;
use App\Services\LlmService;
use App\Services\OllamaService;
use Mockery;
use Tests\TestCase;

class LlmServiceGeneralProviderTest extends TestCase
{
    public function test_general_generation_uses_the_router(): void
    {
        $router = Mockery::mock(LlmProviderRouter::class);

        $router->shouldReceive('complete')
            ->once()
            ->with('general prompt')
            ->andReturn('A general answer.');

        $service = new LlmService($router);

        $this->assertSame(
            'A general answer.',
            $service->generateGeneral(' general prompt ')
        );
    }

    public function test_unknown_provider_is_rejected_without_network_access(): void
    {
        config()->set('services.ai.llm_provider', 'unknown');
        config()->set('services.groq.api_key', '');

        $cloudflare = Mockery::mock(CloudflareLlmProvider::class);
        $groq = Mockery::mock(GroqLlmProvider::class);
        $ollama = Mockery::mock(OllamaService::class);

        $router = new LlmProviderRouter($cloudflare, $groq, $ollama);
        $service = new LlmService($router);

        $this->expectException(AiGenerationException::class);

        $service->generateGeneral('general prompt');
    }
}