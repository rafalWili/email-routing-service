<?php

return [

    'model' => env('OLLAMA_MODEL', 'llama3.1:8b'),

    /*
    | Per-attempt HTTP timeout for Ollama /api/chat.
    | Lock TTL = timeout + lock_grace (concurrency + idempotency locks).
    | MAIL_TIMEOUT: SMTP socket read/write timeout.
    | TRUSTED_PROXIES is read via env() in bootstrap/app.php (documented here only).
    */

    'timeout' => (int) env('ROUTING_TIMEOUT', 90),

    'smtp_timeout' => (int) env('MAIL_TIMEOUT', 15),

    'lock_grace_seconds' => (int) env('ROUTING_LOCK_GRACE', 30),

    'api_token' => env('ROUTING_API_TOKEN'),

    'max_concurrent' => (int) env('ROUTING_MAX_CONCURRENT', 2),

    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    /*
    | TTL for explicit Idempotency-Key responses. Without the header every POST
    | sends a new mail (DoD).
    */
    'idempotency_ttl' => (int) env('ROUTING_IDEMPOTENCY_TTL', 86400),

];
