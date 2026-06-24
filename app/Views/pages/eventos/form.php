<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$dateTimeValue = static fn ($value): string => $value ? date('Y-m-d\TH:i', strtotime((string) $value)) : '';
$active = array_key_exists('ativo', $evento) ? (int) $evento['ativo'] : 1;
$categoryLabels = [
    'cafe_atelie' => 'Café no Ateliê',
    'portas_abertas' => 'Portas Abertas Munó',
    'atelie_vivo' => 'Ateliê Vivo',
    'industria_aberta' => 'Indústria Aberta',
    'circuito_design' => 'Circuito Design Munó',
    'muno_talks' => 'Munó Talks',
    'celebra_muno' => 'Celebra Munó',
    'outro' => 'Outro / personalizado',
];
$layerLabels = [
    'leve' => 'Leve / Traço',
    'tecnico' => 'Técnico / experiência',
    'premium' => 'Premium / estratégico',
];
$legacyToHtml = [
    'cafe' => 'cafe_atelie',
    'visita' => 'portas_abertas',
    'relacionamento' => 'celebra_muno',
    'treinamento' => 'muno_talks',
    'showroom' => 'atelie_vivo',
    'palestra' => 'muno_talks',
    'campanha' => 'circuito_design',
    'outro' => 'outro',
];
$currentCategoryHtml = $evento['categoria_html'] ?? ($legacyToHtml[$evento['categoria'] ?? ''] ?? 'cafe_atelie');
$currentLayer = $evento['camada'] ?? 'leve';
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Dados principais, agenda e responsabilidade comercial do evento.</p>
    </div>
    <a class="button button--muted" href="/eventos">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <?php if ($isAdmin): ?>
                <div class="form-field">
                    <label for="vendedor_id">Vendedor responsavel</label>
                    <select id="vendedor_id" name="vendedor_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($evento['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>><?= $safe($vendedor['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($evento['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="categoria_html">Categoria</label>
                <select id="categoria_html" name="categoria_html" required>
                    <?php foreach (($categoriasHtml ?? array_keys($categoryLabels)) as $categoria): ?>
                        <option value="<?= $safe($categoria) ?>" <?= $currentCategoryHtml === $categoria ? 'selected' : '' ?>><?= $safe($categoryLabels[$categoria] ?? $categoria) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('categoria_html') ?>
            </div>

            <div class="form-field">
                <label for="camada">Camada de pontuação</label>
                <select id="camada" name="camada" required>
                    <?php foreach (($camadas ?? array_keys($layerLabels)) as $camada): ?>
                        <option value="<?= $safe($camada) ?>" <?= $currentLayer === $camada ? 'selected' : '' ?>><?= $safe($layerLabels[$camada] ?? $camada) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('camada') ?>
            </div>

            <div class="form-field">
                <label for="tipo_evento">Formato</label>
                <select id="tipo_evento" name="tipo_evento" required>
                    <?php foreach (['presencial', 'online', 'hibrido'] as $tipo): ?>
                        <option value="<?= $safe($tipo) ?>" <?= ($evento['tipo_evento'] ?? 'presencial') === $tipo ? 'selected' : '' ?>><?= $safe($tipo) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('tipo_evento') ?>
            </div>

            <div class="form-field">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="rascunho" <?= ($evento['status'] ?? 'rascunho') === 'rascunho' ? 'selected' : '' ?>>Rascunho</option>
                    <option value="agendado" <?= ($evento['status'] ?? '') === 'agendado' ? 'selected' : '' ?>>Agendado</option>
                </select>
                <?= $fieldError('status') ?>
            </div>

            <div class="form-field">
                <label for="data_inicio">Inicio</label>
                <input id="data_inicio" type="datetime-local" name="data_inicio" value="<?= $safe($dateTimeValue($evento['data_inicio'] ?? '')) ?>" required>
                <?= $fieldError('data_inicio') ?>
            </div>

            <div class="form-field">
                <label for="data_fim">Fim</label>
                <input id="data_fim" type="datetime-local" name="data_fim" value="<?= $safe($dateTimeValue($evento['data_fim'] ?? '')) ?>">
                <?= $fieldError('data_fim') ?>
            </div>

            <div class="form-field">
                <label for="local">Local</label>
                <input id="local" name="local" value="<?= $safe($evento['local'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="capacidade">Capacidade</label>
                <input id="capacidade" type="number" min="0" name="capacidade" value="<?= $safe($evento['capacidade'] ?? '') ?>">
                <?= $fieldError('capacidade') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="endereco">Endereco</label>
                <input id="endereco" name="endereco" value="<?= $safe($evento['endereco'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="cidade">Cidade</label>
                <input id="cidade" name="cidade" value="<?= $safe($evento['cidade'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="uf">UF</label>
                <input id="uf" name="uf" maxlength="2" value="<?= $safe($evento['uf'] ?? '') ?>">
                <?= $fieldError('uf') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="publico_alvo">Publico-alvo</label>
                <input id="publico_alvo" name="publico_alvo" value="<?= $safe($evento['publico_alvo'] ?? '') ?>">
            </div>

            <div class="form-field form-field--wide">
                <label for="objetivo">Objetivo</label>
                <textarea id="objetivo" name="objetivo"><?= $safe($evento['objetivo'] ?? '') ?></textarea>
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descricao</label>
                <textarea id="descricao" name="descricao"><?= $safe($evento['descricao'] ?? '') ?></textarea>
            </div>

            <div class="form-field form-field--wide">
                <label for="observacoes">Observacoes</label>
                <textarea id="observacoes" name="observacoes"><?= $safe($evento['observacoes'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/eventos">Cancelar</a>
            </div>
        </form>
    </div>
</section>
