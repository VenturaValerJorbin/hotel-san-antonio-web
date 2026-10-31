<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class PuntosController extends Controller
{
    public function consultar(Request $request, \App\Services\Puntos $service)
    {
        $tipo = $request->query('tipo_documento','');
        $numero = $request->query('numero_documento','');
        if (!is_string($tipo) || !is_string($numero)) return response()->json(['ok'=>false,'mensaje'=>'Ingresa un documento válido.'],400);
        $tipo=strtoupper(trim($tipo));
        $numero=strtoupper(trim($numero));
        $valido = match ($tipo) {
            'DNI' => preg_match('/^(?!(\d)\1{7}$)\d{8}$/',$numero),
            'PASAPORTE' => preg_match('/^(?=.*[A-Z])[A-Z0-9]{6,12}$/',$numero),
            default => false,
        };
        if (!$valido) return response()->json(['ok'=>false,'mensaje'=>'Ingresa un documento válido.'],400);
        return response()->json(['ok'=>true]+$service->saldoPorDocumento($tipo,$numero));
    }
    public function puntos(Request $request, \App\Services\Puntos $puntosService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $bo = $puntosService;
        $solesPorPunto = $bo->solesPorPunto();
        $recompensas = $bo->recompensas();
        $montoEjemplo = 500;
        $puntosEjemplo = $bo->puntosPorMonto($montoEjemplo);
        $fraccionado = current(array_filter($recompensas, fn($r) => $r["tipo"] === "pago_fraccionado")) ?: null;
        $iconos = ["pago_fraccionado" => "bi-cash-coin", "producto" => "bi-cup-hot", "descuento" => "bi-percent", "noche_gratis" => "bi-moon-stars", "plan_pension" => "bi-egg-fried"];
        
        $titulo = "Programa de puntos";
        return view('publico.puntos', get_defined_vars());
    }

}
