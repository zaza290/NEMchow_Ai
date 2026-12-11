<?php

namespace App\Services;

use App\Services\AI\Contracts\LlmProvider;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OllamaService implements LlmProvider
{
    public function provider(): string
    {
        return 'ollama';
    }

    /**
     * Backwards-compatible entry point used by the CLI test scripts.
     * Accepts RAG knowledge documents and produces an answer.
     */
    public function generate(string $question, array $context): string
    {
        $knowledge = '';

        foreach ($context as $item) {
            $knowledge .=
                "- Q: " . ($item['question'] ?? '') . "\n" .
                "  A: " . ($item['content'] ?? '') . "\n";
        }

        return $this->ask($question, $knowledge);
    }

    /**
     * Generate an answer grounded in retrieved knowledge and live data.
     */
    public function ask(string $question, string $knowledge = '', string $liveData = ''): string
    {
        return $this->complete(LlmService::buildPrompt($question, $knowledge, $liveData));
    }

    /**
     * Send an already-built prompt to Ollama and return the answer.
     */
    public function complete(string $prompt): string
    {
        $timeout = max(1, min(
            (int) config('services.ollama.timeout', 300),
            (int) config('services.ai.chat_timeout', 15)
        ));

        $response = Http::connectTimeout(min(3, $timeout))
            ->timeout($timeout)
            ->withHeaders($this->headers())
            ->post(
                rtrim((string) config('services.ollama.url'), '/') . '/api/generate',
                [
                    'model' => config('services.ollama.model', 'qwen2.5:7b'),
                    'prompt' => $prompt,
                    'stream' => false,
                    // Keep the model resident between requests to avoid
                    // multi-minute cold-start loads on CPU-only machines.
                    'keep_alive' => '30m',
                    'options' => [
                        'temperature' => 0.3,
                        'num_predict' => 160,
                    ],
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Ollama API error: ' . $response->body()
            );
        }

        $answer = trim((string) $response->json('response'));

        if ($answer === '') {
            throw new RuntimeException('Ollama returned an empty response.');
        }

        return $answer;
    }

    /**
     * Determine whether the local Ollama service and model are reachable.
     */
    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders($this->headers())
                ->get(
                    rtrim((string) config('services.ollama.url'), '/') . '/api/tags'
                );

            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Authentication headers for the configured Ollama endpoint.
     *
     * When OLLAMA_URL points at a Cloudflare Tunnel protected by Cloudflare
     * Access, every request must carry a service token. Both values come from
     * .env (CF_ACCESS_CLIENT_ID / CF_ACCESS_CLIENT_SECRET) and are never
     * exposed to the frontend. A plain local Ollama needs no headers.
     *
     * @return array<string, string>
     */
    private function headers(): array
    {
        $clientId = (string) config('services.ollama.access_client_id');
        $clientSecret = (string) config('services.ollama.access_client_secret');

        if ($clientId === '' || $clientSecret === '') {
            return [];
        }

        return [
            'CF-Access-Client-Id' => $clientId,
            'CF-Access-Client-Secret' => $clientSecret,
        ];
    }
}
