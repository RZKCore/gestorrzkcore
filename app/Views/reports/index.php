<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head">
    <div><h2>Movimentação financeira</h2><p>Resumo dos pagamentos registrados no período selecionado.</p></div>
    <div class="actions"><a class="button secondary" href="<?= site_url('relatorios/pagamentos.csv') ?>?month=<?= esc($month) ?>">Exportar pagamentos CSV</a><a class="button secondary" href="<?= site_url('relatorios/clientes.csv') ?>">Exportar clientes CSV</a></div>
</div>
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
    <div><strong>Backup do banco de dados</strong><div class="eyebrow">Baixe um arquivo SQL para guardar fora da hospedagem. Inclui os dados de clientes e pagamentos.</div></div>
    <form method="post" action="<?= site_url('relatorios/backup') ?>"><?= csrf_field() ?><button>Baixar backup SQL</button></form>
</div>
<?php if (is_array($backupMeta ?? null)): ?><div class="flash">Último backup gerado: <strong><?= esc($backupMeta['filename']) ?></strong> em <?= esc($backupMeta['generated_at']) ?> · <?= (int) $backupMeta['tables'] ?> tabelas · <?= number_format((int) $backupMeta['rows'], 0, ',', '.') ?> registros · <?= number_format((int) $backupMeta['bytes'], 0, ',', '.') ?> bytes · SHA-256: <code><?= esc($backupMeta['sha256']) ?></code></div><?php endif ?>
<form class="card" method="get" action="<?= site_url('relatorios') ?>">
    <div class="form-grid">
        <div class="field"><label>Mês do relatório</label><input type="month" name="month" value="<?= esc($month) ?>"></div>
    </div>
    <div class="actions"><button>Atualizar relatório</button></div>
</form>
<div class="grid stats">
    <div class="card"><div class="stat-label">Total recebido</div><div class="stat-value">R$ <?= number_format((float) ($totals['total'] ?? 0), 2, ',', '.') ?></div><div class="stat-foot"><?= (int) ($totals['payment_count'] ?? 0) ?> pagamentos</div></div>
    <div class="card"><div class="stat-label">Formas de pagamento</div><div class="stat-value"><?= count($methods) ?></div><div class="stat-foot">Com movimentação no mês</div></div>
    <div class="card"><div class="stat-label">Painéis com recebimentos</div><div class="stat-value"><?= count($byPanel) ?></div><div class="stat-foot">Inclui clientes sem painel</div></div>
</div>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:17px">
    <section><div class="section-head"><h2>Por forma de pagamento</h2></div><div class="card table-wrap"><table class="table"><thead><tr><th>Forma</th><th>Pagamentos</th><th>Total</th></tr></thead><tbody><?php if (! $methods): ?><tr><td colspan="3" class="empty">Sem pagamentos neste mês.</td></tr><?php else: foreach ($methods as $row): ?><tr><td><?= esc($row['method']) ?></td><td><?= (int) $row['payment_count'] ?></td><td><strong>R$ <?= number_format((float) $row['total'], 2, ',', '.') ?></strong></td></tr><?php endforeach; endif ?></tbody></table></div></section>
    <section><div class="section-head"><h2>Por painel</h2></div><div class="card table-wrap"><table class="table"><thead><tr><th>Painel</th><th>Pagamentos</th><th>Total</th></tr></thead><tbody><?php if (! $byPanel): ?><tr><td colspan="3" class="empty">Sem pagamentos neste mês.</td></tr><?php else: foreach ($byPanel as $row): ?><tr><td><?= esc($row['panel_name']) ?></td><td><?= (int) $row['payment_count'] ?></td><td><strong>R$ <?= number_format((float) $row['total'], 2, ',', '.') ?></strong></td></tr><?php endforeach; endif ?></tbody></table></div></section>
</div>
<div class="section-head"><h2>Clientes com maior volume no mês</h2></div>
<div class="card table-wrap"><table class="table"><thead><tr><th>Cliente</th><th>Telefone</th><th>Pagamentos</th><th>Total</th></tr></thead><tbody><?php if (! $topClients): ?><tr><td colspan="4" class="empty">Sem pagamentos neste mês.</td></tr><?php else: foreach ($topClients as $row): ?><tr><td><?= esc($row['name']) ?></td><td><?= esc($row['phone'] ?: '—') ?></td><td><?= (int) $row['payment_count'] ?></td><td><strong>R$ <?= number_format((float) $row['total'], 2, ',', '.') ?></strong></td></tr><?php endforeach; endif ?></tbody></table></div>
<?= $this->endSection() ?>
