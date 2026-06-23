<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$eventos = [
    'atividade_criada',
    'atividade_realizada',
    'atividade_cancelada',
    'tentativa_reuniao',
    'reuniao_agendada',
    'reuniao_realizada',
    'reuniao_cancelada',
    'negociacao_criada',
    'negociacao_atualizada',
    'etapa_alterada',
    'negociacao_ganha',
    'negociacao_perdida',
    'negociacao_reaberta',
    'orcamento_criado',
    'orcamento_atualizado',
    'orcamento_item_adicionado',
    'orcamento_item_atualizado',
    'orcamento_item_removido',
    'orcamento_enviado',
    'orcamento_aprovado',
    'orcamento_recusado',
    'orcamento_cancelado',
    'evento_criado',
    'evento_atualizado',
    'evento_cancelado',
    'evento_realizado',
    'evento_convite_criado',
    'evento_convite_atualizado',
    'evento_convite_confirmado',
    'evento_convite_recusado',
    'evento_presenca_confirmada',
    'evento_ausencia_confirmada',
    'evento_custo_criado',
    'evento_custo_atualizado',
    'evento_custo_cancelado',
    'circulo_lancamento_manual',
    'circulo_lancamento_automatico',
    'circulo_lancamento_estornado',
    'circulo_resumo_recalculado',
    'circulo_categoria_alterada',
    'importacao_preview',
    'importacao_confirmada',
    'importacao_concluida',
    'importacao_cancelada',
    'importacao_erro',
    'observacao',
    'sistema',
];
?>
<section class="page-header">
    <div>
        <h1>Historico comercial</h1>
        <p>Linha do tempo dos principais eventos comerciais.</p>
    </div>
</section>

<section class="toolbar">
    <form method="get" action="/historico-comercial" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por titulo, descricao, cliente ou negociacao">
        <select name="tipo_evento" aria-label="Tipo de evento">
            <option value="">Todos os eventos</option>
            <?php foreach ($eventos as $evento): ?>
                <option value="<?= $safe($evento) ?>" <?= ($filters['tipo_evento'] ?? '') === $evento ? 'selected' : '' ?>><?= $safe($evento) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button button--muted" type="submit">Filtrar</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Titulo</th>
                    <th>Descricao</th>
                    <th>Cliente</th>
                    <th>Especificador</th>
                    <th>Negociacao</th>
                    <th>Orcamento</th>
                    <th>Evento</th>
                    <th>Vendedor</th>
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
                        <td><?= $safe($historico['cliente_nome']) ?></td>
                        <td><?= $safe($historico['arquiteto_nome']) ?></td>
                        <td>
                            <?php if ($historico['negociacao_id']): ?>
                                <a href="/negociacoes/<?= (int) $historico['negociacao_id'] ?>"><?= $safe($historico['negociacao_titulo']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($historico['orcamento_id']): ?>
                                <a href="/orcamentos/<?= (int) $historico['orcamento_id'] ?>"><?= $safe($historico['orcamento_numero']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (($historico['entidade_tipo'] ?? '') === 'evento' && $historico['entidade_id']): ?>
                                <a href="/eventos/<?= (int) $historico['entidade_id'] ?>"><?= $safe($historico['evento_nome']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $safe($historico['vendedor_nome']) ?></td>
                        <td><?= $safe($historico['usuario_nome']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($historicos)): ?>
                    <tr><td colspan="11" class="empty-state">Nenhum historico encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
