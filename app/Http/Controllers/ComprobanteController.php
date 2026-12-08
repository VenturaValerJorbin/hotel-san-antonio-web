<?php

namespace App\Http\Controllers;

use App\Services\LimiteIntento;
use App\Services\Reserva;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComprobanteController extends Controller
{
    public function formulario(Request $request)
    {
        if ($request->getQueryString() !== null) {
            return redirect()->route('comprobante');
        }

        $request->session()->forget('comprobante_reserva_id');

        return view('publico.comprobante', ['titulo' => 'Comprobante de reserva', 'reserva' => null]);
    }

    public function buscar(Request $request, LimiteIntento $limite, Reserva $reservas)
    {
        $request->session()->forget('comprobante_reserva_id');
        $validacion = Validator::make($request->post(), [
            'codigo' => ['required', 'string', 'max:12'],
            'numero_documento' => ['required', 'string', 'max:20'],
        ], [], [
            'codigo' => 'código de reserva',
            'numero_documento' => 'documento',
        ]);

        if ($validacion->fails()) {
            return redirect()->route('comprobante')->withErrors($validacion);
        }
        $datos = $validacion->validated();

        try {
            $limite->verificar('comprobante', 10, 60, (string) $request->ip());
        } catch (DomainException) {
            return redirect()->route('comprobante')
                ->with('comprobante_error', 'Hiciste demasiadas búsquedas seguidas. Espera un momento y vuelve a intentar.');
        }

        $reserva = $reservas->buscarComprobante(strtoupper($datos['codigo']), strtoupper($datos['numero_documento']));
        if (!$reserva) {
            return redirect()->route('comprobante')->with(
                'comprobante_error',
                'No encontramos ninguna reserva con ese código y ese documento. Verifica ambos datos.',
            );
        }

        $request->session()->put('comprobante_reserva_id', (int) $reserva['id']);

        return redirect()->route('comprobante.ver');
    }

    public function mostrar(Request $request, Reserva $reservas)
    {
        if ($request->getQueryString() !== null) {
            return redirect()->route('comprobante.ver');
        }

        $id = $request->session()->get('comprobante_reserva_id');
        $reserva = is_int($id) ? $reservas->comprobantePorId($id) : null;
        if (!$reserva) {
            return redirect()->route('comprobante');
        }

        return view('publico.comprobante', [
            'titulo' => 'Comprobante de reserva',
            'reserva' => $reserva,
            'estados' => [
                'pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'checkin' => 'En el hotel',
                'checkout' => 'Finalizada', 'cancelada' => 'Cancelada', 'no_show' => 'No llegó',
            ],
            'metodos' => [
                'yape' => 'Yape', 'tarjeta' => 'Tarjeta Visa', 'transferencia' => 'Transferencia', 'efectivo' => 'Efectivo',
            ],
        ]);
    }
}
