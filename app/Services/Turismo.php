<?php

namespace App\Services;

use App\Repositories\LugarTuristico as LugarTuristicoDAO;

class Turismo
{
    public function __construct(
        private LugarTuristicoDAO $lugarTuristicoRepo
    ) {}

    public function lugares(): array
    {
        return $this->lugarTuristicoRepo->listar();
    }
}
