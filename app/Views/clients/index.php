<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head">
    <h2>Clientes cadastrados (<?= count($clients) ?>)</h2>
    <div class="actions"><a class="button secondary" href="<?= site_url('relatorios/clientes.csv') . '?' . http_build_query(['q' => $q, 'panel_id' => $selectedPanel, 'due' => $selectedDue, 'status' => $selectedStatus]) ?>">Exportar resultado CSV</a><a class="button" href="<?= site_url('clientes/novo') ?>">Novo cliente</a></div>
</div>
<form class="card" method="get" action="<?= site_url('clientes') ?>">
    <div class="form-grid">
        <div class="field"><label>Buscar</label><input class="search" name="q" value="<?= esc($q) ?>" placeholder="Nome, telefone ou plano"></div>
        <div class="field"><label>Painel</label><select name="panel_id"><option value="0">Todos os painéis</option><?php foreach ($panels as $panel): ?><option value="<?= esc($panel['id']) ?>" <?= (int) $selectedPanel === (int) $panel['id'] ? 'selected' : '' ?>><?= esc($panel['name']) ?></option><?php endforeach ?></select></div>
        <div class="field"><label>Vencimento</label><select name="due"><option value="">Todos</option><option value="next7" <?= $selectedDue === 'next7' ? 'selected' : '' ?>>Vencem nos próximos 7 dias</option><option value="overdue" <?= $selectedDue === 'overdue' ? 'selected' : '' ?>>Vencidos</option></select></div>
        <div class="field"><label>Status</label><select name="status"><option value="">Todos</option><?php foreach (['Ativo', 'Pausado', 'Cancelado'] as $status): ?><option value="<?= esc($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach ?></select></div>
    </div>
    <div class="actions"><button>Aplicar filtros</button><a class="button secondary" href="<?= site_url('clientes') ?>">Limpar</a></div>
</form>
<div class="card table-wrap"><table class="table">
    <thead><tr><th>Cliente</th><th>Plano</th><th>Painel</th><th>Valor</th><th>Vencimento</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (! $clients): ?><tr><td colspan="7" class="empty">Nenhum cliente encontrado.</td></tr>
    <?php else: foreach ($clients as $c): $overdue = ! empty($c['due_date']) && $c['due_date'] < date('Y-m-d'); $whatsappUrl = whatsapp_chat_link($c['phone'] ?? null, whatsapp_due_message($c)); ?>
        <tr>
            <td><strong><?= esc($c['name']) ?></strong><div class="eyebrow"><?= esc($c['phone'] ?? '') ?></div></td>
            <td><?= esc($c['plan'] ?: '—') ?></td><td><?= esc($c['panel_name'] ?: '—') ?></td>
            <td>R$ <?= number_format((float) $c['price'], 2, ',', '.') ?></td>
            <td><?= $c['due_date'] ? esc(date('d/m/Y', strtotime($c['due_date']))) : '—' ?> <?= $overdue ? '<span class="badge warn">Vencido</span>' : '' ?></td>
            <td><span class="badge <?= $c['status'] === 'Ativo' ? '' : 'off' ?>"><?= esc($c['status']) ?></span></td>
            <td><a class="button secondary" href="<?= site_url('clientes/' . $c['id']) ?>">Ficha</a> <a class="button secondary" href="<?= site_url('clientes/' . $c['id'] . '/editar') ?>">Editar</a> <?php if ($whatsappUrl): ?><a class="button" style="background:#168b55" href="<?= esc($whatsappUrl) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?> <form class="inline" method="post" action="<?= site_url('clientes/' . $c['id'] . '/excluir') ?>" onsubmit="return confirm('Excluir este cliente e seu histórico de pagamentos?')"><?= csrf_field() ?><button class="button danger">Excluir</button></form></td>
        </tr>
    <?php endforeach; endif ?>
    </tbody>
</table></div>
<?= $this->endSection() ?>
