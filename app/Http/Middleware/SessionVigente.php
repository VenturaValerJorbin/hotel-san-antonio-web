<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
// Revisa, en cada peticion, si la sesion del usuario sigue siendo valida
// (cuenta activa y no desactualizada frente a cambios hechos en otro lado).
class SessionVigente
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Cuenta desactivada, o la sesion quedo vieja (alguien cambio rol/clave
        // de este usuario mientras el seguia con la sesion abierta): se corta aqui,
        // nunca llega al Controller.
        if ($user && (!$user->activo || $request->session()->get('auth_version') !== $user->auth_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['correo' => 'Tu acceso cambió. Inicia sesión nuevamente.']);
        }

        // Todo bien: se deja pasar la peticion al siguiente paso (otro middleware o el Controller).
        return $next($request);
    }
}
