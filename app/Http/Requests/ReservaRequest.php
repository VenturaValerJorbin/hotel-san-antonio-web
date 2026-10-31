<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class ReservaRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        if (is_string($this->numero_documento)) {
            $this->merge(['numero_documento'=>strtoupper(trim($this->numero_documento))]);
        }
    }
    public function rules(): array
    {
        return [
            'tipo_id'=>['required','integer',Rule::exists('tipo_habitacion','id')->where('activo',1)],
            'piso'=>'nullable|integer|between:0,10',
            'plan_pension_id'=>['required','integer',Rule::exists('plan_pension','id')->where('activo',1)],
            'fecha_ingreso'=>'required|date_format:Y-m-d|after_or_equal:today',
            'fecha_salida'=>'required|date_format:Y-m-d|after:fecha_ingreso',
            'tipo_documento'=>'required|in:DNI,PASAPORTE',
            'numero_documento'=>['required','string', $this->input('tipo_documento')==='DNI' ? 'regex:/^(?!(\d)\1{7}$)\d{8}$/' : 'regex:/^(?=.*[A-Z])[A-Z0-9]{6,12}$/'],
            'nombre_completo'=>['required','string','max:160',"regex:/^[\p{L}][\p{L} '.\-]{3,158}$/u",'regex:/ /'],
            'telefono'=>['required','string','regex:/^\+?\d{7,15}$/'],
            'correo'=>'nullable|string|email|max:100',
            'modalidad_pago'=>'required|in:completo,fraccionado',
            'metodo_pago'=>'required|in:tarjeta,yape,transferencia',
            'beneficios'=>'sometimes|array|max:30',
            'beneficios.*'=>'integer|distinct|exists:recompensa,id',
            'acepta'=>'accepted',
        ];
    }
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
    public function messages(): array
    {
        return ['required'=>'Completa este campo.','exists'=>'Selecciona una opción disponible.','regex'=>'Revisa el formato de este campo.',
            'fecha_ingreso.after_or_equal'=>'La llegada debe ser hoy o una fecha posterior.',
            'fecha_salida.after'=>'La salida debe ser posterior a la llegada.',
            'acepta.accepted'=>'Debes aceptar los términos y condiciones.'];
    }
}
