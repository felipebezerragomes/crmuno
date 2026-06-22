<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\CirculoLancamento;
use App\Models\CirculoResumo;
use App\Models\Escritorio;

class CirculoService
{
    private CirculoResumoService $summaries;

    public function __construct()
    {
        $this->summaries = new CirculoResumoService();
    }

    public function dashboard(): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        return [
            'stats' => array_merge(CirculoResumo::stats($vendedorId), [
                'lancamentos_mes' => CirculoLancamento::launchesThisMonth($vendedorId),
            ]),
            'topArquitetos' => CirculoResumo::ranking('arquiteto', $vendedorId, 5),
            'topEscritorios' => CirculoResumo::ranking('escritorio', $vendedorId, 5),
        ];
    }

    public function ranking(string $type): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        if (in_array($type, ['arquiteto', 'escritorio'], true)) {
            return CirculoResumo::ranking($type, $vendedorId);
        }
        $rows = array_merge(
            CirculoResumo::ranking('arquiteto', $vendedorId),
            CirculoResumo::ranking('escritorio', $vendedorId)
        );
        usort($rows, static fn (array $a, array $b): int =>
            [(int) $b['pontos_validos'], (int) $b['pontos_total']] <=> [(int) $a['pontos_validos'], (int) $a['pontos_total']]
        );

        return $rows;
    }

    public function architectExtract(int $id): ?array
    {
        $architect = Arquiteto::find($id);
        if (!$architect || !Scope::canAccessVendedorResource($architect['vendedor_id'] === null ? null : (int) $architect['vendedor_id'])) {
            return null;
        }
        return [
            'entity' => $architect,
            'summary' => CirculoResumo::find('arquiteto', $id) ?? $this->emptySummary('arquiteto', $id),
            'launches' => CirculoLancamento::byEntity('arquiteto', $id),
        ];
    }

    public function officeExtract(int $id): ?array
    {
        $office = Escritorio::find($id);
        if (!$office || !Scope::canAccessVendedorResource((int) $office['vendedor_id'])) {
            return null;
        }
        $architects = array_values(array_filter(
            Arquiteto::allWithScope((int) $office['vendedor_id']),
            static fn (array $architect): bool => (int) ($architect['escritorio_id'] ?? 0) === $id
        ));
        return [
            'entity' => $office,
            'summary' => CirculoResumo::find('escritorio', $id) ?? $this->emptySummary('escritorio', $id),
            'launches' => CirculoLancamento::byEntity('escritorio', $id),
            'architects' => $architects,
        ];
    }

    public function recalculate(string $entityType, int $entityId): ?array
    {
        $data = $entityType === 'arquiteto' ? $this->architectExtract($entityId) : $this->officeExtract($entityId);
        if (!$data) {
            return null;
        }
        return $this->summaries->recalculate($entityType, $entityId);
    }

    public function recalculateAll(): int
    {
        return $this->summaries->recalculateAll();
    }

    private function emptySummary(string $type, int $id): array
    {
        return [
            'entidade_tipo' => $type,
            'entidade_id' => $id,
            'pontos_total' => 0,
            'pontos_validos' => 0,
            'pontos_expirados' => 0,
            'pontos_estornados' => 0,
            'pontos_debitos' => 0,
            'categoria_nome' => 'Sem categoria',
            'ultimo_lancamento_em' => null,
        ];
    }
}
