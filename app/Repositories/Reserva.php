<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

class Reserva extends Dao
{
    // Busca una habitacion del tipo pedido (y del piso pedido, si $piso > 0) sin cruce de fechas con otras reservas activas.
    // Devuelve id, numero y piso, o null si no hay. Es la primera libre por numero.
    // lockForUpdate() bloquea la fila dentro de la transaccion: evita reservar la misma habitacion dos veces.
    public function habitacionLibre(int $tipoId, string $ingreso, string $salida, int $piso = 0): ?array
    {
        $fila = DB::table('habitacion as h')
            ->select('h.id', 'h.numero', 'h.piso')
            ->where('h.tipo_id', $tipoId)
            ->where('h.activo', 1)
            ->where('h.estado', '<>', 'mantenimiento')
            ->when($piso > 0, fn($q) => $q->where('h.piso', $piso))
            ->whereNotExists(function ($q) use ($ingreso, $salida) {
                $q->select(DB::raw(1))
                    ->from('reserva as r')
                    ->whereColumn('r.habitacion_id', 'h.id')
                    ->whereIn('r.estado', ['pendiente', 'confirmada', 'checkin'])
                    ->where('r.fecha_ingreso', '<', $salida)
                    ->where('r.fecha_salida', '>', $ingreso);
            })
            ->orderBy('h.numero')
            ->limit(1)
            ->lockForUpdate()
            ->first();
        return $fila ? (array) $fila : null;
    }

    // Habitaciones del tipo libres en las fechas de una reserva, sin contar la propia reserva (para asignar en el check-in)
    public function habitacionesLibres(int $tipoId, string $ingreso, string $salida, int $excluirReservaId): array
    {
        return DB::table('habitacion as h')
            ->select('h.id', 'h.numero', 'h.piso')
            ->where('h.tipo_id', $tipoId)
            ->where('h.activo', 1)
            ->where('h.estado', '<>', 'mantenimiento')
            ->whereNotExists(function ($q) use ($ingreso, $salida, $excluirReservaId) {
                $q->select(DB::raw(1))
                    ->from('reserva as r')
                    ->whereColumn('r.habitacion_id', 'h.id')
                    ->where('r.id', '<>', $excluirReservaId)
                    ->whereIn('r.estado', ['pendiente', 'confirmada', 'checkin'])
                    ->where('r.fecha_ingreso', '<', $salida)
                    ->where('r.fecha_salida', '>', $ingreso);
            })
            ->orderBy('h.numero')
            ->get()
            ->map(fn($r) => (array) $r)
            ->all();
    }

    public function insertar(array $d): int { return \App\Models\Reserva::create($d)->id; }

    // Lee de la vista, que ya calcula noches, total y saldo pendiente.
    // Filtros opcionales: buscar (nombre o documento), ingreso (fecha) y estado.
    public function listar(array $filtros = []): array
    {
        $buscar = $filtros["buscar"] ?? "";

        return DB::table('vista_reserva as v')
            ->join('huesped as hu', 'hu.id', '=', 'v.huesped_id')
            ->join('reserva as r', 'r.id', '=', 'v.id')
            ->join('habitacion as hab', 'hab.id', '=', 'v.habitacion_id')
            ->join('tipo_habitacion as t', 't.id', '=', 'hab.tipo_id')
            ->join('plan_pension as pp', 'pp.id', '=', 'v.plan_pension_id')
            ->select(
                'v.id', 'v.codigo',
                'hu.nombre_completo as huesped', 'hu.numero_documento',
                'hab.numero as habitacion', 'pp.nombre as plan_pension',
                'v.fecha_ingreso', 'v.fecha_salida', 'v.noches',
                'v.monto_total', 'v.monto_pagado', 'v.saldo_pendiente', 'v.modalidad_pago', 'v.estado'
            )
            ->selectRaw('COALESCE(r.tipo_habitacion_nombre, t.nombre_publico, t.nombre) as tipo')
            ->when($buscar !== "", fn($q) => $q->where(
                fn($q2) => $q2->where('hu.nombre_completo', 'like', "%$buscar%")
                               ->orWhere('hu.numero_documento', 'like', "%$buscar%")
            ))
            ->when(($filtros["ingreso"] ?? "") !== "", fn($q) => $q->where('v.fecha_ingreso', $filtros["ingreso"]))
            ->when(($filtros["estado"] ?? "") !== "", fn($q) => $q->where('v.estado', $filtros["estado"]))
            ->orderByDesc('v.fecha_ingreso')
            ->orderByDesc('v.id')
            ->get()
            ->map(fn($r) => (array) $r)
            ->all();
    }

    // Cifras del encabezado del panel de recepcion
    public function resumen(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(estado = 'confirmada'), 0) AS por_llegar,
                    COALESCE(SUM(estado = 'confirmada' AND fecha_ingreso = CURDATE()), 0) AS llegadas_hoy,
                    COALESCE(SUM(estado IN ('confirmada','checkin') AND saldo_pendiente > 0), 0) AS con_saldo
             FROM vista_reserva"
        );
        $stmt->execute();
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    // Reservas activas que tocan un rango de fechas (para el tablero de disponibilidad)
    public function enRango(string $desde, string $hasta): array
    {
        return DB::table('reserva')
            ->select('habitacion_id', 'fecha_ingreso', 'fecha_salida', 'estado')
            ->whereIn('estado', ['pendiente', 'confirmada', 'checkin'])
            ->where('fecha_ingreso', '<=', $hasta)
            ->where('fecha_salida', '>', $desde)
            ->get()
            ->map(fn($r) => (array) $r)
            ->all();
    }

    public function obtener(int $id): ?array
    {
        $fila = DB::table('vista_reserva')->where('id', $id)->first();
        return $fila ? (array) $fila : null;
    }

    // Reserva con los datos del huesped y de la habitacion (pantalla de check-in)
    public function detalle(int $id): ?array
    {
        $fila = DB::table('vista_reserva as v')
            ->join('reserva as r', 'r.id', '=', 'v.id')
            ->join('huesped as hu', 'hu.id', '=', 'v.huesped_id')
            ->join('habitacion as hab', 'hab.id', '=', 'v.habitacion_id')
            ->join('tipo_habitacion as t', 't.id', '=', 'hab.tipo_id')
            ->join('plan_pension as pp', 'pp.id', '=', 'v.plan_pension_id')
            ->select(
                'v.*',
                'hu.nombre_completo', 'hu.tipo_documento', 'hu.numero_documento', 'hu.telefono', 'hu.correo',
                'hab.numero as habitacion', 'hab.tipo_id', 'pp.nombre as plan_pension'
            )
            ->selectRaw('COALESCE(r.tipo_habitacion_nombre, t.nombre_publico, t.nombre) as tipo')
            ->where('v.id', $id)
            ->first();
        return $fila ? (array) $fila : null;
    }

    // Comprobante publico: el huesped se identifica con el codigo Y su documento (dos datos que
    // solo el deberia tener), asi nadie puede ver una reserva ajena solo adivinando el codigo.
    public function porCodigoYDocumento(string $codigo, string $numeroDocumento): ?array
    {
        $fila = DB::table('vista_reserva as v')
            ->join('reserva as r', 'r.id', '=', 'v.id')
            ->join('huesped as hu', 'hu.id', '=', 'v.huesped_id')
            ->join('habitacion as hab', 'hab.id', '=', 'v.habitacion_id')
            ->join('tipo_habitacion as t', 't.id', '=', 'hab.tipo_id')
            ->join('plan_pension as pp', 'pp.id', '=', 'v.plan_pension_id')
            ->select(
                'v.*',
                'hu.nombre_completo', 'hu.tipo_documento', 'hu.numero_documento', 'hu.telefono', 'hu.correo',
                'hab.numero as habitacion', 'hab.piso', 'pp.nombre as plan_pension'
            )
            ->selectRaw('COALESCE(r.tipo_habitacion_nombre, t.nombre_publico, t.nombre) as tipo')
            ->where('v.codigo', $codigo)
            ->where('hu.numero_documento', $numeroDocumento)
            ->first();
        return $fila ? (array) $fila : null;
    }

    public function actualizarAsignacion(int $id,int $habitacionId,string $observaciones): bool { return \App\Models\Reserva::whereKey($id)->update(['habitacion_id'=>$habitacionId,'observaciones'=>$observaciones ?: null]) > 0; }

    public function cambiarEstado(int $id,string $estado): bool { return \App\Models\Reserva::whereKey($id)->update(['estado'=>$estado]) > 0; }

    // "No llegó": el huesped tenia hasta su propia fecha de salida para presentarse (pudo llegar
    // tarde dentro de su estadia). Si ese plazo ya paso y nunca hizo check-in, se cierra sola la
    // reserva y la habitacion queda libre para otras fechas (no vuelve a contar como ocupada,
    // porque habitacionLibre() solo bloquea por 'pendiente', 'confirmada' o 'checkin').
    // No hay tarea programada en el proyecto, asi que esto se ejecuta "de paso" justo antes de
    // consultar disponibilidad o listar reservas, en vez de esperar un proceso aparte.
    public function liberarNoShowVencidos(): int
    {
        $stmt = $this->conn->prepare(
            "UPDATE reserva SET estado = 'no_show' WHERE estado = 'confirmada' AND fecha_salida < CURDATE()"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }
}
