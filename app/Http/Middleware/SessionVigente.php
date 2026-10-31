<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SessionVigente
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && (!$user->activo || $request->session()->get('auth_version') !== $user->auth_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['correo' => 'Tu acceso cambió. Inicia sesión nuevamente.']);
        }
        return $next($request);
    }
}
