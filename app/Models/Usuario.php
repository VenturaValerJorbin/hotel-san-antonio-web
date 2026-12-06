<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('usuarios.gestionar') ?? false;
    }
    protected function prepareForValidation(): void
    {
        if (is_string($this->correo)) {
            $this->merge(['correo' => mb_strtolower(trim($this->correo))]);
        }
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'min:3', 'max:80'],
            'correo' => ['required', 'email', 'max:100', Rule::unique('usuario', 'correo')->ignore($this->route('usuario'))],
            'rol_id' => [
                'required',
                'integer',
                Rule::exists('rol', 'id')->whereIn('nombre', $this->user()->rolesQuePuedeGestionar()),
            ],
            'activo' => ['required', 'boolean'],
            'password' => [
                'bail',
                $this->route('usuario') ? 'nullable' : 'required',
                'string',
                'max:72',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('La contraseña admite un máximo de 72 bytes.');
                    }
                },
                'confirmed',
                Password::min(12)->letters()->numbers(),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['rol_id' => 'rol', 'password' => 'contraseña', 'nombres' => 'nombre'];
    }

    public function messages(): array
    {
        return [
            'correo.unique' => 'Ya existe una cuenta con ese correo.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}
