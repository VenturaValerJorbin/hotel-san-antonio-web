<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class PerfilController extends Controller
{
    public function show(Request $request, int $usuario): JsonResponse
    {
        // El ID solicitado y la cuenta autenticada deben identificar el mismo registro.
        $perfil = Usuario::query()->with('rol:id,nombre')
            ->whereKey($usuario)
            ->whereKey($request->user()->getAuthIdentifier())
            ->firstOrFail();
        return response()->json(['data' => [
            'id' => $perfil->id,
            'nombres' => $perfil->nombres,
            'correo' => $perfil->correo,
            'rol' => $perfil->rol->nombre,
        ]]);
    }
}
