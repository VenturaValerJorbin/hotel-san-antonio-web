<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Huesped extends Model
{
    protected $table = 'huesped';
    protected $guarded = ['id'];
    
    public function reservas() { return $this->hasMany(Reserva::class, 'huesped_id'); }
    public function movimientos() { return $this->hasMany(MovimientoPuntos::class, 'huesped_id'); }
}
