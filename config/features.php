<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    |
    | Control public self-registration, external API access, and auth UI
    | elements per environment.
    |
    */

    'registration_enabled' => filter_var(env('AUTH_REGISTRATION_ENABLED', true), FILTER_VALIDATE_BOOL),

    'api_v1_enabled' => filter_var(env('API_V1_ENABLED', true), FILTER_VALIDATE_BOOL),

    'google_oauth_enabled' => filter_var(env('AUTH_GOOGLE_ENABLED', false), FILTER_VALIDATE_BOOL),

    'demo_credentials_visible' => filter_var(env('AUTH_SHOW_DEMO_CREDENTIALS', true), FILTER_VALIDATE_BOOL),
];
