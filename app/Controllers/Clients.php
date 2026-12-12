<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\PanelModel;
use App\Libraries\AuditLogger;
use CodeIgniter\Controller;

class Clients extends Controller
{
    public function index()
    {
        $model = new ClientModel();
        $q = trim((string) $this->request->getGet('q'));
        $panelId = max(0, (int) $this->request->getGet('panel_id'));
        $due = (string) $this->request->getGet('due');
        $status = (string) $this->request->getGet('status');
        if ($q !== '') $model->groupStart()->like('clients.name', $q)->orLike('clients.phone', $q)->orLike('clients.plan', $q)->groupEnd();
        if ($panelId > 0) $model->where('clients.panel_id', $panelId);
        if ($due === 'overdue') $model->where('clients.due_date <', date('Y-m-d'))->where('clients.status', 'Ativo');
        if ($due === 'next7') $model->where('clients.due_date >=', date('Y-m-d'))->where('clients.due_date <=', date('Y-m-d', strtotime('+7 days')))->where('clients.status', 'Ativo');
        if (in_array($status, ['Ativo', 'Pausado', 'Cancelado'], true)) $model->where('clients.status', $status);
        $model->select('clients.*, panels.name AS panel_name')->join('panels', 'panels.id = clients.panel_id', 'left');
        return view('clients/index', [
            'title' => 'Clientes',
            'clients' => $model->orderBy('clients.name')->findAll(),
            'q' => $q,
            'panels' => (new PanelModel())->orderBy('name')->findAll(),
            'selectedPanel' => $panelId,
            'selectedDue' => $due,
            'selectedStatus' => $status,
        ]);
    }

    public function show(int $id)
    {
        $db = db_connect();
        $client = $db->table('clients c')
            ->select('c.*, p.name AS panel_name, p.provider AS panel_provider')
            ->join('panels p', 'p.id = c.panel_id', 'left')
            ->where('c.id', $id)
            ->get()->getRowArray();
        if (! $client) return redirect()->to('/clientes')->with('error', 'Cliente não encontrado.');

        $paymentSummary = $db->table('payments')
            ->select('COUNT(*) AS payment_count, COALESCE(SUM(amount), 0) AS total_paid, MAX(paid_at) AS last_payment')
            ->where('client_id', $id)->get()->getRowArray();
        $payments = $db->table('payments')->where('client_id', $id)->orderBy('paid_at', 'DESC')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $whatsappUrl = whatsapp_chat_link($client['phone'] ?? null, whatsapp_due_message($client));

        return view('clients/show', [
            'title' => 'Ficha do cliente',
            'client' => $client,
            'paymentSummary' => $paymentSummary,
            'payments' => $payments,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $id)
    {
        $client = (new ClientModel())->find($id);
        if (! $client) return redirect()->to('/clientes')->with('error', 'Cliente não encontrado.');
        return $this->form($client);
    }

    private function form(?array $client = null)
    {
        $model = new ClientModel();
        $selectedPanelId = (int) ($client['panel_id'] ?? $this->request->getGet('panel_id') ?? 0);
        if ($this->request->getMethod() === 'POST') {
            $data = $this->request->getPost(['name', 'phone', 'email', 'plan', 'price', 'due_date', 'status', 'notes', 'panel_id']);
            if (($data['due_date'] ?? '') === '') $data['due_date'] = null;
            if (($data['panel_id'] ?? '') === '') $data['panel_id'] = null;
            if (trim((string) ($data['price'] ?? '')) === '') $data['price'] = '0.00';
            $valid = $model->validate($data);
            if ($valid) {
                $db = db_connect();
                $db->transBegin();
                $clientId = $client ? (int) $client['id'] : $model->insert($data);
                $saved = $client ? $clientId !== false && $model->update($clientId, $data) : $clientId !== false;
                $auditSaved = $saved && (new AuditLogger())->record($client ? 'update' : 'create', 'client', (int) $clientId, $client, $data);
                if (! $saved || ! $auditSaved || $db->transStatus() === false) {
                    $db->transRollback();
                    return redirect()->to('/clientes')->with('error', 'Não foi possível salvar o cliente e registrar a auditoria. Nenhuma alteração foi aplicada.');
                }
                $db->transCommit();
                return redirect()->to('/clientes')->with('message', 'Cliente salvo com sucesso.');
            }
            return view('clients/form', ['title' => $client ? 'Editar cliente' : 'Novo cliente', 'client' => $client, 'panels' => $this->availablePanels(), 'selectedPanelId' => (int) ($data['panel_id'] ?? $selectedPanelId), 'errors' => $model->errors()]);
        }
        return view('clients/form', ['title' => $client ? 'Editar cliente' : 'Novo cliente', 'client' => $client, 'panels' => $this->availablePanels(), 'selectedPanelId' => $selectedPanelId]);
    }

    private function availablePanels(): array
    {
        return db_connect()->table('panels')->where('status', 'Ativo')->orderBy('name')->get()->getResultArray();
    }

    public function delete(int $id)
    {
        $model = new ClientModel();
        $client = $model->find($id);
        if (! $client) return redirect()->to('/clientes')->with('error', 'Cliente não encontrado.');
        $db = db_connect();
        $db->transBegin();
        $payments = $db->table('payments')->where('client_id', $id)->get()->getResultArray();
        $audit = new AuditLogger();
        foreach ($payments as $payment) {
            if (! $audit->record('cascade_delete', 'payment', (int) $payment['id'], $payment)) {
                $db->transRollback();
                return redirect()->to('/clientes')->with('error', 'Não foi possível registrar o histórico financeiro da exclusão.');
            }
        }
        $deleted = $model->delete($id);
        $auditSaved = $deleted && $audit->record('delete', 'client', $id, $client);
        if (! $deleted || ! $auditSaved || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/clientes')->with('error', 'Não foi possível excluir o cliente e registrar a auditoria.');
        }
        $db->transCommit();
        return redirect()->to('/clientes')->with('message', 'Cliente excluído.');
    }
}
