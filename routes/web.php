<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HealthController;

// Health check endpoints for Docker
Route::get('/health', [HealthController::class, 'simple']);
Route::get('/health/detailed', [HealthController::class, 'check']);

Route::get('/', function () {
    return response()->json([
        'message' => 'Mobiva Task Management API',
        'version' => '1.0.0',
        'status' => 'running',
        'docs' => url('/api/documentation'),
        'health' => url('/health')
    ]);
});
