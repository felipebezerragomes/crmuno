<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $custo) ? (int) $custo['ativo'] : 1;
$categoryLabels = [
    'alimentacao' => 'Alimentação',
    'materiais' => 'Materiais',
    'estrutura' => 'Estrutura',
    'equipe' => 'Equipe',
    'foto_video_brindes' => 'Foto, vídeo e brindes',
    'outros' => 'Outros',
    'espaco' => 'Espaço',
    'buffet' => 'Buffet',
    'decoracao' => 'Decoração',
    'brindes' => 'Brindes',
    'transporte' => 'Transporte',
    'midia' => 'Mídia',
];
$statusLabels = ['previsto' => 'Cotado - ainda não fechado', 'aprovado' => 'Fechado - entra na somatória', 'realizado' => 'Fechado realizado'];
?>
<section class="page-header">
    <div><h1><?= $safe($title) ?></h1><p><?= $safe($evento['nome']) ?></p></div>
    <a class="button button--muted" href="/eventos/<?= (int) $evento['id'] ?>/orcamento">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>
            <div class="form-field">
                <label for="categoria">Categoria</label>
                <select id="categoria" name="categoria" required>
                    <?php foreach (array_keys($categoryLabels) as $categoria): ?>
                        <option value="<?= $safe($categoria) ?>" <?= ($custo['categoria'] ?? 'outros') === $categoria ? 'selected' : '' ?>><?= $safe($categoryLabels[$categoria]) ?></option>
                    <?php endforeach; ?>
                </select><?= $fieldError('categoria') ?>
            </div>
            <div class="form-field"><label for="status">Status</label><select id="status" name="status" required><?php foreach (array_keys($statusLabels) as $status): ?><option value="<?= $safe($status) ?>" <?= ($custo['status'] ?? 'previsto') === $status ? 'selected' : '' ?>><?= $safe($statusLabels[$status]) ?></option><?php endforeach; ?></select><?= $fieldError('status') ?></div>
            <div class="form-field form-field--wide"><label for="descricao">Descricao</label><input id="descricao" name="descricao" value="<?= $safe($custo['descricao'] ?? '') ?>" required><?= $fieldError('descricao') ?></div>
            <div class="form-field"><label for="fornecedor">Fornecedor</label><input id="fornecedor" name="fornecedor" value="<?= $safe($custo['fornecedor'] ?? '') ?>"></div>
            <div class="form-field"><label for="valor_previsto">Valor cotado</label><input id="valor_previsto" name="valor_previsto" inputmode="decimal" value="<?= $safe($custo['valor_previsto'] ?? '0.00') ?>"><?= $fieldError('valor_previsto') ?></div>
            <div class="form-field"><label for="valor_realizado">Valor fechado</label><input id="valor_realizado" name="valor_realizado" inputmode="decimal" value="<?= $safe($custo['valor_realizado'] ?? '0.00') ?>"><?= $fieldError('valor_realizado') ?></div>
            <div class="form-field"><label for="data_prevista">Data prevista</label><input id="data_prevista" type="date" name="data_prevista" value="<?= $safe($custo['data_prevista'] ?? '') ?>"><?= $fieldError('data_prevista') ?></div>
            <div class="form-field"><label for="data_realizada">Data realizada</label><input id="data_realizada" type="date" name="data_realizada" value="<?= $safe($custo['data_realizada'] ?? '') ?>"><?= $fieldError('data_realizada') ?></div>
            <div class="form-field form-field--wide"><label for="observacoes">Observacoes</label><textarea id="observacoes" name="observacoes"><?= $safe($custo['observacoes'] ?? '') ?></textarea></div>
            <label class="checkbox-field"><input type="hidden" name="ativo" value="0"><input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>> Ativo</label>
            <div class="form-actions"><button class="button" type="submit">Salvar</button><a class="button button--muted" href="/eventos/<?= (int) $evento['id'] ?>/orcamento">Cancelar</a></div>
        </form>
    </div>
</section>
