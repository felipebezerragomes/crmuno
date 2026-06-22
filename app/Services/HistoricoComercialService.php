<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\HistoricoComercial;

class HistoricoComercialService
{
    public function all(array $filters = []): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $filters['q'] = trim((string) ($filters['q'] ?? ''));
        $filters['tipo_evento'] = trim((string) ($filters['tipo_evento'] ?? ''));

        return HistoricoComercial::allWithScope($vendedorId, $filters);
    }

    public function record(
        string $tipoEvento,
        string $titulo,
        ?string $descricao,
        array $context,
        ?array $before = null,
        ?array $after = null
    ): void {
        if (empty($context['vendedor_id'])) {
            return;
        }

        HistoricoComercial::create([
            'vendedor_id' => (int) $context['vendedor_id'],
            'usuario_id' => Auth::id(),
            'negociacao_id' => $this->intOrNull($context['negociacao_id'] ?? null),
            'orcamento_id' => $this->intOrNull($context['orcamento_id'] ?? null),
            'cliente_id' => $this->intOrNull($context['cliente_id'] ?? null),
            'arquiteto_id' => $this->intOrNull($context['arquiteto_id'] ?? null),
            'escritorio_id' => $this->intOrNull($context['escritorio_id'] ?? null),
            'entidade_tipo' => $context['entidade_tipo'] ?? null,
            'entidade_id' => $this->intOrNull($context['entidade_id'] ?? null),
            'tipo_evento' => $tipoEvento,
            'titulo' => $titulo,
            'descricao' => $descricao,
            'dados_antes' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'dados_depois' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }
}
