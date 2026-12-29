<?php

use App\Http\Middleware\EnsureCollegeAccess;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias(['college.access' => EnsureCollegeAccess::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (AuthenticationException $error, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Требуется вход.'], 401);
            }
        });

        // Не раскрываем детали чужих объектов и внутренние сообщения Laravel.
        $exceptions->render(function (HttpExceptionInterface $error, Request $request) {
            $message = match ($error->getStatusCode()) {
                403 => 'Доступ запрещён.',
                404 => 'Ресурс не найден.',
                419 => 'Обновите сессию и повторите запрос.',
                429 => 'Слишком много попыток. Попробуйте позже.',
                default => null,
            };

            if ($message !== null && $request->is('api/*')) {
                return response()->json(['message' => $message], $error->getStatusCode(), $error->getHeaders());
            }
        });
    })->create();
