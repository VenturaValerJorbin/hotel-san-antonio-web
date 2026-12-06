<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuario';
    protected $fillable = ['rol_id', 'nombres', 'correo', 'clave', 'activo'];
    protected $hidden = ['clave'];
    protected $attributes = ['auth_version' => 1];
    protected $casts = ['activo' => 'boolean', 'clave' => 'hashed', 'auth_version' => 'integer'];

    public function getAuthPasswordName() { return 'clave'; }
    public function getRememberTokenName() { return ''; }

    public function tienePermiso(string $permiso): bool
    {
        if (!$this->activo) {
            return false;
        }

        if ($this->rol?->nombre === 'superadministrador') {
            return array_key_exists($permiso, config('permisos.catalogo'));
        }

        return $this->rol()->whereHas('permisos', fn ($consulta) =>
            $consulta->where('nombre', $permiso)
        )->exists();
    }

    public function rolesQuePuedeGestionar(): array
    {
        return match ($this->rol?->nombre) {
            'superadministrador' => ['administrador', 'recepcionista'],
            'administrador' => ['recepcionista'],
            default => [],
        };
    }

    public function scopeGestionablesPor(Builder $consulta, Usuario $actor): Builder
    {
        return $consulta->whereHas('rol', fn (Builder $roles) =>
            $roles->whereIn('nombre', $actor->rolesQuePuedeGestionar())
        );
    }

    public function rol() { return $this->belongsTo(Rol::class, 'rol_id'); }
}
