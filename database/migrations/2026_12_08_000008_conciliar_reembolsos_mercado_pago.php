<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('pago', 'monto_reembolsado')) {
            Schema::table('pago', function (Blueprint $table): void {
                $table->decimal('monto_reembolsado', 9, 2)->default(0);
                $table->dateTime('mp_verificado_at')->nullable();
            });
        }

        DB::table('pago')->where('estado', 'reembolsado')->where('monto_reembolsado', 0)->update([
            'monto_reembolsado' => DB::raw('monto'),
            'updated_at' => DB::raw('updated_at'),
        ]);
        $this->actualizarVista('monto - monto_reembolsado', saldoCancelado: true);
    }

    public function down(): void
    {
        $this->actualizarVista('monto', saldoCancelado: false);
        Schema::table('pago', function (Blueprint $table): void {
            $table->dropColumn(['monto_reembolsado', 'mp_verificado_at']);
        });
    }

    private function actualizarVista(string $importePagado, bool $saldoCancelado): void
    {
        $total = 'DATEDIFF(r.fecha_salida, r.fecha_ingreso) * (r.precio_noche + r.precio_plan_pension) - r.monto_descuento';
        $saldo = $total.' - COALESCE(p.pagado, 0)';
        if ($saldoCancelado) {
            $saldo = "CASE WHEN r.estado = 'cancelada' THEN 0 ELSE $saldo END";
        }

        DB::statement("CREATE OR REPLACE VIEW vista_reserva AS
            SELECT r.*, DATEDIFF(r.fecha_salida, r.fecha_ingreso) AS noches, $total AS monto_total,
                COALESCE(p.pagado, 0) AS monto_pagado, $saldo AS saldo_pendiente
            FROM reserva r
            LEFT JOIN (
                SELECT reserva_id, SUM($importePagado) AS pagado
                FROM pago WHERE estado = 'aprobado' GROUP BY reserva_id
            ) p ON p.reserva_id = r.id");
    }
};
