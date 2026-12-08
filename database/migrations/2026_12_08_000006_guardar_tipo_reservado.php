<?php

use App\Models\Reserva;
use App\Models\TipoHabitacion;
use App\Repositories\Reserva as Reservas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('reserva', 'tipo_habitacion_id')) {
            Schema::table('reserva', function (Blueprint $table): void {
                $table->unsignedInteger('tipo_habitacion_id')->nullable();
                $table->foreign('tipo_habitacion_id')->references('id')->on('tipo_habitacion');
            });
        }

        DB::transaction(function (): void {
            DB::table('reserva as r')
                ->join('habitacion as h', 'h.id', '=', 'r.habitacion_id')
                ->join('tipo_habitacion as actual', 'actual.id', '=', 'h.tipo_id')
                ->leftJoin('tipo_habitacion as anterior', 'anterior.nombre', '=', 'r.tipo_habitacion_nombre')
                ->whereNull('r.tipo_habitacion_id')
                ->update([
                    'r.tipo_habitacion_id' => DB::raw('CASE
                        WHEN r.tipo_habitacion_nombre IS NULL
                            OR r.tipo_habitacion_nombre = COALESCE(actual.nombre_publico, actual.nombre)
                        THEN h.tipo_id ELSE anterior.id END'),
                    'r.updated_at' => DB::raw('r.updated_at'),
                ]);

            $reservas = app(Reservas::class);
            DB::table('reserva as r')
                ->join('habitacion as h', 'h.id', '=', 'r.habitacion_id')
                ->whereIn('r.estado', ['pendiente', 'confirmada'])
                ->where('r.fecha_ingreso', '>=', today()->toDateString())
                ->whereColumn('r.tipo_habitacion_id', '<>', 'h.tipo_id')
                ->select('r.id', 'r.tipo_habitacion_id', 'r.fecha_ingreso', 'r.fecha_salida', 'h.piso')
                ->eachById(function ($reserva) use ($reservas): void {
                    $tipo = TipoHabitacion::query()->where('activo', 1)
                        ->lockForUpdate()->find($reserva->tipo_habitacion_id);
                    if (!$tipo) {
                        return;
                    }
                    $alternativa = $reservas->habitacionLibre(
                        $tipo->id, $reserva->fecha_ingreso, $reserva->fecha_salida, (int) $reserva->piso,
                    );
                    if ($alternativa) {
                        Reserva::whereKey($reserva->id)->update(['habitacion_id' => $alternativa['id']]);
                    }
                }, 100, 'r.id', 'id');
        }, 3);
    }

    public function down(): void
    {
        throw new RuntimeException('Para revertir las reasignaciones, restaura un respaldo anterior a esta migración.');
    }
};
