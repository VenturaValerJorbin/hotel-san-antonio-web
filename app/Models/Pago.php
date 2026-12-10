<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pago extends Model
{
    protected $table = 'pago';
    protected $guarded = ['id'];
    protected $casts = [
        'monto' => 'decimal:2',
        'monto_reembolsado' => 'decimal:2',
        'mp_verificado_at' => 'datetime',
    ];
    
    public function reserva() { return $this->belongsTo(Reserva::class, 'reserva_id'); }
}
