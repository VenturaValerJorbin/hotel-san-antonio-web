<?php

namespace App\Services;

use App\Repositories\MensajeContacto as MensajeContactoDAO;
use App\Dto\MensajeContacto as MensajeContactoDTO;

class Contacto
{
    public function __construct(
        private MensajeContactoDAO $mensajeContactoRepo
    ) {}

    public function enviar(array $datos): void
    {
        $this->mensajeContactoRepo->insertar($datos);
    }

    public function listar(array $filtros = []): array
    {
        return array_map(
            fn($m) => new MensajeContactoDTO(
                (int) $m["id"], $m["nombre"], $m["correo"], $m["telefono"],
                $m["asunto"], $m["mensaje"], (bool) $m["leido"], $m["created_at"]
            ),
            $this->mensajeContactoRepo->listar($filtros)
        );
    }

    public function noLeidos(): int
    {
        return $this->mensajeContactoRepo->contarNoLeidos();
    }

    public function marcarLeido(int $id): void
    {
        $this->mensajeContactoRepo->marcarLeido($id);
    }
}
