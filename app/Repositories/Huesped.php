<?php

namespace App\Repositories;

class Huesped extends Dao
{
    public function buscarPorDocumento(string $tipo,string $numero): ?array { return \App\Models\Huesped::where('tipo_documento',$tipo)->where('numero_documento',$numero)->first()?->toArray(); }

    public function insertar(array $d): int { return \App\Models\Huesped::create(array_intersect_key($d,array_flip(['tipo_documento','numero_documento','nombre_completo','telefono','correo'])))->id; }

    public function actualizarContacto(int $id, string $telefono, ?string $correo): bool
    {
        $contacto = ['telefono' => $telefono];
        if ($correo !== null && trim($correo) !== '') {
            $contacto['correo'] = $correo;
        }

        return \App\Models\Huesped::whereKey($id)->update($contacto) > 0;
    }
}
