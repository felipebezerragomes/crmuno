<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$inputSafe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$decimal = static fn ($value): string => number_format((float) ($value ?? 0), 2, ',', '.');
$isDraft = ($orcamento['status'] ?? '') === 'rascunho';
$isSent = ($orcamento['status'] ?? '') === 'enviado';
$canEditItems = $isDraft && $canItems;
$statusLabels = [
    'rascunho' => 'Em elaboração',
    'enviado' => 'Emitido',
    'aprovado' => 'Venda / aprovado',
    'recusado' => 'Recusado',
    'cancelado' => 'Cancelado',
];
?>
<section class="page-header">
    <div>
        <h1><?= $safe($orcamento['numero']) ?></h1>
        <p><?= $safe($orcamento['cliente_nome']) ?> - <?= $safe($orcamento['vendedor_nome']) ?></p>
    </div>
    <div class="actions">
        <a class="button button--muted" href="/orcamentos">Voltar</a>
        <?php if ($isDraft && $canUpdate): ?>
            <a class="button" href="/orcamentos/<?= (int) $orcamento['id'] ?>/editar">Editar</a>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title"><?= $safe($orcamento['titulo'] ?: 'Resumo') ?></h2>
        <span class="badge <?= $orcamento['status'] === 'aprovado' ? 'badge--success' : (in_array($orcamento['status'], ['recusado', 'cancelado'], true) ? 'badge--danger' : '') ?>">
            <?= $safe($statusLabels[$orcamento['status']] ?? $orcamento['status']) ?>
        </span>
    </div>
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item__label">Subtotal</div>
                <div class="info-item__value"><?= $safe($money($orcamento['subtotal'] ?? 0)) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Desconto</div>
                <div class="info-item__value"><?= $safe($money($orcamento['desconto_total'] ?? 0)) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Frete</div>
                <div class="info-item__value"><?= $safe($money($orcamento['frete_valor'] ?? 0)) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Total</div>
                <div class="info-item__value"><?= $safe($money($orcamento['total'] ?? 0)) ?></div>
            </div>
        </div>
    </div>
</section>

<section class="detail-grid">
    <article class="panel">
        <div class="panel__header"><h2 class="panel__title">Relacionamentos</h2></div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Cliente</dt><dd><?= $safe($orcamento['cliente_nome']) ?></dd></div>
                <div><dt>Especificador</dt><dd><?= $safe($orcamento['arquiteto_nome']) ?></dd></div>
                <div><dt>Escritório</dt><dd><?= $safe($orcamento['escritorio_nome']) ?></dd></div>
                <div><dt>Negociação</dt><dd>
                    <?php if ($orcamento['negociacao_id']): ?>
                        <a href="/negociacoes/<?= (int) $orcamento['negociacao_id'] ?>"><?= $safe($orcamento['negociacao_titulo']) ?></a>
                    <?php else: ?>
                        <?= $safe(null) ?>
                    <?php endif; ?>
                </dd></div>
            </dl>
        </div>
    </article>

    <article class="panel">
        <div class="panel__header"><h2 class="panel__title">Datas e condicoes</h2></div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Data</dt><dd><?= $safe($orcamento['data_orcamento']) ?></dd></div>
                <div><dt>Validade</dt><dd><?= $safe($orcamento['valido_ate']) ?></dd></div>
                <div><dt>Prazo</dt><dd><?= $safe($orcamento['prazo_entrega']) ?></dd></div>
                <div><dt>Frete</dt><dd><?= $safe($orcamento['frete_tipo']) ?></dd></div>
            </dl>
        </div>
    </article>
</section>

<?php if ($orcamento['observacoes'] || $orcamento['condicoes_pagamento'] || $orcamento['motivo_recusa']): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Notas</h2></div>
        <div class="panel__body">
            <?php if ($orcamento['condicoes_pagamento']): ?>
                <p><strong>Condições de pagamento:</strong><br><?= nl2br($safe($orcamento['condicoes_pagamento'])) ?></p>
            <?php endif; ?>
            <?php if ($orcamento['observacoes']): ?>
                <p><strong>Observações:</strong><br><?= nl2br($safe($orcamento['observacoes'])) ?></p>
            <?php endif; ?>
            <?php if ($orcamento['motivo_recusa']): ?>
                <div class="notice">Motivo da recusa: <?= $safe($orcamento['motivo_recusa']) ?></div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Itens</h2>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>SKU</th>
                    <th>Unidade</th>
                    <th>Qtd.</th>
                    <th>M2</th>
                    <th>Unitario</th>
                    <th>Desconto</th>
                    <th>Total</th>
                    <?php if ($canEditItems): ?><th>Ações</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itens as $item): ?>
                    <tr>
                        <td>
                            <strong><?= $safe($item['produto_nome']) ?></strong>
                            <?php if ($item['descricao']): ?><br><span><?= $safe($item['descricao']) ?></span><?php endif; ?>
                        </td>
                        <td><?= $safe($item['produto_sku']) ?></td>
                        <td><?= $safe($item['unidade']) ?></td>
                        <td><?= $safe($decimal($item['quantidade'])) ?></td>
                        <td><?= $safe($item['m2'] === null ? null : $decimal($item['m2'])) ?></td>
                        <td><?= $safe($money($item['valor_unitario'])) ?></td>
                        <td><?= $safe($money($item['desconto_total'])) ?></td>
                        <td><?= $safe($money($item['total'])) ?></td>
                        <?php if ($canEditItems): ?>
                            <td>
                                <div class="actions">
                                    <a class="button button--small button--muted" href="/orcamentos/<?= (int) $orcamento['id'] ?>/itens/<?= (int) $item['id'] ?>/editar">Editar</a>
                                    <form class="inline-form" method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/itens/<?= (int) $item['id'] ?>/remover">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Remover</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($itens)): ?>
                    <tr><td colspan="<?= $canEditItems ? 9 : 8 ?>" class="empty-state">Nenhum item cadastrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($canEditItems): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Adicionar item</h2></div>
        <div class="panel__body">
            <form method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/itens" class="form-grid" data-item-form>
                <?= Csrf::field() ?>
                <div class="form-field">
                    <label for="produto_id">Produto</label>
                    <select id="produto_id" name="produto_id" data-product-select>
                        <option value="">Item manual</option>
                        <?php foreach ($produtos as $produto): ?>
                            <option
                                value="<?= (int) $produto['id'] ?>"
                                data-nome="<?= $inputSafe($produto['nome']) ?>"
                                data-unidade="<?= $inputSafe($produto['unidade']) ?>"
                                data-preco="<?= $inputSafe($produto['preco_unitario']) ?>"
                            >
                                <?= $safe(($produto['sku'] ? $produto['sku'] . ' - ' : '') . $produto['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="produto_nome">Nome do item</label>
                    <input id="produto_nome" name="produto_nome" required data-product-name>
                </div>
                <div class="form-field">
                    <label for="unidade">Unidade</label>
                    <input id="unidade" name="unidade" value="un" required data-product-unit>
                </div>
                <div class="form-field">
                    <label for="quantidade">Quantidade</label>
                    <input id="quantidade" name="quantidade" inputmode="decimal" value="1" required>
                </div>
                <div class="form-field">
                    <label for="m2">M2</label>
                    <input id="m2" name="m2" inputmode="decimal">
                </div>
                <div class="form-field">
                    <label for="valor_unitario">Valor unitario</label>
                    <input id="valor_unitario" name="valor_unitario" inputmode="decimal" value="0.00" required data-product-price>
                </div>
                <div class="form-field">
                    <label for="desconto_tipo">Desconto</label>
                    <select id="desconto_tipo" name="desconto_tipo">
                        <option value="nenhum">Nenhum</option>
                        <option value="percentual">Percentual</option>
                        <option value="valor">Valor fixo</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="desconto_valor">Valor do desconto</label>
                    <input id="desconto_valor" name="desconto_valor" inputmode="decimal" value="0">
                </div>
                <div class="form-field form-field--wide">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao"></textarea>
                </div>
                <div class="form-actions">
                    <button class="button" type="submit">Adicionar item</button>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panel">
    <div class="panel__header"><h2 class="panel__title">Ações</h2></div>
    <div class="panel__body">
        <div class="action-grid">
            <?php if ($isDraft && $canSend): ?>
                <form method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/enviar" class="stack-form">
                    <?= Csrf::field() ?>
                    <button class="button" type="submit">Marcar como emitido</button>
                </form>
            <?php endif; ?>

            <?php if ($isSent && $canApprove): ?>
                <form method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/aprovar" class="stack-form">
                    <?= Csrf::field() ?>
                    <button class="button" type="submit">Aprovar orçamento</button>
                </form>
            <?php endif; ?>

            <?php if ($isSent && $canRefuse): ?>
                <form method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/recusar" class="stack-form">
                    <?= Csrf::field() ?>
                    <label for="motivo_recusa">Motivo da recusa</label>
                    <input id="motivo_recusa" name="motivo_recusa" required>
                    <button class="button button--danger" type="submit">Recusar orçamento</button>
                </form>
            <?php endif; ?>

            <?php if (($isDraft || $isSent) && $canCancel): ?>
                <form method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/cancelar" class="stack-form">
                    <?= Csrf::field() ?>
                    <button class="button button--danger" type="submit">Cancelar orçamento</button>
                </form>
            <?php endif; ?>

            <?php if ($canDuplicate): ?>
                <form method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/duplicar" class="stack-form">
                    <?= Csrf::field() ?>
                    <button class="button button--muted" type="submit">Duplicar orçamento</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel__header"><h2 class="panel__title">Histórico comercial</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Evento</th>
                    <th>Título</th>
                    <th>Descrição</th>
                    <th>Usuário</th>
                </tr>
            </thead>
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
                <?php if (empty($historicos)): ?>
                    <tr><td colspan="5" class="empty-state">Nenhum histórico registrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
(() => {
    const select = document.querySelector('[data-product-select]');
    if (!select) return;

    const name = document.querySelector('[data-product-name]');
    const unit = document.querySelector('[data-product-unit]');
    const price = document.querySelector('[data-product-price]');

    select.addEventListener('change', () => {
        const option = select.options[select.selectedIndex];
        if (!option || !option.value) return;
        if (name && !name.value) name.value = option.dataset.nome || '';
        if (unit) unit.value = option.dataset.unidade || 'un';
        if (price) price.value = option.dataset.preco || '0.00';
    });
})();
</script>
