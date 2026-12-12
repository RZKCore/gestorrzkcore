<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head">
    <div><h2><?= esc($panel['name']) ?></h2><p><?= esc($panel['provider']) ?> · <?= esc($panel['url'] ?: 'Endereço não informado') ?></p></div>
    <div class="actions"><a class="button secondary" href="<?= site_url('paineis/' . $panel['id'] . '/editar') ?>">Editar painel</a><a class="button" href="<?= site_url('clientes/novo?panel_id=' . $panel['id']) ?>">Novo cliente</a></div>
</div>
<div class="grid stats">
    <div class="card"><div class="stat-label">Clientes vinculados</div><div class="stat-value"><?= (int) ($summary['client_count'] ?? 0) ?></div><div class="stat-foot"><?= (int) ($summary['active_count'] ?? 0) ?> ativos</div></div>
    <div class="card"><div class="stat-label">Vencidos</div><div class="stat-value"><?= (int) ($summary['overdue_count'] ?? 0) ?></div><div class="stat-foot">Clientes ativos</div></div>
    <div class="card"><div class="stat-label">Vencem em 7 dias</div><div class="stat-value"><?= (int) ($summary['due_soon_count'] ?? 0) ?></div><div class="stat-foot">Acompanhe as renovações</div></div>
    <div class="card"><div class="stat-label">Recebido neste mês</div><div class="stat-value" style="font-size:23px">R$ <?= number_format((float) $monthIncome, 2, ',', '.') ?></div><div class="stat-foot">Pagamentos dos clientes vinculados</div></div>
</div>
<?php if (! empty($panel['notes'])): ?><div class="card"><strong>Observações</strong><div><?= nl2br(esc($panel['notes'])) ?></div></div><?php endif ?>
<div class="section-head"><h2>Clientes deste painel (<?= count($clients) ?> na lista)</h2></div>
<form class="card" method="get" action="<?= site_url('paineis/' . $panel['id']) ?>">
    <div class="form-grid">
        <div class="field"><label>Status</label><select name="status"><option value="">Todos</option><?php foreach (['Ativo', 'Pausado', 'Cancelado'] as $status): ?><option value="<?= esc($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach ?></select></div>
        <div class="field"><label>Vencimento</label><select name="due"><option value="">Todos</option><option value="next7" <?= $selectedDue === 'next7' ? 'selected' : '' ?>>Próximos 7 dias</option><option value="overdue" <?= $selectedDue === 'overdue' ? 'selected' : '' ?>>Vencidos</option></select></div>
    </div>
    <div class="actions"><button>Aplicar filtros</button><a class="button secondary" href="<?= site_url('paineis/' . $panel['id']) ?>">Limpar</a></div>
</form>
<div class="card table-wrap"><table class="table">
    <thead><tr><th>Cliente</th><th>Plano</th><th>Vencimento</th><th>Status</th><th>Total recebido</th><th>Último pagamento</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (! $clients): ?><tr><td colspan="7" class="empty">Nenhum cliente neste painel com os filtros selecionados.</td></tr>
    <?php else: foreach ($clients as $client): $whatsappUrl = whatsapp_chat_link($client['phone'] ?? null, whatsapp_due_message($client)); $overdue = ! empty($client['due_date']) && $client['due_date'] < date('Y-m-d'); ?>
        <tr>
            <td><strong><?= esc($client['name']) ?></strong><div class="eyebrow"><?= esc($client['phone'] ?: '—') ?></div></td>
            <td><?= esc($client['plan'] ?: '—') ?></td>
            <td><?= $client['due_date'] ? esc(date('d/m/Y', strtotime($client['due_date']))) : '—' ?> <?= $overdue ? '<span class="badge warn">Vencido</span>' : '' ?></td>
            <td><span class="badge <?= $client['status'] === 'Ativo' ? '' : 'off' ?>"><?= esc($client['status']) ?></span></td>
            <td>R$ <?= number_format((float) $client['total_paid'], 2, ',', '.') ?></td>
            <td><?= ! empty($client['last_payment']) ? esc(date('d/m/Y', strtotime($client['last_payment']))) : '—' ?></td>
            <td><a class="button secondary" href="<?= site_url('clientes/' . $client['id']) ?>">Ficha</a> <?php if ($whatsappUrl): ?><a class="button" style="background:#168b55" href="<?= esc($whatsappUrl) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?></td>
        </tr>
    <?php endforeach; endif ?>
    </tbody>
</table></div>
<div class="actions"><a class="button secondary" href="<?= site_url('paineis') ?>">Voltar para painéis</a></div>
<?= $this->endSection() ?>
