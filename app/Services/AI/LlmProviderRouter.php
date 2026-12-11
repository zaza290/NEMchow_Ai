<?php

namespace App\Services\AI;

use App\Exceptions\AiGenerationException;
use App\Services\AI\Contracts\LlmProvider;
use App\Services\AI\Providers\CloudflareLlmProvider;
use App\Services\OllamaService;

class LlmProviderRouter
{
    public function __construct(
        private CloudflareLlmProvider $cloudflare,
        private OllamaService $ollama,
    ) {
    }

    public function configuredProvider(): string
    {
        return strtolower(trim(
            (string) config('services.ai.llm_provider', 'ollama')
        ));
    }

    public function resolve(): LlmProvider
    {
        return match ($this->configuredProvider()) {
            'cloudflare' => $this->cloudflare,

            'ollama' => app()->environment('local')
                ? $this->ollama
                : throw new AiGenerationException('provider_not_configured'),

            default => throw new AiGenerationException(
                'provider_not_configured'
            ),
        };
    }
}