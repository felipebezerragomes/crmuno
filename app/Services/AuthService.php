<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\Usuario;

class AuthService
{
    public function attempt(string $email, string $password): array
    {
        $user = Usuario::findByEmail($email);

        if (!$user) {
            return [
                'ok' => false,
                'message' => 'Credenciais inválidas.',
            ];
        }

        if ((int) $user['ativo'] !== 1) {
            return [
                'ok' => false,
                'message' => 'Usuário inativo. Fale com o administrador.',
            ];
        }

        if (!password_verify($password, $user['senha_hash'])) {
            return [
                'ok' => false,
                'message' => 'Credenciais inválidas.',
            ];
        }

        Usuario::markLogin((int) $user['id']);
        Auth::login($user);

        return [
            'ok' => true,
            'message' => 'Login realizado.',
        ];
    }
}
