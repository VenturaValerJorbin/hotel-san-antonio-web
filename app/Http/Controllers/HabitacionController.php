<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class HabitacionController extends Controller
{
    public function habitaciones(Request $request, \App\Services\Habitacion $habitacionService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Habitaciones";
        
        // Filtros opcionales que llegan del buscador de la portada (solo lectura, por GET)
        $ingreso = fechaGet("ingreso");
        $salida = fechaGet("salida");
        $rangoValido = $ingreso && $salida && $salida > $ingreso;
        $filtroTipo = (int) ($request->query("tipo") ?? 0);
        
        $tipos = $habitacionService->tipos($rangoValido ? $ingreso : null, $rangoValido ? $salida : null);
        if ($filtroTipo > 0) {
            $tipos = array_filter($tipos, fn($t) => $t->id === $filtroTipo);
        }
        $consulta = $rangoValido ? http_build_query(["ingreso" => $ingreso, "salida" => $salida]) : "";
        return view('publico.habitaciones', get_defined_vars());
    }

    public function habitacion(Request $request, \App\Services\Habitacion $habitacionService, \App\Services\Reserva $reservaService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $tipo = $habitacionService->tipo((int) ($request->query("id") ?? 0));
        abort_unless($tipo, 404);
        
        $titulo = "Habitación " . $tipo->nombre;
        $beneficio = $reservaService->beneficioFraccionado();
        $query = http_build_query(array_filter([
            "tipo" => $tipo->id, "ingreso" => fechaGet("ingreso"), "salida" => fechaGet("salida"),
        ]));
        return view('publico.habitacion', get_defined_vars());
    }

    public function gestion_habitaciones(Request $request, \App\Services\Habitacion $habitacionService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Gestión de habitaciones";
        $activo = "habitaciones";
        $bo = $habitacionService;
        $habitaciones = $bo->listar();
        $habitacionesPorPiso = array_count_values(array_column($habitaciones, 'piso'));
        ksort($habitacionesPorPiso);
        $tipos = $bo->tipos();
        
        // Si viene ?editar=ID se carga la habitacion en el formulario (UPDATE); si no, el formulario crea (CREATE)
        $editar = $request->has("editar") ? $bo->obtener((int) $request->query("editar")) : null;

        $valor = fn($campo, $porDefecto = "") => $antiguo[$campo] ?? $porDefecto;
        $estados = ["disponible" => "Disponible", "ocupada" => "Ocupada", "limpieza" => "En limpieza", "mantenimiento" => "Mantenimiento"];
        return view('admin.gestion_habitaciones', get_defined_vars());
    }

}
