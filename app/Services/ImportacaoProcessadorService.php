<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Arquiteto;
use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\ImportacaoLinha;
use App\Models\Produto;
use App\Models\Vendedor;
use RuntimeException;
use Throwable;

class ImportacaoProcessadorService
{
    public function process(array $importacao, array $linhas): array
    {
        $totals = [
            'linhas_importadas' => 0,
            'linhas_atualizadas' => 0,
            'linhas_ignoradas' => (int) ($importacao['linhas_ignoradas'] ?? 0),
            'linhas_com_erro' => 0,
        ];

        foreach ($linhas as $linha) {
            try {
                $data = json_decode((string) ($linha['dados_json'] ?? '{}'), true);
                if (!is_array($data)) {
                    throw new RuntimeException('Dados normalizados invalidos.');
                }

                $result = $this->processLine((string) $importacao['tipo'], $data, $importacao);
                ImportacaoLinha::updateResult(
                    (int) $linha['id'],
                    $result['status'],
                    $result['acao'],
                    $result['entidade_tipo'],
                    $result['entidade_id'],
                    [],
                    $this->decodeJsonList($linha['avisos_json'] ?? null)
                );

                if ($result['status'] === 'importada') {
                    $totals['linhas_importadas']++;
                } elseif ($result['status'] === 'atualizada') {
                    $totals['linhas_atualizadas']++;
                }
            } catch (Throwable $exception) {
                $totals['linhas_com_erro']++;
                ImportacaoLinha::updateResult(
                    (int) $linha['id'],
                    'erro',
                    'erro',
                    (string) ($linha['entidade_tipo'] ?? $importacao['tipo']),
                    null,
                    ['geral' => $exception->getMessage()],
                    $this->decodeJsonList($linha['avisos_json'] ?? null)
                );
            }
        }

        return $totals;
    }

    private function processLine(string $type, array $data, array $importacao): array
    {
        return match ($type) {
            'vendedores' => $this->processVendedor($data),
            'escritorios' => $this->processEscritorio($data, $importacao),
            'arquitetos' => $this->processArquiteto($data, $importacao),
            'clientes' => $this->processCliente($data, $importacao),
            'produtos' => $this->processProduto($data),
            default => throw new RuntimeException('Tipo de importacao invalido.'),
        };
    }

    private function processVendedor(array $data): array
    {
        $existing = $data['email']
            ? $this->findOne('SELECT * FROM vendedores WHERE email = :email AND deletado_em IS NULL LIMIT 1', ['email' => $data['email']])
            : $this->findOne('SELECT * FROM vendedores WHERE LOWER(TRIM(nome)) = :nome AND deletado_em IS NULL ORDER BY id LIMIT 1', ['nome' => mb_strtolower((string) $data['nome'])]);

        if ($existing) {
            Vendedor::update((int) $existing['id'], $data);

            return $this->processed('atualizada', 'atualizar', 'vendedor', (int) $existing['id']);
        }

        $id = Vendedor::create($data);

        return $this->processed('importada', 'criar', 'vendedor', $id);
    }

    private function processEscritorio(array $data, array $importacao): array
    {
        $this->assertVendedorScope($data, $importacao);

        $existing = $data['email']
            ? $this->findOne('SELECT * FROM escritorios WHERE email = :email AND deletado_em IS NULL ORDER BY id LIMIT 1', ['email' => $data['email']])
            : null;

        if (!$existing) {
            $existing = $this->findOne(
                'SELECT * FROM escritorios WHERE LOWER(TRIM(nome)) = :nome AND vendedor_id = :vendedor_id AND deletado_em IS NULL ORDER BY id LIMIT 1',
                ['nome' => mb_strtolower((string) $data['nome']), 'vendedor_id' => $data['vendedor_id']]
            );
        }

        if ($existing) {
            Escritorio::update((int) $existing['id'], $data);

            return $this->processed('atualizada', 'atualizar', 'escritorio', (int) $existing['id']);
        }

        $id = Escritorio::create($data);

        return $this->processed('importada', 'criar', 'escritorio', $id);
    }

    private function processArquiteto(array $data, array $importacao): array
    {
        $this->assertVendedorScope($data, $importacao);
        $this->assertOfficeScope($data);

        $existing = $data['email']
            ? $this->findOne('SELECT * FROM arquitetos WHERE email = :email AND deletado_em IS NULL LIMIT 1', ['email' => $data['email']])
            : null;

        if (!$existing) {
            $existing = $this->findOne(
                'SELECT * FROM arquitetos WHERE LOWER(TRIM(nome)) = :nome AND vendedor_id = :vendedor_id AND deletado_em IS NULL ORDER BY id LIMIT 1',
                ['nome' => mb_strtolower((string) $data['nome']), 'vendedor_id' => $data['vendedor_id']]
            );
        }

        if ($existing) {
            $this->assertExistingVendedorScope($existing, $importacao);
            Arquiteto::update((int) $existing['id'], $data);

            return $this->processed('atualizada', 'atualizar', 'arquiteto', (int) $existing['id']);
        }

        $id = Arquiteto::create($data);

        return $this->processed('importada', 'criar', 'arquiteto', $id);
    }

    private function processCliente(array $data, array $importacao): array
    {
        $this->assertVendedorScope($data, $importacao);
        $this->assertArquitetoScope($data);

        $existing = $data['documento']
            ? $this->findOne('SELECT * FROM clientes WHERE documento = :documento AND deletado_em IS NULL ORDER BY id LIMIT 1', ['documento' => $data['documento']])
            : null;

        if (!$existing && $data['email']) {
            $existing = $this->findOne('SELECT * FROM clientes WHERE email = :email AND deletado_em IS NULL ORDER BY id LIMIT 1', ['email' => $data['email']]);
        }

        if ($existing) {
            $this->assertExistingVendedorScope($existing, $importacao);
            Cliente::update((int) $existing['id'], $data);

            return $this->processed('atualizada', 'atualizar', 'cliente', (int) $existing['id']);
        }

        $id = Cliente::create($data);

        return $this->processed('importada', 'criar', 'cliente', $id);
    }

    private function processProduto(array $data): array
    {
        $existing = $data['sku']
            ? $this->findOne('SELECT * FROM produtos WHERE sku = :sku AND deletado_em IS NULL LIMIT 1', ['sku' => $data['sku']])
            : null;

        if ($existing) {
            Produto::update((int) $existing['id'], $data);

            return $this->processed('atualizada', 'atualizar', 'produto', (int) $existing['id']);
        }

        $id = Produto::create($data);

        return $this->processed('importada', 'criar', 'produto', $id);
    }

    private function assertVendedorScope(array $data, array $importacao): void
    {
        $importacaoVendedorId = $importacao['vendedor_id'] !== null ? (int) $importacao['vendedor_id'] : null;

        if ($importacaoVendedorId !== null && (int) ($data['vendedor_id'] ?? 0) !== $importacaoVendedorId) {
            throw new RuntimeException('Linha fora da carteira da importacao.');
        }
    }

    private function assertExistingVendedorScope(array $existing, array $importacao): void
    {
        $importacaoVendedorId = $importacao['vendedor_id'] !== null ? (int) $importacao['vendedor_id'] : null;

        if ($importacaoVendedorId !== null && (int) ($existing['vendedor_id'] ?? 0) !== $importacaoVendedorId) {
            throw new RuntimeException('Registro existente esta fora da carteira da importacao.');
        }
    }

    private function assertOfficeScope(array $data): void
    {
        if (($data['escritorio_id'] ?? null) === null) {
            return;
        }

        $office = $this->findOne('SELECT * FROM escritorios WHERE id = :id AND deletado_em IS NULL LIMIT 1', ['id' => $data['escritorio_id']]);
        if (!$office || (int) $office['vendedor_id'] !== (int) $data['vendedor_id']) {
            throw new RuntimeException('Escritorio fora da carteira da linha.');
        }
    }

    private function assertArquitetoScope(array $data): void
    {
        if (($data['arquiteto_id'] ?? null) === null) {
            return;
        }

        $arquiteto = $this->findOne('SELECT * FROM arquitetos WHERE id = :id AND deletado_em IS NULL LIMIT 1', ['id' => $data['arquiteto_id']]);
        if (!$arquiteto || (int) ($arquiteto['vendedor_id'] ?? 0) !== (int) $data['vendedor_id']) {
            throw new RuntimeException('Especificador fora da carteira da linha.');
        }
    }

    private function processed(string $status, string $action, string $entityType, int $entityId): array
    {
        return [
            'status' => $status,
            'acao' => $action,
            'entidade_tipo' => $entityType,
            'entidade_id' => $entityId,
        ];
    }

    private function findOne(string $sql, array $params): ?array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row ?: null;
    }

    private function decodeJsonList(mixed $json): array
    {
        $decoded = json_decode((string) ($json ?? ''), true);

        return is_array($decoded) ? $decoded : [];
    }
}
