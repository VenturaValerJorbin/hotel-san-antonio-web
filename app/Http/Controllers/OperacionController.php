<?php
namespace App\Http\Controllers;
use App\Http\Requests\{ReservaRequest, HabitacionRequest, ContactoRequest};
use App\Services\{Reserva, Habitacion, Contacto};
use Illuminate\Http\Request;
class OperacionController extends Controller
{
    private function ejecutar(callable $operacion, string $mensaje, string $destino)
    {
        try {
            $operacion();
            return redirect()->to($destino)->with('flash',['ok'=>true,'mensaje'=>$mensaje]);
        } catch (\DomainException $e) {
            return back()->withInput()->with('flash',['ok'=>false,'mensaje'=>$e->getMessage()]);
        } catch (\PDOException $e) {
            report($e);
            return back()->withInput()->with('flash',['ok'=>false,'mensaje'=>'No se pudo guardar la operación. Intenta nuevamente.']);
        }
    }
    public function reservar(ReservaRequest $request, Reserva $service)
    {
        $datos = $request->safe()->except(['acepta']);
        $datos['num_huespedes'] = 1;
        $datos['correo'] = $datos['correo'] ?? null;
        try {
            $reserva = $service->reservar($datos);
            if ($reserva['mp_referencia']) {
                return redirect()->route('pagos.mercado-pago.estado', $reserva['mp_referencia']);
            }

            $request->session()->put('comprobante_reserva_id', $reserva['id']);

            return redirect()->route('comprobante.ver')
                ->with('flash',['ok'=>true,'mensaje'=>'Reserva confirmada. Aquí tienes tu comprobante.']);
        } catch (\DomainException $e) {
            return redirect()->route('reservar')->withInput()->with('flash',['ok'=>false,'mensaje'=>$e->getMessage()]);
        } catch (\PDOException $e) {
            report($e);
            return redirect()->route('reservar')->withInput()->with('flash',['ok'=>false,'mensaje'=>'No se pudo registrar la reserva. Intenta nuevamente.']);
        }
    }
    public function habitacion(HabitacionRequest $request, Habitacion $service)
    {
        $datos=$request->safe()->except(['id']);
        $datos['descripcion']=$datos['descripcion'] ?? '';
        return $this->ejecutar(fn()=>$service->guardar((int)$request->input('id',0),$datos),'Habitación guardada.',route('admin.habitaciones'));
    }
    public function eliminarHabitacion(Request $request, Habitacion $service)
    {
        $datos=$request->validate(['id'=>'required|integer|exists:habitacion,id']);
        return $this->ejecutar(fn()=>$service->eliminar($datos['id']),'Habitación eliminada.',route('admin.habitaciones'));
    }
    public function contacto(ContactoRequest $request, Contacto $service)
    {
        return $this->ejecutar(fn()=>$service->enviar($request->validated()),'Gracias por escribirnos. Te responderemos a la brevedad.',route('contacto'));
    }
    public function mensajeLeido(Request $request, Contacto $service)
    {
        $datos=$request->validate(['id'=>'required|integer|exists:mensaje_contacto,id']);
        return $this->ejecutar(fn()=>$service->marcarLeido($datos['id']),'Mensaje marcado como leído.',route('admin.mensajes'));
    }
    public function checkin(Request $request, Reserva $service)
    {
        $datos=$request->validate(['id'=>'required|integer|exists:reserva,id','habitacion_id'=>'required|integer|exists:habitacion,id','observaciones'=>'nullable|string|max:255']);
        return $this->ejecutar(fn()=>$service->registrarCheckin($datos['id'], $datos['habitacion_id'], $datos['observaciones'] ?? '', $request->user()->id),'Check-in registrado.',route('admin.reservas'));
    }
    public function checkout(Request $request, Reserva $service)
    {
        $datos=$request->validate(['id'=>'required|integer|exists:reserva,id']);
        return $this->ejecutar(fn()=>$service->registrarCheckout($datos['id'], $request->user()->id),'Check-out registrado, saldo cobrado y puntos sumados.',route('admin.reservas'));
    }
}
