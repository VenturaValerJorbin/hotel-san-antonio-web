<?php

namespace App\Http\Controllers;

use App\Services\PagoReserva;
use Illuminate\Http\Client\HttpClientException;
use RuntimeException;

class PagoReservaController extends Controller
{
    public function estado(string $referencia, PagoReserva $pagos)
    {
        $pago = $pagos->porReferencia($referencia);

        return view('publico.pago_reserva', [
            'titulo' => 'Pago de reserva',
            'pago' => $pago,
        ]);
    }

    public function iniciar(string $referencia, PagoReserva $pagos)
    {
        $pago = $pagos->porReferencia($referencia);

        try {
            $checkout = $pagos->iniciar($pago);
        } catch (HttpClientException | RuntimeException $error) {
            report($error);

            return redirect()->route('pagos.mercado-pago.estado', $referencia)
                ->with('error_pago', 'No pudimos abrir el pago de prueba. Intenta de nuevo desde esta página.');
        }

        return $checkout
            ? redirect()->away($checkout, 303)
            : redirect()->route('pagos.mercado-pago.estado', $referencia);
    }
}
