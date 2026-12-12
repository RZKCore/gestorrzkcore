<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<form class="card form-card" method="post">
<?= csrf_field() ?>
<?php if (! empty($errors)): ?><div class="errors"><?php foreach ($errors as $error): ?><div><?= esc($error) ?></div><?php endforeach ?></div><?php endif ?>
<div class="form-grid">
    <div class="field"><label>Nome *</label><input name="name" maxlength="150" required value="<?= esc(old('name', $client['name'] ?? '')) ?>"></div>
    <div class="field"><label>Telefone / WhatsApp</label><input name="phone" maxlength="40" value="<?= esc(old('phone', $client['phone'] ?? '')) ?>" placeholder="(11) 99999-9999"><small class="eyebrow">Informe o DDD para criar o atalho de mensagem.</small></div>
    <div class="field"><label>E-mail</label><input name="email" type="email" maxlength="190" value="<?= esc(old('email', $client['email'] ?? '')) ?>"></div>
    <div class="field"><label>Plano / pacote</label><input name="plan" maxlength="120" value="<?= esc(old('plan', $client['plan'] ?? '')) ?>"></div>
    <div class="field"><label>Valor mensal (R$)</label><input name="price" type="number" min="0" max="99999999.99" step="0.01" value="<?= esc(old('price', $client['price'] ?? '0.00')) ?>"></div>
    <div class="field"><label>Painel</label><select name="panel_id"><option value="">Sem painel vinculado</option><?php foreach ($panels as $panel): ?><option value="<?= esc($panel['id']) ?>" <?= (string) old('panel_id', $client['panel_id'] ?? $selectedPanelId ?? '') === (string) $panel['id'] ? 'selected' : '' ?>><?= esc($panel['name']) ?> · <?= esc($panel['provider']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label>Próximo vencimento</label><input name="due_date" type="date" value="<?= esc(old('due_date', $client['due_date'] ?? '')) ?>"></div>
    <div class="field"><label>Status</label><select name="status"><?php foreach (['Ativo', 'Pausado', 'Cancelado'] as $status): ?><option value="<?= esc($status) ?>" <?= old('status', $client['status'] ?? 'Ativo') === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach ?></select></div>
    <div class="field full"><label>Observações</label><textarea name="notes" maxlength="16000"><?= esc(old('notes', $client['notes'] ?? '')) ?></textarea></div>
</div>
<div class="actions"><button>Salvar cliente</button><a class="button secondary" href="<?= site_url('clientes') ?>">Cancelar</a></div>
</form>
<?= $this->endSection() ?>
