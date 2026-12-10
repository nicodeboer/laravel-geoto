<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API key
    |--------------------------------------------------------------------------
    |
    | Your Geoto API key (geo_live_... or geo_test_...). Sandbox keys
    | (geo_test_) never cost credits and always return fixture data.
    |
    */

    'key' => env('GEOTO_API_KEY'),

    'base_url' => env('GEOTO_BASE_URL', 'https://geoto.nl/api/v1'),

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    |
    | Timeouts in seconds. Connection errors and 5xx responses are retried
    | `retries` times with `retry_delay` milliseconds between attempts. Rate
    | limit (429) and client errors are never retried.
    |
    */

    'timeout' => (float) env('GEOTO_TIMEOUT', 5),

    'connect_timeout' => (float) env('GEOTO_CONNECT_TIMEOUT', 2),

    'retries' => (int) env('GEOTO_RETRIES', 2),

    'retry_delay' => (int) env('GEOTO_RETRY_DELAY', 200),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Successful address and details lookups are cached, so the same address
    | is only paid for once per TTL. The BAG is updated monthly, so a day is
    | a safe default. Set the TTL to 0 to disable caching.
    |
    */

    'cache' => [
        'store' => env('GEOTO_CACHE_STORE'),
        'ttl' => (int) env('GEOTO_CACHE_TTL', 86400),
        'prefix' => 'geoto',
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation rule
    |--------------------------------------------------------------------------
    |
    | What the DutchAddress rule does when Geoto cannot answer (network error,
    | rate limit, credits exhausted): true lets the input pass, so a checkout
    | never breaks because of an outage; false fails validation instead.
    |
    */

    'validation' => [
        'fail_open' => (bool) env('GEOTO_VALIDATION_FAIL_OPEN', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | The signing secret (whsec_...) you received when registering the
    | webhook, and how far the signature timestamp may drift (seconds).
    |
    */

    'webhooks' => [
        'secret' => env('GEOTO_WEBHOOK_SECRET'),
        'tolerance' => (int) env('GEOTO_WEBHOOK_TOLERANCE', 300),
    ],

];
