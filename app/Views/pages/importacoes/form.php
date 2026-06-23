<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$maxMb = number_format(((int) $maxBytes) / 1024 / 1024, 1, ',', '.');
?>
<section class="page-header">
    <div>
        <h1>Nova importacao</h1>
        <p>Envie um CSV UTF-8 para gerar o preview antes de gravar dados.</p>
    </div>
    <a class="button button--muted" href="/importacoes">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="/importacoes/preview" enctype="multipart/form-data" class="form-grid">
            <?= Csrf::field() ?>

            <div class="form-field">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" required>
                    <option value="">Selecione</option>
                    <?php foreach ($types as $type => $template): ?>
                        <option value="<?= $safe($type) ?>" <?= ($input['tipo'] ?? '') === $type ? 'selected' : '' ?>>
                            <?= $safe($template['label'] ?? $type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('tipo') ?>
            </div>

            <?php if ($isAdmin): ?>
                <div class="form-field">
                    <label for="vendedor_id">Vendedor padrao</label>
                    <select id="vendedor_id" name="vendedor_id">
                        <option value="">Usar vendedor do CSV</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($input['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field form-field--wide">
                <label for="arquivo">Arquivo CSV</label>
                <input id="arquivo" type="file" name="arquivo" accept=".csv,text/csv" required>
                <?= $fieldError('arquivo') ?>
                <?= $fieldError('geral') ?>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Gerar preview</button>
                <a class="button button--muted" href="/importacoes">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Templates CSV</h2>
        <span class="badge">Limite <?= $safe($maxMb) ?> MB</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Cabecalho</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($types as $type => $template): ?>
                    <tr>
                        <td><?= $safe($template['label'] ?? $type) ?></td>
                        <td><?= $safe(implode(', ', $template['headers'] ?? [])) ?></td>
                        <td><a class="button button--small button--muted" href="/importacoes/templates/<?= $safe($type) ?>">Baixar</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
