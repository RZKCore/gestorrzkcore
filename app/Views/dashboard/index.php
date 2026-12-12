<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="grid stats">
    <div class="card"><div class="stat-label">Clientes ativos</div><div class="stat-value"><?= number_format($activeClients, 0, ',', '.') ?></div><div class="stat-foot">Assinaturas em acompanhamento</div></div>
    <div class="card"><div class="stat-label">Vencem em 7 dias</div><div class="stat-value"><?= number_format($dueSoon, 0, ',', '.') ?></div><div class="stat-foot">Renovações próximas</div></div>
    <div class="card"><div class="stat-label">Vencidos</div><div class="stat-value"><?= number_format($overdueCount, 0, ',', '.') ?></div><div class="stat-foot">Clientes ativos com vencimento passado</div></div>
    <div class="card"><div class="stat-label">Recebido neste mês</div><div class="stat-value" style="font-size:23px">R$ <?= number_format((float) $monthIncome, 2, ',', '.') ?></div><div class="stat-foot">Pagamentos registrados</div></div>
</div>
<div class="card" style="display:flex;gap:30px;flex-wrap:wrap;align-items:center">
    <div><div class="stat-label">Mensalidades previstas</div><strong>R$ <?= number_format((float) $expectedMonthly, 2, ',', '.') ?></strong></div>
    <div><div class="stat-label">Painéis ativos</div><strong><?= number_format($panelCount, 0, ',', '.') ?></strong></div>
    <div><div class="stat-label">Servidores ativos</div><strong><?= number_format($serverCount, 0, ',', '.') ?></strong></div>
    <a class="button" href="<?= site_url('clientes/novo') ?>">Novo cliente</a>
    <a class="button secondary" href="<?= site_url('pagamentos') ?>">Registrar pagamento</a>
</div>
<div class="section-head"><h2>Recebimentos dos últimos 6 meses</h2><a class="button secondary" href="<?= site_url('relatorios') ?>">Abrir relatórios</a></div>
<div class="card" style="display:flex;align-items:flex-end;gap:18px;height:230px;padding-top:24px">
    <?php foreach ($monthlyTrend as $point): $barHeight = max(5, (int) round(((float) $point['total'] / $maxTrend) * 100)); ?>
        <div style="flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:7px">
            <small class="eyebrow">R$ <?= number_format((float) $point['total'], 0, ',', '.') ?></small>
            <div title="<?= esc($point['label']) ?>" style="width:min(100%,70px);height:<?= $barHeight ?>%;min-height:5px;background:linear-gradient(180deg,#6f91ff,#315efb);border-radius:8px 8px 2px 2px"></div>
            <small><?= esc($point['label']) ?></small>
        </div>
    <?php endforeach ?>
</div>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:17px">
    <section>
        <div class="section-head"><h2>Vencem nos próximos 7 dias</h2><a class="eyebrow" href="<?= site_url('avisos?window=next7') ?>">Ver lista completa</a></div>
        <div class="card table-wrap"><table class="table"><thead><tr><th>Cliente</th><th>Vencimento</th><th>Ação</th></tr></thead><tbody>
        <?php if (! $upcomingClients): ?><tr><td colspan="3" class="empty">Nenhum vencimento próximo.</td></tr><?php else: foreach ($upcomingClients as $client): $wa = whatsapp_chat_link($client['phone'] ?? null, whatsapp_due_message($client)); ?>
            <tr><td><a href="<?= site_url('clientes/' . $client['id'] . '/editar') ?>"><?= esc($client['name']) ?></a><div class="eyebrow">R$ <?= number_format((float) $client['price'], 2, ',', '.') ?></div></td><td><?= esc(date('d/m/Y', strtotime($client['due_date']))) ?></td><td><?php if ($wa): ?><a class="button" style="background:#168b55" href="<?= esc($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?></td></tr>
        <?php endforeach; endif ?>
        </tbody></table></div>
    </section>
    <section>
        <div class="section-head"><h2>Vencidos</h2><a class="eyebrow" href="<?= site_url('avisos?window=overdue') ?>">Ver lista completa</a></div>
        <div class="card table-wrap"><table class="table"><thead><tr><th>Cliente</th><th>Vencimento</th><th>Ação</th></tr></thead><tbody>
        <?php if (! $overdueClients): ?><tr><td colspan="3" class="empty">Nenhum cliente vencido.</td></tr><?php else: foreach ($overdueClients as $client): $wa = whatsapp_chat_link($client['phone'] ?? null, whatsapp_due_message($client)); ?>
            <tr><td><a href="<?= site_url('clientes/' . $client['id'] . '/editar') ?>"><?= esc($client['name']) ?></a><div class="eyebrow">R$ <?= number_format((float) $client['price'], 2, ',', '.') ?></div></td><td><?= esc(date('d/m/Y', strtotime($client['due_date']))) ?></td><td><?php if ($wa): ?><a class="button" style="background:#168b55" href="<?= esc($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?></td></tr>
        <?php endforeach; endif ?>
        </tbody></table></div>
    </section>
</div>
<div class="section-head"><h2>Pagamentos recentes</h2><a class="button secondary" href="<?= site_url('pagamentos') ?>">Ver pagamentos</a></div>
<div class="card table-wrap"><table class="table"><thead><tr><th>Cliente</th><th>Painel</th><th>Data</th><th>Forma</th><th>Valor</th></tr></thead><tbody>
<?php if (! $recentPayments): ?><tr><td colspan="5" class="empty">Ainda não há pagamentos registrados.</td></tr><?php else: foreach ($recentPayments as $payment): ?>
    <tr><td><?= esc($payment['client_name']) ?></td><td><?= esc($payment['panel_name'] ?: '—') ?></td><td><?= esc(date('d/m/Y', strtotime($payment['paid_at']))) ?></td><td><?= esc($payment['method'] ?: '—') ?></td><td><strong>R$ <?= number_format((float) $payment['amount'], 2, ',', '.') ?></strong></td></tr>
<?php endforeach; endif ?>
</tbody></table></div>
<?= $this->endSection() ?>
