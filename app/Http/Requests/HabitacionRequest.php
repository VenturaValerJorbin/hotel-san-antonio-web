<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
// Valida el formulario de crear/editar una habitacion, en el panel de administracion.
class HabitacionRequest extends FormRequest
{
    // A diferencia de Reserva/Contacto (publicos), aqui SI hay restriccion real:
    // solo pasa si el usuario logueado tiene el rol "administrador". Si no, Laravel
    // corta automaticamente con error 403 antes de siquiera revisar las reglas de abajo.
    public function authorize(): bool { return $this->user()?->rol?->nombre === 'administrador'; }

    public function rules(): array
    {
        return ['id'=>'nullable|integer|min:0', 'numero'=>['required','string','regex:/^[0-9A-Za-z]{1,5}$/'],
            'piso'=>'required|integer|between:1,10','tipo_id'=>'required|integer|exists:tipo_habitacion,id',
            'estado'=>'required|in:disponible,ocupada,limpieza,mantenimiento','descripcion'=>'nullable|string|max:255'];
    }
}
