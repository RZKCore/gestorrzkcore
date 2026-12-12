<?php

namespace App\Controllers;

use App\Models\ClientModel;
use CodeIgniter\Controller;

class Notices extends Controller
{
    public function index()
    {
        $today = date('Y-m-d');
        $weekEnd = date('Y-m-d', strtotime('+7 days'));
        $monthEnd = date('Y-m-d', strtotime('+30 days'));
        $window = (string) $this->request->getGet('window');
        $query = (new ClientModel())->where('status', 'Ativo');

        if ($window === 'overdue') {
            $query->where('due_date <', $today);
        } elseif ($window === 'today') {
            $query->where('due_date', $today);
        } elseif ($window === 'next7') {
            $query->where('due_date >=', $today)->where('due_date <=', $weekEnd);
        } else {
            $window = 'next30';
            $query->where('due_date >=', $today)->where('due_date <=', $monthEnd);
        }

        $base = static fn () => (new ClientModel())->where('status', 'Ativo');
        $summary = [
            'overdue' => $base()->where('due_date <', $today)->countAllResults(),
            'today' => $base()->where('due_date', $today)->countAllResults(),
            'next7' => $base()->where('due_date >=', $today)->where('due_date <=', $weekEnd)->countAllResults(),
            'next30' => $base()->where('due_date >=', $today)->where('due_date <=', $monthEnd)->countAllResults(),
        ];

        $clients = $query->orderBy('due_date', 'ASC')->orderBy('name', 'ASC')->findAll();
        return view('notices/index', [
            'title' => 'Avisos de vencimento',
            'clients' => $clients,
            'summary' => $summary,
            'window' => $window,
        ]);
    }
}
