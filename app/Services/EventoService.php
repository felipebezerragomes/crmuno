<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Evento;
use App\Models\EventoConvite;
use App\Models\Vendedor;

class EventoService
{
    private const CATEGORIAS = ['relacionamento', 'treinamento', 'showroom', 'cafe', 'visita', 'palestra', 'campanha', 'outro'];
    private const CATEGORIAS_HTML = ['cafe_atelie', 'portas_abertas', 'atelie_vivo', 'industria_aberta', 'circuito_design', 'muno_talks', 'celebra_muno', 'outro'];
    private const CAMADAS = ['leve', 'tecnico', 'premium'];
    private const HTML_TO_LEGACY = [
        'cafe_atelie' => 'cafe',
        'portas_abertas' => 'relacionamento',
        'atelie_vivo' => 'showroom',
        'industria_aberta' => 'visita',
        'circuito_design' => 'campanha',
        'muno_talks' => 'palestra',
        'celebra_muno' => 'relacionamento',
        'outro' => 'outro',
    ];
    private const TIPOS = ['presencial', 'online', 'hibrido'];
    private const STATUS_EDITAVEIS = ['rascunho', 'agendado'];

    private HistoricoComercialService $history;
    private CirculoLancamentoService $circulo;

    public function __construct()
    {
        $this->history = new HistoricoComercialService();
        $this->circulo = new CirculoLancamentoService();
    }

    public function all(array $filters = []): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $filters['q'] = trim((string) ($filters['q'] ?? ''));
        $filters['status'] = in_array(($filters['status'] ?? ''), ['rascunho', 'agendado', 'realizado', 'cancelado'], true)
            ? $filters['status']
            : '';
        $filters['categoria'] = in_array(($filters['categoria'] ?? ''), array_merge(self::CATEGORIAS, self::CATEGORIAS_HTML), true)
            ? $filters['categoria']
            : '';

        return Evento::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Evento::find($id);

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

        $id = Evento::create($result['data']);
        $record = Evento::find($id) ?? array_merge($result['data'], ['id' => $id]);
        $this->recordHistory('evento_criado', 'Evento criado', $record['nome'] ?? null, $record, null, $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Evento nao encontrado ou fora da sua carteira.']];
        }

        if (!in_array($record['status'], self::STATUS_EDITAVEIS, true)) {
            return ['ok' => false, 'errors' => ['status' => 'Evento realizado ou cancelado nao permite edicao principal.']];
        }

        $result = $this->validate($input, $record);
        if (!$result['ok']) {
            return $result;
        }

        Evento::update($id, $result['data']);
        $after = Evento::find($id) ?? $result['data'];
        $this->recordHistory('evento_atualizado', 'Evento atualizado', $after['nome'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function cancel(int $id): array
    {
        $result = $this->transition($id, 'cancelado', self::STATUS_EDITAVEIS, 'evento_cancelado', 'Evento cancelado');
        if ($result['ok']) {
            $this->reverseEventPresencePoints($id);
        }

        return $result;
    }

    public function complete(int $id): array
    {
        return $this->transition($id, 'realizado', ['agendado'], 'evento_realizado', 'Evento realizado');
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);
        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Evento nao encontrado ou fora da sua carteira.']];
        }

        Evento::setActive($id, $active, (int) Auth::id());
        $after = Evento::find($id) ?? $record;
        $this->recordHistory('evento_atualizado', $active ? 'Evento ativado' : 'Evento desativado', $record['nome'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => []];
    }

    public function options(): array
    {
        return [
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'isAdmin' => Scope::isAdmin(),
            'categoriasHtml' => self::CATEGORIAS_HTML,
            'camadas' => self::CAMADAS,
        ];
    }

    public function recordHistory(
        string $type,
        string $title,
        ?string $description,
        array $context,
        ?array $before = null,
        ?array $after = null
    ): void {
        $context['entidade_tipo'] = 'evento';
        $context['entidade_id'] = $context['evento_id'] ?? ($context['id'] ?? null);
        $this->history->record($type, $title, $description, $context, $before, $after);
    }

    private function transition(
        int $id,
        string $status,
        array $allowedFrom,
        string $event,
        string $title
    ): array {
        $record = $this->findForCurrentUser($id);
        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Evento nao encontrado ou fora da sua carteira.']];
        }

        if (!in_array($record['status'], $allowedFrom, true)) {
            return ['ok' => false, 'errors' => ['status' => 'Status atual nao permite esta acao.']];
        }

        Evento::setStatus($id, $status, (int) Auth::id());
        $after = Evento::find($id) ?? $record;
        $this->recordHistory($event, $title, $record['nome'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => []];
    }

    private function reverseEventPresencePoints(int $eventId): void
    {
        foreach (EventoConvite::byEvento($eventId) as $invite) {
            if ($invite['presenca'] !== 'presente') {
                continue;
            }

            $this->circulo->reverseAutomaticByOrigin(
                'evento_convite',
                (int) $invite['id'],
                'Evento cancelado apos presenca pontuada.'
            );
        }
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $errors = [];
        $vendedorId = $this->intOrNull($input['vendedor_id'] ?? ($existing['vendedor_id'] ?? null));
        if (Scope::isVendedor()) {
            $vendedorId = Scope::currentVendedorIdOrFail();
        }

        if ($vendedorId === null || !Vendedor::find($vendedorId)) {
            $errors['vendedor_id'] = 'Selecione um vendedor valido.';
        }

        $status = (string) ($input['status'] ?? ($existing['status'] ?? 'rascunho'));
        if (!in_array($status, self::STATUS_EDITAVEIS, true)) {
            $errors['status'] = 'Use as acoes dedicadas para realizar ou cancelar o evento.';
        }

        $dataInicio = $this->dateTimeOrNull($input['data_inicio'] ?? ($existing['data_inicio'] ?? null), true, 'data_inicio', $errors);
        $dataFim = $this->dateTimeOrNull($input['data_fim'] ?? ($existing['data_fim'] ?? null), false, 'data_fim', $errors);
        if ($dataInicio !== null && $dataFim !== null && strtotime($dataFim) < strtotime($dataInicio)) {
            $errors['data_fim'] = 'Data final deve ser maior ou igual a data inicial.';
        }

        $categoriaHtml = $this->optionalString($input['categoria_html'] ?? ($existing['categoria_html'] ?? null));
        if ($categoriaHtml !== null && !in_array($categoriaHtml, self::CATEGORIAS_HTML, true)) {
            $errors['categoria_html'] = 'Selecione uma categoria HTML valida.';
        }

        $categoria = (string) ($input['categoria'] ?? ($existing['categoria'] ?? 'relacionamento'));
        if ($categoriaHtml !== null) {
            $categoria = self::HTML_TO_LEGACY[$categoriaHtml] ?? 'outro';
        }
        if (!in_array($categoria, self::CATEGORIAS, true)) {
            $errors['categoria'] = 'Selecione uma categoria valida.';
        }

        $camada = $this->optionalString($input['camada'] ?? ($existing['camada'] ?? null));
        if ($camada === null) {
            $camada = $this->defaultLayer($categoriaHtml, $categoria);
        }
        if (!in_array($camada, self::CAMADAS, true)) {
            $errors['camada'] = 'Selecione uma camada valida.';
        }

        $tipo = (string) ($input['tipo_evento'] ?? ($existing['tipo_evento'] ?? 'presencial'));
        if (!in_array($tipo, self::TIPOS, true)) {
            $errors['tipo_evento'] = 'Selecione um tipo de evento valido.';
        }

        $nome = trim((string) ($input['nome'] ?? ($existing['nome'] ?? '')));
        if ($nome === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        $capacidade = $this->intOrNull($input['capacidade'] ?? ($existing['capacidade'] ?? null));
        if ($capacidade !== null && $capacidade < 0) {
            $errors['capacidade'] = 'Capacidade deve ser maior ou igual a zero.';
        }

        $uf = $this->optionalString($input['uf'] ?? ($existing['uf'] ?? null));
        $uf = $uf === null ? null : mb_strtoupper($uf);
        if ($uf !== null && strlen($uf) !== 2) {
            $errors['uf'] = 'UF deve ter 2 caracteres.';
        }

        $data = [
            'vendedor_id' => $vendedorId,
            'nome' => $nome,
            'descricao' => $this->optionalString($input['descricao'] ?? ($existing['descricao'] ?? null)),
            'categoria' => $categoria,
            'categoria_html' => $categoriaHtml,
            'camada' => $camada,
            'tipo_evento' => $tipo,
            'status' => $status,
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
            'local' => $this->optionalString($input['local'] ?? ($existing['local'] ?? null)),
            'endereco' => $this->optionalString($input['endereco'] ?? ($existing['endereco'] ?? null)),
            'cidade' => $this->optionalString($input['cidade'] ?? ($existing['cidade'] ?? null)),
            'uf' => $uf,
            'publico_alvo' => $this->optionalString($input['publico_alvo'] ?? ($existing['publico_alvo'] ?? null)),
            'objetivo' => $this->optionalString($input['objetivo'] ?? ($existing['objetivo'] ?? null)),
            'capacidade' => $capacidade,
            'observacoes' => $this->optionalString($input['observacoes'] ?? ($existing['observacoes'] ?? null)),
            'custo_previsto' => $existing['custo_previsto'] ?? '0.00',
            'custo_realizado' => $existing['custo_realizado'] ?? '0.00',
            'criado_por' => $existing['criado_por'] ?? Auth::id(),
            'atualizado_por' => Auth::id(),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    private function dateTimeOrNull(mixed $value, bool $required, string $field, array &$errors): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            if ($required) {
                $errors[$field] = 'Informe uma data valida.';
            }
            return null;
        }

        $value = str_replace('T', ' ', $value);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format($format === 'Y-m-d' ? 'Y-m-d 00:00:00' : 'Y-m-d H:i:s');
            }
        }

        $errors[$field] = 'Informe uma data valida.';
        return null;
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
        return filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : -1;
    }

    private function defaultLayer(?string $categoriaHtml, string $categoria): string
    {
        return match ($categoriaHtml ?? $categoria) {
            'cafe_atelie', 'portas_abertas', 'cafe', 'visita', 'relacionamento' => 'leve',
            'atelie_vivo', 'industria_aberta', 'muno_talks', 'treinamento', 'showroom', 'palestra' => 'tecnico',
            default => 'premium',
        };
    }
}
