<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Usuario
{
    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM usuarios WHERE email = :email AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['email' => mb_strtolower($email)]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function markLogin(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE usuarios SET ultimo_login_em = NOW(), primeiro_acesso = 0 WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }
}
