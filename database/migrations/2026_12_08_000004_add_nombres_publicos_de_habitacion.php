<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('tipo_habitacion', 'nombre_publico')) {
            Schema::table('tipo_habitacion', function (Blueprint $table): void {
                $table->string('nombre_publico', 40)->nullable();
            });
        }

        if (!Schema::hasColumn('reserva', 'tipo_habitacion_nombre')) {
            Schema::table('reserva', function (Blueprint $table): void {
                $table->string('tipo_habitacion_nombre', 40)->nullable();
            });
        }

        // Conserva el tipo que se mostraba al cliente antes de corregir el inventario.
        DB::table('reserva as r')
            ->join('habitacion as h', 'h.id', '=', 'r.habitacion_id')
            ->join('tipo_habitacion as t', 't.id', '=', 'h.tipo_id')
            ->whereNull('r.tipo_habitacion_nombre')
            ->update([
                'r.tipo_habitacion_nombre' => DB::raw('COALESCE(t.nombre_publico, t.nombre)'),
                'r.updated_at' => DB::raw('r.updated_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('reserva', fn (Blueprint $table) => $table->dropColumn('tipo_habitacion_nombre'));
        Schema::table('tipo_habitacion', fn (Blueprint $table) => $table->dropColumn('nombre_publico'));
    }
};
