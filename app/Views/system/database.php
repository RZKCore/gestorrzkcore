<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="card form-card" style="max-width:900px">
    <p>Esta ferramenta revisa a estrutura do MySQL e aplica ajustes versionados pelo navegador. Ela não apaga nem recria os cadastros existentes.</p>
    <h2>1. Baixe um backup</h2>
    <p>Guarde uma cópia fora da hospedagem antes de continuar. O link gera um arquivo SQL com as tabelas e os dados atuais.</p>
    <form method="post" action="<?= site_url('relatorios/backup') ?>">
        <?= csrf_field() ?>
        <button type="submit" class="button secondary">Baixar backup SQL agora</button>
    </form>

    <div class="section-head"><h2>2. Inspeção do banco</h2><span class="badge <?= $status['blockers'] ? 'warn' : '' ?>"><?= $status['blockers'] ? 'Requer atenção' : 'Sem bloqueios' ?></span></div>
    <?php if ($status['blockers']): ?>
        <div class="errors"><strong>A atualização não será executada até resolver:</strong><ul><?php foreach ($status['blockers'] as $blocker): ?><li><?= esc($blocker) ?></li><?php endforeach ?></ul></div>
    <?php else: ?>
        <ul>
            <li><?= $status['hasPanels'] ? 'Tabela de painéis encontrada' : 'Será criada a tabela de painéis' ?></li>
            <li><?= $status['hasPanelId'] ? 'Vínculo de painel dos clientes encontrado' : 'Será adicionado o vínculo opcional de painel aos clientes' ?></li>
            <li>Pagamentos órfãos: <?= (int) $status['orphanPayments'] ?>; vínculos de painel inválidos: <?= (int) $status['orphanPanels'] ?></li>
            <li>Índices: <?= count(array_filter($status['indexes'])) ?>/3 presentes; relações de integridade: pagamentos <?= $status['paymentForeignKey'] ? 'ok' : 'será criada' ?>, painéis <?= $status['panelForeignKey'] ? 'ok' : 'será criada' ?></li>
            <li>Versão <?= esc($version) ?>: <?= $status['applied'] ? 'já aplicada' : 'pendente' ?></li>
            <li><?= $status['hasAuditLogs'] ? 'Tabela de auditoria encontrada' : 'Será criada a tabela de auditoria das ações administrativas' ?></li>
            <li><?= $status['hasPasswordResetTokens'] ? 'Tabela de recuperação de senha encontrada' : 'Será criada a tabela protegida para links temporários de recuperação de senha' ?></li>
        </ul>
    <?php endif ?>

    <?php if (! $status['applied']): ?>
        <h2>3. Aplicar atualização</h2>
        <?php if ($backupReady): ?>
            <?php if (is_array($backupMeta)): ?><div class="flash">Backup pronto: <strong><?= esc($backupMeta['filename']) ?></strong>, <?= (int) $backupMeta['tables'] ?> tabelas, <?= number_format((int) $backupMeta['rows'], 0, ',', '.') ?> registros, <?= number_format((int) $backupMeta['bytes'], 0, ',', '.') ?> bytes. SHA-256: <code><?= esc($backupMeta['sha256']) ?></code></div><?php endif ?>
            <form method="post" action="<?= site_url('sistema/banco') ?>">
                <?= csrf_field() ?>
                <label style="display:block;margin:15px 0"><input type="checkbox" required> Confirmei que baixei e guardei o backup fora desta hospedagem.</label>
                <button type="submit" <?= $status['blockers'] ? 'disabled' : '' ?>>Atualizar banco</button>
            </form>
        <?php else: ?>
            <p>Depois do download do backup, volte a esta tela. A confirmação fica válida por 30 minutos.</p>
        <?php endif ?>
    <?php else: ?>
        <div class="flash">A versão de banco necessária está instalada.</div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
