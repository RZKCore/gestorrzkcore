<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes = \Config\Services::routes();
$routes->setDefaultNamespace('App\\Controllers');
$routes->setDefaultController('Dashboard');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('avisos', 'Notices::index', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'login', 'Auth::login');
$routes->match(['get', 'post'], 'esqueci-senha', 'Auth::forgotPassword');
$routes->match(['get', 'post'], 'redefinir-senha', 'Auth::resetPassword');
$routes->post('logout', 'Auth::logout', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'conta/senha', 'Account::password', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'sistema/banco', 'System::database', ['filter' => 'auth']);
$routes->get('sistema/diagnostico', 'System::diagnostics', ['filter' => 'auth']);
$routes->get('clientes', 'Clients::index', ['filter' => 'auth']);
$routes->get('clientes/(:num)', 'Clients::show/$1', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'clientes/novo', 'Clients::create', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'clientes/(:num)/editar', 'Clients::edit/$1', ['filter' => 'auth']);
$routes->post('clientes/(:num)/excluir', 'Clients::delete/$1', ['filter' => 'auth']);
$routes->get('pagamentos', 'Payments::index', ['filter' => 'auth']);
$routes->post('pagamentos/novo', 'Payments::create', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'pagamentos/(:num)/editar', 'Payments::edit/$1', ['filter' => 'auth']);
$routes->post('pagamentos/(:num)/excluir', 'Payments::delete/$1', ['filter' => 'auth']);
$routes->get('relatorios', 'Reports::index', ['filter' => 'auth']);
$routes->get('auditoria', 'Audit::index', ['filter' => 'auth']);
$routes->get('relatorios/clientes.csv', 'Reports::exportClients', ['filter' => 'auth']);
$routes->get('relatorios/pagamentos.csv', 'Reports::exportPayments', ['filter' => 'auth']);
$routes->post('relatorios/backup', 'Reports::backup', ['filter' => 'auth']);
$routes->get('paineis', 'Panels::index', ['filter' => 'auth']);
$routes->get('paineis/(:num)', 'Panels::show/$1', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'paineis/novo', 'Panels::create', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'paineis/(:num)/editar', 'Panels::edit/$1', ['filter' => 'auth']);
$routes->post('paineis/(:num)/excluir', 'Panels::delete/$1', ['filter' => 'auth']);
$routes->get('servidores', 'Servers::index', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'servidores/novo', 'Servers::create', ['filter' => 'auth']);
$routes->match(['get', 'post'], 'servidores/(:num)/editar', 'Servers::edit/$1', ['filter' => 'auth']);
$routes->post('servidores/(:num)/excluir', 'Servers::delete/$1', ['filter' => 'auth']);
