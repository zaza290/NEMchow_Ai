<?php

namespace App\Services\AI;

use App\Exceptions\AiGenerationException;
use App\Services\AI\Contracts\LlmProvider;
use App\Services\AI\Providers\CloudflareLlmProvider;
use App\Services\AI\Providers\GroqLlmProvider;
use App\Services\OllamaService;
use Illuminate\Support\Facades\Log;

class LlmProviderRouter
{
    public function __construct(
        private CloudflareLlmProvider $cloudflare,
        private GroqLlmProvider $groq,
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

    public function complete(string $prompt): string
    {
        $primary = $this->resolve();

        try {
            return $primary->complete($prompt);
        } catch (AiGenerationException $exception) {
            if (
                $primary->provider() !== 'cloudflare'
                || $exception->errorCode === 'invalid_request'
                || !$this->groq->isAvailable()
            ) {
                throw $exception;
            }

            Log::warning('NEMChow primary LLM failed; trying Groq backup.', [
                'primary_provider' => 'cloudflare',
                'backup_provider' => 'groq',
                'error' => $exception->errorCode,
            ]);

            try {
                $answer = $this->groq->complete($prompt);

                Log::info('NEMChow Groq backup completed successfully.');

                return $answer;
            } catch (AiGenerationException $backupException) {
                Log::error('NEMChow Groq backup also failed.', [
                    'primary_error' => $exception->errorCode,
                    'backup_error' => $backupException->errorCode,
                ]);

                throw $backupException;
            }
        }
    }
}