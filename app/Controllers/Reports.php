<?php

namespace App\Controllers;

use App\Models\PanelModel;
use CodeIgniter\Controller;

class Reports extends Controller
{
    public function index()
    {
        PanelModel::ensureSchema();
        $month = (string) $this->request->getGet('month');
        if (! preg_match('/^\d{4}-\d{2}$/', $month) || ! checkdate((int) substr($month, 5, 2), 1, (int) substr($month, 0, 4))) {
            $month = date('Y-m');
        }
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $db = db_connect();

        $totals = $db->table('payments')->select('COUNT(*) AS payment_count, COALESCE(SUM(amount), 0) AS total')->where('paid_at >=', $start)->where('paid_at <=', $end)->get()->getRowArray();
        $methods = $db->query(
            "SELECT CASE WHEN method IS NULL OR method = '' THEN 'Não informado' ELSE method END AS method,
                COUNT(*) AS payment_count, SUM(amount) AS total
            FROM payments WHERE paid_at >= ? AND paid_at <= ?
            GROUP BY CASE WHEN method IS NULL OR method = '' THEN 'Não informado' ELSE method END ORDER BY total DESC",
            [$start, $end],
        )->getResultArray();
        $byPanel = $db->query(
            "SELECT COALESCE(p.name, 'Sem painel') AS panel_name,
                COUNT(pay.id) AS payment_count, COALESCE(SUM(pay.amount), 0) AS total
            FROM payments pay
            JOIN clients c ON c.id = pay.client_id
            LEFT JOIN panels p ON p.id = c.panel_id
            WHERE pay.paid_at >= ? AND pay.paid_at <= ?
            GROUP BY p.id, p.name ORDER BY total DESC",
            [$start, $end],
        )->getResultArray();
        $topClients = $db->query(
            "SELECT c.id, c.name, c.phone, SUM(pay.amount) AS total, COUNT(pay.id) AS payment_count
            FROM payments pay JOIN clients c ON c.id = pay.client_id
            WHERE pay.paid_at >= ? AND pay.paid_at <= ?
            GROUP BY c.id, c.name, c.phone ORDER BY total DESC LIMIT 10",
            [$start, $end],
        )->getResultArray();

        return view('reports/index', [
            'title' => 'Relatórios',
            'month' => $month,
            'totals' => $totals,
            'methods' => $methods,
            'byPanel' => $byPanel,
            'topClients' => $topClients,
        ]);
    }

    public function exportClients()
    {
        PanelModel::ensureSchema();
        $q = trim((string) $this->request->getGet('q'));
        $panelId = max(0, (int) $this->request->getGet('panel_id'));
        $status = (string) $this->request->getGet('status');
        $due = (string) $this->request->getGet('due');
        $builder = db_connect()->table('clients c')
            ->select('c.name, c.phone, c.email, c.plan, c.price, c.due_date, c.status, p.name AS panel_name')
            ->join('panels p', 'p.id = c.panel_id', 'left');
        if ($q !== '') $builder->groupStart()->like('c.name', $q)->orLike('c.phone', $q)->orLike('c.plan', $q)->groupEnd();
        if ($panelId > 0) $builder->where('c.panel_id', $panelId);
        if (in_array($status, ['Ativo', 'Pausado', 'Cancelado'], true)) $builder->where('c.status', $status);
        if ($due === 'overdue') $builder->where('c.due_date <', date('Y-m-d'))->where('c.status', 'Ativo');
        if ($due === 'next7') $builder->where('c.due_date >=', date('Y-m-d'))->where('c.due_date <=', date('Y-m-d', strtotime('+7 days')))->where('c.status', 'Ativo');
        $rows = $builder->orderBy('c.name')->get()->getResultArray();

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Cliente', 'Telefone', 'E-mail', 'Plano', 'Mensalidade', 'Vencimento', 'Status', 'Painel']);
        foreach ($rows as $row) {
            $values = array_values($row);
            foreach ($values as &$value) {
                $value = (string) ($value ?? '');
                if (preg_match('/^[=+@\\-\\t\\r]/', $value)) $value = "'" . $value;
            }
            unset($value);
            fputcsv($stream, $values);
        }
        rewind($stream);
        $csv = "\xEF\xBB\xBF" . stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename=rzk-clientes.csv')
            ->setBody($csv);
    }

    public function exportPayments()
    {
        $month = (string) $this->request->getGet('month');
        if (! preg_match('/^\d{4}-\d{2}$/', $month) || ! checkdate((int) substr($month, 5, 2), 1, (int) substr($month, 0, 4))) {
            $month = date('Y-m');
        }
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $rows = db_connect()->table('payments pay')
            ->select('pay.paid_at, c.name AS client_name, c.phone, COALESCE(p.name, \'Sem painel\') AS panel_name, pay.method, pay.amount, pay.notes')
            ->join('clients c', 'c.id = pay.client_id')
            ->join('panels p', 'p.id = c.panel_id', 'left')
            ->where('pay.paid_at >=', $start)
            ->where('pay.paid_at <=', $end)
            ->orderBy('pay.paid_at', 'ASC')
            ->orderBy('pay.id', 'ASC')
            ->get()->getResultArray();

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Data', 'Cliente', 'Telefone', 'Painel', 'Forma de pagamento', 'Valor', 'Observações']);
        foreach ($rows as $row) {
            $values = array_values($row);
            foreach ($values as &$value) {
                $value = (string) ($value ?? '');
                if (preg_match('/^[=+@\-\t\r]/', $value)) $value = "'" . $value;
            }
            unset($value);
            fputcsv($stream, $values);
        }
        rewind($stream);
        $csv = "\xEF\xBB\xBF" . stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename=rzk-pagamentos-' . $month . '.csv')
            ->setBody($csv);
    }

    public function backup()
    {
        PanelModel::ensureSchema();
        $db = db_connect();
        $lines = [
            '-- RZK Gestor database backup',
            '-- Created: ' . date(DATE_ATOM),
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        foreach ($db->listTables() as $table) {
            $tableSql = $db->escapeIdentifiers($table);
            $createRow = $db->query('SHOW CREATE TABLE ' . $tableSql)->getRowArray();
            if (! $createRow) continue;
            $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? null;
            if (! is_string($createSql) || $createSql === '') continue;

            $lines[] = '-- Structure for ' . $table;
            $lines[] = $createSql . ';';
            $rows = $db->query('SELECT * FROM ' . $tableSql)->getResultArray();
            if ($rows) {
                $columns = [];
                foreach (array_keys($rows[0]) as $column) $columns[] = $db->escapeIdentifiers($column);
                $columnSql = implode(', ', $columns);
                foreach ($rows as $row) {
                    $values = [];
                    foreach ($row as $value) $values[] = $value === null ? 'NULL' : $db->escape($value);
                    $lines[] = 'INSERT INTO ' . $tableSql . ' (' . $columnSql . ') VALUES (' . implode(', ', $values) . ');';
                }
            }
            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $filename = 'rzk-backup-' . date('Y-m-d-His') . '.sql';
        return $this->response
            ->setHeader('Content-Type', 'application/sql; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename=' . $filename)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(implode(PHP_EOL, $lines));
    }
}
