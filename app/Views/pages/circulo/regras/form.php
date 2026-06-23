<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$error = static fn (string $field): string => isset($errors[$field]) ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
?>
<section class="page-header"><div><h1><?= $safe($title) ?></h1><p>Defina origem, participante, cálculo e validade.</p></div><a class="button button--muted" href="/circulo/regras">Voltar</a></section>
<section class="panel"><div class="panel__body"><form method="post" action="<?= $safe($action) ?>" class="form-grid"><?= Csrf::field() ?>
    <div class="form-field"><label for="codigo">Codigo</label><input id="codigo" name="codigo" value="<?= $safe($regra['codigo'] ?? '') ?>" required><?= $error('codigo') ?></div>
    <div class="form-field"><label for="nome">Nome</label><input id="nome" name="nome" value="<?= $safe($regra['nome'] ?? '') ?>" required><?= $error('nome') ?></div>
    <div class="form-field"><label for="origem">Origem</label><select id="origem" name="origem"><?php foreach (['manual', 'evento_presenca', 'reuniao_realizada', 'orcamento_aprovado', 'negociacao_ganha', 'ajuste', 'orcamento_emitido', 'venda_realizada', 'conteudo'] as $item): ?><option value="<?= $item ?>" <?= ($regra['origem'] ?? 'manual') === $item ? 'selected' : '' ?>><?= $item ?></option><?php endforeach; ?></select><?= $error('origem') ?></div>
    <div class="form-field"><label for="entidade_tipo">Entidade</label><select id="entidade_tipo" name="entidade_tipo"><?php foreach (['arquiteto', 'escritorio', 'ambos'] as $item): ?><option value="<?= $item ?>" <?= ($regra['entidade_tipo'] ?? 'arquiteto') === $item ? 'selected' : '' ?>><?= $item ?></option><?php endforeach; ?></select><?= $error('entidade_tipo') ?></div>
    <div class="form-field"><label for="tipo_pontuacao">Calculo</label><select id="tipo_pontuacao" name="tipo_pontuacao"><option value="fixa" <?= ($regra['tipo_pontuacao'] ?? 'fixa') === 'fixa' ? 'selected' : '' ?>>Fixa</option><option value="percentual_valor" <?= ($regra['tipo_pontuacao'] ?? '') === 'percentual_valor' ? 'selected' : '' ?>>Percentual do valor</option></select><?= $error('tipo_pontuacao') ?></div>
    <div class="form-field"><label for="pontos">Pontos fixos</label><input id="pontos" type="number" name="pontos" value="<?= $safe($regra['pontos'] ?? 0) ?>"><?= $error('pontos') ?></div>
    <div class="form-field"><label for="percentual_valor">Percentual</label><input id="percentual_valor" type="number" min="0" step="0.0001" name="percentual_valor" value="<?= $safe($regra['percentual_valor'] ?? '') ?>"><?= $error('percentual_valor') ?></div>
    <div class="form-field"><label for="validade_dias">Validade em dias</label><input id="validade_dias" type="number" min="1" name="validade_dias" value="<?= $safe($regra['validade_dias'] ?? '') ?>"><?= $error('validade_dias') ?></div>
    <div class="form-field form-field--wide"><label for="descricao">Descricao</label><textarea id="descricao" name="descricao"><?= $safe($regra['descricao'] ?? '') ?></textarea></div>
    <label class="checkbox-field"><input type="hidden" name="automatico" value="0"><input type="checkbox" name="automatico" value="1" <?= (int) ($regra['automatico'] ?? 0) === 1 ? 'checked' : '' ?>>Automatico</label>
    <label class="checkbox-field"><input type="hidden" name="ativo" value="0"><input type="checkbox" name="ativo" value="1" <?= (int) ($regra['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>Ativo</label>
    <div class="form-actions"><button class="button" type="submit">Salvar</button><a class="button button--muted" href="/circulo/regras">Cancelar</a></div>
</form></div></section>
