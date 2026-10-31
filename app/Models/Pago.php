<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pago extends Model
{
    protected $table = 'pago';
    protected $guarded = ['id'];
    
    public function reserva() { return $this->belongsTo(Reserva::class, 'reserva_id'); }
}
