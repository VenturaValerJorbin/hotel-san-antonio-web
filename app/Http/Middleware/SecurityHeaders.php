<?php
namespace App\Http\Middleware;
use App\Services\MercadoPago;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
// A diferencia de los otros dos middlewares, este NO decide si la peticion pasa o no:
// siempre la deja pasar, y en vez de filtrar la ENTRADA, modifica la SALIDA (la respuesta),
// agregandole encabezados HTTP de seguridad antes de que llegue al navegador.
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Primero deja correr TODO lo demas (otros middlewares, Controller, vista),
        // y recien con la respuesta ya armada le agrega las protecciones.
        return $this->apply($next($request), $request);
    }

    public function apply(Response $response, Request $request): Response
    {
        // Los estilos inline existentes y Bootstrap se conservan; los scripts inline se bloquean.
        // CSP: bloquea scripts inyectados por XSS; X-Frame-Options: evita que la pagina se
        // cargue en un iframe ajeno (clickjacking); X-Content-Type-Options: evita que el
        // navegador "adivine" el tipo de archivo; Permissions-Policy: apaga camara/microfono/ubicacion.
        $destinosFormulario = "'self'";
        if ($request->routeIs('pagos.mercado-pago.estado')) {
            $destinosFormulario .= ' '.implode(' ', MercadoPago::CHECKOUT_ORIGINS);
        }

        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; script-src-attr 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-src https://www.google.com; object-src 'none'; base-uri 'self'; form-action {$destinosFormulario}; frame-ancestors 'none'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Paginas sensibles (panel, login, comprobante, puntos): que el navegador no las
        // guarde en cache ni revele a donde iba el usuario si sale a otro sitio.
        if ($request->is('admin', 'admin/*', 'login', 'comprobante', 'comprobante/*', 'views/publico/comprobante.php', 'consultar-puntos', 'pagos/mercado-pago/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        // Solo en produccion y si ya va por HTTPS: obliga al navegador a seguir usando
        // HTTPS en este dominio por un año, nunca HTTP plano.
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
