<?php

namespace App\Libraries;

use Throwable;

/** Stores a restricted, non-secret snapshot of important administrative changes. */
class AuditLogger
{
    private const FIELDS = [
        'client' => ['plan', 'price', 'due_date', 'status', 'panel_id'],
        'payment' => ['client_id', 'amount', 'paid_at', 'method'],
        'panel' => ['name', 'provider', 'status'],
        'server' => ['name', 'host', 'port', 'provider', 'status'],
    ];

    public function record(string $action, string $entity, ?int $entityId, ?array $before = null, ?array $after = null): bool
    {
        try {
            $db = db_connect();
            if (! $db->tableExists('audit_logs')) return false;

            $fields = self::FIELDS[$entity] ?? [];
            $changes = [];
            foreach ($fields as $field) {
                $old = $before[$field] ?? null;
                $new = $after[$field] ?? null;
                if ($before === null || $after === null || (string) $old !== (string) $new) {
                    $changes[$field] = ['before' => $old, 'after' => $new];
                }
            }

            $request = service('request');
            $saved = $db->table('audit_logs')->insert([
                'actor_id' => session()->get('user_id') ? (int) session()->get('user_id') : null,
                'actor_name' => session()->get('user_name') ?: null,
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId,
                'details' => $changes === [] ? null : json_encode(['changes' => $changes], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'ip_address' => $request->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return $saved !== false;
        } catch (Throwable $exception) {
            log_message('error', 'Falha ao registrar auditoria: {message}', ['message' => $exception->getMessage()]);
            return false;
        }
    }
}
