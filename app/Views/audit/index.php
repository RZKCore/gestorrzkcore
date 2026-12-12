<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="grid stats" style="grid-template-columns:repeat(2,minmax(0,1fr))">
    <div class="card"><div class="stat-label">Tentativas de entrada sem sucesso · últimas 24 horas</div><div class="stat-value"><?= (int) ($security['failed_logins'] ?? 0) ?></div><div class="stat-foot">Inclui apenas tentativas feitas após esta atualização</div></div>
    <div class="card"><div class="stat-label">Entradas bem-sucedidas · últimas 24 horas</div><div class="stat-value"><?= (int) ($security['successful_logins'] ?? 0) ?></div><div class="stat-foot">Consulte o IP e o horário na lista abaixo</div></div>
</div>
<form method="get" class="card form-grid" style="margin-bottom:16px;align-items:end">
    <div class="field"><label for="entity">Área</label><select id="entity" name="entity"><option value="">Todas</option><?php foreach ($entities as $option): ?><option value="<?= esc($option) ?>" <?= $filters['entity'] === $option ? 'selected' : '' ?>><?= esc(['client' => 'Clientes', 'payment' => 'Pagamentos', 'panel' => 'Painéis', 'server' => 'Servidores', 'account' => 'Conta', 'access' => 'Acessos'][$option]) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="action">Ação</label><select id="action" name="action"><option value="">Todas</option><?php foreach ($actions as $option): ?><option value="<?= esc($option) ?>" <?= $filters['action'] === $option ? 'selected' : '' ?>><?= esc(['create' => 'Criado', 'update' => 'Alterado', 'delete' => 'Excluído', 'cascade_delete' => 'Removido junto com cliente', 'renewal' => 'Renovação', 'password_changed' => 'Senha alterada', 'password_reset' => 'Senha recuperada', 'login_success' => 'Entrada bem-sucedida', 'login_failed' => 'Entrada sem sucesso', 'logout' => 'Saída'][$option]) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="from">De</label><input id="from" name="from" type="date" value="<?= esc($filters['from']) ?>"></div>
    <div class="field"><label for="to">Até</label><input id="to" name="to" type="date" value="<?= esc($filters['to']) ?>"></div>
    <div class="field"><button type="submit">Filtrar histórico</button></div>
</form>
<section class="card">
    <p class="eyebrow">Exibindo até 200 registros mais recentes. Valores de senha, contato e observações não são armazenados neste histórico.</p>
    <?php if ($logs === []): ?><div class="empty">Ainda não há ações registradas para estes filtros.</div><?php else: ?>
        <div class="table-wrap"><table class="table" style="min-width:900px"><thead><tr><th>Data e hora</th><th>Usuário</th><th>Ação</th><th>Registro</th><th>Alterações rastreadas</th><th>IP</th></tr></thead><tbody>
        <?php foreach ($logs as $log): ?>
            <tr><td><?= esc($log['created_at']) ?></td><td><?= esc($log['actor_name'] ?? 'Acesso não autenticado') ?></td><td><?= esc(['create' => 'Criado', 'update' => 'Alterado', 'delete' => 'Excluído', 'cascade_delete' => 'Removido com cliente', 'renewal' => 'Renovação', 'password_changed' => 'Senha alterada', 'password_reset' => 'Senha recuperada', 'login_success' => 'Entrada bem-sucedida', 'login_failed' => 'Entrada sem sucesso', 'logout' => 'Saída'][$log['action']] ?? $log['action']) ?></td><td><?= esc(['client' => 'Cliente', 'payment' => 'Pagamento', 'panel' => 'Painel', 'server' => 'Servidor', 'account' => 'Conta', 'access' => 'Acesso'][$log['entity']] ?? $log['entity']) ?><?= $log['entity_id'] !== null ? ' #' . esc((string) $log['entity_id']) : '' ?></td><td>
                <?php if ($log['changes'] === []): ?>—<?php else: ?><ul style="margin:0;padding-left:18px"><?php foreach ($log['changes'] as $field => $change): ?><li><?= esc($field) ?>: <?= esc(($change['before'] ?? '—') === null ? '—' : (string) $change['before']) ?> → <?= esc(($change['after'] ?? '—') === null ? '—' : (string) $change['after']) ?></li><?php endforeach ?></ul><?php endif ?>
            </td><td><?= esc($log['ip_address'] ?? '—') ?></td></tr>
        <?php endforeach ?>
        </tbody></table></div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
