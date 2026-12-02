<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class UsuarioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $buscar = trim($filtros['q'] ?? '');
        $usuarios = Usuario::query()->with('rol:id,nombre')
            ->when($buscar !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('nombres', 'like', "%{$buscar}%")
                ->orWhere('correo', 'like', "%{$buscar}%")))
            ->orderBy('nombres')->paginate(15);
        return response()->json([
            'data' => $usuarios->getCollection()->map(fn (Usuario $usuario) => $this->presentar($usuario)),
            'meta' => ['pagina' => $usuarios->currentPage(), 'ultima_pagina' => $usuarios->lastPage(), 'total' => $usuarios->total()],
        ]);
    }
    public function show(Usuario $usuario): JsonResponse
    {
        return response()->json(['data' => $this->presentar($usuario->load('rol:id,nombre'))]);
    }
    private function presentar(Usuario $usuario): array
    {
        return ['id' => $usuario->id, 'nombres' => $usuario->nombres, 'correo' => $usuario->correo,
            'rol' => $usuario->rol->nombre, 'activo' => $usuario->activo];
    }
}
