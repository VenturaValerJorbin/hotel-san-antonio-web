<?php
namespace App\Http\Controllers;
use App\Http\Requests\UsuarioRequest;
use App\Models\{Usuario, Rol};
use App\Services\Usuarios;
use Illuminate\Http\Request;
class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate(['buscar'=>'nullable|string|max:100']);
        $buscar = trim($filtros['buscar'] ?? '');
        $usuarios = Usuario::with('rol')->when($buscar !== '', fn ($q) => $q->where(fn ($q) =>
            $q->where('nombres', 'like', "%$buscar%")->orWhere('correo', 'like', "%$buscar%")))
            ->orderBy('nombres')->paginate(15)->withQueryString();
        return view('admin.usuarios.index', compact('usuarios', 'buscar') + ['titulo'=>'Usuarios', 'activo'=>'usuarios']);
    }
    public function create() { return $this->formulario(new Usuario(['activo'=>true, 'rol_id'=>Rol::where('nombre', 'recepcionista')->value('id')])); }
    public function edit(Usuario $usuario) { return $this->formulario($usuario); }
    private function formulario(Usuario $usuario)
    {
        return view('admin.usuarios.formulario', ['usuario'=>$usuario,
            'roles'=>Rol::whereIn('nombre', ['administrador', 'recepcionista'])->orderBy('nombre')->get(),
            'titulo'=>$usuario->exists ? 'Editar usuario' : 'Nuevo usuario', 'activo'=>'usuarios']);
    }
    public function store(UsuarioRequest $request, Usuarios $service)
    {
        $service->guardar(null, $request->validated(), $request->user());
        return redirect()->route('admin.usuarios.index')->with('flash', ['ok'=>true, 'mensaje'=>'Usuario registrado.']);
    }
    public function update(UsuarioRequest $request, Usuario $usuario, Usuarios $service)
    {
        $guardado = $service->guardar($usuario, $request->validated(), $request->user());
        if ($guardado->id === $request->user()->id) {
            $request->session()->regenerate();
            $request->session()->put('auth_version', $guardado->auth_version);
        }
        return redirect()->route('admin.usuarios.index')->with('flash', ['ok'=>true, 'mensaje'=>'Usuario actualizado. Los cambios de acceso se aplican desde su siguiente petición.']);
    }
}
