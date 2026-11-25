<?php

/*
|--------------------------------------------------------------------------
| LLM chat model registry
|--------------------------------------------------------------------------
| Every chat/answer model the NEMChow AI assistant can use. This registry
| ONLY covers the text-generation ("answer") model — embeddings are handled
| separately by config/services.php and stay fixed at 384 dimensions.
|
| Each entry:
|   key         Stable identifier used by the API + stored per user.
|   label       Human-readable name shown in the picker.
|   provider    ollama | cloudflare | openai  (see App\Services\Llm\*Provider).
|   model       The provider's model identifier.
|   description Short, user-facing hint about when to pick this model.
|   enabled     Whether the model has the credentials it needs. A model with
|               missing credentials is shown as "unavailable". Admins can
|               additionally switch a model off globally (stored in the
|               settings table, see App\Services\Llm\LlmRegistry).
|
| The openai provider is a generic OpenAI-compatible driver: point it at
| Groq, OpenRouter, Gemini (OpenAI-compatible endpoint) or OpenAI itself by
| only changing .env values. Keys are read exclusively from .env and are
| never exposed to the browser.
*/

// Credential presence drives the default `enabled` flag for the hosted
// OpenAI-compatible slot.
$openAiConfigured = trim((string) env('LLM_OPENAI_BASE_URL')) !== ''
    && trim((string) env('LLM_OPENAI_API_KEY')) !== ''
    && trim((string) env('LLM_OPENAI_MODEL')) !== '';

return [

    // Model used when a customer's choice is missing, unknown or disabled.
    'default' => env('LLM_DEFAULT_MODEL', 'qwen-local'),

    // Shared HTTP timeout (seconds) for a single provider call.
    'timeout' => (int) env('AI_REQUEST_TIMEOUT', 30),

    // How many times a failing model is retried before falling back.
    // "at most one" retry is the current product decision.
    'retries' => (int) env('LLM_RETRIES', 1),

    'models' => [

        // 1. Local Ollama (default). Fast, private, no per-token cost.
        'qwen-local' => [
            'label' => env('LLM_QWEN_LOCAL_LABEL', 'Qwen Local'),
            'provider' => 'ollama',
            'model' => env('OLLAMA_MODEL', 'qwen2.5:7b'),
            'description' => 'Fast and private — good for simple menu questions.',
            'enabled' => (bool) env('LLM_QWEN_LOCAL_ENABLED', true)
                && trim((string) env('OLLAMA_URL', 'http://127.0.0.1:11434')) !== '',
        ],

        // 2. Cloudflare Workers AI. Larger hosted model, better long answers.
        'llama-cloud' => [
            'label' => env('LLM_CLOUDFLARE_LABEL', 'Qwen Cloud'),
            'provider' => 'cloudflare',
            'model' => env('CLOUDFLARE_AI_MODEL', '@cf/qwen/qwen3.8-27b'),
            'description' => 'Best for longer, more detailed answers.',
            'enabled' => (bool) env('LLM_CLOUDFLARE_ENABLED', true)
                && trim((string) env('CLOUDFLARE_ACCOUNT_ID')) !== ''
                && trim((string) env('CLOUDFLARE_API_TOKEN')) !== '',
        ],

        // 3. Generic OpenAI-compatible provider (Groq, OpenRouter, Gemini,
        //    OpenAI, ...). Enable by filling the LLM_OPENAI_* keys in .env.
        'hosted-openai' => [
            'label' => env('LLM_OPENAI_LABEL', 'Hosted (OpenAI-compatible)'),
            'provider' => 'openai',
            'model' => env('LLM_OPENAI_MODEL', ''),
            'base_url' => env('LLM_OPENAI_BASE_URL', ''),
            'api_key' => env('LLM_OPENAI_API_KEY'),
            'description' => 'Bring your own hosted model (Groq, OpenRouter, Gemini, OpenAI).',
            'enabled' => (bool) env('LLM_OPENAI_ENABLED', true) && $openAiConfigured,
        ],

    ],
];
