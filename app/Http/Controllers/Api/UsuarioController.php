<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Http\Requests\UsuarioRequest;
use App\Services\Usuarios;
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
    public function store(UsuarioRequest $request, Usuarios $service): JsonResponse
    {
        $usuario = $service->guardar(null, $request->validated(), $request->user());
        return response()->json(['data' => $this->presentar($usuario->load('rol:id,nombre'))], 201)
            ->header('Location', route('admin.api.usuarios.show', $usuario));
    }
    public function update(UsuarioRequest $request, Usuario $usuario, Usuarios $service): JsonResponse
    {
        $guardado = $service->guardar($usuario, $request->validated(), $request->user());
        if ($guardado->id === $request->user()->id) {
            $request->session()->regenerate();
            $request->session()->put('auth_version', $guardado->auth_version);
        }
        return response()->json(['data' => $this->presentar($guardado->load('rol:id,nombre'))]);
    }
    private function presentar(Usuario $usuario): array
    {
        return ['id' => $usuario->id, 'nombres' => $usuario->nombres, 'correo' => $usuario->correo,
            'rol' => $usuario->rol->nombre, 'activo' => $usuario->activo];
    }
}
