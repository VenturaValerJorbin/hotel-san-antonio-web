<?php

namespace App\Services;

use App\Models\Pago;
use Illuminate\Support\Facades\DB;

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
}
