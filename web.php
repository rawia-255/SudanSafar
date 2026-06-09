<?php

use Illuminate\Support\Facades\Route;

// API-only project — no web routes needed
Route::get('/', function () {
    return response()->json([
        'app'     => 'Sudan Safers API',
        'version' => 'v1',
        'docs'    => '/api/v1',
    ]);
});
