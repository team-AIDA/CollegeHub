<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [SessionController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', EnsureActiveUser::class])->group(function (): void {
    Route::get('/me', [MembershipController::class, 'me']);

    Route::prefix('colleges/{college}')
        ->where(['college' => '[1-9][0-9]*'])
        ->middleware('college.access')
        ->scopeBindings()
        ->group(function (): void {
            Route::get('/membership', [MembershipController::class, 'current']);

            require __DIR__.'/modules/skills.php';
            require __DIR__.'/modules/projects.php';
            require __DIR__.'/modules/matching.php';
            require __DIR__.'/modules/portfolio.php';
        });
});
