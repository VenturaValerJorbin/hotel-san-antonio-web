<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Rol extends Model
{
    protected $table = 'rol';
    protected $guarded = ['id'];
    public $timestamps = false;
    public function permisos() { return $this->belongsToMany(Permiso::class, 'permiso_rol', 'rol_id', 'permiso_id'); }

    
}
