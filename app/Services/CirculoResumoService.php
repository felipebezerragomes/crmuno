<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Arquiteto;
use App\Models\CirculoCategoria;
use App\Models\CirculoLancamento;
use App\Models\CirculoResumo;
use App\Models\Escritorio;

class CirculoResumoService
{
    public function recalculate(string $entityType, int $entityId): ?array
    {
        $entity = $this->entity($entityType, $entityId);
        if (!$entity || empty($entity['vendedor_id'])) {
            return null;
        }
        $summary = CirculoLancamento::summaryForEntity($entityType, $entityId);
        $validPoints = (int) ($summary['pontos_validos'] ?? 0);
        $category = CirculoCategoria::findForPoints($validPoints);
        CirculoResumo::upsert([
            'vendedor_id' => (int) $entity['vendedor_id'],
            'entidade_tipo' => $entityType,
            'entidade_id' => $entityId,
            'pontos_total' => (int) ($summary['pontos_total'] ?? 0),
            'pontos_validos' => $validPoints,
            'pontos_expirados' => (int) ($summary['pontos_expirados'] ?? 0),
            'pontos_estornados' => (int) ($summary['pontos_estornados'] ?? 0),
            'pontos_debitos' => (int) ($summary['pontos_debitos'] ?? 0),
            'categoria_id' => $category['id'] ?? null,
            'ultimo_lancamento_em' => $summary['ultimo_lancamento_em'] ?? null,
        ]);

        return CirculoResumo::find($entityType, $entityId);
    }

    public function recalculateAll(): int
    {
        $count = 0;
        foreach (CirculoLancamento::participants() as $participant) {
            if ($this->recalculate((string) $participant['entidade_tipo'], (int) $participant['entidade_id'])) {
                $count++;
            }
        }

        return $count;
    }

    private function entity(string $type, int $id): ?array
    {
        return match ($type) {
            'arquiteto' => Arquiteto::find($id),
            'escritorio' => Escritorio::find($id),
            default => null,
        };
    }
}
