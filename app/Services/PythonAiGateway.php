<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PythonAiGateway
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.ai.python_gateway_url')) !== ''
            && trim((string) config('services.ai.python_api_key')) !== '';
    }

    public function generatePrepared(string $prompt): string
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Python AI gateway is not configured.');
        }

        $url = trim((string) config('services.ai.python_gateway_url'));
        $key = trim((string) config('services.ai.python_api_key'));
        $timeout = max(1, (int) config('services.ai.python_timeout', 18));

        $response = Http::connectTimeout(3)
            ->timeout($timeout)
            ->withHeaders([
                'X-API-Key' => $key,
                'Accept' => 'application/json',
            ])
            ->post($url, [
                'prompt' => $prompt,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Python AI gateway returned an unsuccessful response.');
        }

        $answer = trim((string) $response->json('answer', ''));

        if ($answer === '') {
            throw new RuntimeException('Python AI gateway returned an empty answer.');
        }

        return $answer;
    }
}
