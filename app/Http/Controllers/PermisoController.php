<?php
namespace App\Http\Controllers;
use App\Models\{Rol, Permiso};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class PermisoController extends Controller
{
    public function index()
    {
        return view('admin.permisos', ['roles'=>Rol::with('permisos')->orderBy('id')->get(),
            'permisos'=>Permiso::orderBy('id')->get(), 'titulo'=>'Permisos por rol', 'activo'=>'permisos']);
    }
    public function update(Request $request, Rol $rol)
    {
        abort_unless($rol->nombre === 'recepcionista', 403);
        $permitidos = array_diff(array_keys(config('permisos.catalogo')), config('permisos.solo_administrador'));
        $datos = $request->validate(['permisos'=>'sometimes|array', 'permisos.*'=>['string', 'distinct', Rule::in($permitidos)]]);
        $seleccion = $datos['permisos'] ?? [];
        if (array_intersect($seleccion, ['reservas.checkin', 'reservas.checkout']) && !in_array('reservas.ver', $seleccion, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['permisos'=>'Para registrar entradas o salidas también debes habilitar Consultar reservas.']);
        }
        DB::transaction(function () use ($rol, $datos) {
            $rol = Rol::whereKey($rol->id)->lockForUpdate()->firstOrFail();
            $rol->permisos()->sync(Permiso::whereIn('nombre', $datos['permisos'] ?? [])->pluck('id'));
        });
        return redirect()->route('admin.permisos.index')->with('flash', ['ok'=>true, 'mensaje'=>'Permisos de recepción actualizados.']);
    }
}
