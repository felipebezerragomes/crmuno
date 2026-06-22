<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\Negociacao;
use App\Models\Vendedor;

class ComercialContextService
{
    private const ENTIDADES = ['negociacao', 'orcamento', 'cliente', 'arquiteto', 'escritorio', 'outro'];

    public function options(): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;

        return [
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'negociacoes' => Negociacao::allWithScope($vendedorId, ['ativo' => '1']),
            'clientes' => Cliente::activeByScope($vendedorId),
            'arquitetos' => Arquiteto::activeByScope($vendedorId),
            'escritorios' => Escritorio::activeByScope($vendedorId),
            'isAdmin' => Scope::isAdmin(),
        ];
    }

    public function prefillFromNegociacao(int $negociacaoId): array
    {
        $record = Negociacao::find($negociacaoId);

        if (!$record || !Scope::canAccessVendedorResource((int) $record['vendedor_id'])) {
            return [];
        }

        return [
            'vendedor_id' => (int) $record['vendedor_id'],
            'negociacao_id' => (int) $record['id'],
            'cliente_id' => $record['cliente_id'] !== null ? (int) $record['cliente_id'] : null,
            'arquiteto_id' => $record['arquiteto_id'] !== null ? (int) $record['arquiteto_id'] : null,
            'escritorio_id' => $record['escritorio_id'] !== null ? (int) $record['escritorio_id'] : null,
            'entidade_tipo' => 'negociacao',
            'entidade_id' => (int) $record['id'],
        ];
    }

    public function resolve(array $input, ?array $existing = null): array
    {
        $data = [
            'vendedor_id' => $this->intOrNull($input['vendedor_id'] ?? ($existing['vendedor_id'] ?? null)),
            'usuario_id' => $this->intOrNull($input['usuario_id'] ?? ($existing['usuario_id'] ?? null)),
            'negociacao_id' => $this->intOrNull($input['negociacao_id'] ?? ($existing['negociacao_id'] ?? null)),
            'cliente_id' => $this->intOrNull($input['cliente_id'] ?? ($existing['cliente_id'] ?? null)),
            'arquiteto_id' => $this->intOrNull($input['arquiteto_id'] ?? ($existing['arquiteto_id'] ?? null)),
            'escritorio_id' => $this->intOrNull($input['escritorio_id'] ?? ($existing['escritorio_id'] ?? null)),
            'entidade_tipo' => $this->optionalString($input['entidade_tipo'] ?? ($existing['entidade_tipo'] ?? null)),
            'entidade_id' => $this->intOrNull($input['entidade_id'] ?? ($existing['entidade_id'] ?? null)),
        ];
        $errors = [];

        if (Scope::isVendedor()) {
            $data['vendedor_id'] = Scope::currentVendedorIdOrFail();
        }

        if ($data['negociacao_id'] !== null) {
            $negociacao = Negociacao::find($data['negociacao_id']);

            if (!$negociacao) {
                $errors['negociacao_id'] = 'Selecione uma negociacao valida.';
            } elseif (!Scope::canAccessVendedorResource((int) $negociacao['vendedor_id'])) {
                $errors['negociacao_id'] = 'Esta negociacao esta fora da sua carteira.';
            } else {
                if ($data['vendedor_id'] === null) {
                    $data['vendedor_id'] = (int) $negociacao['vendedor_id'];
                } elseif ((int) $data['vendedor_id'] !== (int) $negociacao['vendedor_id']) {
                    $errors['negociacao_id'] = 'A negociacao precisa pertencer ao vendedor selecionado.';
                }

                $data['cliente_id'] = $data['cliente_id'] ?? ($negociacao['cliente_id'] !== null ? (int) $negociacao['cliente_id'] : null);
                $data['arquiteto_id'] = $data['arquiteto_id'] ?? ($negociacao['arquiteto_id'] !== null ? (int) $negociacao['arquiteto_id'] : null);
                $data['escritorio_id'] = $data['escritorio_id'] ?? ($negociacao['escritorio_id'] !== null ? (int) $negociacao['escritorio_id'] : null);
            }
        }

        if ($data['vendedor_id'] === null || !Vendedor::find($data['vendedor_id'])) {
            $errors['vendedor_id'] = 'Selecione um vendedor valido.';
        }

        if ($data['cliente_id'] !== null) {
            $cliente = Cliente::find($data['cliente_id']);

            if (!$cliente) {
                $errors['cliente_id'] = 'Selecione um cliente valido.';
            } elseif (!Scope::canAccessVendedorResource((int) $cliente['vendedor_id'])) {
                $errors['cliente_id'] = 'Este cliente esta fora da sua carteira.';
            } elseif ($data['vendedor_id'] !== null && (int) $cliente['vendedor_id'] !== (int) $data['vendedor_id']) {
                $errors['cliente_id'] = 'O cliente precisa pertencer ao vendedor selecionado.';
            }
        }

        if ($data['arquiteto_id'] !== null) {
            $arquiteto = Arquiteto::find($data['arquiteto_id']);

            if (!$arquiteto) {
                $errors['arquiteto_id'] = 'Selecione um especificador valido.';
            } elseif (!Scope::canAccessVendedorResource($arquiteto['vendedor_id'] !== null ? (int) $arquiteto['vendedor_id'] : null)) {
                $errors['arquiteto_id'] = 'Este especificador esta fora da sua carteira.';
            } elseif ($data['vendedor_id'] !== null && (int) $arquiteto['vendedor_id'] !== (int) $data['vendedor_id']) {
                $errors['arquiteto_id'] = 'O especificador precisa pertencer ao vendedor selecionado.';
            }
        }

        if ($data['escritorio_id'] !== null) {
            $escritorio = Escritorio::find($data['escritorio_id']);

            if (!$escritorio) {
                $errors['escritorio_id'] = 'Selecione um escritorio valido.';
            } elseif (!Scope::canAccessVendedorResource((int) $escritorio['vendedor_id'])) {
                $errors['escritorio_id'] = 'Este escritorio esta fora da sua carteira.';
            } elseif ($data['vendedor_id'] !== null && (int) $escritorio['vendedor_id'] !== (int) $data['vendedor_id']) {
                $errors['escritorio_id'] = 'O escritorio precisa pertencer ao vendedor selecionado.';
            }
        }

        if ($data['entidade_tipo'] === null) {
            [$data['entidade_tipo'], $data['entidade_id']] = $this->inferEntity($data);
        } elseif (!in_array($data['entidade_tipo'], self::ENTIDADES, true)) {
            $errors['entidade_tipo'] = 'Tipo de entidade invalido.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => $data,
        ];
    }

    private function inferEntity(array $data): array
    {
        foreach ([
            'negociacao' => 'negociacao_id',
            'cliente' => 'cliente_id',
            'arquiteto' => 'arquiteto_id',
            'escritorio' => 'escritorio_id',
        ] as $type => $field) {
            if ($data[$field] !== null) {
                return [$type, (int) $data[$field]];
            }
        }

        return [null, null];
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }
}
