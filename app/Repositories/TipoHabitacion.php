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
        return \App\Models\Habitacion::query()->libresEntre($ingreso, $salida)
            ->selectRaw('tipo_id, COUNT(*) AS libres')
            ->groupBy('tipo_id')
            ->pluck('libres', 'tipo_id')
            ->all();
    }
}
