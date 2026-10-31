<?php

namespace App\Repositories;

class Huesped extends Dao
{
    public function buscarPorDocumento(string $tipo,string $numero): ?array { return \App\Models\Huesped::where('tipo_documento',$tipo)->where('numero_documento',$numero)->first()?->toArray(); }

    public function insertar(array $d): int { return \App\Models\Huesped::create(array_intersect_key($d,array_flip(['tipo_documento','numero_documento','nombre_completo','telefono','correo'])))->id; }

    // Un huesped que vuelve puede haber cambiado su telefono o su correo. El correo es opcional:
    // si esta vez no lo escribe, se conserva el que ya tenia guardado (COALESCE no lo borra).
    public function actualizarContacto(int $id,string $telefono,?string $correo): bool { return \App\Models\Huesped::whereKey($id)->update(compact('telefono','correo')) > 0; }
}
