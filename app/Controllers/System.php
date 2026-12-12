<?php

namespace App\Controllers;

use App\Libraries\DatabaseUpdater;
use CodeIgniter\Controller;
use Throwable;

class System extends Controller
{
    public function database()
    {
        $updater = new DatabaseUpdater();
        $status = $updater->inspect();

        if ($this->request->getMethod() === 'POST') {
            $backupAt = (int) session()->get('database_backup_downloaded_at');
            if ($backupAt < time() - 1800) {
                session()->setFlashdata('error', 'Baixe um backup SQL nesta tela antes de aplicar a atualização.');
                return redirect()->to('/sistema/banco');
            }
            if ($status['blockers'] !== []) {
                session()->setFlashdata('error', 'A atualização foi bloqueada porque a inspeção encontrou pendências. Veja os detalhes abaixo.');
                return redirect()->to('/sistema/banco');
            }

            try {
                $updater->apply();
                session()->remove('database_backup_downloaded_at');
                session()->setFlashdata('message', 'Banco atualizado com sucesso. Seus dados existentes foram preservados.');
                return redirect()->to('/');
            } catch (Throwable $exception) {
                log_message('error', 'Falha ao atualizar esquema do RZK Gestor: {message}', ['message' => $exception->getMessage()]);
                session()->setFlashdata('error', 'Não foi possível concluir a atualização. O processo pode ser repetido com segurança; consulte o registro de erros da hospedagem.');
                return redirect()->to('/sistema/banco');
            }
        }

        return view('system/database', [
            'title' => 'Atualização do banco',
            'status' => $status,
            'version' => DatabaseUpdater::VERSION,
            'backupReady' => (int) session()->get('database_backup_downloaded_at') >= time() - 1800,
            'backupMeta' => session()->get('database_backup_meta'),
        ]);
    }
}
