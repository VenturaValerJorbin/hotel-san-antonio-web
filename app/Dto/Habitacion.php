<?php

namespace App\Dto;

class Habitacion
{
    public function __construct(
        public int $id = 0,
        public string $numero = "",
        public int $piso = 1,
        public int $tipoId = 0,
        public string $tipo = "",
        public float $precioNoche = 0,
        public string $estado = "disponible",
        public string $descripcion = ""
    ) {
    }
}

// ah ya, es un poco complicado di, estudiar nomás. gracias a esto de Eloquent ahora se puede dejas las vistas más limpias verdad, sin php al incio de los html???