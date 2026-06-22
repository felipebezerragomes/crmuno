<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$dateTimeValue = static fn ($value): string => $value ? date('Y-m-d\TH:i', strtotime((string) $value)) : '';
$tipo = (string) ($convite['convidado_tipo'] ?? 'arquiteto');
$active = array_key_exists('ativo', $convite) ? (int) $convite['ativo'] : 1;
?>
<section class="page-header">
    <div><h1><?= $safe($title) ?></h1><p><?= $safe($evento['nome']) ?></p></div>
    <a class="button button--muted" href="/eventos/<?= (int) $evento['id'] ?>/convites">Voltar</a>
</section>

<?php if (!empty($convite['id'])): ?>
    <section class="panel"><div class="panel__body"><div class="info-grid">
        <div class="info-item"><div class="info-item__label">Status</div><div class="info-item__value"><?= $safe($convite['status_convite'] ?? null) ?></div></div>
        <div class="info-item"><div class="info-item__label">Resposta</div><div class="info-item__value"><?= $safe($convite['resposta'] ?? null) ?></div></div>
        <div class="info-item"><div class="info-item__label">Presenca</div><div class="info-item__value"><?= $safe($convite['presenca'] ?? null) ?></div></div>
    </div></div></section>
<?php endif; ?>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>
            <div class="form-field">
                <label for="convidado_tipo">Tipo de convidado</label>
                <select id="convidado_tipo" name="convidado_tipo" required data-guest-type>
                    <option value="arquiteto" <?= $tipo === 'arquiteto' ? 'selected' : '' ?>>Especificador</option>
                    <option value="escritorio" <?= $tipo === 'escritorio' ? 'selected' : '' ?>>Escritorio</option>
                    <option value="cliente" <?= $tipo === 'cliente' ? 'selected' : '' ?>>Cliente</option>
                    <?php if ($isAdmin): ?><option value="avulso" <?= $tipo === 'avulso' ? 'selected' : '' ?>>Avulso</option><?php endif; ?>
                </select>
                <?= $fieldError('convidado_tipo') ?>
            </div>

            <div class="form-field" data-guest-field="arquiteto">
                <label for="arquiteto_id">Especificador</label>
                <select id="arquiteto_id" name="arquiteto_id">
                    <option value="">Selecione</option>
                    <?php foreach ($arquitetos as $arquiteto): ?>
                        <option value="<?= (int) $arquiteto['id'] ?>" <?= (int) ($convite['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>><?= $safe($arquiteto['nome']) ?></option>
                    <?php endforeach; ?>
                </select><?= $fieldError('arquiteto_id') ?>
            </div>

            <div class="form-field" data-guest-field="escritorio">
                <label for="escritorio_id">Escritorio</label>
                <select id="escritorio_id" name="escritorio_id">
                    <option value="">Selecione</option>
                    <?php foreach ($escritorios as $escritorio): ?>
                        <option value="<?= (int) $escritorio['id'] ?>" <?= (int) ($convite['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>><?= $safe($escritorio['nome']) ?></option>
                    <?php endforeach; ?>
                </select><?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field" data-guest-field="cliente">
                <label for="cliente_id">Cliente</label>
                <select id="cliente_id" name="cliente_id">
                    <option value="">Selecione</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= (int) $cliente['id'] ?>" <?= (int) ($convite['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : '' ?>><?= $safe($cliente['nome']) ?></option>
                    <?php endforeach; ?>
                </select><?= $fieldError('cliente_id') ?>
            </div>

            <div class="form-field" data-guest-field="avulso">
                <label for="nome_convidado">Nome do convidado</label>
                <input id="nome_convidado" name="nome_convidado" value="<?= $safe($convite['nome_convidado'] ?? '') ?>">
                <?= $fieldError('nome_convidado') ?>
            </div>

            <div class="form-field"><label for="email_convidado">E-mail</label><input id="email_convidado" type="email" name="email_convidado" value="<?= $safe($convite['email_convidado'] ?? '') ?>"><?= $fieldError('email_convidado') ?></div>
            <div class="form-field"><label for="telefone_convidado">Telefone</label><input id="telefone_convidado" name="telefone_convidado" value="<?= $safe($convite['telefone_convidado'] ?? '') ?>"></div>
            <div class="form-field">
                <label for="status_convite">Status inicial</label>
                <select id="status_convite" name="status_convite"><option value="convidado" <?= ($convite['status_convite'] ?? 'convidado') === 'convidado' ? 'selected' : '' ?>>Convidado</option><option value="pendente" <?= ($convite['status_convite'] ?? '') === 'pendente' ? 'selected' : '' ?>>Pendente</option></select>
                <?= $fieldError('status_convite') ?>
            </div>
            <div class="form-field"><label for="data_convite">Data do convite</label><input id="data_convite" type="datetime-local" name="data_convite" value="<?= $safe($dateTimeValue($convite['data_convite'] ?? date('Y-m-d H:i:s'))) ?>"><?= $fieldError('data_convite') ?></div>
            <div class="form-field form-field--wide"><label for="observacoes">Observacoes</label><textarea id="observacoes" name="observacoes"><?= $safe($convite['observacoes'] ?? '') ?></textarea></div>
            <label class="checkbox-field"><input type="hidden" name="ativo" value="0"><input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>> Ativo</label>
            <div class="form-actions"><button class="button" type="submit">Salvar</button><a class="button button--muted" href="/eventos/<?= (int) $evento['id'] ?>/convites">Cancelar</a></div>
        </form>
    </div>
</section>

<script>
(() => {
    const type = document.querySelector('[data-guest-type]');
    const fields = document.querySelectorAll('[data-guest-field]');
    if (!type) return;
    const sync = () => fields.forEach((field) => { field.hidden = field.dataset.guestField !== type.value; });
    type.addEventListener('change', sync);
    sync();
})();
</script>
