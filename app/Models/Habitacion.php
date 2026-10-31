<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Habitacion extends Model
{
    protected $table = 'habitacion';
    protected $guarded = ['id'];
    
    public function tipo() { return $this->belongsTo(TipoHabitacion::class, 'tipo_id'); }
    public function reservas() { return $this->hasMany(Reserva::class, 'habitacion_id'); }
}
