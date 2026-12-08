<?php
namespace App\Http\Controllers;
use App\Models\Reserva as ReservaModelo;
use App\Services\ConsultaDni;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class ReservaController extends Controller
{
    public function reservar(Request $request, \App\Services\Habitacion $habitacionService, \App\Services\Reserva $reservaService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Reservar";
        $reservaBo = $reservaService;
        $tipos = $habitacionService->tipos();
        $beneficio = $reservaBo->beneficioFraccionado();
        $planes = $reservaBo->planesPension();

        // Valor de un campo: lo escrito antes de un error, o el que llega por la URL, o un valor por defecto
        $valor = fn($campo, $porDefecto = "") => $antiguo[$campo] ?? $porDefecto;
        
        $tipoElegido = (string) ($antiguo["tipo_id"] ?? $request->query("tipo") ?? "");
        $ingreso = $antiguo["fecha_ingreso"] ?? fechaGet("ingreso");
        $salida = $antiguo["fecha_salida"] ?? fechaGet("salida");
        $modalidad = $valor("modalidad_pago", "completo");
        // Piso de preferencia: solo se ofrecen los pisos donde existe la habitacion elegida (0 = sin preferencia)
        $pisoElegido = (int) $valor("piso", 0);
        $pisosDelTipo = [];
        foreach ($tipos as $t) {
            if ($tipoElegido === (string) $t->id) {
                $pisosDelTipo = $t->pisos;
            }
        }
        $porcentaje = $beneficio ? (float) $beneficio["valor"] : 50;
        // Plan de pension: sin eleccion previa, se ofrece el primero (Solo alojamiento)
        $planElegido = (int) $valor("plan_pension_id", $planes[0]->id ?? 0);
        return view('publico.reservar', get_defined_vars());
    }

    public function reservas(Request $request, \App\Services\Reserva $reservaService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Gestión de reservas";
        $activo = "reservas";
        
        // Filtros del panel (solo lectura: se envian por GET)
        $filtros = [
            "buscar" => trim($request->query("buscar") ?? ""),
            "ingreso" => $request->query("ingreso") ?? "",
            "estado" => $request->query("estado") ?? "",
        ];
        $bo = $reservaService;
        $bo->liberarNoShow();   // cierra sola cualquier reserva cuya fecha de salida ya paso sin check-in
        $reservas = $bo->listar($filtros);
        $resumen = $bo->resumen();
        
        $estados = ["pendiente" => "Pendiente", "confirmada" => "Confirmada", "checkin" => "En el hotel",
            "checkout" => "Finalizada", "cancelada" => "Cancelada", "no_show" => "No llegó"];

        return view('admin.reservas', get_defined_vars());
    }

    public function checkin(Request $request, \App\Services\Reserva $reservaService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Registro de check-in";
        $activo = "reservas";
        
        $r = $reservaService->detalleCheckin((int) ($request->query("id") ?? 0));
        abort_unless($r, 404);

        $llegaAntesDeHoy = $r["fecha_ingreso"] > date("Y-m-d");
        $puedeIngresar = $r["estado"] === "confirmada" && !$llegaAntesDeHoy;
        $asignada = (int) ($antiguo["habitacion_id"] ?? $r["habitacion_id"]);
        $puedeConsultarDni = $puedeIngresar && $r["fecha_salida"] >= date("Y-m-d") && $r["tipo_documento"] === 'DNI';
        return view('admin.checkin', get_defined_vars());
    }

    public function consultarDni(ReservaModelo $reserva, ConsultaDni $consulta): JsonResponse
    {
        $hoy = date('Y-m-d');
        $huesped = $reserva->huesped;

        abort_unless(
            $reserva->estado === 'confirmada'
                && $reserva->fecha_ingreso <= $hoy
                && $reserva->fecha_salida >= $hoy
                && $huesped?->tipo_documento === 'DNI'
                && preg_match('/^[0-9]{8}$/D', $huesped->numero_documento ?? ''),
            422,
            'Solo se puede consultar el DNI registrado para un check-in vigente.'
        );

        return response()->json(['nombre_completo' => $consulta->consultar($huesped->numero_documento)]);
    }

    public function disponibilidad(Request $request, \App\Services\Reserva $reservaService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Tablero de disponibilidad";
        $activo = "disponibilidad";
        
        // Rango a mostrar: desde una fecha, 7 o 14 dias
        $desde = fechaGet("desde") ?: date("Y-m-d");
        $dias = (int) ($request->query("dias") ?? 7);
        $dias = in_array($dias, [7, 14], true) ? $dias : 7;
        $tablero = $reservaService->tablero($desde, $dias);
        $totales = $tablero["totales"];
        
        $textos = ["disponible" => "Disp.", "reservada" => "Res.", "ocupada" => "Ocup.", "limpieza" => "Limp.", "mantenimiento" => "Mant."];
        $diasSemana = ["Dom", "Lun", "Mar", "Mié", "Jue", "Vie", "Sáb"];
        return view('admin.disponibilidad', get_defined_vars());
    }

}
