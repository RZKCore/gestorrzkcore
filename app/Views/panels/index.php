<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h2>Painéis cadastrados (<?= count($panels) ?>)</h2><p>Cadastro manual. A sincronização automática depende de uma API oficial do provedor.</p></div><a class="button" href="<?= site_url('paineis/novo') ?>">Novo painel</a></div>
<div class="card table-wrap"><table class="table">
    <thead><tr><th>Painel</th><th>Provedor</th><th>Clientes</th><th>Ativos</th><th>Recebido neste mês</th><th>Endereço</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (! $panels): ?><tr><td colspan="8" class="empty">Nenhum painel cadastrado.</td></tr>
    <?php else: foreach ($panels as $panel): ?>
        <tr>
            <td><strong><?= esc($panel['name']) ?></strong></td>
            <td><?= esc($panel['provider']) ?></td>
            <td><?= (int) $panel['client_count'] ?></td>
            <td><?= (int) $panel['active_clients'] ?></td>
            <td>R$ <?= number_format((float) $panel['month_total'], 2, ',', '.') ?></td>
            <td><?= esc($panel['url'] ?: '—') ?></td>
            <td><span class="badge <?= $panel['status'] === 'Ativo' ? '' : 'off' ?>"><?= esc($panel['status']) ?></span></td>
            <td><a class="button secondary" href="<?= site_url('paineis/' . $panel['id']) ?>">Detalhes</a> <a class="button secondary" href="<?= site_url('paineis/' . $panel['id'] . '/editar') ?>">Editar</a> <form class="inline" method="post" action="<?= site_url('paineis/' . $panel['id'] . '/excluir') ?>" onsubmit="return confirm('Excluir este painel? Os clientes permanecerão cadastrados sem vínculo com ele.')"><?= csrf_field() ?><button class="button danger">Excluir</button></form></td>
        </tr>
    <?php endforeach; endif ?>
    </tbody>
</table></div>
<?= $this->endSection() ?>
