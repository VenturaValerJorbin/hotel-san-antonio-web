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
            // El mismo bloqueo serializa cambios de roles/estado y evita perder al último administrador.
            $roles = Rol::orderBy('id')->lockForUpdate()->get();
            $adminId = $roles->firstWhere('nombre', 'administrador')?->id;
            $usuario = $usuario ? Usuario::whereKey($usuario->id)->lockForUpdate()->firstOrFail() : new Usuario;
            $activo = (bool) $datos['activo'];
            $rolId = (int) $datos['rol_id'];
            if ($usuario->exists && $usuario->id === $actor->id && (!$activo || $rolId !== (int) $usuario->rol_id)) {
                throw ValidationException::withMessages(['activo'=>'No puedes desactivar tu propia cuenta ni cambiar tu propio rol.']);
            }
            if ($usuario->exists && $usuario->activo && (int) $usuario->rol_id === $adminId
                && (!$activo || $rolId !== $adminId)
                && !Usuario::where('rol_id', $adminId)->where('activo', 1)->where('id', '<>', $usuario->id)->exists()) {
                throw ValidationException::withMessages(['activo'=>'Debe quedar al menos un administrador activo.']);
            }
            $cambiaAcceso = $usuario->exists && ($usuario->activo !== $activo || (int) $usuario->rol_id !== $rolId || !empty($datos['password']));
            $usuario->fill(['nombres'=>$datos['nombres'], 'correo'=>$datos['correo'], 'rol_id'=>$rolId, 'activo'=>$activo]);
            if (!empty($datos['password'])) $usuario->clave = $datos['password']; // Cast hashed de Eloquent.
            if ($cambiaAcceso) $usuario->auth_version++;
            $usuario->save();
            return $usuario;
        });
    }
}
