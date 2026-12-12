<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Audit extends Controller
{
    public function index()
    {
        $entity = (string) $this->request->getGet('entity');
        $action = (string) $this->request->getGet('action');
        $from = (string) $this->request->getGet('from');
        $to = (string) $this->request->getGet('to');
        $entities = ['client', 'payment', 'panel', 'server', 'account', 'access'];
        $actions = ['create', 'update', 'delete', 'cascade_delete', 'renewal', 'password_changed', 'password_reset', 'login_success', 'login_failed', 'logout'];

        $builder = db_connect()->table('audit_logs')->select('id, actor_name, action, entity, entity_id, details, ip_address, created_at');
        if (in_array($entity, $entities, true)) $builder->where('entity', $entity); else $entity = '';
        if (in_array($action, $actions, true)) $builder->where('action', $action); else $action = '';
        if ($this->validDate($from)) $builder->where('created_at >=', $from . ' 00:00:00'); else $from = '';
        if ($this->validDate($to)) $builder->where('created_at <=', $to . ' 23:59:59'); else $to = '';

        $logs = $builder->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
        foreach ($logs as &$log) {
            $decoded = json_decode((string) ($log['details'] ?? ''), true);
            $log['changes'] = is_array($decoded['changes'] ?? null) ? $decoded['changes'] : [];
        }
        unset($log);

        $security = db_connect()->query(
            "SELECT SUM(CASE WHEN action = 'login_failed' THEN 1 ELSE 0 END) AS failed_logins,
                SUM(CASE WHEN action = 'login_success' THEN 1 ELSE 0 END) AS successful_logins
            FROM audit_logs WHERE created_at >= ? AND action IN ('login_failed', 'login_success')",
            [date('Y-m-d H:i:s', time() - 86400)],
        )->getRowArray();

        return view('audit/index', [
            'title' => 'Auditoria',
            'logs' => $logs,
            'filters' => compact('entity', 'action', 'from', 'to'),
            'entities' => $entities,
            'actions' => $actions,
            'security' => $security,
        ]);
    }

    private function validDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
