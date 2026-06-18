<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\FunilEtapa;
use App\Models\Negociacao;
use App\Models\Vendedor;

class NegociacaoService
{
    private const TEMPERATURAS = ['fria', 'morna', 'quente'];

    private HistoricoComercialService $history;

    public function __construct()
    {
        $this->history = new HistoricoComercialService();
    }

    public function all(array $filters = []): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $filters['q'] = trim((string) ($filters['q'] ?? ''));
        $filters['status'] = in_array(($filters['status'] ?? ''), ['aberta', 'ganha', 'perdida'], true)
            ? $filters['status']
            : '';

        return Negociacao::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Negociacao::find($id);

        if (!$record || !Scope::canAccessVendedorResource((int) $record['vendedor_id'])) {
            return null;
        }

        return $record;
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);

        if (!$result['ok']) {
            return $result;
        }

        $id = Negociacao::create($result['data']);
        $record = Negociacao::find($id) ?? $result['data'];
        $this->history->record('negociacao_criada', 'Negociacao criada', $record['titulo'] ?? null, $record, null, $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Negociacao nao encontrada ou fora da sua carteira.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        Negociacao::update($id, $result['data']);
        $after = Negociacao::find($id) ?? $result['data'];
        $this->history->record('negociacao_atualizada', 'Negociacao atualizada', $after['titulo'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function changeStage(int $id, int $etapaId): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Negociacao nao encontrada ou fora da sua carteira.']];
        }

        if ($record['status'] !== 'aberta') {
            return ['ok' => false, 'errors' => ['status' => 'Reabra a negociacao antes de mudar a etapa.']];
        }

        $etapa = FunilEtapa::find($etapaId);

        if (!$etapa || (int) $etapa['ativo'] !== 1) {
            return ['ok' => false, 'errors' => ['etapa_id' => 'Selecione uma etapa ativa.']];
        }

        if (in_array($etapa['codigo'], ['ganho', 'perdido'], true)) {
            return ['ok' => false, 'errors' => ['etapa_id' => 'Use as acoes de ganhar ou perder para encerrar.']];
        }

        Negociacao::changeStage($id, $etapaId, (int) Auth::id());
        $after = Negociacao::find($id) ?? $record;
        $this->history->record(
            'etapa_alterada',
            'Etapa alterada',
            'Nova etapa: ' . ($etapa['nome'] ?? ''),
            $after,
            $record,
            $after
        );

        return ['ok' => true, 'errors' => []];
    }

    public function closeWon(int $id): array
    {
        return $this->close($id, 'ganho', null);
    }

    public function closeLost(int $id, ?string $motivo): array
    {
        $motivo = $this->optionalString($motivo);

        if ($motivo === null) {
            return ['ok' => false, 'errors' => ['motivo_perda' => 'Informe o motivo da perda.']];
        }

        return $this->close($id, 'perdido', $motivo);
    }

    public function reopen(int $id): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Negociacao nao encontrada ou fora da sua carteira.']];
        }

        if ($record['status'] === 'aberta') {
            return ['ok' => false, 'errors' => ['status' => 'Negociacao ja esta aberta.']];
        }

        $etapa = FunilEtapa::firstOpenStage();

        if (!$etapa) {
            return ['ok' => false, 'errors' => ['etapa_id' => 'Nenhuma etapa aberta ativa encontrada.']];
        }

        Negociacao::reopen($id, (int) $etapa['id'], (int) Auth::id());
        $after = Negociacao::find($id) ?? $record;
        $this->history->record('negociacao_reaberta', 'Negociacao reaberta', $after['titulo'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Negociacao nao encontrada ou fora da sua carteira.']];
        }

        Negociacao::setActive($id, $active, (int) Auth::id());

        return ['ok' => true, 'errors' => []];
    }

    public function stats(): array
    {
        return Negociacao::stats(Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null);
    }

    private function close(int $id, string $codigoEtapa, ?string $motivo): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Negociacao nao encontrada ou fora da sua carteira.']];
        }

        if ($record['status'] !== 'aberta') {
            return ['ok' => false, 'errors' => ['status' => 'Negociacao ja esta encerrada.']];
        }

        $etapa = FunilEtapa::findByCodigo($codigoEtapa);

        if (!$etapa || (int) $etapa['ativo'] !== 1) {
            return ['ok' => false, 'errors' => ['etapa_id' => 'Etapa final nao encontrada.']];
        }

        Negociacao::close($id, [
            'etapa_id' => (int) $etapa['id'],
            'status' => $codigoEtapa === 'ganho' ? 'ganha' : 'perdida',
            'resultado' => $codigoEtapa === 'ganho' ? 'Ganha' : 'Perdida',
            'motivo_perda' => $motivo,
            'probabilidade' => $codigoEtapa === 'ganho' ? 100 : 0,
            'atualizado_por' => (int) Auth::id(),
        ]);
        $after = Negociacao::find($id) ?? $record;
        $this->history->record(
            $codigoEtapa === 'ganho' ? 'negociacao_ganha' : 'negociacao_perdida',
            $codigoEtapa === 'ganho' ? 'Negociacao ganha' : 'Negociacao perdida',
            $motivo,
            $after,
            $record,
            $after
        );

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $userId = (int) Auth::id();
        $status = (string) ($existing['status'] ?? 'aberta');
        $data = [
            'vendedor_id' => $this->intOrNull($input['vendedor_id'] ?? ($existing['vendedor_id'] ?? null)),
            'cliente_id' => $this->intOrNull($input['cliente_id'] ?? ($existing['cliente_id'] ?? null)),
            'arquiteto_id' => $this->intOrNull($input['arquiteto_id'] ?? ($existing['arquiteto_id'] ?? null)),
            'escritorio_id' => $this->intOrNull($input['escritorio_id'] ?? ($existing['escritorio_id'] ?? null)),
            'etapa_id' => $this->intOrNull($input['etapa_id'] ?? ($existing['etapa_id'] ?? null)),
            'titulo' => trim((string) ($input['titulo'] ?? ($existing['titulo'] ?? ''))),
            'descricao' => $this->optionalString($input['descricao'] ?? ($existing['descricao'] ?? null)),
            'valor_estimado' => null,
            'probabilidade' => (int) ($input['probabilidade'] ?? ($existing['probabilidade'] ?? 0)),
            'origem' => $this->optionalString($input['origem'] ?? ($existing['origem'] ?? null)),
            'temperatura' => (string) ($input['temperatura'] ?? ($existing['temperatura'] ?? 'morna')),
            'status' => $status,
            'resultado' => $existing['resultado'] ?? null,
            'motivo_perda' => $existing['motivo_perda'] ?? null,
            'data_abertura' => trim((string) ($input['data_abertura'] ?? ($existing['data_abertura'] ?? date('Y-m-d')))),
            'data_previsao_fechamento' => $this->optionalString($input['data_previsao_fechamento'] ?? ($existing['data_previsao_fechamento'] ?? null)),
            'encerrada_em' => $existing['encerrada_em'] ?? null,
            'criado_por' => $existing['criado_por'] ?? $userId,
            'atualizado_por' => $userId,
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];
        $errors = [];
        $cliente = null;
        $arquiteto = null;

        if (Scope::isVendedor()) {
            $data['vendedor_id'] = Scope::currentVendedorIdOrFail();
        }

        $money = $this->moneyOrNull($input['valor_estimado'] ?? ($existing['valor_estimado'] ?? null));
        if ($money['error'] !== null) {
            $errors['valor_estimado'] = $money['error'];
        }
        $data['valor_estimado'] = $money['value'];

        if ($data['vendedor_id'] === null || !Vendedor::find($data['vendedor_id'])) {
            $errors['vendedor_id'] = 'Selecione um vendedor valido.';
        }

        if ($data['cliente_id'] === null) {
            $errors['cliente_id'] = 'Selecione um cliente.';
        } else {
            $cliente = Cliente::find($data['cliente_id']);

            if (!$cliente) {
                $errors['cliente_id'] = 'Selecione um cliente valido.';
            } elseif (!Scope::canAccessVendedorResource((int) $cliente['vendedor_id'])) {
                $errors['cliente_id'] = 'Este cliente esta fora da sua carteira.';
            } elseif ($data['vendedor_id'] !== null && (int) $cliente['vendedor_id'] !== (int) $data['vendedor_id']) {
                $errors['cliente_id'] = 'O cliente precisa pertencer ao vendedor selecionado.';
            } elseif ($data['arquiteto_id'] === null && $cliente['arquiteto_id'] !== null) {
                $data['arquiteto_id'] = (int) $cliente['arquiteto_id'];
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
            } elseif ($data['escritorio_id'] === null && $arquiteto['escritorio_id'] !== null) {
                $data['escritorio_id'] = (int) $arquiteto['escritorio_id'];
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

        if ($data['etapa_id'] === null) {
            $etapaInicial = FunilEtapa::firstOpenStage();
            $data['etapa_id'] = $etapaInicial ? (int) $etapaInicial['id'] : null;
        }

        $etapa = $data['etapa_id'] !== null ? FunilEtapa::find($data['etapa_id']) : null;

        if (!$etapa || (int) $etapa['ativo'] !== 1) {
            $errors['etapa_id'] = 'Selecione uma etapa ativa.';
        } elseif ($data['status'] === 'aberta' && in_array($etapa['codigo'], ['ganho', 'perdido'], true)) {
            $errors['etapa_id'] = 'Use as acoes de ganhar ou perder para etapas finais.';
        }

        if ($data['titulo'] === '' && $cliente) {
            $data['titulo'] = 'Negociacao - ' . $cliente['nome'];
        }

        if ($data['titulo'] === '') {
            $errors['titulo'] = 'Titulo e obrigatorio.';
        }

        if ($data['probabilidade'] < 0 || $data['probabilidade'] > 100) {
            $errors['probabilidade'] = 'Probabilidade deve ficar entre 0 e 100.';
        }

        if (!in_array($data['temperatura'], self::TEMPERATURAS, true)) {
            $errors['temperatura'] = 'Selecione uma temperatura valida.';
        }

        if (!$this->validDate($data['data_abertura'])) {
            $errors['data_abertura'] = 'Data de abertura invalida.';
        }

        if ($data['data_previsao_fechamento'] !== null && !$this->validDate($data['data_previsao_fechamento'])) {
            $errors['data_previsao_fechamento'] = 'Data prevista invalida.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => $data,
        ];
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

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function moneyOrNull(mixed $value): array
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return ['value' => null, 'error' => null];
        }

        $value = str_replace(['R$', ' '], '', $value);

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        if (!is_numeric($value) || (float) $value < 0) {
            return ['value' => null, 'error' => 'Valor estimado deve ser um numero positivo.'];
        }

        return ['value' => number_format((float) $value, 2, '.', ''), 'error' => null];
    }
}
