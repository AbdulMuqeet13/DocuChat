<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the application applies the cost and abuse protections
    | needed to run safely as a public demo: rate limits, upload caps, a daily
    | AI spend cap and per-session branding previews.
    |
    */

    'enabled' => (bool) env('DEMO_MODE', false),

    // Daily time (server timezone) when demo:reset wipes visitor data.
    'reset_time' => env('DEMO_RESET_TIME', '03:00'),

    /*
     * Cached embeddings for the sample documents, so seeding and nightly resets
     * cost nothing once generated. Commit this file after the first real run.
     */
    'embedding_fixture' => database_path('seeders/data/embeddings.json'),

    'limits' => [
        'workspaces_per_user' => (int) env('DEMO_MAX_WORKSPACES_PER_USER', 3),
        'documents_per_workspace' => (int) env('DEMO_MAX_DOCUMENTS_PER_WORKSPACE', 10),
        'max_file_size_kb' => (int) env('DEMO_MAX_FILE_SIZE_KB', 10240),
        'chat_messages_per_hour' => (int) env('DEMO_CHAT_MESSAGES_PER_HOUR', 30),
        'requests_per_ip_per_hour' => (int) env('DEMO_REQUESTS_PER_IP_PER_HOUR', 60),
        'widget_messages_per_ip_per_hour' => (int) env('DEMO_WIDGET_MESSAGES_PER_IP_PER_HOUR', 20),
        'daily_spend_cap_usd' => (float) env('DEMO_DAILY_SPEND_CAP_USD', 3.00),
        'document_uploads_per_hour' => (int) env('DEMO_DOCUMENT_UPLOADS_PER_HOUR', 20),
        'demo_sessions_per_ip_per_hour' => (int) env('DEMO_SESSIONS_PER_IP_PER_HOUR', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Seeded Administrator
    |--------------------------------------------------------------------------
    |
    | The account created by the database seeder. Administrators can change the
    | installation brand for everyone and view AI usage and costs.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
