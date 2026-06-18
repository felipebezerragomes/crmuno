<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Scope;
use App\Models\FunilEtapa;
use App\Models\Negociacao;

class FunilService
{
    public function board(): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $etapas = FunilEtapa::active();
        $negociacoes = Negociacao::allForFunil($vendedorId);
        $columns = [];

        foreach ($etapas as $etapa) {
            $columns[(int) $etapa['id']] = [
                'etapa' => $etapa,
                'negociacoes' => [],
                'valor' => 0.0,
            ];
        }

        foreach ($negociacoes as $negociacao) {
            $etapaId = (int) $negociacao['etapa_id'];

            if (!isset($columns[$etapaId])) {
                continue;
            }

            $columns[$etapaId]['negociacoes'][] = $negociacao;
            $columns[$etapaId]['valor'] += (float) ($negociacao['valor_estimado'] ?? 0);
        }

        return [
            'columns' => array_values($columns),
            'stats' => Negociacao::stats($vendedorId),
            'etapasAbertas' => FunilEtapa::activeForNegotiation(),
        ];
    }
}
