<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h2>Servidores cadastrados</h2><p>Consulte os dados e acompanhe o estado cadastrado de cada servidor.</p></div><a class="button" href="<?= site_url('servidores/novo') ?>">Novo servidor</a></div>
<div class="grid stats">
    <div class="card"><div class="stat-label">Total</div><div class="stat-value"><?= (int) ($counts['total'] ?? 0) ?></div><div class="stat-foot">Servidores cadastrados</div></div>
    <div class="card"><div class="stat-label">Ativos</div><div class="stat-value"><?= (int) ($counts['active'] ?? 0) ?></div><div class="stat-foot">Status informado no cadastro</div></div>
    <div class="card"><div class="stat-label">Em manutenção</div><div class="stat-value"><?= (int) ($counts['maintenance'] ?? 0) ?></div><div class="stat-foot">Status informado no cadastro</div></div>
    <div class="card"><div class="stat-label">Inativos</div><div class="stat-value"><?= (int) ($counts['inactive'] ?? 0) ?></div><div class="stat-foot">Status informado no cadastro</div></div>
</div>
<form class="card" method="get" action="<?= site_url('servidores') ?>">
    <div class="form-grid">
        <div class="field"><label>Buscar</label><input name="q" value="<?= esc($search) ?>" placeholder="Nome, domínio ou provedor"></div>
        <div class="field"><label>Status</label><select name="status"><option value="">Todos</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach ?></select></div>
    </div>
    <div class="actions"><button>Buscar</button><a class="button secondary" href="<?= site_url('servidores') ?>">Limpar</a></div>
</form>
<div class="section-head"><h2>Resultados (<?= count($servers) ?>)</h2></div>
<div class="card table-wrap"><table class="table"><thead><tr><th>Servidor</th><th>Provedor</th><th>Endereço</th><th>Porta</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php if (! $servers): ?><tr><td colspan="6" class="empty">Nenhum servidor encontrado.</td></tr><?php else: foreach ($servers as $s): ?>
<tr><td><strong><?= esc($s['name']) ?></strong></td><td><?= esc($s['provider'] ?: '—') ?></td><td><?= esc($s['host'] ?: '—') ?></td><td><?= esc($s['port'] ?: '—') ?></td><td><span class="badge <?= $s['status'] === 'Ativo' ? '' : 'off' ?>"><?= esc($s['status']) ?></span></td><td><a class="button secondary" href="<?= site_url('servidores/' . $s['id'] . '/editar') ?>">Editar</a> <form class="inline" method="post" action="<?= site_url('servidores/' . $s['id'] . '/excluir') ?>" onsubmit="return confirm('Excluir este servidor?')"><?= csrf_field() ?><button class="button danger">Excluir</button></form></td></tr>
<?php endforeach; endif ?>
</tbody></table></div>
<?= $this->endSection() ?>
