<?php

return [
    /*
     * Discourse remains the authority for identity. Keep this disabled unless both
     * values are injected by the runtime secret manager.
     */
    'enabled' => (bool) env('CLUBJAPO_DISCOURSE_CONNECT_ENABLED', false),

    'base_url' => rtrim((string) env('DISCOURSE_BASE_URL', ''), '/'),

    'secret' => env('DISCOURSE_CONNECT_SECRET'),

    'nonce_ttl_minutes' => (int) env('DISCOURSE_CONNECT_NONCE_TTL', 10),
];
