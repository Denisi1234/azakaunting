<?php

namespace Config;

use App\Filters\IsLoggedIn;
use App\Filters\PlatformAccess;
use App\Filters\Throttle;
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
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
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
        'isLoggedIn'    => IsLoggedIn::class,
        'platform'      => PlatformAccess::class,
        'throttle'      => Throttle::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            'honeypot',
            'isLoggedIn' => ['except' => ['login', 'pos-manifest.webmanifest', 'signup', 'migrate', 'register', 'app/login', 'app/register', 'forgot_password', 'reset_password', 'reset_password/*', 'portal', 'portal/*', 'super_admin', 'super_admin/*', 'admin', 'admin/*']],
            'csrf'       => ['except' => 'migrate'],
            'invalidchars',
        ],
        'after' => [
            'honeypot',
            'secureheaders',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        'throttle' => ['before' => ['login', 'login/mfa', 'signup', 'forgot_password', 'reset_password', 'reset_password/*', 'migrate', 'register', 'app/login', 'app/register', 'portal', 'portal/*', 'super_admin/login', 'super_admin/delete_tenant_user', 'super_admin/delete_platform_user']],
    ];

    /**
     * Constructor to conditionally disable CSRF filter in testing environment
     */
    public function __construct()
    {
        // Check for testing environment via env variable or constant
        $isTesting = ($_ENV['CI_ENVIRONMENT'] ?? $_SERVER['CI_ENVIRONMENT'] ?? getenv('CI_ENVIRONMENT')) === 'testing'
            || (defined('ENVIRONMENT') && ENVIRONMENT === 'testing');

        // Remove CSRF filter from globals in testing environment
        if ($isTesting) {
            // Remove the 'csrf' key from $globals['before'] while preserving array structure
            $this->globals['before'] = array_filter($this->globals['before'], static fn ($key) => $key !== 'csrf', ARRAY_FILTER_USE_KEY);
        }

        $isProduction = ($_ENV['CI_ENVIRONMENT'] ?? $_SERVER['CI_ENVIRONMENT'] ?? getenv('CI_ENVIRONMENT')) === 'production'
            || (defined('ENVIRONMENT') && ENVIRONMENT === 'production');

        if ($isProduction) {
            if (isset($this->globals['before']['isLoggedIn']['except']) && is_array($this->globals['before']['isLoggedIn']['except'])) {
                $this->globals['before']['isLoggedIn']['except'] = array_values(array_diff(
                    $this->globals['before']['isLoggedIn']['except'],
                    ['migrate']
                ));
            }
            $this->globals['before']['csrf'] = ['except' => []];
            $this->required['after']         = array_values(array_diff($this->required['after'], ['toolbar']));
        }
    }
}
