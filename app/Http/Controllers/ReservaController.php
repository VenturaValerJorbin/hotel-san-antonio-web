<?php
namespace App\Http\Controllers;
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

    public function comprobante(Request $request, \App\Services\LimiteIntento $limiteIntentoService, \App\Services\Reserva $reservaService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Comprobante de reserva";
        $codigo = strtoupper(trim($request->query("codigo") ?? ""));
        $documento = strtoupper(trim($request->query("numero_documento") ?? ""));
        $buscado = $codigo !== "" || $documento !== "";
        $limiteSuperado = false;
        $reserva = null;
        if ($buscado) {
            // Sin esto, alguien podria probar miles de combinaciones de codigo+documento seguidas.
            try {
                $limiteIntentoService->verificar("comprobante", 10, 60, (string) $request->ip());
                $reserva = $reservaService->buscarComprobante($codigo, $documento);
            } catch (\DomainException $e) {
                $limiteSuperado = true;
            }
        }
        
        $estados = ["pendiente" => "Pendiente", "confirmada" => "Confirmada", "checkin" => "En el hotel",
            "checkout" => "Finalizada", "cancelada" => "Cancelada", "no_show" => "No llegó"];
        $metodos = ["yape" => "Yape", "tarjeta" => "Tarjeta Visa", "transferencia" => "Transferencia", "efectivo" => "Efectivo"];
        return view('publico.comprobante', get_defined_vars());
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
        
        // "pendiente" no se usa hoy (el pago es instantaneo, asi que toda reserva nace "confirmada"), pero
        // se deja en el filtro para cuando se integre una pasarela real y el pago ya no sea inmediato.
        // "cancelada" si se quita: el pago no es reembolsable, asi que no hay una accion de "cancelar".
        $estados = ["pendiente" => "Pendiente", "confirmada" => "Confirmada", "checkin" => "En el hotel", "checkout" => "Finalizada", "no_show" => "No llegó"];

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
        return view('admin.checkin', get_defined_vars());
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
