<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

// До реализации членств маршруты колледжа закрыты даже для вошедших пользователей.
Route::prefix('colleges/{college}')
    ->middleware(['auth:sanctum', 'can:access-college,college'])
    ->scopeBindings()
    ->group(function (): void {
        require __DIR__.'/modules/skills.php';
        require __DIR__.'/modules/projects.php';
        require __DIR__.'/modules/matching.php';
        require __DIR__.'/modules/portfolio.php';
    });
