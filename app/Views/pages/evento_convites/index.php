<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$canRegisterPresence = in_array($evento['status'], ['agendado', 'realizado'], true);
?>
<section class="page-header">
    <div>
        <h1>Convites</h1>
        <p><?= $safe($evento['nome']) ?></p>
    </div>
    <div class="actions">
        <a class="button button--muted" href="/eventos/<?= (int) $evento['id'] ?>">Voltar</a>
        <?php if ($canCreate && in_array($evento['status'], ['rascunho', 'agendado'], true)): ?>
            <a class="button" href="/eventos/<?= (int) $evento['id'] ?>/convites/novo">Novo convite</a>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Convidado</th><th>Tipo</th><th>Contato</th><th>Status</th><th>Resposta</th><th>Presenca</th><th>Data convite</th><th>Status interno</th><th>Acoes</th></tr>
            </thead>
            <tbody>
                <?php foreach ($convites as $convite): ?>
                    <tr>
                        <td><?= $safe($convite['nome_convidado']) ?></td>
                        <td><?= $safe($convite['convidado_tipo']) ?></td>
                        <td><?= $safe($convite['email_convidado']) ?><br><?= $safe($convite['telefone_convidado']) ?></td>
                        <td><span class="badge <?= $convite['status_convite'] === 'confirmado' ? 'badge--success' : ($convite['status_convite'] === 'recusado' ? 'badge--danger' : '') ?>"><?= $safe($convite['status_convite']) ?></span></td>
                        <td><?= $safe($convite['resposta']) ?></td>
                        <td><span class="badge <?= $convite['presenca'] === 'presente' ? 'badge--success' : ($convite['presenca'] === 'ausente' ? 'badge--danger' : '') ?>"><?= $safe($convite['presenca']) ?></span></td>
                        <td><?= $safe($convite['data_convite']) ?></td>
                        <td><?= (int) $convite['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></td>
                        <td>
                            <div class="actions">
                                <?php if ($canUpdate && in_array($convite['status_convite'], ['pendente', 'convidado'], true) && $evento['status'] !== 'cancelado'): ?>
                                    <a class="button button--small button--muted" href="/eventos/<?= (int) $evento['id'] ?>/convites/<?= (int) $convite['id'] ?>/editar">Editar</a>
                                    <form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/convites/<?= (int) $convite['id'] ?>/confirmar">
                                        <?= Csrf::field() ?><button class="button button--small" type="submit">Confirmar</button>
                                    </form>
                                    <form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/convites/<?= (int) $convite['id'] ?>/recusar">
                                        <?= Csrf::field() ?><button class="button button--small button--danger" type="submit">Recusar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canPresence && $canRegisterPresence && $convite['status_convite'] === 'confirmado'): ?>
                                    <form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/convites/<?= (int) $convite['id'] ?>/presente">
                                        <?= Csrf::field() ?><button class="button button--small" type="submit">Presente</button>
                                    </form>
                                    <form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/convites/<?= (int) $convite['id'] ?>/ausente">
                                        <?= Csrf::field() ?><button class="button button--small button--danger" type="submit">Ausente</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canUpdate): ?>
                                    <form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/convites/<?= (int) $convite['id'] ?>/<?= (int) $convite['ativo'] === 1 ? 'desativar' : 'ativar' ?>">
                                        <?= Csrf::field() ?><button class="button button--small button--muted" type="submit"><?= (int) $convite['ativo'] === 1 ? 'Desativar' : 'Ativar' ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($convites)): ?><tr><td colspan="9" class="empty-state">Nenhum convite encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
