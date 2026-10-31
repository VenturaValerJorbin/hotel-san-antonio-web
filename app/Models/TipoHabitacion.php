<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TipoHabitacion extends Model
{
    protected $table = 'tipo_habitacion';
    protected $guarded = ['id'];
    
    public function habitaciones() { return $this->hasMany(Habitacion::class, 'tipo_id'); }
    public function fotos() { return $this->hasMany(FotoTipoHabitacion::class, 'tipo_id')->orderBy('orden'); }
    public function servicios() { return $this->belongsToMany(Servicio::class, 'tipo_servicio', 'tipo_id', 'servicio_id')->orderBy('servicio.id'); }
}
