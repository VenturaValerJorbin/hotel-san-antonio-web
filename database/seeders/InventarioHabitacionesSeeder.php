<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventarioHabitacionesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            if (!DB::table('tipo_habitacion')->where('nombre', 'Suite Junior')->exists()) {
                DB::table('tipo_habitacion')->where('nombre', 'Suite')->update(['nombre' => 'Suite Junior']);
            }

            $this->guardarTipo('Ejecutiva', 'Ejecutiva', 100, 1, 'Con frigobar.', [
                106, 202, 203, 204, 206, 208, 209, 304, 307, 308, 309, 310,
            ], servicios: ['Frigobar']);
            $this->guardarTipo('Ejecutiva estándar', 'Ejecutiva', 100, 1, 'Equipamiento estándar.', [
                302, 303,
            ], galeria: 'Ejecutiva');
            $this->guardarTipo('Ejecutiva especial', 'Ejecutiva', 140, 1, 'Con frigobar y agua caliente.', [
                103, 104,
            ], galeria: 'Ejecutiva', servicios: ['Frigobar', 'Agua caliente']);

            $this->guardarTipo('Matrimonial', 'Matrimonial', 150, 2, 'Con cama matrimonial.', [207, 210]);
            $this->guardarTipo('Matrimonial especial', 'Matrimonial', 160, 2, 'Con tina y agua caliente.', [
                102,
            ], galeria: 'Matrimonial', servicios: ['Tina', 'Agua caliente']);

            $this->guardarTipo('Doble', 'Doble', 170, 2, 'Con dos camas.', [101, 205, 305]);
            $this->guardarTipo('Doble doble', 'Doble doble', 170, 2, 'Habitación con configuración doble doble.', [
                105,
            ], galeria: 'Doble');
            $this->guardarTipo('King', 'King', 180, 2, 'Con cama king.', [201]);
            $this->guardarTipo('Suite Junior', 'Suite Junior', 160, 2, 'Habitación de tipo suite junior.', [301]);

            DB::table('tipo_habitacion')
                ->where('nombre', 'Simple')
                ->whereNotExists(
                    DB::table('habitacion')->whereColumn('tipo_id', 'tipo_habitacion.id')->where('activo', 1)
                )
                ->update(['activo' => 0]);
        });
    }

    private function guardarTipo(
        string $nombre,
        string $nombrePublico,
        int $precio,
        int $capacidad,
        string $descripcion,
        array $numeros,
        ?string $galeria = null,
        array $servicios = [],
    ): void {
        $tipos = DB::table('tipo_habitacion');
        $tipoId = (clone $tipos)->where('nombre', $nombre)->value('id');

        $datos = [
            'nombre_publico' => $nombrePublico === $nombre ? null : $nombrePublico,
            'precio_noche' => $precio,
            'capacidad' => $capacidad,
            'descripcion' => $descripcion,
            'detalle' => 'Habitación '.$nombrePublico.'. '.$descripcion,
            'activo' => 1,
        ];
        if ($tipoId === null) {
            $tipoId = $tipos->insertGetId(['nombre' => $nombre] + $datos);
        } else {
            $tipos->where('id', $tipoId)->update($datos);
        }

        $this->actualizarServicios($tipoId, $galeria, $servicios);

        $habitaciones = array_map(fn (int $numero): array => [
            'numero' => (string) $numero,
            'piso' => intdiv($numero, 100),
            'tipo_id' => $tipoId,
            'descripcion' => $descripcion,
            'activo' => 1,
        ], $numeros);

        // Los números existentes mantienen su ID, su estado y sus referencias en reservas.
        DB::table('habitacion')->upsert($habitaciones, ['numero'], ['piso', 'tipo_id', 'descripcion', 'activo']);
    }

    private function actualizarServicios(int $tipoId, ?string $galeria, array $servicios): void
    {
        $extras = [
            'Frigobar' => 'bi-snow',
            'Agua caliente' => 'bi-thermometer-half',
            'Tina' => 'bi-droplet',
        ];
        $especificos = [...array_keys($extras), 'Aire acondicionado'];
        $vinculos = DB::table('tipo_servicio');

        if ($galeria !== null) {
            $origen = DB::table('tipo_habitacion')->where('nombre', $galeria)->value('id');
            if ($origen !== null) {
                $fotos = DB::table('foto_tipo_habitacion');
                if (!(clone $fotos)->where('tipo_id', $tipoId)->exists()) {
                    $fotos->insertUsing(['tipo_id', 'ruta', 'orden'],
                        (clone $fotos)->selectRaw('? as tipo_id, ruta, orden', [$tipoId])->where('tipo_id', $origen)
                    );
                }
                $vinculos->insertOrIgnoreUsing(['tipo_id', 'servicio_id'],
                    DB::table('tipo_servicio')->selectRaw('? as tipo_id, servicio_id', [$tipoId])->where('tipo_id', $origen)
                );
            }
        }

        DB::table('tipo_servicio')->where('tipo_id', $tipoId)
            ->whereIn('servicio_id', DB::table('servicio')->select('id')->whereIn('nombre', $especificos))
            ->delete();

        foreach ($servicios as $nombre) {
            $tabla = DB::table('servicio');
            $tabla->insertOrIgnore(['nombre' => $nombre, 'icono' => $extras[$nombre]]);
            $vinculos->insert(['tipo_id' => $tipoId, 'servicio_id' => $tabla->where('nombre', $nombre)->value('id')]);
        }
    }
}
