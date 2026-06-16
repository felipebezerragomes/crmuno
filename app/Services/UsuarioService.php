<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class UsuarioService
{
    public function create(array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, papel, vendedor_id, arquiteto_id, ativo, primeiro_acesso)
             VALUES (:nome, :email, :senha_hash, :papel, :vendedor_id, :arquiteto_id, :ativo, :primeiro_acesso)'
        );

        $statement->execute([
            'nome' => $data['nome'],
            'email' => $data['email'],
            'senha_hash' => password_hash($data['senha'], PASSWORD_DEFAULT),
            'papel' => $data['papel'],
            'vendedor_id' => $data['vendedor_id'] ?? null,
            'arquiteto_id' => $data['arquiteto_id'] ?? null,
            'ativo' => $data['ativo'] ?? 1,
            'primeiro_acesso' => $data['primeiro_acesso'] ?? 1,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
