<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h2>Registrar pagamento</h2><p>Se for uma renovação, informe o novo vencimento para atualizar o cadastro do cliente junto com o pagamento.</p></div></div>
<form class="card form-card" method="post" action="<?= site_url('pagamentos/novo') ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Cliente *</label><select name="client_id" required><option value="">Selecione</option><?php foreach ($clients as $client): ?><option value="<?= esc($client['id']) ?>" <?= $selectedClient === (int) $client['id'] ? 'selected' : '' ?>><?= esc($client['name']) ?> · <?= esc($client['status']) ?> · R$ <?= number_format((float) $client['price'], 2, ',', '.') ?></option><?php endforeach ?></select></div>
        <div class="field"><label>Valor recebido (R$) *</label><input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required></div>
        <div class="field"><label>Data do pagamento *</label><input type="date" name="paid_at" value="<?= date('Y-m-d') ?>" required></div>
        <div class="field"><label>Forma de pagamento</label><select name="method"><option value="">Selecione</option><?php foreach (['Pix', 'Dinheiro', 'Cartão', 'Transferência', 'Outro'] as $method): ?><option><?= esc($method) ?></option><?php endforeach ?></select></div>
        <div class="field"><label>Novo vencimento</label><input type="date" name="renewal_due_date"><small class="eyebrow">Opcional: ao preencher, o vencimento do cliente será atualizado.</small></div>
        <div class="field full"><label>Observações</label><input name="notes" maxlength="16000"></div>
    </div>
    <div class="actions"><button>Registrar pagamento</button></div>
</form>
<div class="section-head"><h2>Histórico de pagamentos</h2><p>Filtre os recebimentos por período, cliente e forma de pagamento.</p></div>
<form class="card" method="get" action="<?= site_url('pagamentos') ?>">
    <div class="form-grid">
        <div class="field"><label>De</label><input type="date" name="from" value="<?= esc($filters['from']) ?>"></div>
        <div class="field"><label>Até</label><input type="date" name="to" value="<?= esc($filters['to']) ?>"></div>
        <div class="field"><label>Cliente</label><select name="filter_client_id"><option value="">Todos</option><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= $filters['client_id'] === (int) $client['id'] ? 'selected' : '' ?>><?= esc($client['name']) ?></option><?php endforeach ?></select></div>
        <div class="field"><label>Forma de pagamento</label><select name="method"><option value="">Todas</option><?php foreach ($methods as $paymentMethod): ?><option value="<?= esc($paymentMethod) ?>" <?= $filters['method'] === $paymentMethod ? 'selected' : '' ?>><?= esc($paymentMethod) ?></option><?php endforeach ?></select></div>
    </div>
    <div class="actions"><button>Filtrar</button><a class="button secondary" href="<?= site_url('pagamentos') ?>">Limpar</a></div>
</form>
<div class="grid stats">
    <div class="card"><div class="stat-label">Recebimentos encontrados</div><div class="stat-value"><?= (int) ($totals['payment_count'] ?? 0) ?></div><div class="stat-foot">Aplicando os filtros selecionados</div></div>
    <div class="card"><div class="stat-label">Total recebido</div><div class="stat-value">R$ <?= number_format((float) ($totals['total'] ?? 0), 2, ',', '.') ?></div><div class="stat-foot">Soma do período filtrado</div></div>
</div>
<div class="card table-wrap"><table class="table">
    <thead><tr><th>Cliente</th><th>Painel</th><th>Data</th><th>Forma</th><th>Observações</th><th>Valor</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (! $payments): ?><tr><td colspan="7" class="empty">Nenhum pagamento registrado.</td></tr>
    <?php else: foreach ($payments as $p): ?>
        <tr><td><?= esc($p['client_name']) ?></td><td><?= esc($p['panel_name'] ?: '—') ?></td><td><?= esc(date('d/m/Y', strtotime($p['paid_at']))) ?></td><td><?= esc($p['method'] ?: '—') ?></td><td><?= esc($p['notes'] ?: '—') ?></td><td><strong>R$ <?= number_format((float) $p['amount'], 2, ',', '.') ?></strong></td><td><a class="button secondary" href="<?= site_url('pagamentos/' . $p['id'] . '/editar') ?>">Corrigir</a> <form class="inline" method="post" action="<?= site_url('pagamentos/' . $p['id'] . '/excluir') ?>" onsubmit="return confirm('Excluir este pagamento? Esta ação não altera o vencimento do cliente.')"><?= csrf_field() ?><button class="button danger">Excluir</button></form></td></tr>
    <?php endforeach; endif ?>
    </tbody>
</table></div>
<?php if (($totals['payment_count'] ?? 0) > count($payments)): ?><p class="eyebrow">Exibindo os 200 pagamentos mais recentes do resultado. Use os filtros para reduzir a lista.</p><?php endif ?>
<?= $this->endSection() ?>
