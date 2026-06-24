<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$dateTime = static fn ($value): string => $value ? date('d/m/Y H:i', strtotime((string) $value)) : '-';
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
$layerLabels = ['leve' => 'Leve', 'tecnico' => 'Técnico', 'premium' => 'Premium'];
$statusLabels = ['rascunho' => 'Rascunho', 'agendado' => 'Agendado', 'realizado' => 'Realizado', 'cancelado' => 'Cancelado'];
$categoryLabel = static fn (array $evento): string => $categoryLabels[$evento['categoria_html'] ?? ''] ?? ($categoryLabels[$evento['categoria'] ?? ''] ?? (string) ($evento['categoria'] ?? '-'));
?>
<section class="page-header">
    <div>
        <h1>Eventos</h1>
        <p>Agenda, convites, presenças e custos da carteira comercial.</p>
    </div>
    <?php if ($canCreate): ?>
        <a class="button" href="/eventos/novo">Novo evento</a>
    <?php endif; ?>
</section>

<section class="toolbar">
    <form method="get" action="/eventos" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por nome, local, cidade ou vendedor">
        <select name="status" aria-label="Status">
            <option value="">Todos os status</option>
            <?php foreach (['rascunho', 'agendado', 'realizado', 'cancelado'] as $status): ?>
                <option value="<?= $safe($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= $safe($status) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="categoria" aria-label="Categoria">
            <option value="">Todas as categorias</option>
            <?php foreach (['cafe_atelie', 'portas_abertas', 'atelie_vivo', 'industria_aberta', 'circuito_design', 'muno_talks', 'celebra_muno', 'outro'] as $categoria): ?>
                <option value="<?= $safe($categoria) ?>" <?= ($filters['categoria'] ?? '') === $categoria ? 'selected' : '' ?>><?= $safe($categoryLabels[$categoria] ?? $categoria) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="ativo" aria-label="Ativo">
            <option value="">Ativos e inativos</option>
            <option value="1" <?= ($filters['ativo'] ?? '') === '1' ? 'selected' : '' ?>>Ativos</option>
            <option value="0" <?= ($filters['ativo'] ?? '') === '0' ? 'selected' : '' ?>>Inativos</option>
        </select>
        <button class="button button--muted" type="submit">Filtrar</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Evento</th>
                    <th>Vendedor</th>
                    <th>Categoria</th>
                    <th>Camada</th>
                    <th>Formato</th>
                    <th>Início</th>
                    <th>Local</th>
                    <th>Status</th>
                    <th>Convites</th>
                    <th>Confirmados</th>
                    <th>Presentes</th>
                    <th>Total cotado</th>
                    <th>Total fechado</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($eventos as $evento): ?>
                    <tr>
                        <td><a href="/eventos/<?= (int) $evento['id'] ?>"><?= $safe($evento['nome']) ?></a></td>
                        <td><?= $safe($evento['vendedor_nome']) ?></td>
                        <td><?= $safe($categoryLabel($evento)) ?></td>
                        <td><?= $safe($layerLabels[$evento['camada'] ?? ''] ?? '-') ?></td>
                        <td><?= $safe($evento['tipo_evento']) ?></td>
                        <td><?= $safe($dateTime($evento['data_inicio'])) ?></td>
                        <td><?= $safe(trim(($evento['local'] ?? '') . (($evento['cidade'] ?? '') ? ' - ' . $evento['cidade'] : '')) ?: null) ?></td>
                        <td>
                            <span class="badge <?= $evento['status'] === 'realizado' ? 'badge--success' : ($evento['status'] === 'cancelado' ? 'badge--danger' : '') ?>"><?= $safe($statusLabels[$evento['status']] ?? $evento['status']) ?></span>
                            <?php if ((int) $evento['ativo'] !== 1): ?><span class="badge badge--danger">Inativo</span><?php endif; ?>
                        </td>
                        <td><?= (int) $evento['convites_total'] ?></td>
                        <td><?= (int) $evento['confirmados_total'] ?></td>
                        <td><?= (int) $evento['presentes_total'] ?></td>
                        <td><?= $safe($money($evento['custo_previsto'])) ?></td>
                        <td><?= $safe($money($evento['custo_realizado'])) ?></td>
                        <td><a class="button button--small button--muted" href="/eventos/<?= (int) $evento['id'] ?>">Abrir</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($eventos)): ?>
                    <tr><td colspan="14" class="empty-state">Nenhum evento encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
