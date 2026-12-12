<?php

namespace App\Controllers;

use App\Models\ServerModel;
use App\Libraries\AuditLogger;
use CodeIgniter\Controller;

class Servers extends Controller
{
    public function index()
    {
        $model = new ServerModel();
        $search = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $statuses = ['Ativo', 'Manutenção', 'Inativo'];
        $query = $model->orderBy('name');
        if ($search !== '') {
            $query->groupStart()->like('name', $search)->orLike('host', $search)->orLike('provider', $search)->groupEnd();
        }
        if (in_array($status, $statuses, true)) $query->where('status', $status); else $status = '';
        $counts = db_connect()->table('servers')->select("COUNT(*) AS total, SUM(CASE WHEN status = 'Ativo' THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN status = 'Manutenção' THEN 1 ELSE 0 END) AS maintenance, SUM(CASE WHEN status = 'Inativo' THEN 1 ELSE 0 END) AS inactive")->get()->getRowArray();
        return view('servers/index', [
            'title' => 'Servidores',
            'servers' => $query->findAll(),
            'search' => $search,
            'selectedStatus' => $status,
            'statuses' => $statuses,
            'counts' => $counts,
        ]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $id)
    {
        $server = (new ServerModel())->find($id);
        if (! $server) return redirect()->to('/servidores')->with('error', 'Servidor não encontrado.');
        return $this->form($server);
    }

    private function form(?array $server = null)
    {
        $model = new ServerModel();
        if ($this->request->getMethod() === 'POST') {
            $data = $this->request->getPost(['name', 'host', 'port', 'provider', 'status', 'notes']);
            if ($model->validate($data)) {
                $db = db_connect();
                $db->transBegin();
                $serverId = $server ? (int) $server['id'] : $model->insert($data);
                $saved = $server ? $serverId !== false && $model->update($serverId, $data) : $serverId !== false;
                $auditSaved = $saved && (new AuditLogger())->record($server ? 'update' : 'create', 'server', (int) $serverId, $server, $data);
                if (! $saved || ! $auditSaved || $db->transStatus() === false) {
                    $db->transRollback();
                    return redirect()->to('/servidores')->with('error', 'Não foi possível salvar o servidor e registrar a auditoria.');
                }
                $db->transCommit();
                return redirect()->to('/servidores')->with('message', 'Servidor salvo.');
            }
            return view('servers/form', ['title' => $server ? 'Editar servidor' : 'Novo servidor', 'server' => $server, 'errors' => $model->errors()]);
        }
        return view('servers/form', ['title' => $server ? 'Editar servidor' : 'Novo servidor', 'server' => $server]);
    }

    public function delete(int $id)
    {
        $model = new ServerModel();
        $server = $model->find($id);
        if (! $server) return redirect()->to('/servidores')->with('error', 'Servidor não encontrado.');
        $db = db_connect();
        $db->transBegin();
        $deleted = $model->delete($id);
        $auditSaved = $deleted && (new AuditLogger())->record('delete', 'server', $id, $server);
        if (! $deleted || ! $auditSaved || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/servidores')->with('error', 'Não foi possível excluir o servidor e registrar a auditoria.');
        }
        $db->transCommit();
        return redirect()->to('/servidores')->with('message', 'Servidor excluído.');
    }
}
