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
$active = array_key_exists('ativo', $reuniao) ? (int) $reuniao['ativo'] : 1;
$statusLabels = ['agendada' => 'Agendada', 'realizada' => 'Realizada', 'cancelada' => 'Cancelada', 'remarcada' => 'Remarcada'];
$resultLabels = ['pendente' => 'Pendente', 'produtiva' => 'Produtiva', 'sem_avanco' => 'Sem avanço', 'reagendar' => 'Reagendar', 'oportunidade' => 'Oportunidade', 'outro' => 'Outro'];
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Agende ou registre uma reunião vinculada à carteira comercial.</p>
    </div>
    <a class="button button--muted" href="<?= $redirectToNegociacao && !empty($reuniao['negociacao_id']) ? '/negociacoes/' . (int) $reuniao['negociacao_id'] : '/reunioes' ?>">Voltar</a>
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
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($reuniao['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="negociacao_id">Negociação</label>
                <select id="negociacao_id" name="negociacao_id" data-scope-select>
                    <option value="">Sem negociação</option>
                    <?php foreach ($negociacoes as $negociacao): ?>
                        <option value="<?= (int) $negociacao['id'] ?>" data-vendedor-id="<?= (int) $negociacao['vendedor_id'] ?>" <?= (int) ($reuniao['negociacao_id'] ?? 0) === (int) $negociacao['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int) $cliente['id'] ?>" data-vendedor-id="<?= (int) $cliente['vendedor_id'] ?>" <?= (int) ($reuniao['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int) $arquiteto['id'] ?>" data-vendedor-id="<?= (int) $arquiteto['vendedor_id'] ?>" <?= (int) ($reuniao['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>>
                            <?= $safe($arquiteto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('arquiteto_id') ?>
            </div>

            <div class="form-field">
                <label for="escritorio_id">Escritório</label>
                <select id="escritorio_id" name="escritorio_id" data-scope-select>
                    <option value="">Sem escritório</option>
                    <?php foreach ($escritorios as $escritorio): ?>
                        <option value="<?= (int) $escritorio['id'] ?>" data-vendedor-id="<?= (int) $escritorio['vendedor_id'] ?>" <?= (int) ($reuniao['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>>
                            <?= $safe($escritorio['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field">
                <label for="titulo">Título</label>
                <input id="titulo" name="titulo" value="<?= $safe($reuniao['titulo'] ?? '') ?>" required>
                <?= $fieldError('titulo') ?>
            </div>

            <div class="form-field">
                <label for="formato">Formato</label>
                <select id="formato" name="formato">
                    <?php foreach (['presencial', 'online', 'telefone'] as $formato): ?>
                        <option value="<?= $safe($formato) ?>" <?= ($reuniao['formato'] ?? 'presencial') === $formato ? 'selected' : '' ?>><?= $safe($formato) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('formato') ?>
            </div>

            <div class="form-field">
                <label for="data_reuniao">Data da reunião</label>
                <input id="data_reuniao" type="datetime-local" name="data_reuniao" value="<?= $safe($dt($reuniao['data_reuniao'] ?? '')) ?>" required>
                <?= $fieldError('data_reuniao') ?>
            </div>

            <div class="form-field">
                <label for="data_fim">Fim</label>
                <input id="data_fim" type="datetime-local" name="data_fim" value="<?= $safe($dt($reuniao['data_fim'] ?? '')) ?>">
                <?= $fieldError('data_fim') ?>
            </div>

            <div class="form-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (['agendada', 'realizada', 'cancelada', 'remarcada'] as $statusOption): ?>
                        <option value="<?= $safe($statusOption) ?>" <?= ($reuniao['status'] ?? 'agendada') === $statusOption ? 'selected' : '' ?>><?= $safe($statusLabels[$statusOption]) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('status') ?>
            </div>

            <div class="form-field">
                <label for="resultado">Resultado</label>
                <select id="resultado" name="resultado">
                    <?php foreach (['pendente', 'produtiva', 'sem_avanco', 'reagendar', 'oportunidade', 'outro'] as $resultado): ?>
                        <option value="<?= $safe($resultado) ?>" <?= ($reuniao['resultado'] ?? 'pendente') === $resultado ? 'selected' : '' ?>><?= $safe($resultLabels[$resultado]) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('resultado') ?>
            </div>

            <div class="form-field">
                <label for="local">Local</label>
                <input id="local" name="local" value="<?= $safe($reuniao['local'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="link">Link</label>
                <input id="link" name="link" value="<?= $safe($reuniao['link'] ?? '') ?>">
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao"><?= $safe($reuniao['descricao'] ?? '') ?></textarea>
            </div>

            <div class="form-field form-field--wide">
                <label for="resumo">Resumo</label>
                <textarea id="resumo" name="resumo"><?= $safe($reuniao['resumo'] ?? '') ?></textarea>
            </div>

            <div class="form-field form-field--wide">
                <label for="proximos_passos">Próximos passos</label>
                <textarea id="proximos_passos" name="proximos_passos"><?= $safe($reuniao['proximos_passos'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativa
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="<?= $redirectToNegociacao && !empty($reuniao['negociacao_id']) ? '/negociacoes/' . (int) $reuniao['negociacao_id'] : '/reunioes' ?>">Cancelar</a>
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
