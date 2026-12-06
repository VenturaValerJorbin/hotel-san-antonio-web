<?php

namespace App\Services;

use App\Models\{Rol, Usuario};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Usuarios
{
    public function guardar(?Usuario $usuario, array $datos, Usuario $actor): Usuario
    {
        return DB::transaction(function () use ($usuario, $datos, $actor) {
            $roles = Rol::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = Usuario::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $usuario = $usuario
                ? Usuario::whereKey($usuario->id)->lockForUpdate()->firstOrFail()
                : new Usuario;

            abort_unless($actor->can('usuarios.gestionar'), 403);

            $rolesPermitidos = $actor->rolesQuePuedeGestionar();
            $rolId = (int) $datos['rol_id'];
            $activo = (bool) $datos['activo'];

            if ($usuario->exists) {
                abort_unless(
                    in_array($roles->get($usuario->rol_id)?->nombre, $rolesPermitidos, true),
                    403
                );
            }

            if (!in_array($roles->get($rolId)?->nombre, $rolesPermitidos, true)) {
                throw ValidationException::withMessages([
                    'rol_id' => 'No puedes asignar ese rol.',
                ]);
            }

            $cambiaAcceso = $usuario->exists && (
                $usuario->activo !== $activo
                || (int) $usuario->rol_id !== $rolId
                || !empty($datos['password'])
            );

            $usuario->fill([
                'nombres' => $datos['nombres'],
                'correo' => $datos['correo'],
                'rol_id' => $rolId,
                'activo' => $activo,
            ]);

            if (!empty($datos['password'])) {
                $usuario->clave = $datos['password'];
            }

            if ($cambiaAcceso) {
                $usuario->auth_version++;
            }

            $usuario->save();

            return $usuario;
        });
    }
}
