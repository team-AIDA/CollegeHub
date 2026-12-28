<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCollegeAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // Берём только идентификатор из URL. Проверяем диапазон до запроса к bigint.
        $id = filter_var($request->route()->originalParameter('college'), FILTER_VALIDATE_INT);
        abort_unless($id !== false && $id > 0, 404);

        $membership = $request->user()->availableMemberships()
            ->where('college_id', $id)
            ->first();

        // Для чужого, отключённого и отсутствующего колледжа ответ одинаковый.
        abort_if($membership === null, 403);

        // Атрибуты запроса отделены от JSON и query string, их задаёт только сервер.
        $request->attributes->set('membership', $membership);

        return $next($request);
    }
}
