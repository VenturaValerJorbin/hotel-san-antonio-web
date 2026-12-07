<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\{Rol, Usuario};
use App\Services\Usuarios;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate(['buscar' => 'nullable|string|max:100']);
        $buscar = trim($filtros['buscar'] ?? '');

        $usuarios = Usuario::with('rol')
            ->gestionablesPor($request->user())
            ->when($buscar !== '', fn ($consulta) => $consulta->where(fn ($consulta) =>
                $consulta->where('nombres', 'like', "%$buscar%")
                    ->orWhere('correo', 'like', "%$buscar%")
            ))
            ->orderBy('nombres')->paginate(15)->withQueryString();

        return view('admin.usuarios.index', compact('usuarios', 'buscar') + [
            'titulo' => 'Usuarios', 'activo' => 'usuarios',
        ]);
    }

    public function create()
    {
        return $this->formulario(new Usuario([
            'activo' => true,
            'rol_id' => Rol::where('nombre', 'recepcionista')->value('id'),
        ]));
    }

    public function edit(Request $request, Usuario $usuario)
    {
        abort_unless(
            Usuario::gestionablesPor($request->user())->whereKey($usuario->id)->exists(),
            403
        );

        return $this->formulario($usuario);
    }

    private function formulario(Usuario $usuario)
    {
        return view('admin.usuarios.formulario', [
            'usuario' => $usuario,
            'roles' => Rol::whereIn('nombre', auth()->user()->rolesQuePuedeGestionar())
                ->orderBy('nombre')->get(),
            'titulo' => $usuario->exists ? 'Editar usuario' : 'Nuevo usuario',
            'activo' => 'usuarios',
        ]);
    }

    public function store(UsuarioRequest $request, Usuarios $service)
    {
        $service->guardar(null, $request->validated(), $request->user());

        return redirect()->route('admin.usuarios.index')
            ->with('flash', ['ok' => true, 'mensaje' => 'Usuario registrado.']);
    }

    public function update(UsuarioRequest $request, Usuario $usuario, Usuarios $service)
    {
        $service->guardar($usuario, $request->validated(), $request->user());

        return redirect()->route('admin.usuarios.index')->with('flash', [
            'ok' => true,
            'mensaje' => 'Usuario actualizado. Los cambios de acceso se aplican desde su siguiente petición.',
        ]);
    }
}
