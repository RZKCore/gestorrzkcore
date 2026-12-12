<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Controller;

class Account extends Controller
{
    public function password()
    {
        $users = new UserModel();
        $user = $users->find((int) session()->get('user_id'));
        if (! $user) {
            session()->destroy();
            return redirect()->to('/login');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'current_password' => 'required',
                'new_password' => 'required|min_length[12]|differs[current_password]',
                'confirm_password' => 'required|matches[new_password]',
            ];
            if (! $this->validate($rules)) {
                return view('account/password', ['title' => 'Alterar senha', 'validation' => $this->validator]);
            }

            $current = (string) $this->request->getPost('current_password');
            if (! password_verify($current, $user['password_hash'])) {
                return view('account/password', ['title' => 'Alterar senha', 'error' => 'A senha atual não confere.']);
            }

            if (! $users->update($user['id'], ['password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT)])) {
                return view('account/password', ['title' => 'Alterar senha', 'error' => 'Não foi possível salvar a nova senha. Tente novamente.']);
            }
            session()->regenerate(true);
            return redirect()->to('/conta/senha')->with('message', 'Senha alterada. Use a nova senha no próximo acesso.');
        }

        return view('account/password', ['title' => 'Alterar senha']);
    }
}
