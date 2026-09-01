<?php

return [
    /*
     * Discourse remains the authority for identity. Keep this disabled unless both
     * values are injected by the runtime secret manager.
     */
    'enabled' => (bool) env('CLUBJAPO_DISCOURSE_CONNECT_ENABLED', false),

    'base_url' => rtrim((string) env('DISCOURSE_BASE_URL', ''), '/'),

    'secret' => env('DISCOURSE_CONNECT_SECRET'),

    // Temporary shared policy for all schedules until ClubJapo publishes a
    // dedicated legal page for the events platform.
    'privacy_url' => env('CLUBJAPO_PRIVACY_URL', 'https://foro.clubjapo.com/privacy'),

    'terms_url' => env('CLUBJAPO_TERMS_URL', 'https://foro.clubjapo.com/tos'),

    // The public homepage for the initial ClubJapo rollout. It can later be
    // changed without touching routes when ClubJapo launches its wider portal.
    'home_schedule' => env('CLUBJAPO_HOME_SCHEDULE', 'yptzpslg'),

    'nonce_ttl_minutes' => (int) env('DISCOURSE_CONNECT_NONCE_TTL', 10),
];
