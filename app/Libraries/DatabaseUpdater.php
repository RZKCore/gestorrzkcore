<?php

namespace App\Libraries;

/** Browser-safe, repeatable schema update for shared hosting without SSH. */
class DatabaseUpdater
{
    public const VERSION = '20261212_003_password_reset';

    public function hasCurrentVersion(): bool
    {
        $db = db_connect();
        if (! $db->tableExists('schema_migrations')) {
            return false;
        }

        $row = $db->table('schema_migrations')->where('version', self::VERSION)->get()->getRowArray();
        return $row !== null;
    }

    public function inspect(): array
    {
        $db = db_connect();
        $required = ['clients', 'payments', 'servers'];
        $missingTables = array_values(array_filter($required, static fn ($table) => ! $db->tableExists($table)));
        $hasPanels = $db->tableExists('panels');
        $hasPanelId = $db->tableExists('clients') && $db->fieldExists('panel_id', 'clients');
        $hasAuditLogs = $db->tableExists('audit_logs');
        $engines = [];
        foreach (array_filter(['clients', 'payments', 'panels', 'audit_logs'], static fn ($table) => match ($table) {
            'panels' => $hasPanels,
            'audit_logs' => $hasAuditLogs,
            default => $db->tableExists($table),
        }) as $table) {
            $row = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table])->getRowArray();
            $engines[$table] = strtoupper((string) ($row['ENGINE'] ?? ''));
        }

        $blockers = [];
        if ($missingTables !== []) {
            $blockers[] = 'Tabelas principais ausentes: ' . implode(', ', $missingTables) . '. Conclua a instalação inicial antes da atualização.';
        }
        foreach ($engines as $table => $engine) {
            if ($engine !== 'INNODB') {
                $blockers[] = 'A tabela ' . $table . ' usa ' . ($engine ?: 'um mecanismo desconhecido') . '; é necessário InnoDB para manter as relações de integridade.';
            }
        }

        $orphanPayments = 0;
        if ($db->tableExists('payments') && $db->tableExists('clients')) {
            $orphanPayments = (int) ($db->query('SELECT COUNT(*) AS total FROM payments p LEFT JOIN clients c ON c.id = p.client_id WHERE c.id IS NULL')->getRowArray()['total'] ?? 0);
            if ($orphanPayments > 0) $blockers[] = $orphanPayments . ' pagamento(s) apontam para clientes inexistentes. Corrija esses registros antes da atualização.';
        }

        $orphanPanels = 0;
        if ($hasPanelId && $hasPanels) {
            $orphanPanels = (int) ($db->query('SELECT COUNT(*) AS total FROM clients c LEFT JOIN panels p ON p.id = c.panel_id WHERE c.panel_id IS NOT NULL AND p.id IS NULL')->getRowArray()['total'] ?? 0);
            if ($orphanPanels > 0) $blockers[] = $orphanPanels . ' cliente(s) apontam para painéis inexistentes. Corrija esses vínculos antes da atualização.';
        }
        if ($hasPanelId && ! $hasPanels) {
            $orphanPanels = (int) ($db->query('SELECT COUNT(*) AS total FROM clients WHERE panel_id IS NOT NULL')->getRowArray()['total'] ?? 0);
            if ($orphanPanels > 0) $blockers[] = $orphanPanels . ' cliente(s) têm vínculo de painel, mas a tabela de painéis não existe. Restaure essa tabela antes da atualização.';
        }

        $hasMigrationTable = $db->tableExists('schema_migrations');
        $applied = $hasMigrationTable && $this->hasCurrentVersion();
        return [
            'blockers' => $blockers,
            'missingTables' => $missingTables,
            'hasPanels' => $hasPanels,
            'hasPanelId' => $hasPanelId,
            'hasMigrationTable' => $hasMigrationTable,
            'hasAuditLogs' => $hasAuditLogs,
            'hasPasswordResetTokens' => $db->tableExists('password_reset_tokens'),
            'applied' => $applied,
            'orphanPayments' => $orphanPayments,
            'orphanPanels' => $orphanPanels,
            'engines' => $engines,
            'indexes' => [
                'clients_due_status' => $db->tableExists('clients') && $this->indexExists('clients', 'clients_status_due_date'),
                'payments_paid_at' => $db->tableExists('payments') && $this->indexExists('payments', 'payments_paid_at'),
                'servers_status' => $db->tableExists('servers') && $this->indexExists('servers', 'servers_status'),
            ],
            'panelForeignKey' => $hasPanelId && $hasPanels && $this->foreignKeyExists('clients', 'panel_id', 'panels', 'id'),
            'paymentForeignKey' => $db->tableExists('payments') && $db->tableExists('clients') && $this->foreignKeyExists('payments', 'client_id', 'clients', 'id'),
        ];
    }

    public function apply(): void
    {
        $status = $this->inspect();
        if ($status['blockers'] !== []) {
            throw new \RuntimeException('A inspeção encontrou pendências que impedem a atualização.');
        }

        $db = db_connect();
        if (! $status['hasPanels']) {
            $db->query("CREATE TABLE panels (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(150) NOT NULL,
                provider VARCHAR(100) NOT NULL DEFAULT 'Sigma',
                url VARCHAR(255) NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Ativo',
                notes TEXT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                PRIMARY KEY (id), KEY panels_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if (! $status['hasPanelId']) {
            $db->query('ALTER TABLE clients ADD panel_id INT UNSIGNED NULL, ADD INDEX clients_panel_id (panel_id)');
        }
        if (! $this->indexExists('clients', 'clients_status_due_date')) {
            $db->query('ALTER TABLE clients ADD INDEX clients_status_due_date (status, due_date)');
        }
        if (! $this->indexExists('payments', 'payments_paid_at')) {
            $db->query('ALTER TABLE payments ADD INDEX payments_paid_at (paid_at)');
        }
        if (! $this->indexExists('servers', 'servers_status')) {
            $db->query('ALTER TABLE servers ADD INDEX servers_status (status)');
        }
        if (! $this->foreignKeyExists('payments', 'client_id', 'clients', 'id')) {
            $db->query('ALTER TABLE payments ADD CONSTRAINT payments_client_fk_rzk FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE ON UPDATE CASCADE');
        }
        if (! $this->foreignKeyExists('clients', 'panel_id', 'panels', 'id')) {
            $db->query('ALTER TABLE clients ADD CONSTRAINT clients_panel_fk_rzk FOREIGN KEY (panel_id) REFERENCES panels(id) ON DELETE SET NULL ON UPDATE CASCADE');
        }
        if (! $db->tableExists('schema_migrations')) {
            $db->query("CREATE TABLE schema_migrations (
                version VARCHAR(100) NOT NULL,
                applied_at DATETIME NOT NULL,
                PRIMARY KEY (version)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if (! $db->tableExists('audit_logs')) {
            $db->query("CREATE TABLE audit_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                actor_id INT UNSIGNED NULL,
                actor_name VARCHAR(150) NULL,
                action VARCHAR(32) NOT NULL,
                entity VARCHAR(32) NOT NULL,
                entity_id BIGINT UNSIGNED NULL,
                details TEXT NULL,
                ip_address VARCHAR(45) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY audit_created_at (created_at),
                KEY audit_entity (entity, entity_id),
                KEY audit_actor (actor_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if (! $db->tableExists('password_reset_tokens')) {
            $db->query("CREATE TABLE password_reset_tokens (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                request_ip VARCHAR(45) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY password_reset_token_hash (token_hash),
                KEY password_reset_user (user_id),
                KEY password_reset_expiry (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if (! $this->hasCurrentVersion()) {
            $db->table('schema_migrations')->insert(['version' => self::VERSION, 'applied_at' => date('Y-m-d H:i:s')]);
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $row = db_connect()->query('SELECT 1 AS found FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1', [$table, $index])->getRowArray();
        return $row !== null;
    }

    private function foreignKeyExists(string $table, string $column, string $referencedTable, string $referencedColumn): bool
    {
        $row = db_connect()->query('SELECT 1 AS found FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = ? LIMIT 1', [$table, $column, $referencedTable, $referencedColumn])->getRowArray();
        return $row !== null;
    }
}
