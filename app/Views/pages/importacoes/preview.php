<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$labels = [
    'vendedores' => 'Vendedores',
    'escritorios' => 'Escritórios',
    'arquitetos' => 'Especificadores',
    'clientes' => 'Clientes',
    'produtos' => 'Produtos',
];
$jsonText = static function ($json) use ($safe): string {
    $data = json_decode((string) ($json ?? ''), true);
    if (!is_array($data) || $data === []) {
        return '-';
    }

    $parts = [];
    foreach ($data as $key => $value) {
        $parts[] = $key . ': ' . (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $value);
    }

    return $safe(implode(' | ', $parts));
};
?>
<section class="page-header">
    <div>
        <h1>Preview da importação #<?= (int) $importacao['id'] ?></h1>
        <p><?= $safe($labels[$importacao['tipo']] ?? $importacao['tipo']) ?> &middot; <?= $safe($importacao['nome_arquivo_original']) ?></p>
    </div>
    <a class="button button--muted" href="/importacoes">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item"><div class="info-item__label">Total</div><div class="info-item__value"><?= (int) $importacao['total_linhas'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Validas</div><div class="info-item__value"><?= (int) $importacao['linhas_validas'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Invalidas</div><div class="info-item__value"><?= (int) $importacao['linhas_invalidas'] ?></div></div>
            <div class="info-item"><div class="info-item__label">Ignoradas</div><div class="info-item__value"><?= (int) $importacao['linhas_ignoradas'] ?></div></div>
        </div>
    </div>
    <div class="panel__body">
        <div class="actions">
            <form class="inline-form" method="post" action="/importacoes/<?= (int) $importacao['id'] ?>/confirmar">
                <?= Csrf::field() ?>
                <button class="button" type="submit">Confirmar importacao</button>
            </form>
            <form class="inline-form" method="post" action="/importacoes/<?= (int) $importacao['id'] ?>/cancelar">
                <?= Csrf::field() ?>
                <button class="button button--danger" type="submit">Cancelar importacao</button>
            </form>
        </div>
    </div>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Linha</th>
                    <th>Status</th>
                    <th>Acao prevista</th>
                    <th>Entidade</th>
                    <th>Dados normalizados</th>
                    <th>Erros</th>
                    <th>Avisos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as $linha): ?>
                    <tr>
                        <td><?= (int) $linha['numero_linha'] ?></td>
                        <td><span class="badge <?= $linha['status'] === 'valida' ? 'badge--success' : ($linha['status'] === 'invalida' ? 'badge--danger' : '') ?>"><?= $safe($linha['status']) ?></span></td>
                        <td><?= $safe($linha['acao']) ?></td>
                        <td><?= $safe($linha['entidade_tipo']) ?><?= $linha['entidade_id'] ? ' #' . (int) $linha['entidade_id'] : '' ?></td>
                        <td><?= $jsonText($linha['dados_json']) ?></td>
                        <td><?= $jsonText($linha['erros_json']) ?></td>
                        <td><?= $jsonText($linha['avisos_json']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
