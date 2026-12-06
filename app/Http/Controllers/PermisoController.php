<?php

namespace App\Http\Controllers;

use App\Models\{Permiso, Rol};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermisoController extends Controller
{
    public function index()
    {
        return view('admin.permisos', [
            'roles' => Rol::with('permisos')->orderBy('id')->get(),
            'permisos' => Permiso::orderBy('id')->get(),
            'titulo' => 'Permisos por rol',
            'activo' => 'permisos',
        ]);
    }

    public function update(Request $request, Rol $rol)
    {
        $esSuperadministrador = $request->user()->rol?->nombre === 'superadministrador';

        abort_unless(
            $rol->nombre === 'recepcionista'
                || ($esSuperadministrador && $rol->nombre === 'administrador'),
            403
        );

        $permitidos = array_keys(config('permisos.catalogo'));

        if ($rol->nombre === 'recepcionista') {
            $permitidos = array_diff($permitidos, config('permisos.solo_administrador'));
        }

        $datos = $request->validate([
            'permisos' => ['sometimes', 'array'],
            'permisos.*' => ['string', 'distinct', Rule::in($permitidos)],
        ]);

        $seleccion = $datos['permisos'] ?? [];

        if (array_intersect($seleccion, ['reservas.checkin', 'reservas.checkout'])
            && !in_array('reservas.ver', $seleccion, true)) {
            throw ValidationException::withMessages([
                'permisos' => 'Para registrar entradas o salidas también debes habilitar Consultar reservas.',
            ]);
        }

        DB::transaction(function () use ($rol, $seleccion) {
            $rol = Rol::whereKey($rol->id)->lockForUpdate()->firstOrFail();
            $rol->permisos()->sync(Permiso::whereIn('nombre', $seleccion)->pluck('id'));
        });

        return redirect()->route('admin.permisos.index')->with('flash', [
            'ok' => true,
            'mensaje' => 'Permisos del rol actualizados.',
        ]);
    }
}
