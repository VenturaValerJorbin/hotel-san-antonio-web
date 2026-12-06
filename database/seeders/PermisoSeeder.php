<?php
namespace Database\Seeders;
use App\Models\{Permiso, Rol};
use Illuminate\Database\Seeder;
class PermisoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('permisos.catalogo') as $nombre => $descripcion) {
            Permiso::updateOrCreate(compact('nombre'), compact('descripcion'));
        }
        foreach (Rol::whereIn('nombre', ['administrador', 'recepcionista', 'superadministrador'])->get() as $rol) {
            $nombres = $rol->nombre !== 'recepcionista'
                ? array_keys(config('permisos.catalogo')) : config('permisos.recepcionista');
            $rol->permisos()->syncWithoutDetaching(Permiso::whereIn('nombre', $nombres)->pluck('id'));
        }
    }
}
