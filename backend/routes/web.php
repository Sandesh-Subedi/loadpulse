<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'app' => 'LoadPulse API',
    'docs' => '/api/v1/dashboard/overview',
]));
