<?php
namespace App\Repositories;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
class Conexion
{
    public function conectar(): Connection { return DB::connection(); }
}
