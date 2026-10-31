<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Reserva extends Model
{
    protected $table = 'reserva';
    protected $guarded = ['id'];
    
    public function huesped() { return $this->belongsTo(Huesped::class, 'huesped_id'); }
    public function habitacion() { return $this->belongsTo(Habitacion::class, 'habitacion_id'); }
    public function plan() { return $this->belongsTo(PlanPension::class, 'plan_pension_id'); }
    public function pagos() { return $this->hasMany(Pago::class, 'reserva_id'); }
}
