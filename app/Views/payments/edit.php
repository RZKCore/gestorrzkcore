<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h2>Corrigir pagamento</h2><p>Atualize os dados do recebimento registrado.</p></div></div>
<div class="flash">Corrigir o pagamento não altera o vencimento cadastrado do cliente. Para mudar o vencimento, edite o cadastro do cliente.</div>
<?php if (! empty($errors)): ?><div class="errors"><?php foreach ($errors as $error): ?><div><?= esc($error) ?></div><?php endforeach ?></div><?php endif ?>
<form class="card form-card" method="post" action="<?= site_url('pagamentos/' . $payment['id'] . '/editar') ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Cliente *</label><select name="client_id" required><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= (int) old('client_id', $payment['client_id']) === (int) $client['id'] ? 'selected' : '' ?>><?= esc($client['name']) ?></option><?php endforeach ?></select></div>
        <div class="field"><label>Valor recebido (R$) *</label><input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" value="<?= esc(old('amount', $payment['amount'])) ?>" required></div>
        <div class="field"><label>Data do pagamento *</label><input type="date" name="paid_at" value="<?= esc(old('paid_at', $payment['paid_at'])) ?>" required></div>
        <div class="field"><label>Forma de pagamento</label><select name="method"><option value="">Não informada</option><?php foreach (['Pix', 'Dinheiro', 'Cartão', 'Transferência', 'Outro'] as $method): ?><option value="<?= esc($method) ?>" <?= old('method', $payment['method'] ?? '') === $method ? 'selected' : '' ?>><?= esc($method) ?></option><?php endforeach ?></select></div>
        <div class="field full"><label>Observações</label><textarea name="notes" maxlength="16000"><?= esc(old('notes', $payment['notes'] ?? '')) ?></textarea></div>
    </div>
    <div class="actions"><button>Salvar correção</button><a class="button secondary" href="<?= site_url('pagamentos') ?>">Cancelar</a></div>
</form>
<?= $this->endSection() ?>
