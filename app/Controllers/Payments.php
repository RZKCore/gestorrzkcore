<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\PaymentModel;
use App\Libraries\AuditLogger;
use CodeIgniter\Controller;

class Payments extends Controller
{
    public function index()
    {
        $db = db_connect();
        $from = (string) $this->request->getGet('from');
        $to = (string) $this->request->getGet('to');
        $clientFilter = max(0, (int) $this->request->getGet('filter_client_id'));
        $method = (string) $this->request->getGet('method');
        $methods = ['Pix', 'Dinheiro', 'Cartão', 'Transferência', 'Outro'];
        $query = $db->table('payments p')->select('p.*, c.name AS client_name, pn.name AS panel_name')->join('clients c', 'c.id = p.client_id')->join('panels pn', 'pn.id = c.panel_id', 'left');
        $totalsQuery = $db->table('payments p')->select('COUNT(*) AS payment_count, COALESCE(SUM(p.amount), 0) AS total')->join('clients c', 'c.id = p.client_id');
        if ($from !== '' && $this->validDate($from)) { $query->where('p.paid_at >=', $from); $totalsQuery->where('p.paid_at >=', $from); } else { $from = ''; }
        if ($to !== '' && $this->validDate($to)) { $query->where('p.paid_at <=', $to); $totalsQuery->where('p.paid_at <=', $to); } else { $to = ''; }
        if ($clientFilter > 0) { $query->where('p.client_id', $clientFilter); $totalsQuery->where('p.client_id', $clientFilter); }
        if (in_array($method, $methods, true)) { $query->where('p.method', $method); $totalsQuery->where('p.method', $method); } else { $method = ''; }
        $history = $query->orderBy('p.paid_at', 'DESC')->orderBy('p.id', 'DESC')->limit(200)->get()->getResultArray();
        $totals = $totalsQuery->get()->getRowArray();
        return view('payments/index', [
            'title' => 'Pagamentos',
            'clients' => (new ClientModel())->orderBy('name')->findAll(),
            'selectedClient' => max(0, (int) $this->request->getGet('client_id')),
            'payments' => $history,
            'totals' => $totals,
            'filters' => ['from' => $from, 'to' => $to, 'client_id' => $clientFilter, 'method' => $method],
            'methods' => $methods,
        ]);
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public function create()
    {
        $model = new PaymentModel();
        $data = $this->request->getPost(['client_id', 'amount', 'paid_at', 'method', 'notes']);
        $renewalDate = trim((string) $this->request->getPost('renewal_due_date'));
        if ($renewalDate !== '') {
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $renewalDate);
            if (! $parsedDate || $parsedDate->format('Y-m-d') !== $renewalDate) {
                return redirect()->to('/pagamentos')->with('error', 'Informe uma data válida para o novo vencimento.');
            }
        }
        if (! $model->validate($data)) return redirect()->to('/pagamentos')->with('error', implode(' ', $model->errors()));

        $clientModel = new ClientModel();
        $client = $clientModel->find((int) $data['client_id']);
        if (! $client) return redirect()->to('/pagamentos')->with('error', 'O cliente selecionado não foi encontrado.');

        $db = db_connect();
        $db->transBegin();
        $paymentId = $model->insert($data);
        $clientUpdated = $renewalDate === '' || $db->table('clients')->where('id', $client['id'])->update(['due_date' => $renewalDate, 'updated_at' => date('Y-m-d H:i:s')]);
        if ($paymentId === false || ! $clientUpdated || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/pagamentos')->with('error', 'Não foi possível concluir o pagamento. Nenhuma alteração foi aplicada.');
        }
        $audit = new AuditLogger();
        $paymentAuditSaved = $audit->record('create', 'payment', (int) $paymentId, null, $data);
        $clientAfter = $client;
        if ($renewalDate !== '') $clientAfter['due_date'] = $renewalDate;
        $clientAuditSaved = $renewalDate === '' || $audit->record('renewal', 'client', (int) $client['id'], $client, $clientAfter);
        if (! $paymentAuditSaved || ! $clientAuditSaved || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/pagamentos')->with('error', 'Não foi possível registrar a auditoria. O pagamento não foi aplicado.');
        }
        $db->transCommit();
        $message = $renewalDate !== '' ? 'Pagamento registrado e vencimento atualizado.' : 'Pagamento registrado.';
        return redirect()->to('/pagamentos')->with('message', $message);
    }

    public function edit(int $id)
    {
        $model = new PaymentModel();
        $payment = $model->find($id);
        if (! $payment) return redirect()->to('/pagamentos')->with('error', 'Pagamento não encontrado.');

        if ($this->request->getMethod() === 'POST') {
            $data = $this->request->getPost(['client_id', 'amount', 'paid_at', 'method', 'notes']);
            if (! (new ClientModel())->find((int) ($data['client_id'] ?? 0))) {
                return redirect()->back()->withInput()->with('error', 'Selecione um cliente válido para este pagamento.');
            }
            if (! $model->validate($data)) {
                return view('payments/edit', ['title' => 'Corrigir pagamento', 'payment' => $payment, 'clients' => (new ClientModel())->orderBy('name')->findAll(), 'errors' => $model->errors()]);
            }
            $db = db_connect();
            $db->transBegin();
            $updated = $model->update($id, $data);
            $auditSaved = $updated && (new AuditLogger())->record('update', 'payment', $id, $payment, $data);
            if (! $updated || ! $auditSaved || $db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Não foi possível salvar a correção e sua auditoria.');
            }
            $db->transCommit();
            return redirect()->to('/pagamentos')->with('message', 'Pagamento corrigido.');
        }

        return view('payments/edit', ['title' => 'Corrigir pagamento', 'payment' => $payment, 'clients' => (new ClientModel())->orderBy('name')->findAll()]);
    }

    public function delete(int $id)
    {
        $model = new PaymentModel();
        $payment = $model->find($id);
        if (! $payment) return redirect()->to('/pagamentos')->with('error', 'Pagamento não encontrado.');
        $db = db_connect();
        $db->transBegin();
        $deleted = $model->delete($id);
        $auditSaved = $deleted && (new AuditLogger())->record('delete', 'payment', $id, $payment);
        if (! $deleted || ! $auditSaved || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/pagamentos')->with('error', 'Não foi possível excluir o pagamento e registrar a auditoria.');
        }
        $db->transCommit();
        return redirect()->to('/pagamentos')->with('message', 'Pagamento excluído. O vencimento do cliente não foi alterado.');
    }
}
