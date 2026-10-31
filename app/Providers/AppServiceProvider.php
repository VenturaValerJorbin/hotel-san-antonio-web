<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();
        foreach (array_keys(config('permisos.catalogo')) as $permiso) {
            \Illuminate\Support\Facades\Gate::define($permiso, fn (\App\Models\Usuario $usuario) => $usuario->tienePermiso($permiso));
        }
        \Illuminate\Support\Facades\View::composer('partes.cabecera', function ($view) {
            $pagina = request()->is('/') ? "" : basename(request()->path());
            $menu = [
                "" => "Inicio",
                "habitaciones" => "Habitaciones",
                "restaurante" => "Restaurante",
                "ubicacion" => "Ubicación",
                "recomendaciones" => "Recomendaciones",
                "puntos" => "Puntos",
                "nosotros" => "Nosotros",
                "contacto" => "Contacto",
            ];
            $activa = $pagina === "habitacion" ? "habitaciones" : $pagina;
            $view->with(compact('pagina', 'menu', 'activa'));
        });
        \Illuminate\Support\Facades\View::composer('partes.panel_cabecera', function ($view) {
            $opciones = [
                "reservas" => ["admin/reservas", "bi-journal-text", "Reservas"],
                "disponibilidad" => ["admin/disponibilidad", "bi-calendar3", "Disponibilidad"],
                "habitaciones" => ["admin/habitaciones", "bi-door-open", "Habitaciones"],
                "mensajes" => ["admin/mensajes", "bi-envelope", "Mensajes"],
            ];
            $opciones['usuarios'] = ['admin/usuarios', 'bi-people', 'Usuarios'];
            $opciones['permisos'] = ['admin/permisos', 'bi-shield-lock', 'Permisos'];
            $requeridos = ['reservas'=>'reservas.ver', 'disponibilidad'=>'disponibilidad.ver',
                'habitaciones'=>'habitaciones.gestionar', 'mensajes'=>'mensajes.gestionar',
                'usuarios'=>'usuarios.gestionar', 'permisos'=>'permisos.gestionar'];
            foreach ($requeridos as $opcion => $permiso) {
                if (!auth()->user()?->can($permiso)) unset($opciones[$opcion]);
            }
            $view->with(compact('opciones'));
        });
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $view->with('hotel', config('hotel'));
            $view->with('flash', session('flash'));
        });
        \Illuminate\Support\Facades\View::composer('partes.panel_cabecera', function ($view) {
            $view->with('mensajesNoLeidos', auth()->user()?->can('mensajes.gestionar') ? \App\Models\MensajeContacto::where('leido', 0)->count() : 0);
        });
    }
}
