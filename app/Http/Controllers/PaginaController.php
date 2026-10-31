<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class PaginaController extends Controller
{
    public function inicio(Request $request, \App\Services\Habitacion $habitacionService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Inicio";
        $tipos = $habitacionService->tipos();
        
        $destacadas = array_filter($tipos, fn($t) => in_array($t->nombre, ["Simple", "Matrimonial", "King"], true));
        $servicios = [
            ["bi-car-front", "Cochera gratuita", "Estacionamiento sin costo para nuestros huéspedes."],
            ["bi-wifi", "Wi-Fi gratis", "Internet sin costo durante tu estadía."],
            ["bi-clock", "Recepción 24 horas", "Atención a cualquier hora del día."],
            ["bi-cup-hot", "Restaurante", "Comida regional, menú del día y servicio a la habitación."],
        ];
        return view('publico.inicio', get_defined_vars());
    }

    public function nosotros(Request $request)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Nosotros";

        // Los valores salen de los mock-ups del Avance 01 (naturaleza, atencion personalizada, comodidad, hospitalidad)
        $valores = [
            ["bi-heart", "Hospitalidad", "Recibimos a cada huésped con la calidez de nuestra gente."],
            ["bi-headset", "Atención personalizada", "Estamos atentos a lo que necesitas, a cualquier hora."],
            ["bi-star", "Comodidad", "Habitaciones cuidadas y servicios pensados para tu descanso."],
            ["bi-tree", "Respeto por nuestra tierra", "Valoramos la naturaleza y la cultura de Bagua y la Amazonía."],
        ];
        return view('publico.nosotros', get_defined_vars());
    }

    public function privacidad(Request $request)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Política de privacidad";
        return view('publico.privacidad', get_defined_vars());
    }

    public function terminos(Request $request)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Términos y condiciones";
        return view('publico.terminos', get_defined_vars());
    }

    public function libro_reclamaciones(Request $request)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Libro de Reclamaciones";
        return view('publico.libro_reclamaciones', get_defined_vars());
    }

    public function ubicacion(Request $request)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Ubicación";

        $busqueda = urlencode("Hotel Turístico San Antonio, Jr. Amazonas 456, Bagua, Amazonas, Perú");
        return view('publico.ubicacion', get_defined_vars());
    }

    public function restaurante(Request $request, \App\Services\Restaurante $restauranteService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Restaurante";
        $carta = $restauranteService->carta();

        // "sa-hero-foto-restaurante" pone una foto de fondo en el hero, sin etiqueta encima
        return view('publico.restaurante', get_defined_vars());
    }

    public function recomendaciones(Request $request, \App\Services\Turismo $turismoService)
    {
        $request->validate(array_fill_keys(array_keys($request->query()), ['nullable','string','max:255']));
        $antiguo = old();
        $errores = collect(session('errors')?->getBag('default')->messages() ?? [])->map(fn($messages) => $messages[0])->all();

        $titulo = "Recomendaciones";
        $lugares = $turismoService->lugares();
        
        // Color de la etiqueta segun la categoria del lugar
        $colores = ["Naturaleza" => "success", "Arqueología" => "secondary", "Cascada" => "primary", "Cultura" => "warning"];
        return view('publico.recomendaciones', get_defined_vars());
    }

}
