<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user && $user->activo && in_array($user->rol?->nombre, $roles, true), 403);
        return $next($request);
    }
}
