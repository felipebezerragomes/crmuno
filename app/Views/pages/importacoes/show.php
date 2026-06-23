<?php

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
        <h1>Importação #<?= (int) $importacao['id'] ?></h1>
        <p><?= $safe($labels[$importacao['tipo']] ?? $importacao['tipo']) ?> &middot; <?= $safe($importacao['nome_arquivo_original']) ?></p>
    </div>
    <a class="button button--muted" href="/importacoes">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <div class="detail-grid">
            <dl class="detail-list">
                <div><dt>Status</dt><dd><?= $safe($importacao['status']) ?></dd></div>
                <div><dt>Usuario</dt><dd><?= $safe($importacao['usuario_nome']) ?></dd></div>
                <div><dt>Vendedor</dt><dd><?= $safe($importacao['vendedor_nome']) ?></dd></div>
                <div><dt>Arquivo</dt><dd><?= $safe($importacao['nome_arquivo_original']) ?></dd></div>
            </dl>
            <dl class="detail-list">
                <div><dt>Total</dt><dd><?= (int) $importacao['total_linhas'] ?></dd></div>
                <div><dt>Validas / invalidas</dt><dd><?= (int) $importacao['linhas_validas'] ?> / <?= (int) $importacao['linhas_invalidas'] ?></dd></div>
                <div><dt>Importadas / atualizadas</dt><dd><?= (int) $importacao['linhas_importadas'] ?> / <?= (int) $importacao['linhas_atualizadas'] ?></dd></div>
                <div><dt>Erro geral</dt><dd><?= $safe($importacao['erro_geral']) ?></dd></div>
            </dl>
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
                    <th>Acao</th>
                    <th>Entidade</th>
                    <th>Dados</th>
                    <th>Erros</th>
                    <th>Avisos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as $linha): ?>
                    <tr>
                        <td><?= (int) $linha['numero_linha'] ?></td>
                        <td><span class="badge <?= in_array($linha['status'], ['importada', 'atualizada'], true) ? 'badge--success' : (in_array($linha['status'], ['erro', 'invalida'], true) ? 'badge--danger' : '') ?>"><?= $safe($linha['status']) ?></span></td>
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
