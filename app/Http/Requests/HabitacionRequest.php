<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
// Valida el formulario de crear/editar una habitacion, en el panel de administracion.
class HabitacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('habitaciones.gestionar') ?? false;
    }

    public function rules(): array
    {
        return ['id'=>'nullable|integer|min:0', 'numero'=>['required','string','regex:/^[0-9A-Za-z]{1,5}$/'],
            'piso' => ['required', 'integer', Rule::in(config('hotel.pisos'))],
            'tipo_id'=>'required|integer|exists:tipo_habitacion,id',
            'estado'=>'required|in:disponible,ocupada,limpieza,mantenimiento','descripcion'=>'nullable|string|max:255'];
    }

    public function messages(): array
    {
        return ['piso.in' => 'Selecciona uno de los pisos del hotel.'];
    }
}
