<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
class Habitacion extends Model
{
    protected $table = 'habitacion';
    protected $guarded = ['id'];
    
    public function scopeLibresEntre(
        Builder $query,
        string $ingreso,
        string $salida,
        ?int $reservaExcluida = null,
        bool $paraCheckin = false,
    ): Builder {
        // Una llegada futura se evalúa por su calendario. Para ingresar hoy también
        // cuentan la limpieza y las estadías que siguen abiertas pasada su salida.
        $usarEstadoActual = $paraCheckin || $ingreso <= today()->toDateString();

        return $query->where('habitacion.activo', 1)
            ->when(
                $usarEstadoActual,
                fn ($habitaciones) => $habitaciones->where('habitacion.estado', 'disponible'),
                fn ($habitaciones) => $habitaciones->where('habitacion.estado', '<>', 'mantenimiento'),
            )
            ->whereNotExists(function ($reservas) use ($ingreso, $salida, $reservaExcluida, $usarEstadoActual): void {
                $reservas->selectRaw('1')->from('reserva as r')
                    ->whereColumn('r.habitacion_id', 'habitacion.id')
                    ->when($reservaExcluida !== null, fn ($r) => $r->where('r.id', '<>', $reservaExcluida))
                    ->whereIn('r.estado', ['pendiente', 'confirmada', 'checkin'])
                    ->where(function ($activas) use ($ingreso, $salida, $usarEstadoActual): void {
                        $activas->where(fn ($cruce) => $cruce
                            ->where('r.fecha_ingreso', '<', $salida)
                            ->where('r.fecha_salida', '>', $ingreso));
                        if ($usarEstadoActual) {
                            $activas->orWhere('r.estado', 'checkin');
                        }
                    });
            });
    }

    public function tipo() { return $this->belongsTo(TipoHabitacion::class, 'tipo_id'); }
    public function reservas() { return $this->hasMany(Reserva::class, 'habitacion_id'); }
}
