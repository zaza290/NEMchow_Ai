<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Provider-based text embeddings.
 *
 * The active provider is chosen by config('services.ai.embedding_provider'):
 *   - cloudflare  : Cloudflare Workers AI (BAAI bge-small-en-v1.5, 384 dims)
 *   - huggingface : Hugging Face Inference API (all-MiniLM-L6-v2, 384 dims)
 *   - local       : embedding_api.py (all-MiniLM-L6-v2, 384 dims)
 *
 * Every provider returns 384 values, matching rag_documents.embedding
 * vector(384). Vectors are NOT interchangeable across providers: if the
 * provider changes, re-run `php artisan rag:reembed`.
 */
class EmbeddingService
{
    public function embed(string $text, ?int $timeout = null): array
    {
        return match ($this->provider()) {
            'cloudflare' => $this->embedCloudflare($text, $timeout),
            'huggingface' => $this->embedHuggingFace($text, $timeout),
            default => $this->embedLocal($text, $timeout),
        };
    }

    /**
     * The active embedding provider name (cloudflare | huggingface | local).
     */
    public function provider(): string
    {
        return (string) config('services.ai.embedding_provider', 'cloudflare');
    }

    private function embedCloudflare(string $text, ?int $timeout): array
    {
        $accountId = trim((string) config('services.cloudflare.account_id'));
        $token = trim((string) config('services.cloudflare.api_token'));

        if ($accountId === '' || $token === '') {
            throw new RuntimeException(
                'Cloudflare Workers AI is not configured (set CLOUDFLARE_ACCOUNT_ID and CLOUDFLARE_API_TOKEN).'
            );
        }

        $model = (string) config('services.cloudflare.embedding_model', '@cf/baai/bge-small-en-v1.5');

        $response = Http::timeout($timeout ?? $this->timeout())
            ->withToken($token)
            ->acceptJson()
            ->post(
                "https://api.cloudflare.com/client/v4/accounts/{$accountId}/ai/run/{$model}",
                ['text' => $text]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Cloudflare Workers AI embedding error: HTTP ' . $response->status() . ' ' . $response->body()
            );
        }

        return $this->validate($this->normalize($response->json('result.data')), 'Cloudflare Workers AI');
    }

    private function embedHuggingFace(string $text, ?int $timeout): array
    {
        $token = trim((string) config('services.huggingface.token'));

        if ($token === '') {
            throw new RuntimeException(
                'Hugging Face API token is not configured (set HUGGINGFACE_API_TOKEN).'
            );
        }

        $model = (string) config(
            'services.huggingface.embedding_model',
            'sentence-transformers/all-MiniLM-L6-v2'
        );

        $response = Http::timeout($timeout ?? $this->timeout())
            ->withToken($token)
            ->acceptJson()
            ->post(
                "https://router.huggingface.co/hf-inference/models/{$model}/pipeline/feature-extraction",
                ['inputs' => $text]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Hugging Face embedding error: HTTP ' . $response->status() . ' ' . $response->body()
            );
        }

        return $this->validate($this->normalize($response->json()), 'Hugging Face');
    }

    private function embedLocal(string $text, ?int $timeout): array
    {
        $response = Http::timeout($timeout ?? (int) config('services.embedding.timeout', 60))
            ->post(
                rtrim((string) config('services.embedding.url'), '/') . '/embed',
                ['text' => $text]
            );

        if ($response->failed()) {
            throw new RuntimeException('Local embedding API error: ' . $response->body());
        }

        $embedding = $response->json('embedding');

        if (!is_array($embedding)) {
            throw new RuntimeException('Local embedding API returned an unexpected response.');
        }

        return $this->validate($this->normalize($embedding), 'local embedding API');
    }

    /**
     * Flatten the shapes the online providers return into a single vector.
     *
     *   [384 floats]                 → as-is
     *   [[384 floats]]               → unwrap the batch dimension
     *   [[384], [384], ...]          → mean-pool (Hugging Face token vectors),
     *                                  matching sentence-transformers pooling
     */
    private function normalize(mixed $payload): array
    {
        if (!is_array($payload) || $payload === []) {
            throw new RuntimeException('Embedding provider returned an unexpected response.');
        }

        $values = array_values($payload);

        // Unwrap a single outer wrapper (batch dimension of one).
        if (is_array($values[0]) && count($values) === 1) {
            $values = array_values($values[0]);
        }

        // Already a flat vector.
        if (!is_array($values[0])) {
            return array_map('floatval', $values);
        }

        // One or more vectors — mean-pool them.
        $sum = array_fill(0, count($values[0]), 0.0);

        foreach ($values as $vector) {
            if (!is_array($vector) || count($vector) !== count($sum)) {
                throw new RuntimeException('Embedding provider returned inconsistent vector lengths.');
            }

            foreach ($vector as $index => $value) {
                $sum[$index] += (float) $value;
            }
        }

        $count = count($values);

        return array_map(fn (float $value) => $value / $count, $sum);
    }

    private function validate(array $embedding, string $provider): array
    {
        $dimensions = (int) config('services.embedding.dimensions', 384);

        if (count($embedding) !== $dimensions) {
            throw new RuntimeException(
                "Expected {$dimensions} embedding values from {$provider}, got " . count($embedding) . '.'
            );
        }

        return $embedding;
    }

    private function timeout(): int
    {
        return (int) config('services.ai.request_timeout', 30);
    }
}
