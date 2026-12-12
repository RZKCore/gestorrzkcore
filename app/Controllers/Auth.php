<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Libraries\AuditLogger;
use App\Libraries\RecoveryEmail;
use CodeIgniter\Controller;

class Auth extends Controller
{
    public function login()
    {
        if (session()->get('user_id')) return redirect()->to('/');
        if ($this->request->getMethod() === 'POST') {
            $rules = ['email' => 'required|valid_email|max_length[190]', 'password' => 'required|max_length[200]'];
            if (! $this->validate($rules)) return view('auth/login', ['validation' => $this->validator]);
            $throttler = service('throttler');
            $throttleKey = 'rzk-login-' . hash('sha256', $this->request->getIPAddress());
            if (! $throttler->check($throttleKey, 5, 300)) {
                return view('auth/login', ['error' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.']);
            }

            $userModel = new UserModel();
            $user = $userModel->where('email', trim((string) $this->request->getPost('email')))->first();
            $password = (string) $this->request->getPost('password');
            if ($user && password_verify($password, $user['password_hash'])) {
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    $userModel->update($user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
                }
                $throttler->remove($throttleKey);
                session()->regenerate(true);
                session()->set(['user_id' => $user['id'], 'user_name' => $user['name']]);
                (new AuditLogger())->record('login_success', 'access', (int) $user['id']);
                return redirect()->to('/');
            }
            (new AuditLogger())->record('login_failed', 'access', $user ? (int) $user['id'] : null);
            return view('auth/login', ['error' => 'E-mail ou senha inválidos.']);
        }
        return view('auth/login');
    }

    public function logout()
    {
        (new AuditLogger())->record('logout', 'access', session()->get('user_id') ? (int) session()->get('user_id') : null);
        session()->destroy();
        return redirect()->to('/login');
    }

    public function forgotPassword()
    {
        if (session()->get('user_id')) return redirect()->to('/');

        if ($this->request->getMethod() !== 'POST') {
            $this->setRecoveryNoStoreHeaders();
            return view('auth/forgot_password');
        }

        if (! $this->validate(['email' => 'required|valid_email|max_length[190]'])) {
            $this->setRecoveryNoStoreHeaders();
            return view('auth/forgot_password', ['validation' => $this->validator]);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $ipHash = hash('sha256', $this->request->getIPAddress());
        $throttler = service('throttler');
        $ipAllowed = $throttler->check('rzk-reset-ip-' . $ipHash, 5, 900);
        $emailAllowed = $throttler->check('rzk-reset-email-' . hash('sha256', $email), 2, 3600);
        $message = 'Se o endereço corresponder a uma conta e o envio estiver configurado, você receberá um link de recuperação. O link expira em 30 minutos.';

        $db = null;
        $pendingTokenId = null;
        if ($ipAllowed && $emailAllowed) {
            try {
                $updater = new \App\Libraries\DatabaseUpdater();
                $db = db_connect();
                $mailConfig = config('Email');
                if ($updater->hasCurrentVersion() && $db->tableExists('password_reset_tokens') && $this->recoveryEmailConfigured($mailConfig)) {
                    $db->query('DELETE FROM password_reset_tokens WHERE (expires_at < ? AND created_at < ?) OR (used_at IS NOT NULL AND used_at < ?)', [
                        date('Y-m-d H:i:s', time() - 604800),
                        date('Y-m-d H:i:s', time() - 604800),
                        date('Y-m-d H:i:s', time() - 604800),
                    ]);
                    $user = (new UserModel())->where('email', $email)->first();
                    if ($user) {
                        $token = bin2hex(random_bytes(32));
                        $now = date('Y-m-d H:i:s');
                        $tokenId = $db->table('password_reset_tokens')->insert([
                            'user_id' => (int) $user['id'],
                            'token_hash' => hash('sha256', $token),
                            'expires_at' => date('Y-m-d H:i:s', time() + 1800),
                            'used_at' => null,
                            'request_ip' => $this->request->getIPAddress(),
                            'created_at' => $now,
                        ]);

                        if ($tokenId !== false) {
                            $pendingTokenId = (int) $tokenId;
                            $resetUrl = site_url('redefinir-senha') . '?token=' . rawurlencode($token);
                            $mailer = new RecoveryEmail($mailConfig);
                            $mailer->setFrom($mailConfig->fromEmail, $mailConfig->fromName);
                            $mailer->setTo($email);
                            $mailer->setSubject('Redefinição de senha · RZK Gestor');
                            $mailer->setMessage("Foi solicitado um link para redefinir a senha da sua conta RZK Gestor.\n\nAbra este link em até 30 minutos:\n{$resetUrl}\n\nSe você não solicitou a redefinição, ignore esta mensagem.");
                            if ($mailer->send()) {
                                $pendingTokenId = null;
                                $db->table('password_reset_tokens')
                                    ->where('user_id', (int) $user['id'])
                                    ->where('id !=', (int) $tokenId)
                                    ->where('used_at', null)
                                    ->update(['used_at' => $now]);
                            } else {
                                $db->table('password_reset_tokens')->where('id', (int) $tokenId)->delete();
                                $pendingTokenId = null;
                                log_message('error', 'O envio de e-mail de recuperação falhou. Confira a configuração SMTP na hospedagem.');
                            }
                        }
                    }
                }
            } catch (Throwable $exception) {
                if ($db && $pendingTokenId !== null) {
                    try {
                        $db->table('password_reset_tokens')->where('id', $pendingTokenId)->delete();
                    } catch (Throwable $cleanupException) {
                        log_message('error', 'Não foi possível limpar um token temporário de recuperação após falha.');
                    }
                }
                log_message('error', 'Não foi possível processar o pedido de recuperação de senha.');
            }
        }

        $this->setRecoveryNoStoreHeaders();
        return view('auth/forgot_password', ['message' => $message]);
    }

    public function resetPassword()
    {
        if (session()->get('user_id')) return redirect()->to('/');

        $token = $this->request->getMethod() === 'POST'
            ? trim((string) $this->request->getPost('token'))
            : trim((string) $this->request->getGet('token'));
        $reset = $this->findPasswordResetToken($token);
        $error = $reset ? null : 'Este link é inválido, já foi usado ou expirou. Solicite outro link de recuperação.';

        if ($this->request->getMethod() === 'POST' && $reset) {
            $rules = [
                'password' => 'required|min_length[12]|max_length[200]',
                'password_confirm' => 'required|matches[password]',
            ];
            if (! $this->validate($rules)) {
                $this->setRecoveryNoStoreHeaders();
                return view('auth/reset_password', ['token' => $token, 'validation' => $this->validator]);
            }

            $throttleKey = 'rzk-reset-submit-' . hash('sha256', $this->request->getIPAddress());
            if (! service('throttler')->check($throttleKey, 10, 900)) {
                $this->setRecoveryNoStoreHeaders();
                return view('auth/reset_password', ['token' => $token, 'error' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.']);
            }

            $db = db_connect();
            $db->transBegin();
            $now = date('Y-m-d H:i:s');
            $db->table('password_reset_tokens')->where('id', (int) $reset['id'])->where('used_at', null)->update(['used_at' => $now]);
            $claimed = $db->affectedRows() === 1;
            $users = new UserModel();
            $updated = $claimed && $users->update((int) $reset['user_id'], [
                'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            ]);
            if ($updated) {
                $db->table('password_reset_tokens')->where('user_id', (int) $reset['user_id'])->where('used_at', null)->update(['used_at' => $now]);
                $auditSaved = (new AuditLogger())->record('password_reset', 'account', (int) $reset['user_id']);
            } else {
                $auditSaved = false;
            }

            if (! $claimed || ! $updated || ! $auditSaved || $db->transStatus() === false) {
                $db->transRollback();
                $this->setRecoveryNoStoreHeaders();
                return view('auth/reset_password', ['token' => $token, 'error' => 'Não foi possível redefinir a senha. Solicite um novo link ou tente novamente.']);
            }

            $db->transCommit();
            $this->setRecoveryNoStoreHeaders();
            return redirect()->to('/login')->with('message', 'Senha redefinida. Entre usando sua nova senha.');
        }

        $this->setRecoveryNoStoreHeaders();
        return view('auth/reset_password', ['token' => $token, 'error' => $error]);
    }

    private function findPasswordResetToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $db = db_connect();
        if (! $db->tableExists('password_reset_tokens')) return null;

        $row = $db->table('password_reset_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->where('used_at', null)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();
        return $row ?: null;
    }

    private function recoveryEmailConfigured($config): bool
    {
        return strtolower((string) $config->protocol) === 'smtp'
            && filter_var((string) $config->fromEmail, FILTER_VALIDATE_EMAIL) !== false
            && trim((string) $config->SMTPHost) !== ''
            && trim((string) $config->SMTPUser) !== ''
            && trim((string) $config->SMTPPass) !== ''
            && (int) $config->SMTPPort > 0;
    }

    private function setRecoveryNoStoreHeaders(): void
    {
        $this->response->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $this->response->setHeader('Pragma', 'no-cache');
        $this->response->setHeader('Referrer-Policy', 'no-referrer');
        $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
