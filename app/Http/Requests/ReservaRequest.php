<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
// Valida el formulario publico de "hacer una reserva" ANTES de que ReservaController lo reciba.
class ReservaRequest extends FormRequest
{
    // Cualquiera puede intentar reservar (no hay restriccion de rol aqui, es un formulario publico).
    public function authorize(): bool { return true; }

    // Se ejecuta ANTES de las reglas de abajo: limpia el documento (sin espacios, en mayusculas)
    // para que la validacion no falle por un detalle de formato sin importancia.
    protected function prepareForValidation(): void
    {
        if (is_string($this->numero_documento)) {
            $this->merge(['numero_documento'=>strtoupper(trim($this->numero_documento))]);
        }
    }

    // Una regla por campo del formulario.
    public function rules(): array
    {
        return [
            'tipo_id'=>['required','integer',Rule::exists('tipo_habitacion','id')->where('activo',1)],
            'piso' => ['nullable', 'integer', Rule::in([0, ...config('hotel.pisos')])],
            'plan_pension_id'=>['required','integer',Rule::exists('plan_pension','id')->where('activo',1)],
            'fecha_ingreso'=>'required|date_format:Y-m-d|after_or_equal:today',
            'fecha_salida'=>'required|date_format:Y-m-d|after:fecha_ingreso',
            'tipo_documento'=>'required|in:DNI,PASAPORTE',
            'numero_documento'=>['required','string', $this->input('tipo_documento')==='DNI' ? 'regex:/^(?!(\d)\1{7}$)\d{8}$/' : 'regex:/^(?=.*[A-Z])[A-Z0-9]{6,12}$/'],
            'nombre_completo'=>['required','string','max:160',"regex:/^[\p{L}][\p{L} '.\-]{3,158}$/u",'regex:/ /'],
            'telefono'=>['required','string','regex:/^\+?\d{7,15}$/'],
            'correo'=>'nullable|string|email|max:100',
            'modalidad_pago'=>'required|in:completo,fraccionado',
            'metodo_pago'=>\App\Services\MercadoPago::habilitado()
                ? 'nullable|in:tarjeta' : 'required|in:tarjeta,yape,transferencia',
            'beneficios'=>'sometimes|array|max:30',
            'beneficios.*'=>'integer|distinct|exists:recompensa,id',
            'acepta'=>'accepted',
        ];
    }
    // Regla extra que no entra en la sintaxis simple de rules(): compara las DOS fechas
    // entre si (maximo 30 noches). Corre despues, y solo si cada fecha ya paso su propia regla individual.
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (!$validator->errors()->has('fecha_ingreso') && !$validator->errors()->has('fecha_salida')) {
                if (\Carbon\Carbon::parse($this->fecha_ingreso)->diffInDays(\Carbon\Carbon::parse($this->fecha_salida)) > 30) {
                    $validator->errors()->add('fecha_salida','La estadía máxima es de 30 noches.');
                }
            }
        });
    }

    // Mensajes de error en español que ve el huesped (sin esto, saldrian en ingles por defecto).
    public function messages(): array
    {
        return ['required'=>'Completa este campo.','exists'=>'Selecciona una opción disponible.','regex'=>'Revisa el formato de este campo.',
            'piso.in' => 'Selecciona uno de los pisos del hotel o Sin preferencia.',
            'fecha_ingreso.after_or_equal'=>'La llegada debe ser hoy o una fecha posterior.',
            'fecha_salida.after'=>'La salida debe ser posterior a la llegada.',
            'acepta.accepted'=>'Debes aceptar los términos y condiciones.'];
    }
}
