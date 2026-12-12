<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    public array $aliases = [
        'forcehttps' => ForceHTTPS::class,
        'pagecache' => PageCache::class,
        'performance' => PerformanceMetrics::class,
        'toolbar' => DebugToolbar::class,
        'secureheaders' => SecureHeaders::class,
        'csrf' => CSRF::class,
        'auth' => \App\Filters\AuthFilter::class,
    ];

    public array $globals = ['before' => ['csrf'], 'after' => ['secureheaders']];

    public array $required = [
        'before' => [],
        'after' => [],
    ];
}
