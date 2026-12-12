<?php

namespace App\Controllers;

use App\Models\PanelModel;
use App\Libraries\AuditLogger;
use CodeIgniter\Controller;

class Panels extends Controller
{
    public function index()
    {
        $db = db_connect();
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $panels = $db->query(
            "SELECT p.*,
                COALESCE(c.client_count, 0) AS client_count,
                COALESCE(c.active_clients, 0) AS active_clients,
                COALESCE(r.month_total, 0) AS month_total
            FROM panels p
            LEFT JOIN (
                SELECT panel_id, COUNT(*) AS client_count,
                    SUM(CASE WHEN status = 'Ativo' THEN 1 ELSE 0 END) AS active_clients
                FROM clients WHERE panel_id IS NOT NULL GROUP BY panel_id
            ) c ON c.panel_id = p.id
            LEFT JOIN (
                SELECT c.panel_id, SUM(pay.amount) AS month_total
                FROM clients c JOIN payments pay ON pay.client_id = c.id
                WHERE c.panel_id IS NOT NULL AND pay.paid_at >= ? AND pay.paid_at <= ?
                GROUP BY c.panel_id
            ) r ON r.panel_id = p.id
            ORDER BY p.name",
            [$monthStart, $monthEnd],
        )->getResultArray();
        return view('panels/index', [
            'title' => 'Painéis',
            'panels' => $panels,
        ]);
    }

    public function show(int $id)
    {
        $panel = (new PanelModel())->find($id);
        if (! $panel) return redirect()->to('/paineis')->with('error', 'Painel não encontrado.');

        $status = (string) $this->request->getGet('status');
        $due = (string) $this->request->getGet('due');
        $today = date('Y-m-d');
        $weekEnd = date('Y-m-d', strtotime('+7 days'));
        $where = 'c.panel_id = ?';
        $binds = [$id];
        if (in_array($status, ['Ativo', 'Pausado', 'Cancelado'], true)) {
            $where .= ' AND c.status = ?';
            $binds[] = $status;
        }
        if ($due === 'overdue') {
            $where .= ' AND c.status = ? AND c.due_date < ?';
            array_push($binds, 'Ativo', $today);
        } elseif ($due === 'next7') {
            $where .= ' AND c.status = ? AND c.due_date >= ? AND c.due_date <= ?';
            array_push($binds, 'Ativo', $today, $weekEnd);
        }

        $db = db_connect();
        $clients = $db->query(
            "SELECT c.*, COALESCE(pay.total_paid, 0) AS total_paid, pay.last_payment
            FROM clients c
            LEFT JOIN (
                SELECT client_id, SUM(amount) AS total_paid, MAX(paid_at) AS last_payment
                FROM payments GROUP BY client_id
            ) pay ON pay.client_id = c.id
            WHERE {$where}
            ORDER BY c.due_date IS NULL, c.due_date, c.name",
            $binds,
        )->getResultArray();
        $summary = $db->query(
            "SELECT COUNT(*) AS client_count,
                SUM(CASE WHEN status = 'Ativo' THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN status = 'Ativo' AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count,
                SUM(CASE WHEN status = 'Ativo' AND due_date >= ? AND due_date <= ? THEN 1 ELSE 0 END) AS due_soon_count
            FROM clients WHERE panel_id = ?",
            [$today, $today, $weekEnd, $id],
        )->getRowArray();
        $monthIncome = $db->query(
            'SELECT COALESCE(SUM(pay.amount), 0) AS total FROM payments pay JOIN clients c ON c.id = pay.client_id WHERE c.panel_id = ? AND pay.paid_at >= ? AND pay.paid_at <= ?',
            [$id, date('Y-m-01'), date('Y-m-t')],
        )->getRowArray()['total'] ?? 0;

        return view('panels/show', [
            'title' => 'Painel · ' . $panel['name'],
            'panel' => $panel,
            'clients' => $clients,
            'summary' => $summary,
            'monthIncome' => $monthIncome,
            'selectedStatus' => $status,
            'selectedDue' => $due,
        ]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $id)
    {
        $panel = (new PanelModel())->find($id);
        if (! $panel) return redirect()->to('/paineis')->with('error', 'Painel não encontrado.');
        return $this->form($panel);
    }

    private function form(?array $panel = null)
    {
        $model = new PanelModel();
        if ($this->request->getMethod() === 'POST') {
            $data = $this->request->getPost(['name', 'provider', 'url', 'status', 'notes']);
            if (($data['url'] ?? '') === '') $data['url'] = null;
            if ($model->validate($data)) {
                $db = db_connect();
                $db->transBegin();
                $panelId = $panel ? (int) $panel['id'] : $model->insert($data);
                $saved = $panel ? $panelId !== false && $model->update($panelId, $data) : $panelId !== false;
                $auditSaved = $saved && (new AuditLogger())->record($panel ? 'update' : 'create', 'panel', (int) $panelId, $panel, $data);
                if (! $saved || ! $auditSaved || $db->transStatus() === false) {
                    $db->transRollback();
                    return redirect()->to('/paineis')->with('error', 'Não foi possível salvar o painel e registrar a auditoria.');
                }
                $db->transCommit();
                return redirect()->to('/paineis')->with('message', 'Painel salvo.');
            }
            return view('panels/form', ['title' => $panel ? 'Editar painel' : 'Novo painel', 'panel' => $panel, 'errors' => $model->errors()]);
        }
        return view('panels/form', ['title' => $panel ? 'Editar painel' : 'Novo painel', 'panel' => $panel]);
    }

    public function delete(int $id)
    {
        $model = new PanelModel();
        $panel = $model->find($id);
        if (! $panel) return redirect()->to('/paineis')->with('error', 'Painel não encontrado.');
        $db = db_connect();
        $db->transBegin();
        $db->table('clients')->where('panel_id', $id)->update(['panel_id' => null]);
        $deleted = $model->delete($id);
        $auditSaved = $deleted && (new AuditLogger())->record('delete', 'panel', $id, $panel);
        if (! $deleted || ! $auditSaved || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/paineis')->with('error', 'Não foi possível excluir o painel e registrar a auditoria.');
        }
        $db->transCommit();
        return redirect()->to('/paineis')->with('message', 'Painel excluído. Os clientes vinculados foram mantidos.');
    }
}
