<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    /** permission:a,b — достаточно любого из прав */
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        foreach ($permissions as $p) {
            if ($user?->hasPermission($p)) {
                return $next($request);
            }
        }

        return response()->json(['message' => 'Недостаточно прав для этого действия.'], 403);
    }
}
