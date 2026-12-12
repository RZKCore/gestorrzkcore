<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $overdue = ! empty($client['due_date']) && $client['due_date'] < date('Y-m-d'); ?>
<div class="section-head">
    <div><h2><?= esc($client['name']) ?></h2><p>Ficha individual do cliente</p></div>
    <div class="actions">
        <a class="button secondary" href="<?= site_url('clientes/' . $client['id'] . '/editar') ?>">Editar cadastro</a>
        <a class="button" href="<?= site_url('pagamentos?client_id=' . $client['id']) ?>">Registrar pagamento</a>
        <?php if ($whatsappUrl): ?><a class="button" style="background:#168b55" href="<?= esc($whatsappUrl) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?>
    </div>
</div>
<div class="grid stats">
    <div class="card"><div class="stat-label">Status</div><div class="stat-value" style="font-size:22px"><?= esc($client['status']) ?></div><div class="stat-foot"><?= esc($client['plan'] ?: 'Plano não informado') ?></div></div>
    <div class="card"><div class="stat-label">Próximo vencimento</div><div class="stat-value" style="font-size:22px"><?= $client['due_date'] ? esc(date('d/m/Y', strtotime($client['due_date']))) : '—' ?></div><div class="stat-foot"><?= $overdue ? 'Vencimento em atraso' : 'Mensalidade R$ ' . number_format((float) $client['price'], 2, ',', '.') ?></div></div>
    <div class="card"><div class="stat-label">Total recebido</div><div class="stat-value" style="font-size:22px">R$ <?= number_format((float) ($paymentSummary['total_paid'] ?? 0), 2, ',', '.') ?></div><div class="stat-foot"><?= (int) ($paymentSummary['payment_count'] ?? 0) ?> pagamentos registrados</div></div>
</div>
<div class="card">
    <h2>Dados do cadastro</h2>
    <div class="form-grid">
        <div><div class="stat-label">Telefone / WhatsApp</div><strong><?= esc($client['phone'] ?: '—') ?></strong></div>
        <div><div class="stat-label">E-mail</div><strong><?= esc($client['email'] ?: '—') ?></strong></div>
        <div><div class="stat-label">Painel</div><strong><?= esc($client['panel_name'] ?: 'Sem painel vinculado') ?></strong><?php if (! empty($client['panel_provider'])): ?><div class="eyebrow"><?= esc($client['panel_provider']) ?></div><?php endif ?></div>
        <div><div class="stat-label">Último pagamento</div><strong><?= ! empty($paymentSummary['last_payment']) ? esc(date('d/m/Y', strtotime($paymentSummary['last_payment']))) : 'Nenhum' ?></strong></div>
        <div class="field full"><label>Observações</label><div><?= nl2br(esc($client['notes'] ?: 'Nenhuma observação.')) ?></div></div>
    </div>
</div>
<div class="section-head"><h2>Histórico de pagamentos</h2></div>
<div class="card table-wrap"><table class="table">
    <thead><tr><th>Data</th><th>Forma</th><th>Observações</th><th>Valor</th></tr></thead>
    <tbody>
    <?php if (! $payments): ?><tr><td colspan="4" class="empty">Ainda não há pagamentos para este cliente.</td></tr>
    <?php else: foreach ($payments as $payment): ?>
        <tr><td><?= esc(date('d/m/Y', strtotime($payment['paid_at']))) ?></td><td><?= esc($payment['method'] ?: '—') ?></td><td><?= esc($payment['notes'] ?: '—') ?></td><td><strong>R$ <?= number_format((float) $payment['amount'], 2, ',', '.') ?></strong></td></tr>
    <?php endforeach; endif ?>
    </tbody>
</table></div>
<div class="actions"><a class="button secondary" href="<?= site_url('clientes') ?>">Voltar para clientes</a></div>
<?= $this->endSection() ?>
