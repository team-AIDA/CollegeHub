<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            // Явная проверка PostgreSQL исключает ложный успех при работе с SQLite.
            $ready = DB::connection()->getDriverName() === 'pgsql'
                && (int) DB::selectOne('select 1 as ready')->ready === 1;
        } catch (Throwable) {
            // Ошибки подключения могут содержать адрес сервера и учётные данные.
            $ready = false;
        }

        return response()->json([
            'api' => 'ok',
            'database' => $ready ? 'ok' : 'unavailable',
        ], $ready ? 200 : 503, ['Cache-Control' => 'no-store']);
    }
}
