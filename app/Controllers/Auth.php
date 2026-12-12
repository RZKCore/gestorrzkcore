<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Libraries\AuditLogger;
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
}
