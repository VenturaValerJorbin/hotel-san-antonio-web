<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
// Bloquea el acceso si el usuario no tiene uno de los roles permitidos para esa ruta.
// Los roles permitidos llegan como parametro desde la ruta, ej: middleware('rol:administrador').
class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        // Si NO existe usuario, o no esta activo, o su rol no esta en la lista
        // permitida ($roles), corta con un error 403 (prohibido) y nunca llega al Controller.
        abort_unless($user && $user->activo && in_array($user->rol?->nombre, $roles, true), 403);

        // Rol correcto: se deja pasar la peticion.
        return $next($request);
    }
}
