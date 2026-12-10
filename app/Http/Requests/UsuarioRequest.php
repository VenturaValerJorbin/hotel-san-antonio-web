<?php
namespace App\Http\Requests;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
// Valida el formulario de crear/editar un usuario del personal (login, rol, contraseña).
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        if (!$actor?->can('usuarios.gestionar')) {
            return false;
        }

        $usuario = $this->route('usuario');

        return $usuario === null
            || ($usuario instanceof Usuario
                && Usuario::gestionablesPor($actor)->whereKey($usuario->getKey())->exists());
    }

    // Antes de validar: normaliza el correo (minusculas, sin espacios), para que dos
    // correos que solo difieren en mayusculas no se traten como distintos.
    protected function prepareForValidation(): void
    {
        if (is_string($this->correo)) $this->merge(['correo' => mb_strtolower(trim($this->correo))]);
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'min:3', 'max:80'],
            // unique()->ignore(...): el correo no debe repetirse con OTRO usuario, pero se
            // permite que coincida consigo mismo cuando se esta EDITANDO (no creando).
            'correo' => ['required', 'email', 'max:100', Rule::unique('usuario', 'correo')->ignore($this->route('usuario'))],
            'rol_id' => ['required','integer', Rule::exists('rol', 'id')->whereIn('nombre', $this->user()->rolesQuePuedeGestionar()),],
            'activo' => ['required', 'boolean'],
            // La contraseña es obligatoria solo al CREAR (si $this->route('usuario') esta vacio);
            // al editar, se puede dejar en blanco para no cambiarla. Password::min(12)->letters()->numbers()
            // exige una contraseña fuerte (minimo 12 caracteres, con letras y numeros).
            'password' => ['bail', $this->route('usuario') ? 'nullable' : 'required', 'string', 'max:72', function ($attribute, $value, $fail) { if (strlen($value) > 72) $fail('La contraseña es demasiado larga para el cifrado utilizado (máximo 72 bytes).'); }, 'confirmed', Password::min(12)->letters()->numbers()],
        ];
    }

    // Nombres "bonitos" de los campos para usar dentro de los mensajes de error (ej. "el campo rol" en vez de "el campo rol_id").
    public function attributes(): array { return ['rol_id'=>'rol', 'password'=>'contraseña', 'nombres'=>'nombre']; }

    public function messages(): array
    {
        return [
            'correo.unique' => 'Ya existe una cuenta con ese correo.',
            'rol_id.exists' => 'Selecciona un rol que puedas gestionar.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}
