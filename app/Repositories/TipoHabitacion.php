<?php

namespace App\Repositories;

class TipoHabitacion extends Dao
{
    public function listar(): array { return \App\Models\TipoHabitacion::where('activo',1)->orderBy('precio_noche')->orderBy('id')->get()->toArray(); }

    public function obtener(int $id): ?array { return \App\Models\TipoHabitacion::where('activo',1)->find($id)?->toArray(); }

    // Servicios que incluye el tipo de habitacion (bano privado, TV, Wi-Fi...)
    public function servicios(int $tipoId): array { return \App\Models\TipoHabitacion::findOrFail($tipoId)->servicios->toArray(); }

    // Pisos donde hay habitaciones activas de este tipo (para que el cliente elija en cual hospedarse)
    public function pisos(int $tipoId): array { return \App\Models\Habitacion::where('tipo_id',$tipoId)->where('activo',1)->distinct()->orderBy('piso')->pluck('piso')->map(fn($p)=>(int)$p)->all(); }

    public function fotos(int $tipoId): array { return \App\Models\FotoTipoHabitacion::where('tipo_id',$tipoId)->orderBy('orden')->pluck('ruta')->all(); }

    // Habitaciones libres por tipo en un rango de fechas: [tipo_id => cantidad]
    public function disponibles(string $ingreso, string $salida): array
    {
        $stmt = $this->conn->prepare(
            "SELECT h.tipo_id, COUNT(*) AS libres FROM habitacion h
             WHERE h.activo = 1 AND h.estado <> 'mantenimiento'
               AND NOT EXISTS (
                   SELECT 1 FROM reserva r
                   WHERE r.habitacion_id = h.id
                     AND r.estado IN ('pendiente','confirmada','checkin')
                     AND r.fecha_ingreso < :salida AND r.fecha_salida > :ingreso)
             GROUP BY h.tipo_id"
        );
        $this->enlazar($stmt, [":ingreso" => $ingreso, ":salida" => $salida]);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
