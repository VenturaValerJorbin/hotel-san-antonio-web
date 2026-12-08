<?php

namespace App\Services;

use App\Models\Pago;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PagoReserva
{
    public const PASARELA = 'mercadopago_prueba';

    public function __construct(private MercadoPago $mercadoPago) {}

    public function porReferencia(string $referencia): Pago
    {
        return Pago::query()->where('mp_referencia', $referencia)
            ->where('pasarela', self::PASARELA)->firstOrFail();
    }

    public function iniciar(Pago $pago): ?string
    {
        // El mismo intento conserva su UUID incluso si el proveedor no responde a tiempo.
        return DB::transaction(function () use ($pago): ?string {
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            if ($pago->estado !== 'pendiente' || $pago->reserva->estado !== 'pendiente') {
                return null;
            }

            if ($pago->mp_orden) {
                return $pago->mp_checkout_url;
            }

            if ($pago->created_at->lte(now()->subMinutes(30))) {
                return null;
            }

            $retorno = rtrim((string) config('app.url'), '/')
                .route('pagos.mercado-pago.estado', $pago->mp_referencia, false);
            $orden = $this->mercadoPago->crearOrden($pago->mp_referencia, $pago->monto, $retorno);

            $pago->update([
                'mp_orden' => $orden['id'],
                'mp_checkout_url' => $orden['checkout_url'],
            ]);

            return $pago->mp_checkout_url;
        });
    }

    public function porOrden(string $orden): ?Pago
    {
        return Pago::query()->where('mp_orden', $orden)->where('pasarela', self::PASARELA)->first();
    }

    public function actualizarEstado(Pago $pago): Pago
    {
        return DB::transaction(function () use ($pago): Pago {
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            if ($pago->estado !== 'pendiente') {
                return $pago;
            }

            if (!$pago->mp_orden) {
                if ($pago->created_at->lte(now()->subMinutes(30))) {
                    $this->cerrar($pago, 'rechazado');
                }

                return $pago;
            }

            // La respuesta del navegador y la notificación solo indican cuándo consultar la API.
            $orden = $this->mercadoPago->consultarOrden($pago->mp_orden);
            if (($orden['external_reference'] ?? null) !== $pago->mp_referencia
                || ($orden['currency'] ?? null) !== 'PEN'
                || !$this->mismoImporte($orden['total_amount'] ?? null, $pago->monto)) {
                throw new RuntimeException('La orden de Mercado Pago no coincide con el pago de la reserva.');
            }

            $estado = $orden['status'] ?? null;
            if ($estado === 'processed' && ($orden['status_detail'] ?? null) === 'accredited') {
                if (!$this->mismoImporte($orden['total_paid_amount'] ?? null, $pago->monto)) {
                    throw new RuntimeException('El importe acreditado de Mercado Pago es incorrecto.');
                }

                $this->cerrar($pago, 'aprobado');
            } elseif (in_array($estado, ['failed', 'canceled', 'cancelled', 'expired'], true)) {
                $this->cerrar($pago, 'rechazado');
            }

            return $pago;
        });
    }

    public function reconciliarPendientes(): int
    {
        $errores = 0;

        Pago::query()->where('pasarela', self::PASARELA)->where('estado', 'pendiente')
            ->where(function ($pagos): void {
                $pagos->whereNotNull('mp_orden')->orWhere('created_at', '<=', now()->subMinutes(30));
            })->chunkById(50, function ($pagos) use (&$errores): void {
                foreach ($pagos as $pago) {
                    try {
                        $this->actualizarEstado($pago);
                    } catch (HttpClientException | RuntimeException $error) {
                        report($error);
                        $errores++;
                    }
                }
            });

        return $errores;
    }

    private function cerrar(Pago $pago, string $estado): void
    {
        $reserva = $pago->reserva()->lockForUpdate()->firstOrFail();
        if ($reserva->estado !== 'pendiente') {
            throw new RuntimeException('La reserva cambió de estado mientras el pago seguía pendiente.');
        }

        $aprobado = $estado === 'aprobado';
        $pago->update([
            'estado' => $estado,
            'codigo_transaccion' => $pago->mp_orden,
            'fecha_pago' => $aprobado ? now() : null,
        ]);
        $reserva->update(['estado' => $aprobado ? 'confirmada' : 'cancelada']);
    }

    private function mismoImporte(mixed $remoto, string $local): bool
    {
        if ((!is_string($remoto) && !is_int($remoto) && !is_float($remoto))
            || !preg_match('/\A(\d{1,9})(?:\.(\d{1,2}))?\z/', (string) $remoto, $partes)) {
            return false;
        }

        $decimal = (int) $partes[1].'.'.str_pad($partes[2] ?? '', 2, '0');

        return $decimal === $local;
    }
}
