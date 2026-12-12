<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('user_id')) {
            return redirect()->to('/login');
        }

        $path = trim(uri_string(), '/');
        if (in_array($path, ['sistema/banco', 'relatorios/backup'], true)) {
            return null;
        }

        try {
            if (! (new \App\Libraries\DatabaseUpdater())->hasCurrentVersion()) {
                return redirect()->to('/sistema/banco');
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Não foi possível verificar a versão do esquema: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to('/sistema/banco');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $response->setHeader('Pragma', 'no-cache');
    }
}
