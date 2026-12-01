<?php

declare(strict_types=1);

return [

    /*
    | Master switch. When false the endpoint is not registered (or answers 404 if routes
    | were cached while enabled), writes are ignored and payload() returns the empty stub.
    */
    'enabled' => env('PULSAR_ENABLED', true),

    /*
    | Bearer token Pulsar sends in the Authorization header.
    | If empty, the endpoint always answers 401.
    */
    'token' => env('PULSAR_TOKEN'),

    /*
    | Status endpoint. The path is free-form; pulsar/v0.1/status is the recommendation.
    | middleware runs before the token check; the default throttle limits token guessing.
    */
    'route' => [
        'enabled' => true,
        'path' => env('PULSAR_PATH', 'pulsar/v0.1/status'),
        'middleware' => ['throttle:60,1'],
    ],

    /*
    | Pulsar storage. All data is kept under one cache key.
    | store: cache store name (null = default store). ttl: seconds, null = forever.
    */
    'cache' => [
        'store' => env('PULSAR_CACHE_STORE'),
        'key' => 'pulsar:payload',
        'ttl' => null,
    ],

    /*
    | Default meta.title (when not set via Pulsar::title()).
    */
    'title' => env('PULSAR_TITLE', env('APP_NAME')),

];
