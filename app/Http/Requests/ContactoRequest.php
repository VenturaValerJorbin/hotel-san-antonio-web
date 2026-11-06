<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
// Valida el formulario publico de "Contactanos".
class ContactoRequest extends FormRequest
{
    // Publico: cualquiera puede enviar un mensaje de contacto.
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['nombre'=>['required','string',"regex:/^[\p{L}][\p{L} '.\-]{2,99}$/u"],
            'correo'=>'required|string|email|max:100','telefono'=>['required','string','regex:/^\+?\d{7,15}$/'],
            'asunto'=>'required|in:reserva,consulta,sugerencia,reclamo','mensaje'=>'required|string|min:10|max:500'];
    }
}
