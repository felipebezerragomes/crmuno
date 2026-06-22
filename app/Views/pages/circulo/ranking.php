<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$date = static fn ($value): string => $value ? date('d/m/Y H:i', strtotime((string) $value)) : '-';
?>
<section class="page-header">
    <div><h1><?= $safe($title) ?></h1><p>Classificacao por pontos validos e totais.</p></div>
    <a class="button button--muted" href="/circulo">Voltar</a>
</section>
<section class="toolbar">
    <a class="button button--muted" href="/circulo/ranking">Geral</a>
    <a class="button button--muted" href="/circulo/ranking/arquitetos">Especificadores</a>
    <a class="button button--muted" href="/circulo/ranking/escritorios">Escritorios</a>
</section>
<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Posicao</th><th>Nome</th><th>Tipo</th><th>Vendedor</th><th>Escritorio</th><th>Pontos validos</th><th>Pontos totais</th><th>Categoria</th><th>Ultimo lancamento</th><th>Extrato</th></tr></thead>
            <tbody>
                <?php foreach ($ranking as $index => $row): ?>
                    <?php $type = (string) $row['entidade_tipo']; ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= $safe($row['entidade_nome']) ?></td>
                        <td><?= $safe($type) ?></td>
                        <td><?= $safe($row['vendedor_nome']) ?></td>
                        <td><?= $safe($row['arquiteto_escritorio_nome'] ?? null) ?></td>
                        <td><strong><?= (int) $row['pontos_validos'] ?></strong></td>
                        <td><?= (int) $row['pontos_total'] ?></td>
                        <td><?= $safe($row['categoria_nome']) ?></td>
                        <td><?= $safe($date($row['ultimo_lancamento_em'])) ?></td>
                        <td><a href="/circulo/<?= $type === 'arquiteto' ? 'arquitetos' : 'escritorios' ?>/<?= (int) $row['entidade_id'] ?>">Abrir</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($ranking)): ?><tr><td colspan="10" class="empty-state">Nenhum participante pontuado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
