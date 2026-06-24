<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$dateTime = static fn ($value): string => $value ? date('d/m/Y H:i', strtotime((string) $value)) : '-';
$editable = in_array($evento['status'], ['rascunho', 'agendado'], true);
$categoryLabels = [
    'cafe_atelie' => 'Café no Ateliê',
    'portas_abertas' => 'Portas Abertas Munó',
    'atelie_vivo' => 'Ateliê Vivo',
    'industria_aberta' => 'Indústria Aberta',
    'circuito_design' => 'Circuito Design Munó',
    'muno_talks' => 'Munó Talks',
    'celebra_muno' => 'Celebra Munó',
    'relacionamento' => 'Relacionamento',
    'treinamento' => 'Treinamento',
    'showroom' => 'Showroom',
    'cafe' => 'Café',
    'visita' => 'Visita',
    'palestra' => 'Palestra',
    'campanha' => 'Campanha',
    'outro' => 'Outro',
];
$layerLabels = ['leve' => 'Leve / Traço', 'tecnico' => 'Técnico / experiência', 'premium' => 'Premium / estratégico'];
$statusLabels = ['rascunho' => 'Rascunho', 'agendado' => 'Agendado', 'realizado' => 'Realizado', 'cancelado' => 'Cancelado'];
$costCategoryLabels = [
    'alimentacao' => 'Alimentação',
    'materiais' => 'Materiais',
    'estrutura' => 'Estrutura',
    'equipe' => 'Equipe',
    'foto_video_brindes' => 'Foto, vídeo e brindes',
    'outros' => 'Outros',
    'espaco' => 'Espaço',
    'buffet' => 'Buffet',
    'decoracao' => 'Decoração',
    'brindes' => 'Brindes',
    'transporte' => 'Transporte',
    'midia' => 'Mídia',
];
$costStatusLabels = ['previsto' => 'Cotado', 'aprovado' => 'Fechado', 'realizado' => 'Fechado realizado', 'cancelado' => 'Cancelado'];
$categoryLabel = $categoryLabels[$evento['categoria_html'] ?? ''] ?? ($categoryLabels[$evento['categoria'] ?? ''] ?? (string) ($evento['categoria'] ?? '-'));
?>
<section class="page-header">
    <div>
        <h1><?= $safe($evento['nome']) ?></h1>
        <p><?= $safe($categoryLabel) ?> - <?= $safe($evento['vendedor_nome']) ?></p>
    </div>
    <div class="actions">
        <a class="button button--muted" href="/eventos">Voltar</a>
        <?php if ($editable && $canUpdate): ?>
            <a class="button" href="/eventos/<?= (int) $evento['id'] ?>/editar">Editar</a>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Resumo</h2>
        <span class="badge <?= $evento['status'] === 'realizado' ? 'badge--success' : ($evento['status'] === 'cancelado' ? 'badge--danger' : '') ?>"><?= $safe($statusLabels[$evento['status']] ?? $evento['status']) ?></span>
    </div>
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item"><div class="info-item__label">Convites</div><div class="info-item__value"><?= (int) $convitesResumo['total'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Confirmados</div><div class="info-item__value"><?= (int) $convitesResumo['confirmados'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Presentes</div><div class="info-item__value"><?= (int) $convitesResumo['presentes'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Ausentes</div><div class="info-item__value"><?= (int) $convitesResumo['ausentes'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Capacidade</div><div class="info-item__value"><?= $safe($evento['capacidade']) ?></div></div>
            <div class="info-item"><div class="info-item__label">Total cotado</div><div class="info-item__value"><?= $safe($money($evento['custo_previsto'])) ?></div></div>
            <div class="info-item"><div class="info-item__label">Total fechado</div><div class="info-item__value"><?= $safe($money($evento['custo_realizado'])) ?></div></div>
            <div class="info-item"><div class="info-item__label">Camada</div><div class="info-item__value"><?= $safe($layerLabels[$evento['camada'] ?? ''] ?? '-') ?></div></div>
            <div class="info-item"><div class="info-item__label">Ativo</div><div class="info-item__value"><?= (int) $evento['ativo'] === 1 ? 'Sim' : 'Nao' ?></div></div>
        </div>
    </div>
</section>

<section class="detail-grid">
    <article class="panel">
        <div class="panel__header"><h2 class="panel__title">Agenda e local</h2></div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Inicio</dt><dd><?= $safe($dateTime($evento['data_inicio'])) ?></dd></div>
                <div><dt>Fim</dt><dd><?= $safe($dateTime($evento['data_fim'])) ?></dd></div>
                <div><dt>Formato</dt><dd><?= $safe($evento['tipo_evento']) ?></dd></div>
                <div><dt>Local</dt><dd><?= $safe($evento['local']) ?></dd></div>
                <div><dt>Endereco</dt><dd><?= $safe($evento['endereco']) ?></dd></div>
                <div><dt>Cidade/UF</dt><dd><?= $safe(trim(($evento['cidade'] ?? '') . (($evento['uf'] ?? '') ? '/' . $evento['uf'] : '')) ?: null) ?></dd></div>
            </dl>
        </div>
    </article>
    <article class="panel">
        <div class="panel__header"><h2 class="panel__title">Planejamento</h2></div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Publico-alvo</dt><dd><?= $safe($evento['publico_alvo']) ?></dd></div>
                <div><dt>Objetivo</dt><dd><?= nl2br($safe($evento['objetivo'])) ?></dd></div>
                <div><dt>Descricao</dt><dd><?= nl2br($safe($evento['descricao'])) ?></dd></div>
                <div><dt>Observacoes</dt><dd><?= nl2br($safe($evento['observacoes'])) ?></dd></div>
            </dl>
        </div>
    </article>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Convites</h2>
        <div class="actions">
            <a class="button button--small button--muted" href="/eventos/<?= (int) $evento['id'] ?>/convites">Gerir convites</a>
            <?php if ($canCreateInvite && in_array($evento['status'], ['rascunho', 'agendado'], true)): ?>
                <a class="button button--small" href="/eventos/<?= (int) $evento['id'] ?>/convites/novo">Novo convite</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Convidado</th><th>Tipo</th><th>Status</th><th>Resposta</th><th>Presenca</th></tr></thead>
            <tbody>
                <?php foreach ($convites as $convite): ?>
                    <tr>
                        <td><?= $safe($convite['nome_convidado']) ?></td>
                        <td><?= $safe($convite['convidado_tipo']) ?></td>
                        <td><?= $safe($convite['status_convite']) ?></td>
                        <td><?= $safe($convite['resposta']) ?></td>
                        <td><?= $safe($convite['presenca']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($convites)): ?><tr><td colspan="5" class="empty-state">Nenhum convite registrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Custos</h2>
        <div class="actions">
            <a class="button button--small button--muted" href="/eventos/<?= (int) $evento['id'] ?>/orcamento">Gerir custos</a>
            <?php if ($canCreateCost && $evento['status'] !== 'cancelado'): ?>
                <a class="button button--small" href="/eventos/<?= (int) $evento['id'] ?>/orcamento/novo">Novo custo</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Categoria</th><th>Descricao</th><th>Fornecedor</th><th>Cotado</th><th>Fechado</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($custos as $custo): ?>
                    <tr>
                        <td><?= $safe($costCategoryLabels[$custo['categoria']] ?? $custo['categoria']) ?></td>
                        <td><?= $safe($custo['descricao']) ?></td>
                        <td><?= $safe($custo['fornecedor']) ?></td>
                        <td><?= $safe($money($custo['valor_previsto'])) ?></td>
                        <td><?= $safe($money($custo['valor_realizado'])) ?></td>
                        <td><?= $safe($costStatusLabels[$custo['status']] ?? $custo['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($custos)): ?><tr><td colspan="6" class="empty-state">Nenhum custo registrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header"><h2 class="panel__title">Historico</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Data</th><th>Evento</th><th>Titulo</th><th>Descricao</th><th>Usuario</th></tr></thead>
            <tbody>
                <?php foreach ($historicos as $historico): ?>
                    <tr>
                        <td><?= $safe($historico['criado_em']) ?></td>
                        <td><?= $safe($historico['tipo_evento']) ?></td>
                        <td><?= $safe($historico['titulo']) ?></td>
                        <td><?= $safe($historico['descricao']) ?></td>
                        <td><?= $safe($historico['usuario_nome']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($historicos)): ?><tr><td colspan="5" class="empty-state">Nenhum historico registrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header"><h2 class="panel__title">Acoes</h2></div>
    <div class="panel__body">
        <div class="action-grid">
            <?php if ($evento['status'] === 'agendado' && $canComplete): ?>
                <form method="post" action="/eventos/<?= (int) $evento['id'] ?>/realizar" class="stack-form">
                    <?= Csrf::field() ?><button class="button" type="submit">Marcar como realizado</button>
                </form>
            <?php endif; ?>
            <?php if ($editable && $canCancel): ?>
                <form method="post" action="/eventos/<?= (int) $evento['id'] ?>/cancelar" class="stack-form">
                    <?= Csrf::field() ?><button class="button button--danger" type="submit">Cancelar evento</button>
                </form>
            <?php endif; ?>
            <?php if ($canDeactivate): ?>
                <form method="post" action="/eventos/<?= (int) $evento['id'] ?>/<?= (int) $evento['ativo'] === 1 ? 'desativar' : 'ativar' ?>" class="stack-form">
                    <?= Csrf::field() ?><button class="button button--muted" type="submit"><?= (int) $evento['ativo'] === 1 ? 'Desativar evento' : 'Ativar evento' ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
