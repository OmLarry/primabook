<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | This config determines what cross-origin requests are allowed.
    | Frontend (Vite) runs on localhost:5173 and backend on 127.0.0.1:8000
    | — both are added below for dev convenience.
    |
    */

    // allow API routes and also public storage URLs
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    // allow all HTTP methods
    'allowed_methods' => ['*'],

    // allowed frontends for development
    'allowed_origins' => [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:8000',
        'http://127.0.0.1:8000',
    ],

    'allowed_origins_patterns' => [],

    // allow all headers from the client
    'allowed_headers' => ['*'],

    // headers that browser can access (optional)
    'exposed_headers' => [],

    'max_age' => 0,

    // jika kamu pake cookie-based auth (stateful) ubah jadi true;
    // untuk token Bearer biasanya false.
    'supports_credentials' => false,
];
