<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MiPerfilController extends Controller
{
    public function show(Request $request)
    {
        return view('admin.mi_perfil', [
            'titulo' => 'Mi perfil',
            'usuario' => $request->user(),
            'tieneFoto' => Storage::disk('local')->exists($this->rutaFoto($request)),
        ]);
    }

    public function updateNombre(Request $request)
{
    $datos = $request->validate([
        'nombres' => ['required', 'string', 'min:3', 'max:80'],
    ]);

    $usuario = $request->user();
    $usuario->nombres = $datos['nombres'];
    $usuario->save();

    return redirect()->route('admin.perfil')
        ->with('nombre_guardado', 'Tu nombre se actualizó.');
}
    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $guardada = Storage::disk('local')->put(
            $this->rutaFoto($request),
            $request->file('foto')->get()
        );

        if (!$guardada) {
            return back()->withErrors([
                'foto' => 'No se pudo guardar la foto. Intenta de nuevo.',
            ]);
        }

        return redirect()->route('admin.perfil')
            ->with('foto_guardada', 'Tu foto de perfil se actualizó.');
    }

    public function foto(Request $request)
    {
        $disco = Storage::disk('local');
        $ruta = $this->rutaFoto($request);

        abort_unless($disco->exists($ruta), 404);

        return response()->file($disco->path($ruta), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function rutaFoto(Request $request): string
    {
        return 'fotos-perfil/'.$request->user()->getAuthIdentifier();
    }
}
