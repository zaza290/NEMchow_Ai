<?php

namespace App\Services\AI\Providers;

use App\Exceptions\AiGenerationException;
use App\Services\AI\Contracts\LlmProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudflareLlmProvider implements LlmProvider
{
    public function provider(): string
    {
        return 'cloudflare';
    }

    public function isAvailable(): bool
    {
        return $this->accountId() !== '' && $this->token() !== '';
    }

    public function complete(string $prompt): string
    {
        $accountId = $this->accountId();
        $token = $this->token();

        if ($accountId === '' || $token === '') {
            throw new AiGenerationException('provider_not_configured');
        }

        $model = (string) config(
            'services.cloudflare.llm_model',
            '@cf/qwen/qwen3.8-27b'
        );

        $timeout = max(
            1,
            min(
                (int) config('services.ai.request_timeout', 30),
                (int) config('services.ai.chat_timeout', 15)
            )
        );

        $startedAt = hrtime(true);


        try {
            $response = Http::connectTimeout(min(3, $timeout))
                ->timeout($timeout)
                ->withToken($token)
                ->acceptJson()
                ->post(
                    "https://api.cloudflare.com/client/v4/accounts/{$accountId}/ai/run/{$model}",
                    [
                        'messages' => [
                            ['role' => 'user', 'content' => $prompt],
                        ],
                    ]
                );
        } catch (ConnectionException $exception) {
            $timedOut = preg_match(
                '/cURL error 28|timed?\s*out|timeout/i',
                $exception->getMessage()
            ) === 1;
            Log::warning('NEMChow Cloudflare request failed.', [
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1000000),
                'error' => $timedOut ? 'timeout' : 'connection_failure',
            ]);



            throw new AiGenerationException(
                $timedOut ? 'provider_timeout' : 'provider_unavailable'
            );
        }

        if ($response->failed()) {
            $errorCode = match ($response->status()) {
                401, 403 => 'provider_auth_failed',
                408, 504, 524 => 'provider_timeout',
                429 => 'provider_rate_limited',
                default => 'provider_unavailable',
            };

            Log::warning('NEMChow Cloudflare HTTP error.', [
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1000000),
                'http_status' => $response->status(),
                'error' => $errorCode,
            ]);



            throw new AiGenerationException($errorCode);
        }

        $answer = trim((string) (
            $response->json('result.response')
            ?? $response->json('result.choices.0.message.content')
            ?? ''
        ));

        if ($answer === '') {
            throw new AiGenerationException('provider_invalid_response');
        }

        Log::info('NEMChow Cloudflare generation completed.', [
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1000000),
                'http_status' => $response->status(),
            ]);


        return $answer;
    }

    private function accountId(): string
    {
        return trim((string) config('services.cloudflare.account_id'));
    }

    private function token(): string
    {
        return trim((string) config('services.cloudflare.api_token'));
    }
}