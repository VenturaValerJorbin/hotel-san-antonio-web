<?php

namespace App\Http\Controllers;

use App\Services\MercadoPago;
use App\Services\PagoReserva;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Request;
use RuntimeException;

class PagoReservaController extends Controller
{
    public function estado(string $referencia, PagoReserva $pagos)
    {
        $pago = $pagos->porReferencia($referencia);

        $verificacionPendiente = false;
        try {
            $pago = $pagos->actualizarEstado($pago);
        } catch (HttpClientException | RuntimeException $error) {
            report($error);
            $verificacionPendiente = true;
        }

        return view('publico.pago_reserva', [
            'titulo' => 'Pago de reserva',
            'pago' => $pago,
            'verificacionPendiente' => $verificacionPendiente,
        ]);
    }

    public function notificar(Request $request, MercadoPago $mercadoPago, PagoReserva $pagos)
    {
        // PHP normaliza el parámetro data.id de la URL a data_id.
        $orden = $request->query('data_id');
        abort_unless(is_string($orden) && $mercadoPago->firmaValida(
            $orden, (string) $request->header('x-signature'), (string) $request->header('x-request-id')
        ), 401);

        $pago = $pagos->porOrden($orden);
        if ($pago) {
            try {
                $pagos->actualizarEstado($pago);
            } catch (HttpClientException | RuntimeException $error) {
                report($error);

                return response()->json(['mensaje' => 'Verificación pendiente.'], 503);
            }
        }

        return response()->json(['ok' => true]);
    }

    public function comprobante(Request $request, string $referencia, PagoReserva $pagos)
    {
        $pago = $pagos->porReferencia($referencia);
        abort_unless($pago->estado === 'aprobado', 404);

        $request->session()->put('comprobante_reserva_id', (int) $pago->reserva_id);

        return redirect()->route('comprobante.ver');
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
