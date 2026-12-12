<?php

namespace App\Models;

use CodeIgniter\Model;

class PanelModel extends Model
{
    protected $table = 'panels';
    protected $allowedFields = ['name', 'provider', 'url', 'status', 'notes'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'name' => 'required|min_length[2]|max_length[150]',
        'provider' => 'required|min_length[2]|max_length[100]',
        'url' => 'permit_empty|valid_url_strict|max_length[255]',
        'status' => 'required|in_list[Ativo,Inativo]',
        'notes' => 'permit_empty|max_length[16000]',
    ];

    /** Create the panel table and client link on first web use; no SSH required. */
    public static function ensureSchema(): void
    {
        $db = db_connect();
        $db->query("CREATE TABLE IF NOT EXISTS panels (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            provider VARCHAR(100) NOT NULL DEFAULT 'Sigma',
            url VARCHAR(255) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Ativo',
            notes TEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY panels_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if ($db->tableExists('clients') && ! $db->fieldExists('panel_id', 'clients')) {
            $db->query('ALTER TABLE clients ADD panel_id INT UNSIGNED NULL, ADD INDEX clients_panel_id (panel_id)');
        }
    }
}
