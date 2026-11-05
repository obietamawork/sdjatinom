<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Feature Master Switch
    |--------------------------------------------------------------------------
    |
    | When false, all AI features return a non-AI fallback response.
    |
    */

    'enabled' => env('AI_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Default Provider
    |--------------------------------------------------------------------------
    |
    | The AI provider to use. Supported: 'openrouter', 'fake'.
    | The 'fake' provider is used in testing and local development
    | without an API key.
    |
    */

    'provider' => env('AI_PROVIDER', 'openrouter'),

    /*
    |--------------------------------------------------------------------------
    | Default Models
    |--------------------------------------------------------------------------
    |
    | The primary model is used for all requests.
    | The fallback model is used when the primary model fails
    | due to a transient or temporary-unavailable condition.
    |
    */

    'default_model' => env('OPENROUTER_MODEL', 'deepseek/deepseek-v4.1-flash-1017'),

    'fallback_model' => env('OPENROUTER_FALLBACK_MODEL', ''),

    /*
    |--------------------------------------------------------------------------
    | Per-Feature Model Map
    |--------------------------------------------------------------------------
    |
    | Override model per feature. Empty means use default_model.
    | These maps are prepared for Phase 8 features.
    |
    */

    'models' => [
        'school_chatbot' => env('AI_MODEL_CHATBOT', ''),
        'content_assistant' => env('AI_MODEL_CONTENT', ''),
        'ai_search' => env('AI_MODEL_SEARCH', ''),
        'ppdb_chatbot_foundation' => env('AI_MODEL_PPDB', ''),
        'complaint_chatbot_foundation' => env('AI_MODEL_COMPLAINT', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Timeouts (seconds)
    |--------------------------------------------------------------------------
    |
    | connect_timeout: time to establish a TCP/TLS connection.
    | timeout: maximum total time for the complete request.
    |
    */

    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 20),

    'connect_timeout_seconds' => (int) env('AI_CONNECT_TIMEOUT_SECONDS', 5),

    /*
    |--------------------------------------------------------------------------
    | Retry Configuration
    |--------------------------------------------------------------------------
    |
    | max_retries: number of retry attempts for safe transient failures.
    | retry_delay_ms: delay between retries in milliseconds.
    |
    */

    'max_retries' => (int) env('AI_MAX_RETRIES', 1),

    'retry_delay_ms' => (int) env('AI_RETRY_DELAY_MS', 300),

    /*
    |--------------------------------------------------------------------------
    | Structured Output
    |--------------------------------------------------------------------------
    |
    | When enabled, the manager validates JSON responses against
    | a schema before returning the result.
    |
    */

    'structured_output_enabled' => env('AI_STRUCTURED_OUTPUT_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | logging_enabled: master switch for usage logging.
    | log_prompts: when true, log redacted prompts (not recommended).
    | log_responses: when true, log redacted responses (not recommended).
    |
    */

    'logging_enabled' => env('AI_LOGGING_ENABLED', true),

    'log_prompts' => env('AI_LOG_PROMPTS', false),

    'log_responses' => env('AI_LOG_RESPONSES', false),

    /*
    |--------------------------------------------------------------------------
    | Input / Output Limits
    |--------------------------------------------------------------------------
    |
    | max_input_characters: maximum characters in user content.
    | max_output_tokens: maximum tokens in completion.
    | max_context_blocks: maximum context blocks per request.
    | max_context_characters: maximum total context characters.
    | max_messages: maximum messages in conversation.
    |
    */

    'max_input_characters' => (int) env('AI_MAX_INPUT_CHARACTERS', 12000),

    'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 1200),

    // Site-wide cap on provider calls per day (all features). After it, visitors get
    // the non-AI answers until midnight. 0 disables the cap.
    'daily_request_limit' => (int) env('AI_DAILY_REQUEST_LIMIT', 2000),

    // Measured 2026-11-05 on deepseek-v4-flash: reasoning off answered in ~1.4 s instead
    // of ~5 s with equally valid JSON. Turn on only for a task that needs it.
    'reasoning_enabled' => (bool) env('AI_REASONING_ENABLED', false),

    'temperature' => (float) env('AI_TEMPERATURE', 0.2),

    'max_context_blocks' => 5,

    'max_context_characters' => 8000,

    'max_messages' => 10,

    /*
    |--------------------------------------------------------------------------
    | Rate Limits
    |--------------------------------------------------------------------------
    |
    | Limits per feature. Keyed by feature identifier.
    | Each entry has 'max_attempts' and 'decay_minutes'.
    |
    */

    'rate_limits' => [
        'school_chatbot' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
        'content_assistant' => [
            'max_attempts' => 5,
            'decay_minutes' => 1,
        ],
        'ai_search' => [
            'max_attempts' => 15,
            'decay_minutes' => 1,
        ],
        'ppdb_chatbot_foundation' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
        'complaint_chatbot_foundation' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Actions
    |--------------------------------------------------------------------------
    |
    | The list of actions that AI-suggested actions must belong to.
    |
    */

    'allowed_actions' => [
        'none',
        'show_source',
        'open_public_page',
        'suggest_search_query',
        'ask_clarifying_question',
        'ppdb_view_requirements',
        'ppdb_view_schedule',
        'ppdb_explain_process',
        'ppdb_open_form',
        'ppdb_check_documents',
        'contact_school',
        'complaint_choose_anonymous',
        'complaint_include_contact',
        'complaint_explain_process',
        'complaint_open_form',
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags (prepared for Phase 8)
    |--------------------------------------------------------------------------
    |
    | All features are disabled by default.
    |
    */

    'features' => [
        'school_chatbot' => env('AI_FEATURE_SCHOOL_CHATBOT', false),
        'content_assistant' => env('AI_FEATURE_CONTENT_ASSISTANT', false),
        'ai_search' => env('AI_FEATURE_AI_SEARCH', false),
        'grounded_retrieval' => env('AI_FEATURE_GROUNDED_RETRIEVAL', false),
        'source_links' => env('AI_FEATURE_SOURCE_LINKS', false),
        'evaluation_logging' => env('AI_FEATURE_EVALUATION_LOGGING', false),
        'ppdb_chatbot_foundation' => env('AI_FEATURE_PPDB_CHATBOT', false),
        'complaint_chatbot_foundation' => env('AI_FEATURE_COMPLAINT_CHATBOT', false),
    ],

    'chatbot_foundations' => [
        'max_message_characters' => 500,
        'max_session_turns' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenRouter Configuration
    |--------------------------------------------------------------------------
    |
    | API key is stored in config/services.php and read through
    | config('services.openrouter.api_key').
    |
    */

    'openrouter' => [
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
    ],

];
