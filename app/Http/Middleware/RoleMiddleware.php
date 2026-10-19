<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    // $next это «передать запрос дальше»; $roles это роли из маршрута: role:admin,manager
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user(); // текущий вошедший пользователь (или null)

        if (!$user || !$user->hasRole(...$roles)) { // $roles «раскрывает» массив обратно в аргументы
            abort(403, 'Нет доступа');              // остановить и показать ошибку 403
        }

        return $next($request); // всё хорошо: пускаем дальше
    }
}