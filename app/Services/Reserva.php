<?php

namespace App\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use App\Repositories\Habitacion as HabitacionDAO;
use App\Repositories\Huesped as HuespedDAO;
use App\Repositories\MovimientoPuntos as MovimientoPuntosDAO;
use App\Repositories\Pago as PagoDAO;
use App\Repositories\Parametro as ParametroDAO;
use App\Repositories\PlanPension as PlanPensionDAO;
use App\Repositories\Recompensa as RecompensaDAO;
use App\Repositories\Reserva as ReservaDAO;
use App\Repositories\TipoHabitacion as TipoHabitacionDAO;
use App\Dto\PlanPension as PlanPensionDTO;
use App\Dto\Reserva as ReservaDTO;

// BO de reservas: reglas del hotel (disponibilidad, puntos, pago 100 % o 50 %)
// y transacciones. Todos los DAO comparten UNA conexion para que el commit/rollBack sea conjunto.
class Reserva
{
    public function __construct(
        private HabitacionDAO $habitacionRepo,
        private HuespedDAO $huespedRepo,
        private MovimientoPuntosDAO $movimientoPuntosRepo,
        private PagoDAO $pagoRepo,
        private ParametroDAO $parametroRepo,
        private PlanPensionDAO $planPensionRepo,
        private RecompensaDAO $recompensaRepo,
        private ReservaDAO $reservaRepo,
        private TipoHabitacionDAO $tipoHabitacionRepo,
        private ConnectionInterface $connection,
        private DescuentoReserva $descuentos
    ) {}

    // Cierra sola las reservas "confirmada" cuya fecha de salida ya paso sin que el huesped
    // llegara, y libera esa habitacion. No hay tarea programada en el proyecto: se llama antes
    // de mostrar el panel o de buscar disponibilidad, para que el estado este siempre al dia.
    public function liberarNoShow(): int
    {
        return $this->reservaRepo->liberarNoShowVencidos();
    }

    // Comprobante publico de una reserva: el huesped la recupera con su codigo y su documento,
    // sin necesidad de haber guardado nada mas (ni de crear una cuenta).
    public function buscarComprobante(string $codigo, string $numeroDocumento): ?array
    {
        return $this->conPagos($this->reservaRepo->porCodigoYDocumento($codigo, $numeroDocumento));
    }

    public function comprobantePorId(int $id): ?array
    {
        return $this->conPagos($this->reservaRepo->comprobantePorId($id));
    }

    private function conPagos(?array $reserva): ?array
    {
        if ($reserva !== null) {
            $reserva["pagos"] = $this->pagoRepo->listarPorReserva((int) $reserva["id"]);
        }
        return $reserva;
    }

    public function listar(array $filtros = []): array
    {
        return array_map(
            fn($f) => new ReservaDTO(
                $f["id"], $f["codigo"], $f["huesped"], $f["numero_documento"], $f["habitacion"], $f["tipo"],
                $f["fecha_ingreso"], $f["fecha_salida"], $f["noches"], $f["monto_total"], $f["monto_pagado"],
                $f["saldo_pendiente"], $f["modalidad_pago"], $f["estado"], $f["plan_pension"],
                $f["usuario_checkin"], $f["usuario_checkout"],
                $f["checkin_at"] ? date('d/m/Y H:i', strtotime($f["checkin_at"])) : null,
                $f["checkout_at"] ? date('d/m/Y H:i', strtotime($f["checkout_at"])) : null,
            ),
            $this->reservaRepo->listar($filtros)
        );
    }

    public function resumen(): array
    {
        return $this->reservaRepo->resumen();
    }

    // Condiciones del pago fraccionado (puntos necesarios y porcentaje), para mostrarlas en el formulario
    public function beneficioFraccionado(): ?array
    {
        return $this->recompensaRepo->obtenerPorTipo("pago_fraccionado");
    }

    // Planes de pension (solo alojamiento, desayuno, media pension, pension completa), para el formulario
    public function planesPension(): array
    {
        return array_map(
            fn($p) => new PlanPensionDTO((int) $p["id"], $p["nombre"], $p["descripcion"] ?? "", (float) $p["precio_por_noche"]),
            $this->planPensionRepo->listar()
        );
    }

    // Datos de una reserva y habitaciones que se le pueden asignar (pantalla de check-in)
    public function detalleCheckin(int $id): ?array
    {
        $dao = $this->reservaRepo;
        $reserva = $dao->detalle($id);
        if (!$reserva) {
            return null;
        }
        $reserva["libres"] = $reserva["tipo_id"] === null ? [] : $dao->habitacionesLibres(
            (int) $reserva["tipo_id"], $reserva["fecha_ingreso"], $reserva["fecha_salida"], $id
        );
        return $reserva;
    }

    // Tablero de disponibilidad: para cada habitacion y dia, disponible / reservada / ocupada / limpieza / mantenimiento
    public function tablero(string $desde, int $dias): array
    {
        $this->liberarNoShow();
        $fechas = array_map(fn($i) => date("Y-m-d", strtotime("$desde +$i day")), range(0, $dias - 1));
        $reservas = $this->reservaRepo->enRango($fechas[0], end($fechas));

        $hoy = today()->toDateString();
        $reservasPorHabitacion = collect($reservas)->groupBy('habitacion_id');
        $filas = [];
        foreach ($this->habitacionRepo->listar() as $hab) {
            if (!$hab["activo"]) {
                continue;
            }
            $reservasHabitacion = $reservasPorHabitacion->get($hab["id"], collect());
            $ocupadaHoy = $hab["estado"] === "ocupada" || $reservasHabitacion->contains('estado', 'checkin');
            $celdas = array_map(function ($dia) use ($hab, $reservasHabitacion, $ocupadaHoy, $hoy) {
                if ($hab["estado"] === "mantenimiento") {
                    return "mantenimiento";
                }
                if ($dia === $hoy && $ocupadaHoy) {
                    return "ocupada";
                }
                if ($dia === $hoy && $hab["estado"] === "limpieza") {
                    return "limpieza";
                }
                foreach ($reservasHabitacion as $r) {
                    if ($r["fecha_ingreso"] <= $dia && $dia < $r["fecha_salida"]) {
                        return $r["estado"] === "checkin" ? "ocupada" : "reservada";
                    }
                }
                return "disponible";
            }, $fechas);
            $filas[] = ["numero" => $hab["numero"], "tipo" => $hab["tipo"], "celdas" => $celdas];
        }

        // Totales del primer dia del rango: cuantas habitaciones hay en cada estado
        $primerDia = array_count_values(array_map(fn($f) => $f["celdas"][0], $filas));
        return ["fechas" => $fechas, "filas" => $filas, "totales" => $primerDia];
    }

    // Reserva completa: huesped + reserva + pago. Si algo falla, no se guarda nada (ACID).
    public function reservar(array $d): array
    {
        $mercadoPago = MercadoPago::habilitado();
        if ($mercadoPago && !app(MercadoPago::class)->disponible()) {
            throw new \DomainException('El pago de prueba no está disponible en este momento.');
        }

        $this->liberarNoShow();
        $conn = $this->connection;
        try {
            $conn->beginTransaction();

            // Serializa la asignación del mismo tipo para evitar reservas simultáneas dobles.
            \App\Models\TipoHabitacion::whereKey($d['tipo_id'])->lockForUpdate()->first();
            $tipo = $this->tipoHabitacionRepo->obtener($d["tipo_id"])
                ?? throw new \DomainException("El tipo de habitacion no existe.");
            $nombreTipo = $tipo["nombre_publico"] ?? $tipo["nombre"];
            if ($d["num_huespedes"] > $tipo["capacidad"]) {
                throw new \DomainException("La habitacion {$nombreTipo} admite hasta {$tipo['capacidad']} persona(s).");
            }

            // Piso de preferencia (0 = sin preferencia). Si se pide un piso y no hay libre, se avisa en vez de asignar otro.
            $piso = (int) ($d["piso"] ?? 0);
            $habitacion = $this->reservaRepo->habitacionLibre($tipo["id"], $d["fecha_ingreso"], $d["fecha_salida"], $piso)
                ?? throw new \DomainException(
                    $piso > 0
                        ? "No hay habitaciones {$nombreTipo} libres en el piso $piso en esas fechas. Elige otro piso o \"Sin preferencia\"."
                        : "No hay habitaciones {$nombreTipo} disponibles en esas fechas."
                );

            $plan = $this->planPensionRepo->obtener((int) $d["plan_pension_id"])
                ?? throw new \DomainException("El plan de alimentacion elegido no existe.");

            $huespedDao = $this->huespedRepo;
            $huesped = $huespedDao->buscarPorDocumento($d["tipo_documento"], $d["numero_documento"]);
            if ($huesped) {
                $huespedId = (int) $huesped["id"];
                $huespedDao->actualizarContacto($huespedId, $d["telefono"], $d["correo"] ?? null);
            } else {
                $huespedId = $huespedDao->insertar($d);
            }

            // Montos: el total se calcula, el adelanto depende de la modalidad elegida.
            // El plan de pension se suma por noche (no por huesped: la reserva hoy no pide cuantos son).
            $noches = (new \DateTime($d["fecha_ingreso"]))->diff(new \DateTime($d["fecha_salida"]))->days;
            $precioPorNoche = $tipo["precio_noche"] + $plan["precio_por_noche"];
            $total = round($noches * $precioPorNoche, 2);

            // Beneficios de huesped frecuente: PERMANENTES (no se gastan puntos, igual que el pago
            // fraccionado), pero el huesped elige cuales usar en ESTA reserva (puede marcar varios
            // a la vez). Nunca se confia en lo que llego marcado desde el formulario: se vuelve a
            // comprobar aqui, con el saldo real, cuales de esos beneficios le corresponden de verdad.
            $idsElegidos = array_map("intval", $d["beneficios"] ?? []);
            $descuento = $this->descuentoPorBeneficios($conn, $huespedId, $total, $idsElegidos, $noches);

            $fraccionado = $d["modalidad_pago"] === "fraccionado";
            $totalConDescuento = round($total - $descuento, 2);
            $adelanto = $fraccionado ? $this->adelantoFraccionado($conn, $huespedId, $totalConDescuento) : $totalConDescuento;

            if ($adelanto <= 0) {
                throw new \DomainException('El importe del pago debe ser mayor que cero.');
            }

            $referencia = $mercadoPago ? (string) Str::uuid() : null;
            $reservaDao = $this->reservaRepo;
            $codigo = "SA" . strtoupper(bin2hex(random_bytes(4)));
            $reservaId = $reservaDao->insertar([
                "codigo" => $codigo,
                "huesped_id" => $huespedId,
                "habitacion_id" => $habitacion["id"],
                "tipo_habitacion_id" => $tipo["id"],
                "tipo_habitacion_nombre" => $nombreTipo,
                "fecha_ingreso" => $d["fecha_ingreso"],
                "fecha_salida" => $d["fecha_salida"],
                "num_huespedes" => $d["num_huespedes"],
                "precio_noche" => $tipo["precio_noche"],
                "plan_pension_id" => $plan["id"],
                "precio_plan_pension" => $plan["precio_por_noche"],
                "monto_descuento" => $descuento,
                "monto_adelanto" => $adelanto,
                "modalidad_pago" => $d["modalidad_pago"],
                "estado" => $mercadoPago ? "pendiente" : "confirmada",
            ]);

            $pago = [
                "reserva_id" => $reservaId,
                "tipo" => $fraccionado ? "adelanto" : "total",
                "monto" => $adelanto,
                "metodo" => $mercadoPago ? "tarjeta" : $d["metodo_pago"],
                "estado" => $mercadoPago ? "pendiente" : "aprobado",
                "pasarela" => $mercadoPago ? PagoReserva::PASARELA : "simulada",
                "codigo_transaccion" => $mercadoPago ? null : "SIM-" . strtoupper(bin2hex(random_bytes(4))),
                "fecha_pago" => $mercadoPago ? null : now(),
            ];
            if ($mercadoPago) {
                $pago["mp_referencia"] = $referencia;
            }
            $this->pagoRepo->insertar($pago);

            $conn->commit();
            $pagado = $mercadoPago ? 0 : $adelanto;
            return [
                "id" => $reservaId,
                "codigo" => $codigo, "total" => $totalConDescuento, "pagado" => $pagado, "saldo" => round($totalConDescuento - $pagado, 2),
                "mp_referencia" => $referencia,
                "habitacion" => $habitacion["numero"], "piso" => (int) $habitacion["piso"],
            ];
        } catch (\Throwable $e) {
            if ($conn->transactionLevel() > 0) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    // Check-in: asigna la habitacion definitiva, guarda observaciones y ocupa la habitacion
    public function registrarCheckin(int $id, int $habitacionId, string $observaciones, int $usuarioId): void
    {
        $conn = $this->connection;
        try {
            $conn->beginTransaction();
            \App\Models\Reserva::whereKey($id)->lockForUpdate()->first();
            \App\Models\Habitacion::whereKey($habitacionId)->lockForUpdate()->first();
            $reservaDao = $this->reservaRepo;
            $reserva = $reservaDao->detalle($id) ?? throw new \DomainException("La reserva no existe.");
            if ($reserva["estado"] !== "confirmada") {
                throw new \DomainException("Solo se puede hacer check-in de una reserva confirmada.");
            }
            if ($reserva["fecha_ingreso"] > date("Y-m-d")) {
                throw new \DomainException(
                    "Todavia no es la fecha de ingreso de esta reserva ("
                    . date("d/m/Y", strtotime($reserva["fecha_ingreso"])) . ")."
                );
            }

            if ($reserva["tipo_id"] === null) {
                throw new \DomainException("No se pudo identificar la categoría contratada. Revisa la reserva antes del check-in.");
            }
            $libres = $reservaDao->habitacionesLibres(
                (int) $reserva["tipo_id"], $reserva["fecha_ingreso"], $reserva["fecha_salida"], $id
            );
            if (!in_array($habitacionId, array_map("intval", array_column($libres, "id")), true)) {
                throw new \DomainException("La habitacion elegida no esta disponible para esas fechas.");
            }

            $this->habitacionRepo->cambiarEstado($habitacionId, "ocupada");
            $reservaDao->registrarEntrada($id, $habitacionId, $observaciones, $usuarioId);
            $conn->commit();
        } catch (\Throwable $e) {
            if ($conn->transactionLevel() > 0) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    // Check-out: cobra el saldo, suma los puntos de la estadia y deja la habitacion en limpieza
    public function registrarCheckout(int $id, int $usuarioId): void
    {
        $conn = $this->connection;
        try {
            $conn->beginTransaction();
            \App\Models\Reserva::whereKey($id)->lockForUpdate()->first();
            $reservaDao = $this->reservaRepo;
            $reserva = $reservaDao->obtener($id) ?? throw new \DomainException("La reserva no existe.");
            if ($reserva["estado"] !== "checkin") {
                throw new \DomainException("Solo se puede hacer check-out de una reserva con check-in.");
            }

            $this->cerrarEstadia($reserva, $usuarioId);
            $this->habitacionRepo->cambiarEstado((int) $reserva["habitacion_id"], "limpieza");
            $reservaDao->registrarSalida($id, $usuarioId);
            $conn->commit();
        } catch (\Throwable $e) {
            if ($conn->transactionLevel() > 0) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    // Beneficio del programa de puntos: pagar solo un porcentaje como adelanto
    private function adelantoFraccionado(\Illuminate\Database\Connection $conn, int $huespedId, float $total): float
    {
        $beneficio = $this->recompensaRepo->obtenerPorTipo("pago_fraccionado")
            ?? throw new \DomainException("El pago fraccionado no esta disponible.");
        $puntos = $this->movimientoPuntosRepo->saldo($huespedId);
        if ($puntos < $beneficio["puntos_requeridos"]) {
            throw new \DomainException(
                "Para pagar el {$beneficio['valor']} % necesitas {$beneficio['puntos_requeridos']} puntos y tienes $puntos."
            );
        }
        return round($total * $beneficio["valor"] / 100, 2);
    }

    // Descuento por huesped frecuente: PERMANENTE, no gasta puntos (a diferencia del canje de un
    // solo uso). Se suman los beneficios de tipo "producto"/"plan_pension" que ya tenga ganados
    // (monto fijo, ej. el desayuno de cortesia), mas el MEJOR porcentaje de descuento que alcance
    // (no se suman varios descuentos, solo el mas alto: el de 500 puntos reemplaza al de 300).
    private function descuentoPorBeneficios(\Illuminate\Database\Connection $conn, int $huespedId, float $total, array $idsElegidos, int $noches): float
    {
        $puntos = $this->movimientoPuntosRepo->saldo($huespedId);
        return $this->descuentos->calcular($total, $puntos, $this->recompensaRepo->listarActivas(), $idsElegidos, $noches);
    }

    // Al salir: se cobra lo que falta y se suman los puntos de la estadia
    private function cerrarEstadia(array $reserva, int $usuarioId): void
    {
        if ($reserva["saldo_pendiente"] > 0) {
            $this->pagoRepo->insertar([
                "reserva_id" => $reserva["id"],
                "tipo" => "saldo",
                "monto" => $reserva["saldo_pendiente"],
                "metodo" => "efectivo",
                "estado" => "aprobado",
                "usuario_id" => $usuarioId,
                "fecha_pago" => date("Y-m-d H:i:s"),
            ]);
        }
        $solesPorPunto = max(1, (int) $this->parametroRepo->valor("soles_por_punto"));
        $puntos = intdiv((int) $reserva["monto_total"], $solesPorPunto);
        if ($puntos > 0) {
            $this->movimientoPuntosRepo->insertar(
                (int) $reserva["huesped_id"], (int) $reserva["id"], "ganado", $puntos, "Estadia {$reserva['codigo']}"
            );
        }
    }
}
