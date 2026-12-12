<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h2>Alterar senha</h2><p>Confirme sua senha atual e escolha uma senha nova com pelo menos 12 caracteres.</p></div></div>
<form class="card form-card" method="post" action="<?= site_url('conta/senha') ?>">
    <?= csrf_field() ?>
    <?php if (! empty($error)): ?><div class="flash error"><?= esc($error) ?></div><?php endif ?>
    <?php if (isset($validation)): ?><div class="errors"><?= $validation->listErrors() ?></div><?php endif ?>
    <div class="form-grid">
        <div class="field full"><label>Senha atual</label><input name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label>Nova senha</label><input name="new_password" type="password" autocomplete="new-password" minlength="12" required></div>
        <div class="field"><label>Confirme a nova senha</label><input name="confirm_password" type="password" autocomplete="new-password" minlength="12" required></div>
    </div>
    <div class="actions"><button>Salvar nova senha</button></div>
</form>
<?= $this->endSection() ?>
