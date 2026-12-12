<?php
declare(strict_types=1);

$root = __DIR__;
$installerVersion = '13.0';
$lockFile = $root . '/writable/installed.lock';
$envFile = $root . '/.env';
$alreadyInstalled = is_file($lockFile) || is_file($envFile);
$forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$requestIsHttps = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
$requestHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
if (! $requestIsHttps) {
    $validRedirectHost = preg_match('/^(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(?:\.(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?))*(?::[0-9]{1,5})?$/D', $requestHost) === 1;
    if (! $validRedirectHost) {
        http_response_code(400);
        exit('O instalador requer HTTPS e um endereço de site válido.');
    }
    $redirectHost = preg_replace('/:80$/', '', $requestHost);
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/install');
    if ($requestUri === '' || $requestUri[0] !== '/' || str_starts_with($requestUri, '//') || preg_match('/[\r\n]/', $requestUri)) $requestUri = '/install';
    header('Location: https://' . $redirectHost . $requestUri, true, 302);
    exit;
}
$error = '';
$success = '';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || ! hash_equals($sessionToken, (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(400);
        exit('Sessão expirada. Recarregue a página e tente novamente.');
    }
}

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function utf8Length(string $value): int
{
    $length = preg_match_all('/./us', $value);
    return $length === false ? 0 : $length;
}
function envLine(string $key, string $value): string
{
    return $key . " = '" . str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", '', ''], $value) . "'";
}
function installErrorMessage(Throwable $exception): string
{
    if ($exception instanceof PDOException) {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        return match ($driverCode) {
            1045 => 'O MySQL recusou o acesso. Confira usuário, senha e se esse usuário tem permissão para acessar o banco informado.',
            1049 => 'O banco informado não existe. Crie-o no painel da hospedagem e confira o nome completo, incluindo o prefixo da conta.',
            1044 => 'O usuário conectou, mas não tem permissão nesse banco. Conceda todos os privilégios ao usuário para esse banco no painel da hospedagem.',
            2002, 2003 => 'Não foi possível alcançar o servidor MySQL. Confira o endereço do servidor e a porta informados pela hospedagem.',
            1062 => 'Já existe um usuário com esse e-mail. Se esta for uma tentativa repetida, entre no banco pelo painel da hospedagem e use outro e-mail ou remova o cadastro anterior.',
            default => 'O MySQL retornou um erro (código ' . ($driverCode ?: (string) $exception->getCode()) . '). Confira as configurações e permissões do banco.',
        };
    }

    if (str_contains(strtolower($exception->getMessage()), 'administrador já cadastrado')) {
        return 'Este banco já contém um usuário administrador. O instalador foi bloqueado para preservar o acesso existente. Remova install.php e acesse a tela de login.';
    }

    if ($exception instanceof RuntimeException) return $exception->getMessage();

    return 'Ocorreu uma falha interna durante a instalação. Confira as permissões da hospedagem e os logs do PHP.';
}

if ($alreadyInstalled) {
    $success = 'O sistema já está configurado. Apague install.php pelo Gerenciador de Arquivos e acesse /login.';
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $name = trim((string) ($_POST['admin_name'] ?? ''));
    $email = trim((string) ($_POST['admin_email'] ?? ''));
    $password = (string) ($_POST['admin_password'] ?? '');
    $host = trim((string) ($_POST['db_host'] ?? 'localhost'));
    $database = trim((string) ($_POST['db_name'] ?? ''));
    $username = trim((string) ($_POST['db_user'] ?? ''));
    $dbPassword = (string) ($_POST['db_password'] ?? '');
    $port = (int) ($_POST['db_port'] ?? 3306);
    $siteHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostHeaderValid = preg_match('/^(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(?:\.(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?))*(?::[0-9]{1,5})?$/D', $siteHost) === 1;
    $dbHostValid = preg_match('/^(?:[A-Za-z0-9][A-Za-z0-9.-]*|\[[0-9A-Fa-f:]+\])$/D', $host) === 1;
    $databaseValid = preg_match('/^[A-Za-z0-9_$-]+$/D', $database) === 1;
    $https = $requestIsHttps;

    if ($name === '' || utf8Length($name) > 150 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || utf8Length($password) < 12 || $database === '' || ! $databaseValid || $username === '' || $port < 1 || $port > 65535 || strlen($siteHost) > 260) {
        $error = 'Preencha os campos corretamente e use uma senha de administrador com pelo menos 12 caracteres.';
    } elseif (! $hostHeaderValid || ! $dbHostValid) {
        $error = 'O endereço do site ou o servidor MySQL informado é inválido. Confira os dados e tente novamente.';
    } elseif (! $https) {
        $error = 'Ative o HTTPS no domínio antes de instalar o sistema.';
    } elseif (! is_dir($root . '/system') || ! is_dir($root . '/writable')) {
        $error = 'Arquivos do CodeIgniter ausentes. Envie o ZIP completo do projeto.';
    } elseif (! is_writable($root) || ! is_writable($root . '/writable')) {
        $error = 'A hospedagem precisa permitir escrita na raiz do projeto e na pasta writable.';
    } elseif (! extension_loaded('mysqli') || ! extension_loaded('pdo_mysql') || ! extension_loaded('intl') || ! extension_loaded('mbstring')) {
        $missing = [];
        foreach (['mysqli', 'pdo_mysql', 'intl', 'mbstring'] as $extension) {
            if (! extension_loaded($extension)) $missing[] = $extension;
        }
        $error = 'Habilite estas extensões PHP no painel da hospedagem: ' . implode(', ', $missing) . '.';
    } else {
        $step = 'conectar ao banco';
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
            $pdo = new PDO($dsn, $username, $dbPassword, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $step = 'criar as tabelas';
            $existingUsersTable = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn() > 0;
            if ($existingUsersTable && (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
                throw new RuntimeException('Banco existente: administrador já cadastrado.');
            }
            $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id), UNIQUE KEY users_email_unique (email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS clients (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL, phone VARCHAR(40) NULL, email VARCHAR(190) NULL, plan VARCHAR(120) NULL, panel_id INT UNSIGNED NULL, price DECIMAL(10,2) NOT NULL DEFAULT 0.00, due_date DATE NULL, status VARCHAR(20) NOT NULL DEFAULT 'Ativo', notes TEXT NULL, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id), KEY clients_due_date (due_date), KEY clients_panel_id (panel_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS payments (id INT UNSIGNED NOT NULL AUTO_INCREMENT, client_id INT UNSIGNED NOT NULL, amount DECIMAL(10,2) NOT NULL, paid_at DATE NOT NULL, method VARCHAR(50) NULL, notes TEXT NULL, created_at DATETIME NULL, PRIMARY KEY (id), KEY payments_client_id (client_id), CONSTRAINT payments_client_fk FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE ON UPDATE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS servers (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL, host VARCHAR(255) NULL, port VARCHAR(10) NULL, provider VARCHAR(150) NULL, status VARCHAR(30) NOT NULL DEFAULT 'Ativo', notes TEXT NULL, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS panels (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL, provider VARCHAR(100) NOT NULL DEFAULT 'Sigma', url VARCHAR(255) NULL, status VARCHAR(20) NOT NULL DEFAULT 'Ativo', notes TEXT NULL, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id), KEY panels_status (status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if (! $check->fetchColumn()) {
                $step = 'criar o usuário administrador';
                $stmt = $pdo->prepare('INSERT INTO users (name,email,password_hash,created_at,updated_at) VALUES (?,?,?,?,?)');
                $now = date('Y-m-d H:i:s');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $now, $now]);
            }

            $dotenv = "CI_ENVIRONMENT = 'production'\n";
            $dotenv .= envLine('app.baseURL', 'https://' . $siteHost . '/') . "\n";
            $dotenv .= "app.defaultLocale = 'pt-BR'\n";
            $dotenv .= 'app.forceGlobalSecureRequests = ' . ($https ? 'true' : 'false') . "\n";
            $dotenv .= envLine('database.default.hostname', $host) . "\n";
            $dotenv .= envLine('database.default.database', $database) . "\n";
            $dotenv .= envLine('database.default.username', $username) . "\n";
            $dotenv .= envLine('database.default.password', $dbPassword) . "\n";
            $dotenv .= "database.default.DBDriver = 'MySQLi'\ndatabase.default.port = '" . $port . "'\ndatabase.default.charset = 'utf8mb4'\ndatabase.default.DBCollat = 'utf8mb4_unicode_ci'\n";
            $step = 'gravar o arquivo .env';
            $envTempFile = $envFile . '.tmp-' . bin2hex(random_bytes(6));
            if (file_put_contents($envTempFile, $dotenv, LOCK_EX) === false) throw new RuntimeException('Não foi possível salvar as configurações.');
            @chmod($envTempFile, 0600);
            if (! rename($envTempFile, $envFile)) {
                @unlink($envTempFile);
                throw new RuntimeException('Não foi possível finalizar o arquivo de configuração.');
            }
            @chmod($envFile, 0600);
            $step = 'gravar o arquivo de instalação concluída';
            if (! is_dir(dirname($lockFile)) && ! mkdir(dirname($lockFile), 0750, true)) throw new RuntimeException('Não foi possível gravar a pasta writable. Confira as permissões da pasta.');
            @file_put_contents($lockFile, date(DATE_ATOM), LOCK_EX);
            $success = 'Instalação concluída. Apague install.php e acesse /login.';
        } catch (Throwable $exception) {
            $error = 'Falha ao ' . $step . ': ' . installErrorMessage($exception);
        }
    }
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalação · RZK Gestor</title><style>body{margin:0;background:#f4f7fb;color:#14213d;font:15px/1.5 system-ui,sans-serif;padding:25px}.wrap{width:min(100%,780px);margin:auto}.card{background:white;border:1px solid #e5eaf2;border-radius:16px;padding:25px;margin:16px 0}.brand{font-size:20px;font-weight:800}.brand span{color:#315efb}h1{font-size:26px;margin:5px 0}p{color:#73809a}.grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.field{display:flex;flex-direction:column;gap:6px}.field.full{grid-column:1/-1}.field label{font-size:13px;font-weight:650}.field input{padding:11px;border:1px solid #dce3ee;border-radius:9px;font:inherit}.section{font-size:16px;margin:0 0 14px}.note,.alert{padding:12px;border-radius:9px;background:#eaf0ff;color:#284ac3}.alert.error{background:#fff0f0;color:#a7373c}.alert.success{background:#e7f7ef;color:#148253}.version{font-size:12px;color:#8792a6;margin-left:8px}button{background:#315efb;color:white;border:0;border-radius:9px;padding:12px 17px;font:inherit;font-weight:650;cursor:pointer}@media(max-width:600px){body{padding:12px}.grid{grid-template-columns:1fr}.field.full{grid-column:auto}.card{padding:18px}}</style></head><body><div class="wrap"><div class="brand">RZK <span>GESTOR</span><small class="version">Instalador <?= e($installerVersion) ?></small></div><h1>Instalação do sistema</h1><p>Configure o banco MySQL e crie o usuário administrador pelo navegador.</p><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif ?><?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif ?><?php if (! is_file($lockFile) && ! is_file($envFile)): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>"><section class="card"><h2 class="section">Banco de dados MySQL</h2><div class="grid"><div class="field"><label>Servidor do banco *</label><input name="db_host" value="<?= e($_POST['db_host'] ?? 'localhost') ?>" required></div><div class="field"><label>Porta</label><input name="db_port" type="number" min="1" max="65535" value="<?= e($_POST['db_port'] ?? '3306') ?>" required></div><div class="field"><label>Nome do banco *</label><input name="db_name" value="<?= e($_POST['db_name'] ?? '') ?>" required></div><div class="field"><label>Usuário do banco *</label><input name="db_user" value="<?= e($_POST['db_user'] ?? '') ?>" required></div><div class="field full"><label>Senha do banco</label><input name="db_password" type="password" autocomplete="new-password"></div></div><p class="note">Crie o banco e o usuário no painel da hospedagem. O instalador cria as tabelas do gestor automaticamente.</p></section><section class="card"><h2 class="section">Acesso administrador</h2><div class="grid"><div class="field"><label>Nome *</label><input name="admin_name" maxlength="150" value="<?= e($_POST['admin_name'] ?? '') ?>" required></div><div class="field"><label>E-mail *</label><input name="admin_email" type="email" maxlength="190" value="<?= e($_POST['admin_email'] ?? '') ?>" required></div><div class="field full"><label>Senha (mínimo 12 caracteres) *</label><input name="admin_password" type="password" minlength="12" required autocomplete="new-password"></div></div></section><button>Conectar banco e instalar</button></form><?php endif ?></div></body></html>
