<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class Usuario extends Authenticatable
{
    protected $table = 'usuario';
    protected $fillable = ['rol_id','nombres','correo','clave','activo'];
    protected $hidden = ['clave'];
    protected $attributes = ['auth_version' => 1];
    protected $casts = ['activo'=>'boolean', 'clave'=>'hashed', 'auth_version'=>'integer'];
    public function getAuthPasswordName() { return 'clave'; }
    public function getRememberTokenName() { return ''; }
    public function tienePermiso(string $permiso): bool
    {
        return $this->activo && $this->rol()->whereHas('permisos', fn ($q) => $q->where('nombre', $permiso))->exists();
    }
    public function rol() { return $this->belongsTo(Rol::class, 'rol_id'); }
}
