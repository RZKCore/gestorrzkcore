<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\PanelModel;
use App\Models\PaymentModel;
use App\Models\ServerModel;
use CodeIgniter\Controller;

class Dashboard extends Controller
{
    public function index()
    {
        PanelModel::ensureSchema();
        $db = db_connect();
        $today = date('Y-m-d');
        $weekEnd = date('Y-m-d', strtotime('+7 days'));
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $clients = new ClientModel();

        $rangeStart = date('Y-m-01', strtotime('-5 months'));
        $trendRows = $db->query(
            "SELECT DATE_FORMAT(paid_at, '%Y-%m') AS month_key, SUM(amount) AS total
            FROM payments WHERE paid_at >= ? AND paid_at <= ?
            GROUP BY month_key ORDER BY month_key",
            [$rangeStart, $monthEnd],
        )->getResultArray();
        $trendByMonth = [];
        foreach ($trendRows as $row) $trendByMonth[$row['month_key']] = (float) $row['total'];
        $monthLabels = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];
        $monthlyTrend = [];
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = date('Y-m', strtotime('-' . $offset . ' months'));
            $monthlyTrend[] = [
                'label' => $monthLabels[(int) date('n', strtotime($month . '-01'))],
                'total' => $trendByMonth[$month] ?? 0.0,
            ];
        }
        $maxTrend = max(1, ...array_column($monthlyTrend, 'total'));

        $data = [
            'activeClients' => (clone $clients)->where('status', 'Ativo')->countAllResults(),
            'overdueCount' => (clone $clients)->where('status', 'Ativo')->where('due_date <', $today)->countAllResults(),
            'dueSoon' => (clone $clients)->where('status', 'Ativo')->where('due_date >=', $today)->where('due_date <=', $weekEnd)->countAllResults(),
            'expectedMonthly' => (clone $clients)->selectSum('price')->where('status', 'Ativo')->first()['price'] ?? 0,
            'monthIncome' => $db->table('payments')->selectSum('amount')->where('paid_at >=', $monthStart)->where('paid_at <=', $monthEnd)->get()->getRowArray()['amount'] ?? 0,
            'serverCount' => (new ServerModel())->where('status', 'Ativo')->countAllResults(),
            'panelCount' => (new PanelModel())->where('status', 'Ativo')->countAllResults(),
            'monthlyTrend' => $monthlyTrend,
            'maxTrend' => $maxTrend,
            'upcomingClients' => (clone $clients)->where('status', 'Ativo')->where('due_date >=', $today)->where('due_date <=', $weekEnd)->orderBy('due_date')->limit(8)->findAll(),
            'overdueClients' => (clone $clients)->where('status', 'Ativo')->where('due_date <', $today)->orderBy('due_date')->limit(8)->findAll(),
            'recentPayments' => $db->table('payments p')->select('p.*, c.name AS client_name, pn.name AS panel_name')->join('clients c', 'c.id = p.client_id')->join('panels pn', 'pn.id = c.panel_id', 'left')->orderBy('p.paid_at', 'DESC')->orderBy('p.id', 'DESC')->limit(8)->get()->getResultArray(),
        ];
        return view('dashboard/index', $data + ['title' => 'Visão geral']);
    }
}
