<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1><?= $safe($reuniao['titulo']) ?></h1>
        <p><?= $safe($reuniao['cliente_nome']) ?> · <?= $safe($reuniao['data_reuniao']) ?></p>
    </div>
    <div class="actions">
        <a class="button button--muted" href="/reunioes">Voltar</a>
        <a class="button" href="/reunioes/<?= (int) $reuniao['id'] ?>/editar">Editar</a>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Resumo</h2>
        <span class="badge <?= $reuniao['status'] === 'realizada' ? 'badge--success' : ($reuniao['status'] === 'cancelada' ? 'badge--danger' : '') ?>">
            <?= $safe($reuniao['status']) ?>
        </span>
    </div>
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item__label">Formato</div>
                <div class="info-item__value"><?= $safe($reuniao['formato']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Resultado</div>
                <div class="info-item__value"><?= $safe($reuniao['resultado']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Vendedor</div>
                <div class="info-item__value"><?= $safe($reuniao['vendedor_nome']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Negociação</div>
                <div class="info-item__value">
                    <?php if ($reuniao['negociacao_id']): ?>
                        <a href="/negociacoes/<?= (int) $reuniao['negociacao_id'] ?>"><?= $safe($reuniao['negociacao_titulo']) ?></a>
                    <?php else: ?>
                        <?= $safe(null) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="detail-grid">
    <article class="panel">
        <div class="panel__header"><h2 class="panel__title">Relacionamentos</h2></div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Cliente</dt><dd><?= $safe($reuniao['cliente_nome']) ?></dd></div>
                <div><dt>Especificador</dt><dd><?= $safe($reuniao['arquiteto_nome']) ?></dd></div>
                <div><dt>Escritório</dt><dd><?= $safe($reuniao['escritorio_nome']) ?></dd></div>
                <div><dt>Local</dt><dd><?= $safe($reuniao['local']) ?></dd></div>
                <div><dt>Link</dt><dd><?= $reuniao['link'] ? '<a href="' . $safe($reuniao['link']) . '">' . $safe($reuniao['link']) . '</a>' : $safe(null) ?></dd></div>
            </dl>
        </div>
    </article>

    <article class="panel">
        <div class="panel__header"><h2 class="panel__title">Notas</h2></div>
        <div class="panel__body">
            <dl class="detail-list">
                <div><dt>Descrição</dt><dd><?= nl2br($safe($reuniao['descricao'])) ?></dd></div>
                <div><dt>Resumo</dt><dd><?= nl2br($safe($reuniao['resumo'])) ?></dd></div>
                <div><dt>Próximos passos</dt><dd><?= nl2br($safe($reuniao['proximos_passos'])) ?></dd></div>
            </dl>
        </div>
    </article>
</section>

<?php if (!in_array($reuniao['status'], ['realizada', 'cancelada'], true)): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title">Ações</h2></div>
        <div class="panel__body">
            <div class="action-grid">
                <form method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/realizar" class="stack-form">
                    <?= Csrf::field() ?>
                    <?php if ($reuniao['negociacao_id']): ?>
                        <input type="hidden" name="negociacao_id" value="<?= (int) $reuniao['negociacao_id'] ?>">
                    <?php endif; ?>
                    <label for="resultado">Resultado</label>
                    <select id="resultado" name="resultado">
                        <?php foreach (['produtiva', 'sem_avanco', 'reagendar', 'oportunidade', 'outro'] as $resultado): ?>
                            <option value="<?= $safe($resultado) ?>"><?= $safe($resultado) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="resumo">Resumo</label>
                    <textarea id="resumo" name="resumo"></textarea>
                    <label for="proximos_passos">Proximos passos</label>
                    <textarea id="proximos_passos" name="proximos_passos"></textarea>
                    <button class="button" type="submit">Marcar como realizada</button>
                </form>

                <form method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/cancelar" class="stack-form">
                    <?= Csrf::field() ?>
                    <?php if ($reuniao['negociacao_id']): ?>
                        <input type="hidden" name="negociacao_id" value="<?= (int) $reuniao['negociacao_id'] ?>">
                    <?php endif; ?>
                    <button class="button button--danger" type="submit">Cancelar reunião</button>
                </form>
            </div>
        </div>
    </section>
<?php endif; ?>
