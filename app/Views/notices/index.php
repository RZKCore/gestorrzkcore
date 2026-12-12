<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h2>Avisos de vencimento</h2><p>Acompanhe as renovações e envie lembretes manualmente pelo WhatsApp.</p></div></div>
<div class="grid stats">
    <div class="card"><div class="stat-label">Vencidos</div><div class="stat-value"><?= (int) $summary['overdue'] ?></div><div class="stat-foot">Clientes ativos</div></div>
    <div class="card"><div class="stat-label">Vencem hoje</div><div class="stat-value"><?= (int) $summary['today'] ?></div><div class="stat-foot">Clientes ativos</div></div>
    <div class="card"><div class="stat-label">Próximos 7 dias</div><div class="stat-value"><?= (int) $summary['next7'] ?></div><div class="stat-foot">Inclui os vencimentos de hoje</div></div>
    <div class="card"><div class="stat-label">Próximos 30 dias</div><div class="stat-value"><?= (int) $summary['next30'] ?></div><div class="stat-foot">Inclui os próximos sete dias</div></div>
</div>
<form class="card" method="get" action="<?= site_url('avisos') ?>">
    <div class="form-grid"><div class="field"><label>Exibir</label><select name="window"><option value="overdue" <?= $window === 'overdue' ? 'selected' : '' ?>>Vencidos</option><option value="today" <?= $window === 'today' ? 'selected' : '' ?>>Vencem hoje</option><option value="next7" <?= $window === 'next7' ? 'selected' : '' ?>>Próximos 7 dias</option><option value="next30" <?= $window === 'next30' ? 'selected' : '' ?>>Próximos 30 dias</option></select></div></div>
    <div class="actions"><button>Aplicar filtro</button></div>
</form>
<div class="section-head"><h2>Clientes encontrados (<?= count($clients) ?>)</h2></div>
<div class="card table-wrap"><table class="table"><thead><tr><th>Cliente</th><th>Plano</th><th>Telefone</th><th>Vencimento</th><th>Mensalidade</th><th>Ações</th></tr></thead><tbody>
<?php if (! $clients): ?><tr><td colspan="6" class="empty">Nenhum vencimento nesta seleção.</td></tr><?php else: foreach ($clients as $client): $wa = whatsapp_chat_link($client['phone'] ?? null, whatsapp_due_message($client)); $isOverdue = $client['due_date'] < date('Y-m-d'); ?>
<tr><td><a href="<?= site_url('clientes/' . $client['id']) ?>"><strong><?= esc($client['name']) ?></strong></a></td><td><?= esc($client['plan'] ?: '—') ?></td><td><?= esc($client['phone'] ?: '—') ?></td><td><?= esc(date('d/m/Y', strtotime($client['due_date']))) ?> <?= $isOverdue ? '<span class="badge warn">Vencido</span>' : '' ?></td><td>R$ <?= number_format((float) $client['price'], 2, ',', '.') ?></td><td><?php if ($wa): ?><a class="button" style="background:#168b55" href="<?= esc($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?> <a class="button secondary" href="<?= site_url('pagamentos?client_id=' . $client['id']) ?>">Registrar pagamento</a></td></tr>
<?php endforeach; endif ?>
</tbody></table></div>
<p class="eyebrow">O WhatsApp abre a conversa com um texto preenchido. Revise e envie manualmente.</p>
<?= $this->endSection() ?>
