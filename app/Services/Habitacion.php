<?php

namespace App\Services;

use App\Repositories\Habitacion as HabitacionDAO;
use App\Repositories\Reserva as ReservaDAO;
use App\Repositories\TipoHabitacion as TipoHabitacionDAO;
use App\Dto\Habitacion as HabitacionDTO;
use App\Dto\TipoHabitacion as TipoHabitacionDTO;

// BO: reglas de negocio y conversion de los arreglos del DAO a objetos DTO.
class Habitacion
{
    public function __construct(
        private HabitacionDAO $habitacionRepo,
        private ReservaDAO $reservaRepo,
        private TipoHabitacionDAO $tipoHabitacionRepo
    ) {}


    public function listar(): array
    {
        return array_map(fn($f) => $this->aDto($f), $this->habitacionRepo->listar());
    }

    public function obtener(int $id): ?HabitacionDTO
    {
        $fila = $this->habitacionRepo->obtener($id);
        return $fila ? $this->aDto($fila) : null;
    }

    // Tipos de habitacion con sus servicios. Si se dan fechas, indica cuantas habitaciones hay libres.
    public function tipos(?string $ingreso = null, ?string $salida = null): array
    {
        $tipoDao = $this->tipoHabitacionRepo;
        // Si alguien nunca hizo check-in y ya paso su fecha de salida, se libera antes de contar
        // (ver Bo\Reserva::liberarNoShow); solo hace falta cuando de verdad se pide disponibilidad.
        if ($ingreso && $salida) {
            $this->reservaRepo->liberarNoShowVencidos();
        }
        $libres = ($ingreso && $salida) ? $tipoDao->disponibles($ingreso, $salida) : null;

        return array_map(
            fn($t) => $this->aTipoDto($tipoDao, $t, $libres === null ? null : (int) ($libres[$t["id"]] ?? 0)),
            $tipoDao->listar()
        );
    }

    public function tipo(int $id): ?TipoHabitacionDTO
    {
        $tipoDao = $this->tipoHabitacionRepo;
        $fila = $tipoDao->obtener($id);
        return $fila ? $this->aTipoDto($tipoDao, $fila) : null;
    }

    // Crea (id = 0) o actualiza (id > 0). Regla de negocio: el numero de habitacion es unico.
    public function guardar(int $id, array $datos): void
    {
        if ($this->habitacionRepo->existeNumero($datos["numero"], $id)) {
            throw new \DomainException("Ya existe una habitacion con el numero {$datos['numero']}.");
        }
        $id > 0 ? $this->habitacionRepo->actualizar($id, $datos) : $this->habitacionRepo->insertar($datos);
    }

    public function eliminar(int $id): void
    {
        try {
            $this->habitacionRepo->eliminar($id);
        } catch (\PDOException $e) {
            // 23000 = violacion de llave foranea: la habitacion ya tiene reservas
            if ($e->getCode() === "23000") {
                throw new \DomainException("No se puede eliminar: la habitacion tiene reservas registradas.");
            }
            throw $e;
        }
    }

    private function aDto(array $f): HabitacionDTO
    {
        return new HabitacionDTO(
            $f["id"], $f["numero"], $f["piso"], $f["tipo_id"],
            $f["tipo"], $f["precio_noche"], $f["estado"], $f["descripcion"] ?? ""
        );
    }

    private function aTipoDto(TipoHabitacionDAO $dao, array $t, ?int $libres = null): TipoHabitacionDTO
    {
        return new TipoHabitacionDTO(
            $t["id"], $t["nombre_publico"] ?? $t["nombre"], $t["descripcion"], $t["detalle"] ?? "", $t["capacidad"], $t["precio_noche"],
            $dao->servicios($t["id"]), $dao->fotos($t["id"]), $libres, $dao->pisos($t["id"])
        );
    }
}
