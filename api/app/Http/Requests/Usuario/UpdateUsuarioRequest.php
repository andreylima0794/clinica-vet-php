<?php

namespace App\Http\Requests\Usuario;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Atualização parcial: só valida os campos enviados ("sometimes").
 */
class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('usuario')->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['sometimes', 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'perfil' => ['sometimes', 'required', Rule::in(User::PERFIS)],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return MensagensUsuario::MENSAGENS;
    }
}
