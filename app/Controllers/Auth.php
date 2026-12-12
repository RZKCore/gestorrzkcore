<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Controller;

class Auth extends Controller
{
    public function login()
    {
        if (session()->get('user_id')) return redirect()->to('/');
        if ($this->request->getMethod() === 'POST') {
            $rules = ['email' => 'required|valid_email', 'password' => 'required'];
            if (! $this->validate($rules)) return view('auth/login', ['validation' => $this->validator]);
            $throttler = service('throttler');
            $throttleKey = 'rzk-login-' . hash('sha256', $this->request->getIPAddress());
            if (! $throttler->check($throttleKey, 5, 300)) {
                return view('auth/login', ['error' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.']);
            }

            $user = (new UserModel())->where('email', trim((string) $this->request->getPost('email')))->first();
            if ($user && password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
                $throttler->remove($throttleKey);
                session()->regenerate(true);
                session()->set(['user_id' => $user['id'], 'user_name' => $user['name']]);
                return redirect()->to('/');
            }
            return view('auth/login', ['error' => 'E-mail ou senha inválidos.']);
        }
        return view('auth/login');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
