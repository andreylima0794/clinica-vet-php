<?php

namespace App\Http\Requests\Usuario;

/**
 * Mensagens de validação em português, compartilhadas pelos requests de usuário.
 */
final class MensagensUsuario
{
    public const MENSAGENS = [
        'name.required' => 'Informe o nome.',
        'name.min' => 'O nome deve ter ao menos 3 caracteres.',
        'name.max' => 'O nome deve ter no máximo 150 caracteres.',
        'email.required' => 'Informe o e-mail.',
        'email.email' => 'Informe um e-mail válido.',
        'email.unique' => 'Este e-mail já está cadastrado.',
        'password.required' => 'Informe a senha.',
        'password.confirmed' => 'A confirmação da senha não confere.',
        'password.min' => 'A senha deve ter ao menos 8 caracteres.',
        'password.letters' => 'A senha deve conter ao menos uma letra.',
        'password.numbers' => 'A senha deve conter ao menos um número.',
        'perfil.required' => 'Informe o perfil.',
        'perfil.in' => 'Perfil inválido. Use: admin, atendente ou veterinario.',
        'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
    ];
}
