<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\Evento;
use App\Models\EventoConvite;

class EventoConviteService
{
    private const TIPOS = ['arquiteto', 'escritorio', 'cliente', 'avulso'];
    private const STATUS_EDITAVEIS = ['pendente', 'convidado'];

    private EventoService $eventos;
    private CirculoLancamentoService $circulo;

    public function __construct()
    {
        $this->eventos = new EventoService();
        $this->circulo = new CirculoLancamentoService();
    }

    public function eventForCurrentUser(int $eventoId): ?array
    {
        return $this->eventos->findForCurrentUser($eventoId);
    }

    public function all(int $eventoId): array
    {
        return $this->eventForCurrentUser($eventoId) ? EventoConvite::byEvento($eventoId) : [];
    }

    public function findForCurrentUser(int $eventoId, int $id): ?array
    {
        if (!$this->eventForCurrentUser($eventoId)) {
            return null;
        }

        return EventoConvite::findForEvento($eventoId, $id);
    }

    public function create(int $eventoId, array $input): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        if (!$evento) {
            return ['ok' => false, 'errors' => ['geral' => 'Evento nao encontrado ou fora da sua carteira.']];
        }

        if (!in_array($evento['status'], ['rascunho', 'agendado'], true)) {
            return ['ok' => false, 'errors' => ['status' => 'Este evento nao permite novos convites.']];
        }

        $result = $this->validate($input, $evento);
        if (!$result['ok']) {
            return $result;
        }

        $id = EventoConvite::create($result['data']);
        $record = EventoConvite::findForEvento($eventoId, $id) ?? $result['data'];
        $this->eventos->recordHistory(
            'evento_convite_criado',
            'Convite de evento criado',
            $record['nome_convidado'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            null,
            $record
        );

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $eventoId, int $id, array $input): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoConvite::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Convite nao encontrado ou fora da sua carteira.']];
        }

        if (!in_array($record['status_convite'], self::STATUS_EDITAVEIS, true)) {
            return ['ok' => false, 'errors' => ['status_convite' => 'Somente convite pendente ou convidado pode ser editado.']];
        }

        if ($evento['status'] === 'cancelado') {
            return ['ok' => false, 'errors' => ['status' => 'Evento cancelado nao permite editar convites.']];
        }

        $result = $this->validate($input, $evento, $record);
        if (!$result['ok']) {
            return $result;
        }

        EventoConvite::update($id, $result['data']);
        $after = EventoConvite::findForEvento($eventoId, $id) ?? $result['data'];
        $this->eventos->recordHistory(
            'evento_convite_atualizado',
            'Convite de evento atualizado',
            $after['nome_convidado'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function confirm(int $eventoId, int $id): array
    {
        return $this->invitationTransition(
            $eventoId,
            $id,
            'confirmado',
            'aceitou',
            'evento_convite_confirmado',
            'Convite confirmado'
        );
    }

    public function refuse(int $eventoId, int $id): array
    {
        return $this->invitationTransition(
            $eventoId,
            $id,
            'recusado',
            'recusou',
            'evento_convite_recusado',
            'Convite recusado'
        );
    }

    public function present(int $eventoId, int $id): array
    {
        return $this->presenceTransition($eventoId, $id, 'presente', 'evento_presenca_confirmada', 'Presenca confirmada');
    }

    public function absent(int $eventoId, int $id): array
    {
        return $this->presenceTransition($eventoId, $id, 'ausente', 'evento_ausencia_confirmada', 'Ausencia confirmada');
    }

    public function setActive(int $eventoId, int $id, bool $active): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoConvite::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Convite nao encontrado ou fora da sua carteira.']];
        }

        EventoConvite::setActive($eventoId, $id, $active, (int) Auth::id());
        $after = EventoConvite::findForEvento($eventoId, $id) ?? $record;
        $this->eventos->recordHistory(
            'evento_convite_atualizado',
            $active ? 'Convite ativado' : 'Convite desativado',
            $record['nome_convidado'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        if (!$active && $record['presenca'] === 'presente') {
            $this->circulo->reverseAutomaticByOrigin(
                'evento_convite',
                $id,
                'Convite desativado apos presenca pontuada.'
            );
        }

        return ['ok' => true, 'errors' => []];
    }

    public function options(): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;

        return [
            'arquitetos' => Arquiteto::activeByScope($vendedorId),
            'escritorios' => Escritorio::activeByScope($vendedorId),
            'clientes' => Cliente::activeByScope($vendedorId),
            'isAdmin' => Scope::isAdmin(),
        ];
    }

    private function invitationTransition(
        int $eventoId,
        int $id,
        string $status,
        string $resposta,
        string $eventType,
        string $title
    ): array {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoConvite::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Convite nao encontrado ou fora da sua carteira.']];
        }

        if (!in_array($record['status_convite'], self::STATUS_EDITAVEIS, true)) {
            return ['ok' => false, 'errors' => ['status_convite' => 'Status atual nao permite esta acao.']];
        }

        if ($evento['status'] === 'cancelado') {
            return ['ok' => false, 'errors' => ['status' => 'Evento cancelado nao permite responder convites.']];
        }

        EventoConvite::setInvitationStatus($eventoId, $id, $status, $resposta, (int) Auth::id());
        $after = EventoConvite::findForEvento($eventoId, $id) ?? $record;
        $this->eventos->recordHistory(
            $eventType,
            $title,
            $record['nome_convidado'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        return ['ok' => true, 'errors' => []];
    }

    private function presenceTransition(
        int $eventoId,
        int $id,
        string $presence,
        string $eventType,
        string $title
    ): array {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoConvite::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Convite nao encontrado ou fora da sua carteira.']];
        }

        if ($record['status_convite'] !== 'confirmado') {
            return ['ok' => false, 'errors' => ['status_convite' => 'Confirme o convite antes de registrar presenca.']];
        }

        if (!in_array($evento['status'], ['agendado', 'realizado'], true)) {
            return ['ok' => false, 'errors' => ['status' => 'Presenca so pode ser registrada em evento agendado ou realizado.']];
        }

        EventoConvite::setPresence($eventoId, $id, $presence, (int) Auth::id());
        $after = EventoConvite::findForEvento($eventoId, $id) ?? $record;
        $this->eventos->recordHistory(
            $eventType,
            $title,
            $record['nome_convidado'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        if ($presence === 'presente') {
            $destination = $this->pointsDestination($record);
            if ($destination !== null) {
                $this->circulo->awardAutomaticRule(
                    $this->eventRuleCode($evento),
                    $destination['type'],
                    $destination['id'],
                    'evento_presenca',
                    'evento_convite',
                    $id,
                    null,
                    'Presenca no evento ' . (string) ($evento['nome'] ?? ('#' . $eventoId)),
                    null,
                    $evento['data_inicio'] ?? null
                );
            }
        } elseif ($record['presenca'] === 'presente') {
            $this->circulo->reverseAutomaticByOrigin(
                'evento_convite',
                $id,
                'Presenca revertida para ausencia.'
            );
        }

        return ['ok' => true, 'errors' => []];
    }

    private function pointsDestination(array $invite): ?array
    {
        if ($invite['convidado_tipo'] === 'arquiteto' && !empty($invite['arquiteto_id'])) {
            return ['type' => 'arquiteto', 'id' => (int) $invite['arquiteto_id']];
        }

        if ($invite['convidado_tipo'] === 'escritorio' && !empty($invite['escritorio_id'])) {
            return ['type' => 'escritorio', 'id' => (int) $invite['escritorio_id']];
        }

        if ($invite['convidado_tipo'] === 'cliente' && !empty($invite['cliente_id'])) {
            $client = Cliente::find((int) $invite['cliente_id']);
            if (!empty($client['arquiteto_id'])) {
                return ['type' => 'arquiteto', 'id' => (int) $client['arquiteto_id']];
            }
        }

        return null;
    }

    private function eventRuleCode(array $event): string
    {
        $layer = (string) ($event['camada'] ?? '');
        if ($layer !== '') {
            return match ($layer) {
                'leve' => 'evento_leve',
                'tecnico' => 'evento_tecnico',
                'premium' => 'evento_premium',
                default => 'evento_premium',
            };
        }

        $category = (string) ($event['categoria_html'] ?? ($event['categoria'] ?? ''));

        return match ($category) {
            'cafe_atelie', 'portas_abertas', 'cafe', 'visita', 'relacionamento' => 'evento_leve',
            'atelie_vivo', 'industria_aberta', 'muno_talks', 'treinamento', 'showroom', 'palestra' => 'evento_tecnico',
            default => 'evento_premium',
        };
    }

    private function validate(array $input, array $evento, ?array $existing = null): array
    {
        $errors = [];
        $tipo = (string) ($input['convidado_tipo'] ?? ($existing['convidado_tipo'] ?? 'arquiteto'));
        if (!in_array($tipo, self::TIPOS, true)) {
            $errors['convidado_tipo'] = 'Selecione um tipo de convidado valido.';
        }
        if (Scope::isVendedor() && $tipo === 'avulso') {
            $errors['convidado_tipo'] = 'Vendedor deve selecionar convidado da propria carteira.';
        }

        $ids = ['arquiteto_id' => null, 'escritorio_id' => null, 'cliente_id' => null];
        $nome = $this->optionalString($input['nome_convidado'] ?? ($existing['nome_convidado'] ?? null));
        $email = $this->optionalString($input['email_convidado'] ?? ($existing['email_convidado'] ?? null));
        $telefone = $this->optionalString($input['telefone_convidado'] ?? ($existing['telefone_convidado'] ?? null));
        $relatedId = null;
        $related = null;

        if (in_array($tipo, ['arquiteto', 'escritorio', 'cliente'], true)) {
            $field = $tipo . '_id';
            $relatedId = $this->intOrNull($input[$field] ?? ($existing[$field] ?? null));
            $ids[$field] = $relatedId;
            $related = match ($tipo) {
                'arquiteto' => $relatedId ? Arquiteto::find($relatedId) : null,
                'escritorio' => $relatedId ? Escritorio::find($relatedId) : null,
                'cliente' => $relatedId ? Cliente::find($relatedId) : null,
                default => null,
            };

            if (!$related) {
                $errors[$field] = 'Selecione um convidado valido.';
            } else {
                if (Scope::isVendedor() && (int) $related['vendedor_id'] !== (int) $evento['vendedor_id']) {
                    $errors[$field] = 'Convidado esta fora da sua carteira.';
                }
                $nome = (string) $related['nome'];
                $email = $this->optionalString($related['email'] ?? $email);
                $telefone = $this->optionalString($related['telefone'] ?? $telefone);
            }

            if ($relatedId !== null && EventoConvite::duplicateExists(
                (int) $evento['id'],
                $tipo,
                $relatedId,
                $existing ? (int) $existing['id'] : null
            )) {
                $errors[$field] = 'Este convidado ja esta vinculado ao evento.';
            }
        } elseif ($nome === null) {
            $errors['nome_convidado'] = 'Nome do convidado e obrigatorio.';
        }

        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email_convidado'] = 'Informe um e-mail valido.';
        }

        $status = (string) ($input['status_convite'] ?? ($existing['status_convite'] ?? 'convidado'));
        if (!in_array($status, self::STATUS_EDITAVEIS, true)) {
            $errors['status_convite'] = 'Use as acoes dedicadas para confirmar ou recusar.';
        }

        $dataConvite = $this->dateTimeOrNull(
            $input['data_convite'] ?? ($existing['data_convite'] ?? date('Y-m-d H:i:s')),
            false,
            'data_convite',
            $errors
        );

        $data = [
            'evento_id' => (int) $evento['id'],
            'vendedor_id' => (int) $evento['vendedor_id'],
            'convidado_tipo' => $tipo,
            'escritorio_id' => $ids['escritorio_id'],
            'arquiteto_id' => $ids['arquiteto_id'],
            'cliente_id' => $ids['cliente_id'],
            'nome_convidado' => $nome ?? '',
            'email_convidado' => $email,
            'telefone_convidado' => $telefone,
            'status_convite' => $status,
            'resposta' => $existing['resposta'] ?? 'sem_resposta',
            'presenca' => $existing['presenca'] ?? 'pendente',
            'data_convite' => $dataConvite,
            'data_resposta' => $existing['data_resposta'] ?? null,
            'data_presenca' => $existing['data_presenca'] ?? null,
            'observacoes' => $this->optionalString($input['observacoes'] ?? ($existing['observacoes'] ?? null)),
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
        return (int) $value;
    }
}
