<?php

return [
    /*
     * Discourse remains the authority for identity. Keep this disabled unless both
     * values are injected by the runtime secret manager.
     */
    'enabled' => (bool) env('CLUBJAPO_DISCOURSE_CONNECT_ENABLED', false),

    'base_url' => rtrim((string) env('DISCOURSE_BASE_URL', ''), '/'),

    'secret' => env('DISCOURSE_CONNECT_SECRET'),

    'studio_api_url' => env('CLUBJAPO_STUDIO_API_URL', 'https://studio.clubjapo.com'),
    'studio_vehicles_secret' => env('EVENTSCHEDULE_VEHICLES_SECRET'),

    // Temporary shared policy for all schedules until ClubJapo publishes a
    // dedicated legal page for the events platform.
    'privacy_url' => env('CLUBJAPO_PRIVACY_URL', 'https://foro.clubjapo.com/privacy'),

    'terms_url' => env('CLUBJAPO_TERMS_URL', 'https://foro.clubjapo.com/tos'),

    // The public homepage for the initial ClubJapo rollout. It can later be
    // changed without touching routes when ClubJapo launches its wider portal.
    'home_schedule' => env('CLUBJAPO_HOME_SCHEDULE', 'yptzpslg'),

    'nonce_ttl_minutes' => (int) env('DISCOURSE_CONNECT_NONCE_TTL', 10),

    // Sibling ClubJapo properties (Garage, future portals) allowed to receive
    // the visitor back after Discourse Connect login via a fully-qualified
    // ?return_to=. Anything not in this list, or not a local app path, is
    // rejected by ClubJapoDiscourseConnectController to prevent an open
    // redirect through the login flow.
    'trusted_return_hosts' => array_filter(array_map(
        'trim',
        explode(',', (string) env('CLUBJAPO_TRUSTED_RETURN_HOSTS', 'garage.clubjapo.com'))
    )),
];
