<?php
namespace App\Repositories;
use App\Models\Habitacion as Model;
class Habitacion extends Dao
{
    private function query() { return Model::query()->join('tipo_habitacion as t','t.id','=','habitacion.tipo_id')->select('habitacion.*', 't.precio_noche')->selectRaw('COALESCE(t.nombre_publico, t.nombre) as tipo'); }
    public function listar(): array { return $this->query()->orderBy('numero')->get()->toArray(); }
    public function obtener(int $id): ?array { return $this->query()->where('habitacion.id',$id)->first()?->toArray(); }
    public function insertar(array $d): int { return Model::create($d)->id; }
    public function actualizar(int $id,array $d): bool { Model::findOrFail($id)->update($d); return true; }
    public function eliminar(int $id): bool { return (bool) Model::findOrFail($id)->delete(); }
    public function cambiarEstado(int $id,string $estado): bool { return Model::whereKey($id)->update(['estado'=>$estado]) > 0; }
    public function existeNumero(string $numero,int $exceptoId=0): bool { return Model::where('numero',$numero)->where('id','<>',$exceptoId)->exists(); }
}
