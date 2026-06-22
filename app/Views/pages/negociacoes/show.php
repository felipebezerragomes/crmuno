<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$isOpen = $negociacao['status'] === 'aberta';
$atividadesPendentes = array_values(array_filter($atividades ?? [], static fn ($item): bool => ($item['status'] ?? '') === 'pendente'));
$atividadesRealizadas = array_values(array_filter($atividades ?? [], static fn ($item): bool => ($item['status'] ?? '') === 'realizada'));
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
        <h2 class="panel__title">Atividades pendentes</h2>
        <?php if ($canCreateAtividade): ?>
            <a class="button button--small" href="/negociacoes/<?= (int) $negociacao['id'] ?>/atividades/nova">Nova atividade</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Titulo</th>
                    <th>Tipo</th>
                    <th>Prioridade</th>
                    <th>Prevista</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($atividadesPendentes as $atividade): ?>
                    <tr>
                        <td><?= $safe($atividade['titulo']) ?></td>
                        <td><?= $safe($atividade['tipo']) ?></td>
                        <td><?= $safe($atividade['prioridade']) ?></td>
                        <td><?= $safe($atividade['data_prevista']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/atividades/<?= (int) $atividade['id'] ?>/editar">Editar</a>
                                <?php if ($canCompleteAtividade): ?>
                                    <form class="inline-form" method="post" action="/atividades/<?= (int) $atividade['id'] ?>/realizar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="negociacao">
                                        <input type="hidden" name="negociacao_id" value="<?= (int) $negociacao['id'] ?>">
                                        <button class="button button--small" type="submit">Realizar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canCancelAtividade): ?>
                                    <form class="inline-form" method="post" action="/atividades/<?= (int) $atividade['id'] ?>/cancelar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="negociacao">
                                        <input type="hidden" name="negociacao_id" value="<?= (int) $negociacao['id'] ?>">
                                        <button class="button button--small button--danger" type="submit">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($atividadesPendentes)): ?>
                    <tr><td colspan="5" class="empty-state">Nenhuma atividade pendente.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Atividades realizadas</h2>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Titulo</th>
                    <th>Tipo</th>
                    <th>Realizada em</th>
                    <th>Descricao</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($atividadesRealizadas as $atividade): ?>
                    <tr>
                        <td><?= $safe($atividade['titulo']) ?></td>
                        <td><?= $safe($atividade['tipo']) ?></td>
                        <td><?= $safe($atividade['data_realizada']) ?></td>
                        <td><?= $safe($atividade['descricao']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($atividadesRealizadas)): ?>
                    <tr><td colspan="4" class="empty-state">Nenhuma atividade realizada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Tentativas de reuniao</h2>
        <?php if ($canCreateTentativa): ?>
            <a class="button button--small" href="/negociacoes/<?= (int) $negociacao['id'] ?>/tentativas-reuniao/nova">Nova tentativa</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Meio</th>
                    <th>Resposta</th>
                    <th>Objetivo</th>
                    <th>Observacoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tentativas as $tentativa): ?>
                    <tr>
                        <td><?= $safe($tentativa['data_tentativa']) ?></td>
                        <td><?= $safe($tentativa['meio']) ?></td>
                        <td><?= $safe($tentativa['resposta']) ?></td>
                        <td><?= $safe($tentativa['objetivo']) ?></td>
                        <td><?= $safe($tentativa['observacoes']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($tentativas)): ?>
                    <tr><td colspan="5" class="empty-state">Nenhuma tentativa registrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Reunioes</h2>
        <?php if ($canCreateReuniao): ?>
            <a class="button button--small" href="/negociacoes/<?= (int) $negociacao['id'] ?>/reunioes/nova">Agendar reuniao</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Titulo</th>
                    <th>Data</th>
                    <th>Formato</th>
                    <th>Status</th>
                    <th>Resultado</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reunioes as $reuniao): ?>
                    <tr>
                        <td><a href="/reunioes/<?= (int) $reuniao['id'] ?>"><?= $safe($reuniao['titulo']) ?></a></td>
                        <td><?= $safe($reuniao['data_reuniao']) ?></td>
                        <td><?= $safe($reuniao['formato']) ?></td>
                        <td><?= $safe($reuniao['status']) ?></td>
                        <td><?= $safe($reuniao['resultado']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/reunioes/<?= (int) $reuniao['id'] ?>/editar">Editar</a>
                                <?php if (!in_array($reuniao['status'], ['realizada', 'cancelada'], true) && $canCompleteReuniao): ?>
                                    <form class="inline-form" method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/realizar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="negociacao">
                                        <input type="hidden" name="negociacao_id" value="<?= (int) $negociacao['id'] ?>">
                                        <button class="button button--small" type="submit">Realizar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!in_array($reuniao['status'], ['realizada', 'cancelada'], true) && $canCancelReuniao): ?>
                                    <form class="inline-form" method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/cancelar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="negociacao">
                                        <input type="hidden" name="negociacao_id" value="<?= (int) $negociacao['id'] ?>">
                                        <button class="button button--small button--danger" type="submit">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($reunioes)): ?>
                    <tr><td colspan="6" class="empty-state">Nenhuma reuniao registrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Orcamentos</h2>
        <?php if ($canCreateOrcamento): ?>
            <a class="button button--small" href="/negociacoes/<?= (int) $negociacao['id'] ?>/orcamentos/novo">Novo orcamento</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Titulo</th>
                    <th>Data</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orcamentos as $orcamento): ?>
                    <tr>
                        <td><a href="/orcamentos/<?= (int) $orcamento['id'] ?>"><?= $safe($orcamento['numero']) ?></a></td>
                        <td><?= $safe($orcamento['titulo']) ?></td>
                        <td><?= $safe($orcamento['data_orcamento']) ?></td>
                        <td>
                            <span class="badge <?= $orcamento['status'] === 'aprovado' ? 'badge--success' : (in_array($orcamento['status'], ['recusado', 'cancelado'], true) ? 'badge--danger' : '') ?>">
                                <?= $safe($orcamento['status']) ?>
                            </span>
                        </td>
                        <td><?= $safe($money($orcamento['total'] ?? 0)) ?></td>
                        <td><a class="button button--small button--muted" href="/orcamentos/<?= (int) $orcamento['id'] ?>">Abrir</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($orcamentos)): ?>
                    <tr><td colspan="6" class="empty-state">Nenhum orcamento registrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Historico comercial</h2>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Evento</th>
                    <th>Titulo</th>
                    <th>Descricao</th>
                    <th>Usuario</th>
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
                    <tr><td colspan="5" class="empty-state">Nenhum historico registrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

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
