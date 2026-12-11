<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InternalAiGenerationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| NEMChow AI API Routes
|--------------------------------------------------------------------------
|
| These routes are being introduced gradually alongside the existing
| Inertia web application. Existing web routes remain unchanged.
|
*/

Route::post('/login', [AuthController::class, 'login'])
    ->name('api.login');

Route::post(
    "/internal/ai/generate",
    [InternalAiGenerationController::class, "generate"]
)->middleware("throttle:10,1")->name("internal.ai.generate");
Route::middleware('auth:sanctum')->group(function (): void {

    Route::get('/user', [AuthController::class, 'user'])
        ->name('api.user');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('api.logout');

});