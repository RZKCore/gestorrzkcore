<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="card">
    <p>Verificações somente de leitura para ajudar a conferir a hospedagem. Nenhuma senha, chave ou conteúdo de configuração é exibido.</p>
    <div class="section-head"><h2>Estado operacional</h2><span class="badge <?= $okCount === $checkCount ? '' : 'warn' ?>"><?= $okCount ?>/<?= $checkCount ?> verificações atendidas</span></div>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
        <?php foreach ($checks as $check): ?>
            <article class="card" style="box-shadow:none">
                <div style="display:flex;justify-content:space-between;gap:12px;align-items:center"><strong><?= esc($check['label']) ?></strong><span class="badge <?= $check['ok'] ? '' : 'warn' ?>"><?= $check['ok'] ? 'OK' : 'Verificar' ?></span></div>
                <div class="eyebrow" style="margin-top:8px"><?= esc($check['detail']) ?></div>
            </article>
        <?php endforeach ?>
    </div>
</div>

<div class="section-head"><h2>Configuração geral</h2></div>
<section class="card">
    <div class="table-wrap"><table class="table"><tbody>
        <tr><th>Fuso horário</th><td><?= esc($timezone) ?></td></tr>
        <tr><th>Limite de memória PHP</th><td><?= esc($memoryLimit) ?></td></tr>
    </tbody></table></div>
</section>

<div class="section-head"><h2>Último backup desta sessão</h2><a class="button secondary" href="<?= site_url('relatorios') ?>">Abrir Relatórios</a></div>
<section class="card">
    <?php if ($backupMeta): ?>
        <p><strong><?= esc($backupMeta['filename']) ?></strong> · gerado em <?= esc($backupMeta['generated_at']) ?></p>
        <p><?= (int) $backupMeta['tables'] ?> tabelas · <?= number_format((int) $backupMeta['rows'], 0, ',', '.') ?> registros · <?= number_format((int) $backupMeta['bytes'], 0, ',', '.') ?> bytes</p>
        <p>SHA-256: <code><?= esc($backupMeta['sha256']) ?></code></p>
    <?php else: ?>
        <p class="eyebrow">Nenhum backup foi gerado nesta sessão. Gere e guarde um arquivo SQL em Relatórios.</p>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
