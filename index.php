<?php
declare(strict_types=1);

// Shared-hosting entry point when the domain document root is the project root.
$frontController = __DIR__ . '/public/index.php';
if (! is_file($frontController)) {
    http_response_code(500);
    exit('Arquivo public/index.php não encontrado. Envie a pasta public do projeto.');
}

require $frontController;
