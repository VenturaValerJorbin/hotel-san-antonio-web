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
            if (!in_array($pago->estado, ['pendiente', 'aprobado'], true)) {
                return $pago;
            }

            if (!$pago->mp_orden) {
                if ($pago->estado === 'pendiente' && $pago->created_at->lte(now()->subMinutes(30))) {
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
            $detalle = $orden['status_detail'] ?? null;
            if ($estado === 'refunded') {
                $this->registrarReembolso($pago, $pago->monto);
            } elseif ($estado === 'processed' && $detalle === 'partially_refunded') {
                $this->registrarReembolso($pago, $this->importeReembolsado($pago, $orden));
            } elseif ($pago->estado === 'pendiente') {
                if ($estado === 'processed' && $detalle === 'accredited') {
                    if (!$this->mismoImporte($orden['total_paid_amount'] ?? null, $pago->monto)) {
                        throw new RuntimeException('El importe acreditado de Mercado Pago es incorrecto.');
                    }

                    $this->cerrar($pago, 'aprobado');
                } elseif (in_array($estado, ['failed', 'canceled', 'cancelled', 'expired'], true)) {
                    $this->cerrar($pago, 'rechazado');
                }
            }

            $pago->update(['mp_verificado_at' => now()]);
            return $pago;
        });
    }

    public function conciliar(): int
    {
        $errores = 0;

        Pago::query()->where('pasarela', self::PASARELA)
            ->where(function ($pagos): void {
                $pagos->where(function ($pendientes): void {
                    $pendientes->where('estado', 'pendiente')->where(function ($iniciados): void {
                        $iniciados->whereNotNull('mp_orden')->orWhere('created_at', '<=', now()->subMinutes(30));
                    });
                })->orWhere(function ($aprobados): void {
                    $aprobados->where('estado', 'aprobado')->whereNotNull('mp_orden')
                        ->where(function ($sinVerificar): void {
                            $sinVerificar->whereNull('mp_verificado_at')->orWhere('mp_verificado_at', '<=', now()->subDay());
                        });
                });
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

    private function registrarReembolso(Pago $pago, string $importe): void
    {
        if ($this->centavos($importe) <= $this->centavos($pago->monto_reembolsado)) {
            return;
        }

        $reserva = $pago->reserva()->lockForUpdate()->firstOrFail();
        $total = $importe === $pago->monto;
        $pago->update([
            'estado' => $total ? 'reembolsado' : 'aprobado',
            'monto_reembolsado' => $importe,
            'motivo_reembolso' => 'Reembolso confirmado por Mercado Pago.',
            'fecha_reembolso' => now(),
            'codigo_transaccion' => $pago->mp_orden,
            'fecha_pago' => $pago->fecha_pago ?? ($total ? null : now()),
        ]);

        if ($total && in_array($reserva->estado, ['pendiente', 'confirmada'], true)) {
            $reserva->update(['estado' => 'cancelada']);
        } elseif (!$total && $reserva->estado === 'pendiente') {
            $reserva->update(['estado' => 'confirmada']);
        }
    }

    private function importeReembolsado(Pago $pago, array $orden): string
    {
        $reembolsos = $orden['transactions']['refunds'] ?? null;
        if (!is_array($reembolsos)) {
            throw new RuntimeException('Mercado Pago no devolvió el detalle de los reembolsos.');
        }

        $procesados = [];
        foreach ($reembolsos as $reembolso) {
            if (!is_array($reembolso) || ($reembolso['status'] ?? null) !== 'processed') {
                continue;
            }
            $id = $reembolso['id'] ?? null;
            $importe = $this->centavos($reembolso['amount'] ?? null);
            if (!is_string($id) || $id === '' || $importe === null || $importe === 0) {
                throw new RuntimeException('Mercado Pago no devolvió un reembolso parcial válido.');
            }
            $procesados[$id] = $importe;
        }

        $total = array_sum($procesados);
        if ($total === 0 || $total >= $this->centavos($pago->monto)) {
            throw new RuntimeException('El importe del reembolso parcial es incorrecto.');
        }

        return sprintf('%d.%02d', intdiv($total, 100), $total % 100);
    }

    private function mismoImporte(mixed $remoto, string $local): bool
    {
        $centavos = $this->centavos($remoto);

        return $centavos !== null && $centavos === $this->centavos($local);
    }

    private function centavos(mixed $importe): ?int
    {
        if ((!is_string($importe) && !is_int($importe) && !is_float($importe))
            || !preg_match('/\A(\d{1,9})(?:\.(\d{1,2}))?\z/', (string) $importe, $partes)) {
            return null;
        }

        return (int) $partes[1] * 100 + (int) str_pad($partes[2] ?? '', 2, '0');
    }
}
