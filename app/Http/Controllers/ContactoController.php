<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class ContactoController extends Controller
{
    public function contacto(Request $request)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Contacto";

        $valor = fn($campo) => $antiguo[$campo] ?? "";
        
        // El asunto puede llegar preseleccionado por la URL (ej. el enlace del Libro de Reclamaciones usa ?asunto=reclamo)
        $asuntos = ["reserva" => "Reserva", "consulta" => "Consulta", "sugerencia" => "Sugerencia", "reclamo" => "Reclamo"];
        $asuntoElegido = $valor("asunto") ?: (array_key_exists($request->query("asunto") ?? "", $asuntos) ? $request->query("asunto") : "");
        return view('publico.contacto', get_defined_vars());
    }

    public function mensajes(Request $request, \App\Services\Contacto $contactoService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Mensajes de contacto";
        $activo = "mensajes";
        
        $bo = $contactoService;
        $filtros = [
            "asunto" => $request->query("asunto") ?? "",
            "leido" => $request->query("leido") ?? "",
        ];
        $mensajes = $bo->listar($filtros);

        $asuntos = ["reserva" => "Reserva", "consulta" => "Consulta", "sugerencia" => "Sugerencia", "reclamo" => "Reclamo"];
        return view('admin.mensajes', get_defined_vars());
    }

}
