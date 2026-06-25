<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$role = $user['papel'] ?? '';
?>
<section class="page-header">
    <h1>Dashboard</h1>
    <p>Visão geral da base comercial e do acesso do usuário logado.</p>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Usuário logado</h2>
    </div>
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item__label">Nome</div>
                <div class="info-item__value"><?= $safe($user['nome'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Papel</div>
                <div class="info-item__value"><?= $safe($role) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Vendedor ID</div>
                <div class="info-item__value"><?= $safe($user['vendedor_id'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Especificador ID</div>
                <div class="info-item__value"><?= $safe($user['arquiteto_id'] ?? null) ?></div>
            </div>
        </div>
    </div>
</section>

<?php if ($role === 'admin'): ?>
    <section class="panel">
        <div class="panel__header">
            <h2 class="panel__title">Carteira comercial</h2>
        </div>
        <div class="panel__body">
            <div class="metric-grid">
                <a class="metric-card" href="/relatorios">
                    <span>Relatórios</span>
                    <strong>Completo</strong>
                </a>
                <a class="metric-card" href="/vendedores">
                    <span>Vendedores ativos</span>
                    <strong><?= $safe($counts['vendedores'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/escritorios">
                    <span>Escritórios ativos</span>
                    <strong><?= $safe($counts['escritorios'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/arquitetos">
                    <span>Especificadores ativos</span>
                    <strong><?= $safe($counts['arquitetos'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/clientes">
                    <span>Clientes ativos</span>
                    <strong><?= $safe($counts['clientes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/funil">
                    <span>Negociações abertas</span>
                    <strong><?= $safe($counts['negociacoes_abertas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/negociacoes?status=aberta">
                    <span>Valor aberto</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['negociacoes_valor_aberto'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/negociacoes?status=ganha">
                    <span>Ganhas</span>
                    <strong><?= $safe($counts['negociacoes_ganhas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/negociacoes?status=perdida">
                    <span>Perdidas</span>
                    <strong><?= $safe($counts['negociacoes_perdidas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/atividades?status=pendente">
                    <span>Atividades pendentes</span>
                    <strong><?= $safe($counts['atividades_pendentes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/atividades?status=pendente">
                    <span>Atividades vencidas</span>
                    <strong><?= $safe($counts['atividades_vencidas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/reunioes?status=agendada">
                    <span>Reuniões agendadas</span>
                    <strong><?= $safe($counts['reunioes_agendadas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/reunioes?status=realizada">
                    <span>Reuniões realizadas</span>
                    <strong><?= $safe($counts['reunioes_realizadas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/tentativas-reuniao">
                    <span>Tentativas 7 dias</span>
                    <strong><?= $safe($counts['tentativas_7_dias'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=rascunho">
                    <span>Orçamentos rascunho</span>
                    <strong><?= $safe($counts['orcamentos_rascunhos'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=enviado">
                    <span>Orçamentos enviados</span>
                    <strong><?= $safe($counts['orcamentos_enviados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=aprovado">
                    <span>Orçamentos aprovados</span>
                    <strong><?= $safe($counts['orcamentos_aprovados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=recusado">
                    <span>Orçamentos recusados</span>
                    <strong><?= $safe($counts['orcamentos_recusados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=enviado">
                    <span>Valor enviado</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['orcamentos_valor_enviado'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=aprovado">
                    <span>Aprovado no mês</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['orcamentos_valor_aprovado_mes'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=agendado">
                    <span>Eventos agendados</span>
                    <strong><?= $safe($counts['eventos_agendados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=realizado">
                    <span>Eventos realizados</span>
                    <strong><?= $safe($counts['eventos_realizados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=cancelado">
                    <span>Eventos cancelados</span>
                    <strong><?= $safe($counts['eventos_cancelados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Convites pendentes</span>
                    <strong><?= $safe($counts['eventos_convites_pendentes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Convites confirmados</span>
                    <strong><?= $safe($counts['eventos_convites_confirmados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Presenças confirmadas</span>
                    <strong><?= $safe($counts['eventos_presencas_confirmadas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Custo previsto aberto</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['eventos_custo_previsto_abertos'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=realizado">
                    <span>Custo realizado</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['eventos_custo_realizado_realizados'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/circulo">
                    <span>Participantes com pontos</span>
                    <strong><?= $safe($counts['circulo_participantes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/circulo/ranking">
                    <span>Pontos válidos</span>
                    <strong><?= $safe($counts['circulo_pontos_validos'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/circulo/lancamentos">
                    <span>Lançamentos no mês</span>
                    <strong><?= $safe($counts['circulo_lancamentos_mes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/circulo/ranking/arquitetos">
                    <span>Top especificador</span>
                    <strong><?= $safe($counts['circulo_top_arquiteto'] ?? '-') ?></strong>
                </a>
                <a class="metric-card" href="/circulo/ranking/escritorios">
                    <span>Top escritório</span>
                    <strong><?= $safe($counts['circulo_top_escritorio'] ?? '-') ?></strong>
                </a>
                <a class="metric-card" href="/importacoes">
                    <span>Importações no mês</span>
                    <strong><?= $safe($counts['importacoes_mes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/importacoes">
                    <span>Importações com erro</span>
                    <strong><?= $safe($counts['importacoes_com_erro'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/importacoes">
                    <span>Linhas importadas no mês</span>
                    <strong><?= $safe($counts['importacoes_linhas_mes'] ?? 0) ?></strong>
                </a>
            </div>
        </div>
    </section>
<?php elseif ($role === 'vendedor'): ?>
    <section class="panel">
        <div class="panel__header">
            <h2 class="panel__title">Minha carteira</h2>
        </div>
        <div class="panel__body">
            <div class="metric-grid">
                <a class="metric-card" href="/relatorios">
                    <span>Relatórios</span>
                    <strong>Minha carteira</strong>
                </a>
                <a class="metric-card" href="/escritorios">
                    <span>Escritórios</span>
                    <strong><?= $safe($counts['escritorios'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/arquitetos">
                    <span>Especificadores</span>
                    <strong><?= $safe($counts['arquitetos'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/clientes">
                    <span>Clientes</span>
                    <strong><?= $safe($counts['clientes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/funil">
                    <span>Negociações abertas</span>
                    <strong><?= $safe($counts['negociacoes_abertas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/negociacoes?status=aberta">
                    <span>Valor aberto</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['negociacoes_valor_aberto'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/negociacoes?status=ganha">
                    <span>Ganhas</span>
                    <strong><?= $safe($counts['negociacoes_ganhas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/negociacoes?status=perdida">
                    <span>Perdidas</span>
                    <strong><?= $safe($counts['negociacoes_perdidas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/atividades?status=pendente">
                    <span>Atividades pendentes</span>
                    <strong><?= $safe($counts['atividades_pendentes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/atividades?status=pendente">
                    <span>Atividades vencidas</span>
                    <strong><?= $safe($counts['atividades_vencidas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/reunioes?status=agendada">
                    <span>Reuniões agendadas</span>
                    <strong><?= $safe($counts['reunioes_agendadas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/reunioes?status=realizada">
                    <span>Reuniões realizadas</span>
                    <strong><?= $safe($counts['reunioes_realizadas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/tentativas-reuniao">
                    <span>Tentativas 7 dias</span>
                    <strong><?= $safe($counts['tentativas_7_dias'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=rascunho">
                    <span>Orçamentos rascunho</span>
                    <strong><?= $safe($counts['orcamentos_rascunhos'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=enviado">
                    <span>Orçamentos enviados</span>
                    <strong><?= $safe($counts['orcamentos_enviados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=aprovado">
                    <span>Orçamentos aprovados</span>
                    <strong><?= $safe($counts['orcamentos_aprovados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=enviado">
                    <span>Valor enviado</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['orcamentos_valor_enviado'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/orcamentos?status=aprovado">
                    <span>Aprovado no mês</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['orcamentos_valor_aprovado_mes'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=agendado">
                    <span>Eventos agendados</span>
                    <strong><?= $safe($counts['eventos_agendados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=realizado">
                    <span>Eventos realizados</span>
                    <strong><?= $safe($counts['eventos_realizados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=cancelado">
                    <span>Eventos cancelados</span>
                    <strong><?= $safe($counts['eventos_cancelados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Convites pendentes</span>
                    <strong><?= $safe($counts['eventos_convites_pendentes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Convites confirmados</span>
                    <strong><?= $safe($counts['eventos_convites_confirmados'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Presenças confirmadas</span>
                    <strong><?= $safe($counts['eventos_presencas_confirmadas'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/eventos">
                    <span>Custo previsto aberto</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['eventos_custo_previsto_abertos'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/eventos?status=realizado">
                    <span>Custo realizado</span>
                    <strong class="metric-card__money"><?= $safe($money($counts['eventos_custo_realizado_realizados'] ?? 0)) ?></strong>
                </a>
                <a class="metric-card" href="/circulo">
                    <span>Participantes com pontos</span>
                    <strong><?= $safe($counts['circulo_participantes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/circulo/ranking">
                    <span>Pontos válidos</span>
                    <strong><?= $safe($counts['circulo_pontos_validos'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/circulo/lancamentos">
                    <span>Lançamentos no mês</span>
                    <strong><?= $safe($counts['circulo_lancamentos_mes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/circulo/ranking/arquitetos">
                    <span>Top especificador</span>
                    <strong><?= $safe($counts['circulo_top_arquiteto'] ?? '-') ?></strong>
                </a>
                <a class="metric-card" href="/circulo/ranking/escritorios">
                    <span>Top escritório</span>
                    <strong><?= $safe($counts['circulo_top_escritorio'] ?? '-') ?></strong>
                </a>
                <a class="metric-card" href="/importacoes">
                    <span>Importações no mês</span>
                    <strong><?= $safe($counts['importacoes_mes'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/importacoes">
                    <span>Importações com erro</span>
                    <strong><?= $safe($counts['importacoes_com_erro'] ?? 0) ?></strong>
                </a>
                <a class="metric-card" href="/importacoes">
                    <span>Linhas importadas no mês</span>
                    <strong><?= $safe($counts['importacoes_linhas_mes'] ?? 0) ?></strong>
                </a>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="panel">
        <div class="panel__header">
            <h2 class="panel__title">Área do especificador</h2>
        </div>
        <div class="panel__body">
            <div class="notice">Área do especificador em construção. Nesta etapa, o acesso fica limitado ao dashboard e perfil.</div>
        </div>
    </section>
<?php endif; ?>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Diagnóstico local</h2>
    </div>
    <div class="panel__body">
        <ul class="status-list">
            <li>
                <span>PHP <?= $safe($diagnostics['php_version'] ?? null) ?></span>
                <span class="badge badge--success">Ativo</span>
            </li>
            <li>
                <span>Extensão PDO MySQL</span>
                <span class="badge <?= !empty($diagnostics['pdo_mysql']) ? 'badge--success' : 'badge--danger' ?>">
                    <?= !empty($diagnostics['pdo_mysql']) ? 'Ativa' : 'Inativa' ?>
                </span>
            </li>
            <li>
                <span>Conexão com banco</span>
                <span class="badge <?= !empty($diagnostics['database']) ? 'badge--success' : 'badge--danger' ?>">
                    <?= !empty($diagnostics['database']) ? 'Conectado' : 'Falhou' ?>
                </span>
            </li>
        </ul>
    </div>
</section>
