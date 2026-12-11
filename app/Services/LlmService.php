<?php

namespace App\Services;

use App\Exceptions\AiGenerationException;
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
        private \App\Services\AI\LlmProviderRouter $router,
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

        return $this->router->resolve()->complete($prompt);
    }

    /**
     * Generate a general-purpose response for the internal Python AI gateway.
     * This bypasses the existing NEMChow food-specific prompt.
     */
    public function generateGeneral(string $prompt): string
    {
        $prompt = trim($prompt);

        if ($prompt === "" || mb_strlen($prompt) > 12000) {
            throw new AiGenerationException('invalid_request');
        }

        return $this->router->resolve()->complete($prompt);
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
        try {
            return $this->router->resolve()->isAvailable();
        } catch (\Throwable $exception) {
            return false;
        }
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

}
