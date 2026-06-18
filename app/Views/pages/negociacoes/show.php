<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$isOpen = $negociacao['status'] === 'aberta';
?>
<section class="page-header">
    <div>
        <h1><?= $safe($negociacao['titulo']) ?></h1>
        <p><?= $safe($negociacao['cliente_nome']) ?> · <?= $safe($negociacao['vendedor_nome']) ?></p>
    </div>
    <div class="actions">
        <a class="button button--muted" href="/negociacoes">Voltar</a>
        <?php if ($canUpdate): ?>
            <a class="button" href="/negociacoes/<?= (int) $negociacao['id'] ?>/editar">Editar</a>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Resumo</h2>
        <span class="badge <?= $negociacao['status'] === 'ganha' ? 'badge--success' : ($negociacao['status'] === 'perdida' ? 'badge--danger' : '') ?>">
            <?= $safe($negociacao['status']) ?>
        </span>
    </div>
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item__label">Etapa</div>
                <div class="info-item__value">
                    <span class="stage-label">
                        <span class="stage-dot" style="--stage-color: <?= $safe($negociacao['etapa_cor'] ?? '#1c1b19') ?>"></span>
                        <?= $safe($negociacao['etapa_nome']) ?>
                    </span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Valor estimado</div>
                <div class="info-item__value"><?= $safe($money($negociacao['valor_estimado'] ?? 0)) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Probabilidade</div>
                <div class="info-item__value"><?= (int) $negociacao['probabilidade'] ?>%</div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Temperatura</div>
                <div class="info-item__value"><?= $safe($negociacao['temperatura']) ?></div>
            </div>
        </div>
    </div>
</section>

<section class="detail-grid">
    <article class="panel">
        <div class="panel__header">
            <h2 class="panel__title">Relacionamentos</h2>
        </div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Cliente</dt><dd><?= $safe($negociacao['cliente_nome']) ?></dd></div>
                <div><dt>Especificador</dt><dd><?= $safe($negociacao['arquiteto_nome']) ?></dd></div>
                <div><dt>Escritorio</dt><dd><?= $safe($negociacao['escritorio_nome']) ?></dd></div>
                <div><dt>Vendedor</dt><dd><?= $safe($negociacao['vendedor_nome']) ?></dd></div>
            </dl>
        </div>
    </article>

    <article class="panel">
        <div class="panel__header">
            <h2 class="panel__title">Datas</h2>
        </div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Abertura</dt><dd><?= $safe($negociacao['data_abertura']) ?></dd></div>
                <div><dt>Previsao</dt><dd><?= $safe($negociacao['data_previsao_fechamento']) ?></dd></div>
                <div><dt>Encerramento</dt><dd><?= $safe($negociacao['encerrada_em']) ?></dd></div>
                <div><dt>Origem</dt><dd><?= $safe($negociacao['origem']) ?></dd></div>
            </dl>
        </div>
    </article>
</section>

<?php if ($negociacao['descricao'] || $negociacao['motivo_perda']): ?>
    <section class="panel">
        <div class="panel__header">
            <h2 class="panel__title">Notas</h2>
        </div>
        <div class="panel__body">
            <?php if ($negociacao['descricao']): ?>
                <p><?= nl2br($safe($negociacao['descricao'])) ?></p>
            <?php endif; ?>
            <?php if ($negociacao['motivo_perda']): ?>
                <div class="notice">Motivo da perda: <?= $safe($negociacao['motivo_perda']) ?></div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Acoes</h2>
    </div>
    <div class="panel__body">
        <div class="action-grid">
            <?php if ($isOpen && $canChangeStage): ?>
                <form method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/etapa" class="stack-form">
                    <?= Csrf::field() ?>
                    <label for="etapa_id">Mudar etapa</label>
                    <select id="etapa_id" name="etapa_id">
                        <?php foreach ($etapasAbertas as $etapa): ?>
                            <option value="<?= (int) $etapa['id'] ?>" <?= (int) $negociacao['etapa_id'] === (int) $etapa['id'] ? 'selected' : '' ?>>
                                <?= $safe($etapa['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button button--muted" type="submit">Atualizar etapa</button>
                </form>
            <?php endif; ?>

            <?php if ($isOpen && $canClose): ?>
                <form method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/ganhar" class="stack-form">
                    <?= Csrf::field() ?>
                    <button class="button" type="submit">Marcar como ganha</button>
                </form>

                <form method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/perder" class="stack-form">
                    <?= Csrf::field() ?>
                    <label for="motivo_perda">Motivo da perda</label>
                    <input id="motivo_perda" name="motivo_perda" required>
                    <button class="button button--danger" type="submit">Marcar como perdida</button>
                </form>
            <?php endif; ?>

            <?php if (!$isOpen && $canReopen): ?>
                <form method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/reabrir" class="stack-form">
                    <?= Csrf::field() ?>
                    <button class="button" type="submit">Reabrir negociacao</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
