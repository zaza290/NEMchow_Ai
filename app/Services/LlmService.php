<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Provider-based text generation.
 *
 * The active provider is chosen by config('services.ai.llm_provider'):
 *   - cloudflare : Cloudflare Workers AI (REST API)
 *   - ollama     : local/remote Ollama (via Cloudflare Tunnel when configured)
 */
class LlmService
{
    public function __construct(
        private OllamaService $ollama,
    ) {
    }

    /**
     * Answer a question grounded in retrieved knowledge and live data.
     *
     * @throws RuntimeException when the provider is unreachable or misconfigured.
     */
    public function ask(string $question, string $knowledge = '', string $liveData = ''): string
    {
        $prompt = self::buildPrompt($question, $knowledge, $liveData);

        return match ($this->provider()) {
            'cloudflare' => $this->askCloudflare($prompt),
            default => $this->ollama->complete($prompt),
        };
    }

    /**
     * The active LLM provider name (cloudflare | ollama).
     */
    public function provider(): string
    {
        return (string) config('services.ai.llm_provider', 'ollama');
    }

    /**
     * Whether the configured provider looks reachable/configured.
     */
    public function isAvailable(): bool
    {
        if ($this->provider() === 'cloudflare') {
            return $this->cloudflareAccountId() !== '' && $this->cloudflareToken() !== '';
        }

        return $this->ollama->isAvailable();
    }

    /**
     * The shared NEMChow AI system prompt. Kept static so the Ollama path can
     * reuse it without a circular dependency.
     */
    public static function buildPrompt(string $question, string $knowledge = '', string $liveData = ''): string
    {
        $knowledge = trim($knowledge) !== '' ? trim($knowledge) : '(none)';
        $liveData = trim($liveData) !== '' ? trim($liveData) : '(none)';

        return <<<PROMPT
You are NEMChow AI, the friendly food-ordering assistant of the NEMSU campus food platform.

Answer the student's question using ONLY the information provided below.

RULES:
- Prices are in Philippine pesos and must be written with the ₱ symbol.
- Only recommend food items that appear in the "LIVE MENU DATA" section.
- Never invent menu items, prices, stores, or order details.
- Use the "PLATFORM KNOWLEDGE" section for how-to and FAQ questions.
- If order data is present it belongs to the signed-in user; you may share only that.
- If the answer is not in the information provided, say:
  "Sorry, I don't have that information yet. You can browse the Stores page or ask me about available food and prices."
- Keep answers short, warm, and easy to read. Use short lines or a simple list when helpful.
- Detect the user's language from the question and the RESPONSE LANGUAGE hint.
- Answer in that language, or in the exact language requested. Keep the answer natural.

PLATFORM KNOWLEDGE:
{$knowledge}

LIVE MENU DATA:
{$liveData}

QUESTION:
{$question}

ANSWER:
PROMPT;
    }

    private function askCloudflare(string $prompt): string
    {
        $accountId = $this->cloudflareAccountId();
        $token = $this->cloudflareToken();

        if ($accountId === '' || $token === '') {
            throw new RuntimeException(
                'Cloudflare Workers AI is not configured (set CLOUDFLARE_ACCOUNT_ID and CLOUDFLARE_API_TOKEN).'
            );
        }

        $model = (string) config('services.cloudflare.llm_model', '@cf/qwen/qwen3.8-27b');

        $timeout = max(1, min(
            (int) config('services.ai.request_timeout', 30),
            (int) config('services.ai.chat_timeout', 15)
        ));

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

        if ($response->failed()) {
            throw new RuntimeException(
                'Cloudflare Workers AI error: HTTP ' . $response->status() . ' ' . $response->body()
            );
        }

        // Workers AI returns {"result":{"response":"..."}} for text generation.
        // The OpenAI-compatible shape is accepted too, as a safeguard.
        $answer = trim((string) (
            $response->json('result.response')
            ?? $response->json('result.choices.0.message.content')
            ?? ''
        ));

        if ($answer === '') {
            throw new RuntimeException('Cloudflare Workers AI returned an empty response.');
        }

        return $answer;
    }

    private function cloudflareAccountId(): string
    {
        return trim((string) config('services.cloudflare.account_id'));
    }

    private function cloudflareToken(): string
    {
        return trim((string) config('services.cloudflare.api_token'));
    }
}
