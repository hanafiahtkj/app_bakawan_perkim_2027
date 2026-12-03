<?php

return [
    'api' => [
        'allow_legacy_tokens' => (bool) env('ALLOW_LEGACY_API_TOKENS', true),
        'legacy_gis_token' => (string) env('LEGACY_GIS_API_TOKEN', ''),
        'legacy_rtlh_token' => (string) env('LEGACY_RTLH_API_TOKEN', ''),
        'rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),
    ],

    'security' => [
        'headers_enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),
        'csp_enabled' => (bool) env('SECURITY_CSP_ENABLED', true),
        'hsts_enabled' => (bool) env('SECURITY_HSTS_ENABLED', false),
    ],
];
