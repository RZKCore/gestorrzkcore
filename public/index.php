<?php

// Path to the project root.
defined('FCPATH') || define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('ROOTPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Load the paths config file.
require ROOTPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();

// Load the framework bootstrap file.
require $paths->systemDirectory . '/Boot.php';

exit(CodeIgniter\Boot::bootWeb($paths));
