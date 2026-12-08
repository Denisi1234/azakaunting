<?php
/**
 * @var object          $user_info
 * @var array           $allowed_modules
 * @var IncomingRequest $request
 * @var array           $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\NavigationRegistry;
use App\Models\Employee;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Services;

$request = Services::request();
$nav     = $launcherNav ?? NavigationRegistry::fromContext($user_info, $allowed_modules, $request);

$isHomeLauncher = (bool) ($nav['isHomeLauncher'] ?? false);
$activeApp      = $nav['activeApp'] ?? null;
$activeTitle    = (string) ($nav['activeTitle'] ?? 'Apps');
$backUrl        = $nav['backUrl'] ?? null;
$apps           = $nav['apps'] ?? [];

$firstName   = trim((string) ($user_info->first_name ?? ''));
$lastName    = trim((string) ($user_info->last_name ?? ''));
$fullName    = trim($firstName . ' ' . $lastName) ?: 'User';
$avatarInit  = strtoupper(substr($firstName !== '' ? $firstName : $fullName, 0, 1));
$companyName = (string) ($config['company'] ?? 'Aza Akaunting');
$canConfig   = model(Employee::class)->has_module_grant('config', (int) ($user_info->person_id ?? 0));
$theme       = empty($config['theme']) ? 'flatly' : esc($config['theme']);
?>

<!doctype html>
<html lang="<?= current_language_code() ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <base href="<?= base_url() ?>">
    <title><?= esc($companyName) . ' | ' . esc($activeTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <link rel="manifest" href="<?= esc(site_url('pos-manifest.webmanifest'), 'attr') ?>">
    <meta name="theme-color" content="#714b67">
    <link rel="stylesheet" href="resources/bootswatch/<?= "{$theme}" ?>/bootstrap.min.css">

    <?php
    $prodBundleMatches = glob(FCPATH . 'resources/opensourcepos-*.min.js') ?: [];
$useDebugAssets        = get_cookie('debug') === 'true'
    || $request->getGet('debug') === 'true'
    || $prodBundleMatches === [];
$moduleLayoutVersion = is_file(FCPATH . 'css/aza-module-layout.css') ? (string) filemtime(FCPATH . 'css/aza-module-layout.css') : '1';
?>
    <?php if (isset($launcherNav)) : ?>
        <link rel="stylesheet" href="resources/css/bootstrap-dialog-1716ef6e7c.css">
        <link rel="stylesheet" href="resources/css/ospos-a15746a710.css">
        <link rel="stylesheet" href="css/aza-design-system.css?v=<?= filemtime(FCPATH . 'css/aza-design-system.css') ?>">
        <?php if ($theme !== 'flatly' && is_file(FCPATH . 'css/' . $theme . '.css')) : ?>
            <link rel="stylesheet" href="css/<?= esc($theme, 'attr') ?>.css">
        <?php endif; ?>
        <link rel="stylesheet" href="css/aza-module-layout.css?v=<?= esc($moduleLayoutVersion, 'attr') ?>">
        <script src="resources/js/jquery-12e87d2f3a.js"></script>
        <script src="resources/js/bootstrap-894d79839f.js"></script>
        <script src="resources/js/jquery-4fa896f615.form.js"></script>
        <script src="resources/js/jquery-8416e49527.validate.js"></script>
        <script src="resources/js/bootstrap-dialog-27123abb65.js"></script>
        <script src="resources/js/bootstrap-notify-376bc6eb87.js"></script>
        <script src="resources/js/purify-671656fa8f.js"></script>
        <script src="resources/js/manage_tables-25d8aa6efc.js"></script>
        <script src="js/aza-shell.js?v=<?= filemtime(FCPATH . 'js/aza-shell.js') ?>" defer></script>
    <?php elseif ($useDebugAssets) : ?>
        <!-- inject:debug:css -->
        <link rel="stylesheet" href="resources/css/jquery-ui-49d1c743e3.css">
        <link rel="stylesheet" href="resources/css/bootstrap-dialog-1716ef6e7c.css">
        <link rel="stylesheet" href="resources/css/jasny-bootstrap-40bf85f3ed.css">
        <link rel="stylesheet" href="resources/css/bootstrap-datetimepicker-66374fba71.css">
        <link rel="stylesheet" href="resources/css/daterangepicker-85523b7dfe.css">
        <link rel="stylesheet" href="resources/css/bootstrap-tagsinput-5a6d46a06c.css">
        <link rel="stylesheet" href="resources/css/bootstrap-select-66d5473b84.css">
        <link rel="stylesheet" href="resources/css/bootstrap-table-9415887f7f.css">
        <link rel="stylesheet" href="resources/css/bootstrap-table-sticky-header-07d65e7533.css">
        <link rel="stylesheet" href="resources/css/bootstrap-toggle-e12db6c1f3.css">
        <link rel="stylesheet" href="resources/css/chartist-c19aedb81a.css">
        <link rel="stylesheet" href="resources/css/chartist-plugin-tooltip-2e0ec92e60.css">
        <link rel="stylesheet" href="resources/css/bootstrap-292fc0ad3b.autocomplete.css">
        <link rel="stylesheet" href="resources/css/invoice-918994ec61.css">
        <link rel="stylesheet" href="resources/css/ospos-a15746a710.css">
        <link rel="stylesheet" href="resources/css/ospos_print-4840b333ff.css">
        <link rel="stylesheet" href="resources/css/popupbox-7b616030b0.css">
        <link rel="stylesheet" href="resources/css/receipt-a171207d8e.css">
        <link rel="stylesheet" href="resources/css/register-13a18ced3d.css">
        <link rel="stylesheet" href="resources/css/reports-407b727797.css">
        <link rel="stylesheet" href="resources/css/aza-design-system-cd9516f9bc.css">
        <link rel="stylesheet" href="resources/css/aza-dashboards-61e385f849.css">
        <link rel="stylesheet" href="resources/css/aza-sales-0ec192eca8.css">
        <link rel="stylesheet" href="resources/css/aza-accounting-e92774f1c1.css">
        <link rel="stylesheet" href="resources/css/aza-pos-8ae52a4c08.css">
        <link rel="stylesheet" href="resources/css/aza-inventory-64a469eec9.css">
        <link rel="stylesheet" href="resources/css/aza-payroll-f62e0ac78f.css">
        <link rel="stylesheet" href="resources/css/aza-expenses-c9028b3d4b.css">
        <link rel="stylesheet" href="resources/css/aza-customers-6d2c3137e4.css">
        <!-- endinject -->
        <link rel="stylesheet" href="css/aza-module-layout.css?v=<?= esc($moduleLayoutVersion, 'attr') ?>">
        <!-- inject:debug:js -->
        <script src="resources/js/jquery-12e87d2f3a.js"></script>
        <script src="resources/js/jquery-ui-c0267985b7.js"></script>
        <script src="resources/js/bootstrap-894d79839f.js"></script>
        <script src="resources/js/bootstrap-table-d4bc308c7c.js"></script>
        <script src="resources/js/bootstrap-table-export-9bab513c39.js"></script>
        <script src="resources/js/bootstrap-table-mobile-e5b76c7e5a.js"></script>
        <script src="resources/js/bootstrap-table-sticky-header-b611d1fab9.js"></script>
        <script src="resources/js/moment-ad3346f890.min.js"></script>
        <script src="resources/js/jquery-4fa896f615.form.js"></script>
        <script src="resources/js/jquery-8416e49527.validate.js"></script>
        <script src="resources/js/bootstrap-dialog-27123abb65.js"></script>
        <script src="resources/js/jasny-bootstrap-7c6d7b8adf.js"></script>
        <script src="resources/js/bootstrap-select-b01896a67b.js"></script>
        <script src="resources/js/bootstrap-toggle-1c7a19a049.js"></script>
        <script src="resources/js/bootstrap-notify-376bc6eb87.js"></script>
        <script src="resources/js/bootstrap-datetimepicker-25e39b7ef8.js"></script>
        <script src="resources/js/FileSaver-e73b1946e8.js"></script>
        <script src="resources/js/html2canvas-e1d3a8d7cd.js"></script>
        <script src="resources/js/jspdf-bbbebb610c.umd.js"></script>
        <script src="resources/js/jspdf-6221cbe80a.plugin.autotable.js"></script>
        <script src="resources/js/purify-671656fa8f.js"></script>
        <script src="resources/js/xlsx-6b3130af1c.full.min.js"></script>
        <script src="resources/js/tableExport-3d506dfa61.min.js"></script>
        <script src="resources/js/chartist-8a7ecb4445.js"></script>
        <script src="resources/js/chartist-plugin-axistitle-80a1198058.js"></script>
        <script src="resources/js/chartist-plugin-barlabels-4165273742.js"></script>
        <script src="resources/js/chartist-plugin-pointlabels-0a1ab6aa4e.js"></script>
        <script src="resources/js/chartist-plugin-tooltip-116cb48831.js"></script>
        <script src="resources/js/daterangepicker-048c56a690.js"></script>
        <script src="resources/js/imgpreview-62e42c15a0.full.jquery.js"></script>
        <script src="resources/js/manage_tables-25d8aa6efc.js"></script>
        <script src="resources/js/nominatim-becb3f84b2.autocomplete.js"></script>
        <script src="resources/js/aza-shell-c8e79554f2.js"></script>
        <script src="resources/js/aza-dashboards-046633aa3e.js"></script>
        <script src="resources/js/aza-sales-1d01e39dd6.js"></script>
        <script src="resources/js/aza-accounting-0475ffb9cd.js"></script>
        <script src="resources/js/aza-payroll-e5f0de79a2.js"></script>
        <script src="resources/js/aza-expenses-f3a55c1556.js"></script>
        <script src="resources/js/aza-customers-527f046574.js"></script>
        <!-- endinject -->
    <?php else : ?>
        <!-- inject:prod:css -->
        <link rel="stylesheet" href="resources/opensourcepos-6b04e270c2.min.css">
        <!-- endinject -->
        <?php if ($theme !== 'flatly' && is_file(FCPATH . 'css/' . $theme . '.css')) : ?>
            <link rel="stylesheet" href="css/<?= esc($theme, 'attr') ?>.css">
        <?php endif; ?>
        <link rel="stylesheet" href="css/aza-module-layout.css?v=<?= esc($moduleLayoutVersion, 'attr') ?>">
        <!-- inject:prod:js -->
        <script src="resources/jquery-2c872dbe60.min.js"></script>
        <script src="resources/opensourcepos-9778816b1e.min.js"></script>
        <!-- endinject -->
    <?php endif; ?>

    <?= view('partial/header_js') ?>
    <?= view('partial/lang_lines') ?>
</head>

<body class="aza-body<?= $isHomeLauncher ? ' aza-is-launcher' : '' ?>" data-aza-title="<?= esc($activeTitle, 'attr') ?>">
    <div id="ospos-nav-progress" aria-hidden="true"><div class="ospos-nav-progress-bar"></div></div>
    <div id="ospos-loading-indicator" aria-hidden="true"></div>
    <div id="ospos-sr-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>

    <div class="wrapper">
        <header class="aza-topbar print_hide" role="banner">
            <div class="aza-topbar-left">
                <?php if (! $isHomeLauncher): ?>
                    <button type="button" class="aza-mobile-icon-btn" id="aza-mobile-menu-btn" aria-label="Open app menu" aria-controls="aza-drawer-left" aria-expanded="false">
                        <?= AzaIcons::ui('menu', 20) ?>
                    </button>

                    <?php if ($backUrl !== null): ?>
                        <a href="<?= site_url($backUrl) ?>" class="aza-mobile-icon-btn" aria-label="Back">
                            <?= AzaIcons::ui('arrow-left', 19) ?>
                        </a>
                    <?php endif; ?>

                    <span class="aza-mobile-view-title"><?= esc($activeTitle) ?></span>

                    <a href="<?= site_url('home') ?>" class="aza-app-brand" title="All Apps">
                        <span class="aza-app-brand-icon">
                            <?= AzaIcons::app($activeApp['icon'] ?? 'default', 22) ?>
                        </span>
                        <span><?= esc($activeApp['label'] ?? $activeTitle) ?></span>
                    </a>

                    <?php if ($activeApp !== null && ! empty($activeApp['menus'])): ?>
                        <ul class="aza-top-nav" aria-label="<?= esc($activeApp['label'], 'attr') ?> navigation">
                            <?php foreach ($activeApp['menus'] as $menu): ?>
                                <?php if (isset($menu['children'])): ?>
                                    <li class="aza-top-nav-item<?= ! empty($menu['active']) ? ' is-active' : '' ?>" data-has-menu="true">
                                        <button type="button" class="aza-top-nav-trigger" aria-expanded="false">
                                            <?= esc($menu['label']) ?>
                                        </button>
                                        <ul class="aza-top-dropdown">
                                            <?php foreach ($menu['children'] as $child): ?>
                                                <li class="<?= ! empty($child['active']) ? 'is-active' : '' ?>">
                                                    <a href="<?= site_url($child['path']) ?>"<?= ! empty($child['active']) ? ' aria-current="page"' : '' ?>>
                                                        <span><?= esc($child['label']) ?></span>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </li>
                                <?php else: ?>
                                    <li class="aza-top-nav-item<?= ! empty($menu['active']) ? ' is-active' : '' ?>">
                                        <a href="<?= site_url($menu['path']) ?>" class="aza-top-nav-trigger"<?= ! empty($menu['active']) ? ' aria-current="page"' : '' ?>>
                                            <?= esc($menu['label']) ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="aza-topbar-right">
                <?= view('partial/notifications') ?>

                <?php if ($canConfig): ?>
                    <a href="<?= site_url('stores') ?>" class="aza-company-chip" title="Stores / Branches">
                        <span><?= esc($companyName) ?></span>
                    </a>
                <?php else: ?>
                    <span class="aza-company-chip"><?= esc($companyName) ?></span>
                <?php endif; ?>

                <div class="aza-user-menu-wrap" id="aza-user-menu-wrap">
                    <button type="button" class="aza-avatar-trigger" id="aza-user-trigger" aria-label="Account menu" aria-controls="aza-user-dropdown" aria-expanded="false" title="<?= esc($fullName, 'attr') ?>">
                        <span><?= esc($avatarInit) ?></span>
                        <span class="aza-avatar-status" aria-hidden="true"></span>
                    </button>

                    <div class="aza-user-dropdown" id="aza-user-dropdown">
                        <div class="aza-user-dropdown-head">
                            <span class="aza-user-dropdown-name"><?= esc($fullName) ?></span>
                            <span class="aza-user-dropdown-company"><?= esc($companyName) ?></span>
                        </div>
                        <a href="<?= site_url('home') ?>">
                            <?= AzaIcons::ui('apps', 16) ?>
                            <span>All Apps</span>
                        </a>
                        <?php if ($canConfig): ?>
                            <a href="<?= site_url('stores') ?>">
                                <?= AzaIcons::ui('store', 16) ?>
                                <span>Stores / Branches</span>
                            </a>
                            <a href="<?= site_url('config') ?>">
                                <?= AzaIcons::ui('settings', 16) ?>
                                <span>Settings</span>
                            </a>
                        <?php endif; ?>
                        <a href="<?= site_url("home/changePassword/{$user_info->person_id}") ?>" class="modal-dlg" data-btn-submit="<?= esc(lang('Common.submit'), 'attr') ?>" title="<?= esc(lang('Employees.change_password'), 'attr') ?>">
                            <?= AzaIcons::ui('key', 16) ?>
                            <span><?= esc(lang('Employees.change_password')) ?></span>
                        </a>
                        <a href="<?= site_url('home/logout') ?>" class="aza-logout-item">
                            <?= AzaIcons::ui('log-out', 16) ?>
                            <span><?= esc(lang('Login.logout')) ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <div class="aza-backdrop print_hide" id="aza-backdrop" aria-hidden="true"></div>

        <!-- Mobile Left App Navigation Drawer -->
        <aside class="aza-drawer aza-drawer-left print_hide" id="aza-drawer-left" role="dialog" aria-modal="true" aria-label="App navigation" aria-hidden="true" inert>
            <div class="aza-drawer-top">
                <a href="<?= site_url('home') ?>" class="aza-all-apps-btn">
                    <?= AzaIcons::ui('apps', 16) ?>
                    <span>All Apps</span>
                </a>
                <button type="button" class="aza-drawer-close" aria-label="Close navigation menu">
                    <?= AzaIcons::ui('x', 20) ?>
                </button>
            </div>
            <div class="aza-drawer-body">
                <?php if ($activeApp !== null): ?>
                    <div class="aza-drawer-app-hero">
                        <?= AzaIcons::app($activeApp['icon'] ?? 'default', 28) ?>
                        <span class="aza-drawer-app-title"><?= esc($activeApp['label']) ?></span>
                    </div>
                    <ul class="aza-drawer-list">
                        <?php foreach ($activeApp['menus'] as $menu): ?>
                            <?php if (isset($menu['children'])): ?>
                                <li>
                                    <div class="aza-drawer-group-title"><?= esc($menu['label']) ?></div>
                                    <ul class="aza-drawer-list" style="padding:0;">
                                        <?php foreach ($menu['children'] as $child): ?>
                                            <li>
                                                <a href="<?= site_url($child['path']) ?>" class="aza-drawer-link is-child<?= ! empty($child['active']) ? ' is-active' : '' ?>"<?= ! empty($child['active']) ? ' aria-current="page"' : '' ?>>
                                                    <?= esc($child['label']) ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                            <?php else: ?>
                                <li>
                                    <a href="<?= site_url($menu['path']) ?>" class="aza-drawer-link<?= ! empty($menu['active']) ? ' is-active' : '' ?>"<?= ! empty($menu['active']) ? ' aria-current="page"' : '' ?>>
                                        <?= esc($menu['label']) ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <ul class="aza-drawer-list">
                        <?php foreach ($apps as $app): ?>
                            <li>
                                <a href="<?= site_url($app['url']) ?>" class="aza-drawer-link">
                                    <?= AzaIcons::app($app['icon'], 22) ?>
                                    <span><?= esc($app['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Mobile Right Account Drawer -->
        <aside class="aza-drawer aza-drawer-right print_hide" id="aza-drawer-right" role="dialog" aria-modal="true" aria-label="Account menu" aria-hidden="true" inert>
            <div class="aza-drawer-top">
                <span style="font-size:15px;font-weight:600;padding-left:4px;">Account</span>
                <button type="button" class="aza-drawer-close" aria-label="Close account menu">
                    <?= AzaIcons::ui('x', 20) ?>
                </button>
            </div>
            <div class="aza-drawer-body">
                <div class="aza-drawer-profile">
                    <span class="aza-drawer-profile-avatar"><?= esc($avatarInit) ?></span>
                    <div>
                        <span class="aza-drawer-profile-name"><?= esc($fullName) ?></span>
                        <span class="aza-drawer-profile-meta"><?= esc($companyName) ?></span>
                    </div>
                </div>
                <ul class="aza-drawer-list">
                    <li>
                        <a href="<?= site_url('home') ?>" class="aza-drawer-link">
                            <?= AzaIcons::ui('apps', 18) ?>
                            <span>All Apps</span>
                        </a>
                    </li>
                    <?php if ($canConfig): ?>
                        <li>
                            <a href="<?= site_url('stores') ?>" class="aza-drawer-link">
                                <?= AzaIcons::ui('store', 18) ?>
                                <span>Stores / Branches</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= site_url('config') ?>" class="aza-drawer-link">
                                <?= AzaIcons::ui('settings', 18) ?>
                                <span>Settings</span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?= site_url("home/changePassword/{$user_info->person_id}") ?>" class="aza-drawer-link modal-dlg" data-btn-submit="<?= esc(lang('Common.submit'), 'attr') ?>" title="<?= esc(lang('Employees.change_password'), 'attr') ?>">
                            <?= AzaIcons::ui('key', 18) ?>
                            <span><?= esc(lang('Employees.change_password')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('home/logout') ?>" class="aza-drawer-link is-danger">
                            <?= AzaIcons::ui('log-out', 18) ?>
                            <span><?= esc(lang('Login.logout')) ?></span>
                        </a>
                    </li>
                </ul>
            </div>
        </aside>

        <!-- Shared Native-Style Mobile Bottom Sheet -->
        <div class="aza-sheet print_hide" id="aza-bottom-sheet" role="dialog" aria-modal="true" aria-labelledby="aza-sheet-title" aria-hidden="true" inert>
            <div class="aza-sheet-handle" aria-hidden="true"></div>
            <div class="aza-sheet-header">
                <h3 class="aza-sheet-title" id="aza-sheet-title"></h3>
                <button type="button" class="aza-drawer-close" aria-label="Close sheet">
                    <?= AzaIcons::ui('x', 19) ?>
                </button>
            </div>
            <div class="aza-sheet-content" id="aza-sheet-content"></div>
        </div>

        <div class="ospos-layout aza-shell">
            <div class="ospos-main aza-main">
                <div class="container aza-workspace">
