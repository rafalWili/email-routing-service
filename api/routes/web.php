<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response(
        "Email Routing Service\nAPI: POST /api/v1/messages\nDocs: /api/v1/docs\n",
        200,
        ['Content-Type' => 'text/plain; charset=UTF-8']
    );
});
