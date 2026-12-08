<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пока пользователь не заполнил дату рождения и интересы,
 * пустой кабинет не показываем — отправляем на онбординг.
 */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->ensureProfile()->isOnboarded()) {
            return redirect()->route('onboarding');
        }

        return $next($request);
    }
}
