<?php

namespace App\Controllers;

use App\Libraries\DatabaseUpdater;
use CodeIgniter\Controller;
use Throwable;

class System extends Controller
{
    public function diagnostics()
    {
        $checks = [];
        $add = static function (string $label, bool $ok, string $detail) use (&$checks): void {
            $checks[] = ['label' => $label, 'ok' => $ok, 'detail' => $detail];
        };

        $add('HTTPS', $this->request->isSecure(), $this->request->isSecure() ? 'Conexão segura ativa' : 'O acesso atual não está usando HTTPS');
        $phpOkay = version_compare(PHP_VERSION, '8.2.0', '>=');
        $add('PHP', $phpOkay, PHP_VERSION . ($phpOkay ? ' · requisito atendido' : ' · requer 8.2 ou superior'));
        foreach (['mysqli', 'intl', 'mbstring'] as $extension) {
            $loaded = extension_loaded($extension);
            $add('Extensão ' . $extension, $loaded, $loaded ? 'Disponível' : 'Não carregada');
        }

        foreach (['cache', 'logs', 'session'] as $directory) {
            $path = WRITEPATH . $directory;
            $ready = is_dir($path) && is_writable($path);
            $add('writable/' . $directory, $ready, $ready ? 'Pasta existente e gravável' : 'Verifique se a pasta existe e permite gravação pelo PHP');
        }

        $databaseVersion = null;
        $databaseConnected = false;
        $missingTables = [];
        try {
            $db = db_connect();
            $server = $db->query('SELECT VERSION() AS version')->getRowArray();
            $databaseVersion = (string) ($server['version'] ?? 'conectado');
            $databaseConnected = true;
            foreach (['users', 'clients', 'payments', 'panels', 'servers', 'audit_logs', 'password_reset_tokens', 'schema_migrations'] as $table) {
                if (! $db->tableExists($table)) $missingTables[] = $table;
            }
        } catch (Throwable $exception) {
            log_message('error', 'Diagnóstico: falha de conexão com MySQL: {message}', ['message' => $exception->getMessage()]);
        }
        $add('MySQL', $databaseConnected, $databaseConnected ? 'Conectado · ' . $databaseVersion : 'Não foi possível conectar. Confira o log privado da hospedagem.');
        $tablesOkay = $databaseConnected && $missingTables === [];
        $add('Tabelas principais', $tablesOkay, $tablesOkay ? 'Todas as tabelas esperadas foram encontradas' : ($databaseConnected ? 'Ausentes: ' . implode(', ', $missingTables) : 'Indisponível sem conexão MySQL'));

        $updater = new DatabaseUpdater();
        try {
            $schemaReady = $updater->hasCurrentVersion();
        } catch (Throwable $exception) {
            $schemaReady = false;
        }
        $add('Versão do esquema', $schemaReady, $schemaReady ? 'Atualizada' : 'Pendente ou não foi possível verificar; acesse Atualização do banco');

        $cookieConfig = config('Cookie');
        $sessionConfig = config('Session');
        $cookiesSecure = $cookieConfig->secure && $sessionConfig->cookieSecure;
        $add('Cookies seguros', $cookiesSecure, $cookiesSecure ? 'Cookies de sessão marcados como Secure' : 'Ative HTTPS e a configuração Secure para cookies');
        $production = ENVIRONMENT === 'production';
        $add('Ambiente', $production, $production ? 'Production' : 'Ambiente atual: ' . ENVIRONMENT);

        $appConfig = config('App');
        $baseUrl = parse_url((string) $appConfig->baseURL);
        $publicUrlReady = ($baseUrl['scheme'] ?? '') === 'https'
            && ! in_array(strtolower((string) ($baseUrl['host'] ?? '')), ['localhost', '127.0.0.1', 'seudominio.com'], true);
        $add('URL pública', $publicUrlReady, $publicUrlReady ? 'Endereço HTTPS configurado' : 'Configure app.baseURL no .env com o domínio HTTPS real');

        $emailConfig = config('Email');
        $emailReady = strtolower((string) $emailConfig->protocol) === 'smtp'
            && filter_var((string) $emailConfig->fromEmail, FILTER_VALIDATE_EMAIL) !== false
            && trim((string) $emailConfig->SMTPHost) !== ''
            && trim((string) $emailConfig->SMTPUser) !== ''
            && trim((string) $emailConfig->SMTPPass) !== ''
            && (int) $emailConfig->SMTPPort > 0;
        $add('SMTP para recuperação', $emailReady, $emailReady ? 'Configuração SMTP presente; credenciais ocultas' : 'Copie os dados SMTP da hospedagem para o .env; nenhum segredo é mostrado aqui');

        $backupMeta = session()->get('database_backup_meta');
        $okCount = count(array_filter($checks, static fn ($check) => $check['ok']));

        return view('system/diagnostics', [
            'title' => 'Diagnóstico do sistema',
            'checks' => $checks,
            'okCount' => $okCount,
            'checkCount' => count($checks),
            'backupMeta' => is_array($backupMeta) ? $backupMeta : null,
            'timezone' => $appConfig->appTimezone,
            'memoryLimit' => ini_get('memory_limit') ?: 'não definido',
        ]);
    }

    public function database()
    {
        $updater = new DatabaseUpdater();
        $status = $updater->inspect();

        if ($this->request->getMethod() === 'POST') {
            $backupAt = (int) session()->get('database_backup_downloaded_at');
            if ($backupAt < time() - 1800) {
                session()->setFlashdata('error', 'Baixe um backup SQL nesta tela antes de aplicar a atualização.');
                return redirect()->to('/sistema/banco');
            }
            if ($status['blockers'] !== []) {
                session()->setFlashdata('error', 'A atualização foi bloqueada porque a inspeção encontrou pendências. Veja os detalhes abaixo.');
                return redirect()->to('/sistema/banco');
            }

            try {
                $updater->apply();
                session()->remove('database_backup_downloaded_at');
                session()->setFlashdata('message', 'Banco atualizado com sucesso. Seus dados existentes foram preservados.');
                return redirect()->to('/');
            } catch (Throwable $exception) {
                log_message('error', 'Falha ao atualizar esquema do RZK Gestor: {message}', ['message' => $exception->getMessage()]);
                session()->setFlashdata('error', 'Não foi possível concluir a atualização. O processo pode ser repetido com segurança; consulte o registro de erros da hospedagem.');
                return redirect()->to('/sistema/banco');
            }
        }

        return view('system/database', [
            'title' => 'Atualização do banco',
            'status' => $status,
            'version' => DatabaseUpdater::VERSION,
            'backupReady' => (int) session()->get('database_backup_downloaded_at') >= time() - 1800,
            'backupMeta' => session()->get('database_backup_meta'),
        ]);
    }
}
