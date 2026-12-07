<?php

/**
 * Minimal stub required by Laravel AuthServiceProvider.
 * App auth is ROUTING_API_TOKEN — no Eloquent users / migrations.
 */
return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    | Framework stub only — PoC auth is ROUTING_API_TOKEN, not Eloquent users.
    */
    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => Illuminate\Foundation\Auth\User::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
