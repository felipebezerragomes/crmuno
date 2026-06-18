<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$dt = static function ($value): string {
    $value = trim((string) ($value ?? ''));
    return $value === '' ? '' : str_replace(' ', 'T', substr($value, 0, 16));
};
$redirectToNegociacao = str_starts_with($action, '/negociacoes/');
$active = array_key_exists('ativo', $atividade) ? (int) $atividade['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Vincule a atividade a uma negociacao, cliente, especificador ou escritorio.</p>
    </div>
    <a class="button button--muted" href="<?= $redirectToNegociacao && !empty($atividade['negociacao_id']) ? '/negociacoes/' . (int) $atividade['negociacao_id'] : '/atividades' ?>">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>
            <?php if ($redirectToNegociacao): ?>
                <input type="hidden" name="_redirect" value="negociacao">
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <div class="form-field">
                    <label for="vendedor_id">Vendedor</label>
                    <select id="vendedor_id" name="vendedor_id" required data-vendedor-select>
                        <option value="">Selecione</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($atividade['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="negociacao_id">Negociacao</label>
                <select id="negociacao_id" name="negociacao_id" data-scope-select>
                    <option value="">Sem negociacao</option>
                    <?php foreach ($negociacoes as $negociacao): ?>
                        <option value="<?= (int) $negociacao['id'] ?>" data-vendedor-id="<?= (int) $negociacao['vendedor_id'] ?>" <?= (int) ($atividade['negociacao_id'] ?? 0) === (int) $negociacao['id'] ? 'selected' : '' ?>>
                            <?= $safe($negociacao['titulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('negociacao_id') ?>
            </div>

            <div class="form-field">
                <label for="cliente_id">Cliente</label>
                <select id="cliente_id" name="cliente_id" data-scope-select>
                    <option value="">Sem cliente</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= (int) $cliente['id'] ?>" data-vendedor-id="<?= (int) $cliente['vendedor_id'] ?>" <?= (int) ($atividade['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : '' ?>>
                            <?= $safe($cliente['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('cliente_id') ?>
            </div>

            <div class="form-field">
                <label for="arquiteto_id">Especificador</label>
                <select id="arquiteto_id" name="arquiteto_id" data-scope-select>
                    <option value="">Sem especificador</option>
                    <?php foreach ($arquitetos as $arquiteto): ?>
                        <option value="<?= (int) $arquiteto['id'] ?>" data-vendedor-id="<?= (int) $arquiteto['vendedor_id'] ?>" <?= (int) ($atividade['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>>
                            <?= $safe($arquiteto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('arquiteto_id') ?>
            </div>

            <div class="form-field">
                <label for="escritorio_id">Escritorio</label>
                <select id="escritorio_id" name="escritorio_id" data-scope-select>
                    <option value="">Sem escritorio</option>
                    <?php foreach ($escritorios as $escritorio): ?>
                        <option value="<?= (int) $escritorio['id'] ?>" data-vendedor-id="<?= (int) $escritorio['vendedor_id'] ?>" <?= (int) ($atividade['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>>
                            <?= $safe($escritorio['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">
                    <?php foreach (['tarefa', 'ligacao', 'whatsapp', 'email', 'follow_up', 'visita', 'outro'] as $tipo): ?>
                        <option value="<?= $safe($tipo) ?>" <?= ($atividade['tipo'] ?? 'tarefa') === $tipo ? 'selected' : '' ?>><?= $safe($tipo) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('tipo') ?>
            </div>

            <div class="form-field">
                <label for="titulo">Titulo</label>
                <input id="titulo" name="titulo" value="<?= $safe($atividade['titulo'] ?? '') ?>" required>
                <?= $fieldError('titulo') ?>
            </div>

            <div class="form-field">
                <label for="prioridade">Prioridade</label>
                <select id="prioridade" name="prioridade">
                    <?php foreach (['baixa', 'media', 'alta'] as $prioridade): ?>
                        <option value="<?= $safe($prioridade) ?>" <?= ($atividade['prioridade'] ?? 'media') === $prioridade ? 'selected' : '' ?>><?= $safe($prioridade) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('prioridade') ?>
            </div>

            <div class="form-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (['pendente', 'realizada', 'cancelada'] as $statusOption): ?>
                        <option value="<?= $safe($statusOption) ?>" <?= ($atividade['status'] ?? 'pendente') === $statusOption ? 'selected' : '' ?>><?= $safe($statusOption) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('status') ?>
            </div>

            <div class="form-field">
                <label for="data_prevista">Data prevista</label>
                <input id="data_prevista" type="datetime-local" name="data_prevista" value="<?= $safe($dt($atividade['data_prevista'] ?? '')) ?>">
                <?= $fieldError('data_prevista') ?>
            </div>

            <div class="form-field">
                <label for="data_realizada">Data realizada</label>
                <input id="data_realizada" type="datetime-local" name="data_realizada" value="<?= $safe($dt($atividade['data_realizada'] ?? '')) ?>">
                <?= $fieldError('data_realizada') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descricao</label>
                <textarea id="descricao" name="descricao"><?= $safe($atividade['descricao'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativa
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="<?= $redirectToNegociacao && !empty($atividade['negociacao_id']) ? '/negociacoes/' . (int) $atividade['negociacao_id'] : '/atividades' ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const vendedor = document.querySelector('[data-vendedor-select]');
    const selects = document.querySelectorAll('[data-scope-select]');
    if (!vendedor) return;
    const sync = () => {
        selects.forEach((select) => {
            const selected = select.options[select.selectedIndex];
            select.querySelectorAll('option[data-vendedor-id]').forEach((option) => {
                option.hidden = vendedor.value !== '' && option.dataset.vendedorId !== vendedor.value;
            });
            if (selected && selected.hidden) select.value = '';
        });
    };
    vendedor.addEventListener('change', sync);
    sync();
})();
</script>
