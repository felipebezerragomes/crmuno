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
$active = array_key_exists('ativo', $tentativa) ? (int) $tentativa['ativo'] : 1;
$responseLabels = [
    'sem_resposta' => 'Pendente',
    'aceitou' => 'Positiva',
    'recusou' => 'Negativa',
    'remarcar' => 'Pendente / remarcar',
    'outro' => 'Pendente / outro',
];
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Registre o contato feito para tentar agendar uma reunião.</p>
    </div>
    <a class="button button--muted" href="<?= $redirectToNegociacao && !empty($tentativa['negociacao_id']) ? '/negociacoes/' . (int) $tentativa['negociacao_id'] : '/tentativas-reuniao' ?>">Voltar</a>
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
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($tentativa['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int) $negociacao['id'] ?>" data-vendedor-id="<?= (int) $negociacao['vendedor_id'] ?>" <?= (int) ($tentativa['negociacao_id'] ?? 0) === (int) $negociacao['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int) $cliente['id'] ?>" data-vendedor-id="<?= (int) $cliente['vendedor_id'] ?>" <?= (int) ($tentativa['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int) $arquiteto['id'] ?>" data-vendedor-id="<?= (int) $arquiteto['vendedor_id'] ?>" <?= (int) ($tentativa['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int) $escritorio['id'] ?>" data-vendedor-id="<?= (int) $escritorio['vendedor_id'] ?>" <?= (int) ($tentativa['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>>
                            <?= $safe($escritorio['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field">
                <label for="meio">Meio</label>
                <select id="meio" name="meio">
                    <?php foreach (['whatsapp', 'telefone', 'email', 'presencial', 'outro'] as $meio): ?>
                        <option value="<?= $safe($meio) ?>" <?= ($tentativa['meio'] ?? 'whatsapp') === $meio ? 'selected' : '' ?>><?= $safe($meio) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('meio') ?>
            </div>

            <div class="form-field">
                <label for="data_tentativa">Data da tentativa</label>
                <input id="data_tentativa" type="datetime-local" name="data_tentativa" value="<?= $safe($dt($tentativa['data_tentativa'] ?? date('Y-m-d H:i:s'))) ?>" required>
                <?= $fieldError('data_tentativa') ?>
            </div>

            <div class="form-field">
                <label for="resposta">Resposta</label>
                <select id="resposta" name="resposta">
                    <?php foreach (['sem_resposta', 'aceitou', 'recusou', 'remarcar', 'outro'] as $resposta): ?>
                        <option value="<?= $safe($resposta) ?>" <?= ($tentativa['resposta'] ?? 'sem_resposta') === $resposta ? 'selected' : '' ?>><?= $safe($responseLabels[$resposta]) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('resposta') ?>
            </div>

            <div class="form-field">
                <label for="objetivo">Objetivo</label>
                <input id="objetivo" name="objetivo" value="<?= $safe($tentativa['objetivo'] ?? '') ?>">
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="gerou_reuniao" value="0">
                <input type="checkbox" name="gerou_reuniao" value="1" <?= (int) ($tentativa['gerou_reuniao'] ?? 0) === 1 ? 'checked' : '' ?>>
                Gerou reunião
            </label>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativa
            </label>

            <div class="form-field form-field--wide">
                <label for="observacoes">Observações</label>
                <textarea id="observacoes" name="observacoes"><?= $safe($tentativa['observacoes'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="<?= $redirectToNegociacao && !empty($tentativa['negociacao_id']) ? '/negociacoes/' . (int) $tentativa['negociacao_id'] : '/tentativas-reuniao' ?>">Cancelar</a>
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
