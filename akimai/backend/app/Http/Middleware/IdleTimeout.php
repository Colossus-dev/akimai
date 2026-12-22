<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Автоматическое завершение неактивной сессии: токен «живёт», пока есть запросы чаще, чем раз в N минут. */
class IdleTimeout
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && isset($token->id)) {
            $key = "idle:{$token->id}";
            if (! Cache::has($key)) {
                $token->delete();

                return response()->json(['message' => 'Сессия завершена из-за неактивности.'], 401);
            }
            Cache::put($key, 1, now()->addMinutes(config('akimai.idle_timeout_minutes')));
        }

        return $next($request);
    }
}
