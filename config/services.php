<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'paymongo' => [
        // Off unless explicitly enabled after the account and live credentials are verified.
        'enabled' => filter_var(env('PAYMONGO_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'public_key' => env('PAYMONGO_PUBLIC_KEY'),
        'secret_key' => env('PAYMONGO_SECRET_KEY'),
        'timeout' => (int) env('PAYMONGO_TIMEOUT', 15),
    ],

    'groq' => [
        // GroqCloud text generation backup provider.
        'api_key' => env('GROQ_API_KEY'),
        'llm_model' => env('GROQ_AI_MODEL', 'qwen/qwen3.8-27b'),
    ],
    'cloudflare' => [
        // Cloudflare Workers AI (REST: /accounts/{account_id}/ai/run/{model_id}).
        // Used for both LLM answers and text embeddings.
        'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
        'api_token' => env('CLOUDFLARE_API_TOKEN'),

        // Text generation: Qwen 3.8 27B instruction-tuned model.
        'llm_model' => env('CLOUDFLARE_AI_MODEL', '@cf/qwen/qwen3.8-27b'),

        // Text embeddings: BAAI bge-small-en-v1.5 outputs 384 dimensions,
        // matching the rag_documents.embedding vector(384) column.
        'embedding_model' => env('CLOUDFLARE_EMBEDDING_MODEL', '@cf/baai/bge-small-en-v1.5'),
    ],

    'huggingface' => [
        // Hugging Face Inference API (embeddings). Note: the Inference
        // Providers API requires pre-paid credits or a PRO plan to run.
        'token' => env('HUGGINGFACE_API_TOKEN', env('HF_TOKEN')),
        'embedding_model' => env(
            'HUGGINGFACE_EMBEDDING_MODEL',
            env('HF_EMBEDDING_MODEL', 'sentence-transformers/all-MiniLM-L6-v2')
        ),
    ],

    'embedding' => [
        // Local embedding service (embedding_api.py exposes POST /embed).
        'url' => env('EMBEDDING_API_URL', 'http://127.0.0.1:8000'),
        'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 384),
        'timeout' => (int) env('EMBEDDING_TIMEOUT', 60),
    ],

    'ollama' => [
        // Default: local Ollama. To reach an Ollama host through a Cloudflare
        // Tunnel, point OLLAMA_URL at the tunnel hostname, e.g.
        //   OLLAMA_URL=https://ollama.example.com
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:7b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 300),

        // Cloudflare Access service token. Only used when the tunnel is
        // protected by Cloudflare Access; sent as CF-Access-Client-Id /
        // CF-Access-Client-Secret headers. Keep these in .env — never in
        // frontend code.
        'access_client_id' => env('CF_ACCESS_CLIENT_ID'),
        'access_client_secret' => env('CF_ACCESS_CLIENT_SECRET'),
    ],

    'ai' => [
        'python_gateway_key' => env('NEMCHOW_PYTHON_GATEWAY_KEY'),
        // Laravel-to-Python prepared generation gateway.
        'python_gateway_url' => env(
            'NEMCHOW_PYTHON_AI_URL',
            'http://127.0.0.1:8002/generate-prepared'
        ),
        'python_api_key' => env('NEMCHOW_PYTHON_API_KEY'),
        'python_timeout' => (int) env('NEMCHOW_PYTHON_TIMEOUT', 18),

        // Which provider answers questions: cloudflare | ollama
        'llm_provider' => env('AI_LLM_PROVIDER', 'ollama'),

        // Which provider turns text into vectors:
        // cloudflare | huggingface | local
        'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'cloudflare'),

        // Shared HTTP timeout (seconds) applied to online provider calls.
        'request_timeout' => (int) env('AI_REQUEST_TIMEOUT', 30),

        // Keep chat requests below PHP's usual 30-second execution limit.
        'chat_timeout' => (int) env('AI_CHAT_TIMEOUT', 15),
        'rag_timeout' => (int) env('AI_RAG_TIMEOUT', 6),

        'max_knowledge' => (int) env('AI_MAX_KNOWLEDGE', 4),
        'max_recommendations' => (int) env('AI_MAX_RECOMMENDATIONS', 4),
    ],

];
