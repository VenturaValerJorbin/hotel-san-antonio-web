<?php

use Database\Seeders\InventarioHabitacionesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // En una instalación nueva, HotelDemoSeeder carga las fotos y el inventario juntos.
        if (DB::table('tipo_habitacion')->exists()) {
            (new InventarioHabitacionesSeeder())->run();
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Para revertir el cambio de inventario, restaura un respaldo anterior a esta migración.');
    }
};
