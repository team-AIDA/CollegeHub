<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class SessionController extends Controller
{
    public function login(LoginRequest $request): HttpResponse
    {
        // Sanctum запускает сессию и CSRF только для известного фронтенда.
        abort_unless($request->hasSession(), 419);

        $credentials = $request->validated();
        $credentials['status'] = 'active';

        if (! Auth::guard('web')->attempt($credentials)) {
            // Не раскрываем, существует ли аккаунт и заблокирован ли он.
            return response()->json(['message' => 'Неверный email или пароль.'], 401);
        }

        $request->session()->regenerate();

        return response()->noContent();
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
