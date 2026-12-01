<?php

namespace Config;

use App\Filters\ApiAuthFilter;
use App\Filters\AuthFilter;
use App\Filters\GuestFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        // Aplikasi
        'auth'    => AuthFilter::class,     // sesi web, argumen = peran yang diizinkan
        'guest'   => GuestFilter::class,
        'apiauth' => ApiAuthFilter::class,  // Bearer token, argumen = peran yang diizinkan
    ];

    public array $required = [
        'before' => [
            'forcehttps',
            'pagecache',
        ],
        'after' => [
            'pagecache',
            'performance',
        ],
    ];

    public array $globals = [
        'before' => [
            'csrf' => ['except' => ['api/*', 'webhooks/*', 'live-chat/public/*']],
            'invalidchars',
        ],
        'after' => [
            'secureheaders',
        ],
    ];

    public array $methods = [];

    public array $filters = [
        'cors:api' => ['before' => ['api/*'], 'after' => ['api/*']],
    ];
}
