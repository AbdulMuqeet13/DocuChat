<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chat Provider & Model
    |--------------------------------------------------------------------------
    |
    | Provider used for chat answers and structured JSON output. Supported:
    | "anthropic", "openai". Model names always come from the environment.
    |
    */

    'provider' => env('AI_PROVIDER', 'anthropic'),

    'model' => env('AI_MODEL'),

    /*
    |--------------------------------------------------------------------------
    | Embedding Provider & Model
    |--------------------------------------------------------------------------
    |
    | Anthropic has no embeddings API, so embeddings usually come from OpenAI
    | even when chat runs on Claude.
    |
    */

    'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'openai'),

    'embedding_model' => env('AI_EMBEDDING_MODEL'),

    /*
    |--------------------------------------------------------------------------
    | Request Behaviour
    |--------------------------------------------------------------------------
    */

    'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 16000),

    // Seconds before a non-streaming request gives up. Streams get twice as long.
    'timeout' => (int) env('AI_TIMEOUT', 60),

    // Attempts after the first one for rate limits, overloads and timeouts.
    'retries' => (int) env('AI_RETRIES', 3),

    // Base delay for exponential backoff (doubles each attempt, plus jitter).
    'retry_base_delay_ms' => (int) env('AI_RETRY_BASE_DELAY_MS', 1000),

    'providers' => [

        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
            'api_version' => env('ANTHROPIC_API_VERSION', '2026-10-21'),
            // low | medium | high | xhigh | max. Empty uses the model's default.
            'effort' => env('ANTHROPIC_EFFORT', 'low'),
            // Re-runs a safety-declined request on a fallback model inside the same call.
            // Supported by the Opus and Sonnet tiers; set to false for Haiku models.
            'refusal_fallback' => (bool) env('ANTHROPIC_REFUSAL_FALLBACK', true),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Pricing (USD per 1M tokens)
    |--------------------------------------------------------------------------
    |
    | Used to estimate the cost of each call for the usage log and the demo's
    | daily spend cap. Check your provider's pricing page and add any model you
    | configure; unknown models are logged with a cost of 0 and a warning.
    |
    */

    'pricing' => [
        'claude-opus-5-5' => ['input' => 4.00, 'output' => 20.00],
        'claude-sonnet-5-5' => ['input' => 2.00, 'output' => 10.00],
        'claude-haiku-5-5' => ['input' => 0.10, 'output' => 0.50],
        'text-embedding-3-small' => ['input' => 0.02, 'output' => 0.00],
        'text-embedding-3-large' => ['input' => 0.13, 'output' => 0.00],
    ],

];
