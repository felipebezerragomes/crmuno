<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$number = static fn ($value): string => number_format((float) ($value ?? 0), 0, ',', '.');
$percent = static fn ($value): string => number_format((float) ($value ?? 0), 1, ',', '.') . '%';
$visible = static fn (string $section): bool => in_array($section, $sections, true);

$labels = [
    'resposta' => [
        'sem_resposta' => 'Pendente',
        'aceitou' => 'Positiva',
        'recusou' => 'Negativa',
        'remarcar' => 'Pendente / remarcar',
        'outro' => 'Pendente / outro',
    ],
    'eventos' => [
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
    ],
    'camada' => [
        'leve' => 'Leve / Traço',
        'tecnico' => 'Técnico / experiência',
        'premium' => 'Premium / estratégico',
        'nao_informada' => 'Não informada',
    ],
    'orcamento' => [
        'rascunho' => 'Em elaboração',
        'enviado' => 'Emitido',
        'aprovado' => 'Venda / aprovado',
        'recusado' => 'Recusado',
        'cancelado' => 'Cancelado',
    ],
];
$label = static fn (?string $group, $value): string => $labels[$group][$value] ?? ucfirst(str_replace('_', ' ', (string) $value));
?>
<section class="page-header">
    <div>
        <h1>Relatórios</h1>
        <p>Leitura consolidada do comercial, reuniões, orçamentos, eventos e Círculo Munó.</p>
    </div>
</section>

<section class="toolbar">
    <form method="get" action="/relatorios" class="search-form search-form--wide">
        <select name="tipo" aria-label="Tipo de relatório">
            <?php foreach ([
                'completo' => 'Completo',
                'comercial' => 'Comercial',
                'tentativas' => 'Tentativas',
                'reunioes' => 'Reuniões',
                'orcamentos' => 'Orçamentos',
                'eventos' => 'Eventos',
                'circulo' => 'Círculo Munó',
            ] as $value => $text): ?>
                <option value="<?= $safe($value) ?>" <?= ($filters['tipo'] ?? 'completo') === $value ? 'selected' : '' ?>><?= $safe($text) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="inicio" value="<?= $safe($filters['inicio'] ?? '') ?>" aria-label="Início">
        <input type="date" name="fim" value="<?= $safe($filters['fim'] ?? '') ?>" aria-label="Fim">
        <?php if ($isAdmin): ?>
            <select name="vendedor_id" aria-label="Vendedor">
                <option value="">Todos os vendedores</option>
                <?php foreach ($vendedores as $vendedor): ?>
                    <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($filters['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>><?= $safe($vendedor['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button class="button button--muted" type="submit">Filtrar</button>
    </form>
</section>

<?php if ($visible('comercial')): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Comercial</h2></div>
        <div class="panel__body">
            <div class="metric-grid">
                <a class="metric-card" href="/negociacoes"><span>Negociações</span><strong><?= $number($comercial['summary']['total']) ?></strong></a>
                <a class="metric-card" href="/negociacoes?status=aberta"><span>Abertas</span><strong><?= $number($comercial['summary']['abertas']) ?></strong></a>
                <a class="metric-card" href="/negociacoes?status=ganha"><span>Ganhas</span><strong><?= $number($comercial['summary']['ganhas']) ?></strong></a>
                <a class="metric-card" href="/negociacoes?status=perdida"><span>Perdidas</span><strong><?= $number($comercial['summary']['perdidas']) ?></strong></a>
                <a class="metric-card" href="/negociacoes"><span>Conversão fechada</span><strong><?= $percent($comercial['summary']['conversao']) ?></strong></a>
                <a class="metric-card" href="/negociacoes?status=aberta"><span>Valor aberto</span><strong class="metric-card__money"><?= $money($comercial['summary']['valor_aberto']) ?></strong></a>
                <a class="metric-card" href="/negociacoes?status=ganha"><span>Valor ganho</span><strong class="metric-card__money"><?= $money($comercial['summary']['valor_ganho']) ?></strong></a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($visible('tentativas')): ?>
    <section class="detail-grid">
        <article class="panel">
            <div class="panel__header"><h2 class="panel__title">Tentativas de reunião</h2></div>
            <div class="panel__body">
                <div class="info-grid">
                    <div class="info-item"><div class="info-item__label">Total</div><div class="info-item__value"><?= $number($tentativas['summary']['total']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Positivas</div><div class="info-item__value"><?= $number($tentativas['summary']['positivas']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Negativas</div><div class="info-item__value"><?= $number($tentativas['summary']['negativas']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Pendentes</div><div class="info-item__value"><?= $number($tentativas['summary']['pendentes']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Geraram reunião</div><div class="info-item__value"><?= $number($tentativas['summary']['geraram_reuniao']) ?></div></div>
                </div>
            </div>
        </article>
        <article class="panel">
            <div class="panel__header"><h2 class="panel__title">Respostas</h2></div>
            <div class="table-wrap">
                <table class="data-table"><thead><tr><th>Resposta</th><th>Total</th></tr></thead><tbody>
                    <?php foreach ($tentativas['by_resposta'] as $row): ?><tr><td><?= $safe($label('resposta', $row['label'])) ?></td><td><?= $number($row['total']) ?></td></tr><?php endforeach; ?>
                    <?php if (empty($tentativas['by_resposta'])): ?><tr><td colspan="2" class="empty-state">Sem dados no período.</td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </article>
    </section>
<?php endif; ?>

<?php if ($visible('reunioes')): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Reuniões</h2></div>
        <div class="panel__body">
            <div class="metric-grid">
                <a class="metric-card" href="/reunioes"><span>Total</span><strong><?= $number($reunioes['summary']['total']) ?></strong></a>
                <a class="metric-card" href="/reunioes?status=agendada"><span>Agenda</span><strong><?= $number($reunioes['summary']['agenda']) ?></strong></a>
                <a class="metric-card" href="/reunioes?status=realizada"><span>Realizadas</span><strong><?= $number($reunioes['summary']['realizadas']) ?></strong></a>
                <a class="metric-card" href="/reunioes?status=cancelada"><span>Canceladas</span><strong><?= $number($reunioes['summary']['canceladas']) ?></strong></a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($visible('orcamentos')): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Orçamentos</h2></div>
        <div class="panel__body">
            <div class="metric-grid">
                <a class="metric-card" href="/orcamentos"><span>Total</span><strong><?= $number($orcamentos['summary']['total']) ?></strong></a>
                <a class="metric-card" href="/orcamentos?status=enviado"><span>Emitidos</span><strong><?= $number($orcamentos['summary']['emitidos']) ?></strong></a>
                <a class="metric-card" href="/orcamentos?status=aprovado"><span>Vendas aprovadas</span><strong><?= $number($orcamentos['summary']['aprovados']) ?></strong></a>
                <a class="metric-card" href="/orcamentos"><span>Valor total</span><strong class="metric-card__money"><?= $money($orcamentos['summary']['valor_total']) ?></strong></a>
                <a class="metric-card" href="/orcamentos?status=aprovado"><span>Valor aprovado</span><strong class="metric-card__money"><?= $money($orcamentos['summary']['valor_aprovado']) ?></strong></a>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table"><thead><tr><th>Status</th><th>Total</th><th>Valor</th></tr></thead><tbody>
                <?php foreach ($orcamentos['by_status'] as $row): ?><tr><td><?= $safe($label('orcamento', $row['label'])) ?></td><td><?= $number($row['total']) ?></td><td><?= $money($row['valor']) ?></td></tr><?php endforeach; ?>
                <?php if (empty($orcamentos['by_status'])): ?><tr><td colspan="3" class="empty-state">Sem dados no período.</td></tr><?php endif; ?>
            </tbody></table>
        </div>
    </section>
<?php endif; ?>

<?php if ($visible('eventos')): ?>
    <section class="detail-grid">
        <article class="panel">
            <div class="panel__header"><h2 class="panel__title">Eventos</h2></div>
            <div class="panel__body">
                <div class="info-grid">
                    <div class="info-item"><div class="info-item__label">Total</div><div class="info-item__value"><?= $number($eventos['summary']['total']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Agendados</div><div class="info-item__value"><?= $number($eventos['summary']['agendados']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Realizados</div><div class="info-item__value"><?= $number($eventos['summary']['realizados']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Total cotado</div><div class="info-item__value"><?= $money($eventos['summary']['total_cotado']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Total fechado</div><div class="info-item__value"><?= $money($eventos['summary']['total_fechado']) ?></div></div>
                </div>
            </div>
        </article>
        <article class="panel">
            <div class="panel__header"><h2 class="panel__title">Convites e presença</h2></div>
            <div class="panel__body">
                <div class="info-grid">
                    <div class="info-item"><div class="info-item__label">Convites</div><div class="info-item__value"><?= $number($eventos['invites']['total']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Confirmados</div><div class="info-item__value"><?= $number($eventos['invites']['confirmados']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Presentes</div><div class="info-item__value"><?= $number($eventos['invites']['presentes']) ?></div></div>
                    <div class="info-item"><div class="info-item__label">Ausentes</div><div class="info-item__value"><?= $number($eventos['invites']['ausentes']) ?></div></div>
                </div>
            </div>
        </article>
    </section>
    <section class="detail-grid">
        <article class="panel">
            <div class="panel__header"><h2 class="panel__title">Categorias HTML</h2></div>
            <div class="table-wrap">
                <table class="data-table"><thead><tr><th>Categoria</th><th>Total</th></tr></thead><tbody>
                    <?php foreach ($eventos['by_categoria'] as $row): ?><tr><td><?= $safe($label('eventos', $row['label'])) ?></td><td><?= $number($row['total']) ?></td></tr><?php endforeach; ?>
                    <?php if (empty($eventos['by_categoria'])): ?><tr><td colspan="2" class="empty-state">Sem dados no período.</td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </article>
        <article class="panel">
            <div class="panel__header"><h2 class="panel__title">Camadas de pontuação</h2></div>
            <div class="table-wrap">
                <table class="data-table"><thead><tr><th>Camada</th><th>Total</th></tr></thead><tbody>
                    <?php foreach ($eventos['by_camada'] as $row): ?><tr><td><?= $safe($label('camada', $row['label'])) ?></td><td><?= $number($row['total']) ?></td></tr><?php endforeach; ?>
                    <?php if (empty($eventos['by_camada'])): ?><tr><td colspan="2" class="empty-state">Sem dados no período.</td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </article>
    </section>
<?php endif; ?>

<?php if ($visible('circulo')): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Círculo Munó</h2></div>
        <div class="panel__body">
            <div class="metric-grid">
                <a class="metric-card" href="/circulo"><span>Participantes</span><strong><?= $number($circulo['summary']['participantes']) ?></strong></a>
                <a class="metric-card" href="/circulo/ranking/arquitetos"><span>Especificadores</span><strong><?= $number($circulo['summary']['arquitetos']) ?></strong></a>
                <a class="metric-card" href="/circulo/ranking/escritorios"><span>Escritórios</span><strong><?= $number($circulo['summary']['escritorios']) ?></strong></a>
                <a class="metric-card" href="/circulo/ranking"><span>Pontos válidos</span><strong><?= $number($circulo['summary']['pontos_validos']) ?></strong></a>
                <a class="metric-card" href="/circulo/lancamentos"><span>Lançamentos no período</span><strong><?= $number($circulo['summary']['lancamentos']) ?></strong></a>
                <a class="metric-card" href="/circulo/lancamentos"><span>Pontos líquidos no período</span><strong><?= $number($circulo['summary']['pontos_liquidos']) ?></strong></a>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table"><thead><tr><th>Participante</th><th>Tipo</th><th>Categoria</th><th>Pontos válidos</th></tr></thead><tbody>
                <?php foreach ($circulo['top_participantes'] as $row): ?><tr><td><?= $safe($row['label']) ?></td><td><?= $safe($row['tipo']) ?></td><td><?= $safe($row['categoria']) ?></td><td><?= $number($row['total']) ?></td></tr><?php endforeach; ?>
                <?php if (empty($circulo['top_participantes'])): ?><tr><td colspan="4" class="empty-state">Sem participantes pontuados.</td></tr><?php endif; ?>
            </tbody></table>
        </div>
    </section>
<?php endif; ?>
