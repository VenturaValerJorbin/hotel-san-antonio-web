<?php

namespace App\Repositories;

class Pago extends Dao
{
    public function insertar(array $d): int { return \App\Models\Pago::create($d)->id; }

    // Pagos de una reserva, para mostrarlos en el comprobante
    public function listarPorReserva(int $reservaId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT tipo, monto, monto_reembolsado, metodo, estado, pasarela, fecha_pago FROM pago WHERE reserva_id = :id ORDER BY id"
        );
        $this->enlazar($stmt, [":id" => $reservaId]);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
