<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public Widget Limits
    |--------------------------------------------------------------------------
    |
    | Questions sent from embedded widgets. Per-IP limits stop one visitor from
    | burning the AI budget; the per-workspace limit caps a single client's site.
    | In demo mode DEMO_WIDGET_MESSAGES_PER_IP_PER_HOUR applies per IP instead.
    |
    */

    'messages_per_ip_per_minute' => (int) env('WIDGET_MESSAGES_PER_IP_PER_MINUTE', 10),

    'messages_per_workspace_per_hour' => (int) env('WIDGET_MESSAGES_PER_WORKSPACE_PER_HOUR', 500),

    'max_allowed_domains' => 20,

];
