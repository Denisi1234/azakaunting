<?php
/**
 * @var object          $user_info
 * @var array           $allowed_modules
 * @var IncomingRequest $request
 * @var array           $config
 */

use App\Libraries\TenantContext;
use App\Models\Employee;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Services;

$request = Services::request();
?>

<!doctype html>
<html lang="<?= current_language_code() ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= base_url() ?>">
    <title><?= esc($config['company']) . ' | Aza Akaunting ' . esc(config('App')->application_version) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <?php $theme = (empty($config['theme']) ? 'flatly' : esc($config['theme'])); ?>
    <link rel="stylesheet" href="resources/bootswatch/<?= "{$theme}" ?>/bootstrap.min.css">

    <?php if (ENVIRONMENT === 'development' || get_cookie('debug') === 'true' || $request->getGet('debug') === 'true') : ?>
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
        <link rel="stylesheet" href="resources/css/ospos-a03edb2c1c.css">
        <link rel="stylesheet" href="resources/css/ospos_print-4840b333ff.css">
        <link rel="stylesheet" href="resources/css/popupbox-7b616030b0.css">
        <link rel="stylesheet" href="resources/css/receipt-a171207d8e.css">
        <link rel="stylesheet" href="resources/css/register-276f323f7e.css">
        <link rel="stylesheet" href="resources/css/reports-407b727797.css">
        <!-- endinject -->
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
        <script src="resources/js/purify-74ff140709.js"></script>
        <script src="resources/js/xlsx-6b3130af1c.full.min.js"></script>
        <script src="resources/js/tableExport-3d506dfa61.min.js"></script>
        <script src="resources/js/chartist-8a7ecb4445.js"></script>
        <script src="resources/js/chartist-plugin-axistitle-80a1198058.js"></script>
        <script src="resources/js/chartist-plugin-barlabels-4165273742.js"></script>
        <script src="resources/js/chartist-plugin-pointlabels-0a1ab6aa4e.js"></script>
        <script src="resources/js/chartist-plugin-tooltip-116cb48831.js"></script>
        <script src="resources/js/daterangepicker-048c56a690.js"></script>
        <script src="resources/js/imgpreview-62e42c15a0.full.jquery.js"></script>
        <script src="resources/js/manage_tables-bd08c5b199.js"></script>
        <script src="resources/js/nominatim-becb3f84b2.autocomplete.js"></script>
        <!-- endinject -->
    <?php else : ?>
        <!-- inject:prod:css -->
        <link rel="stylesheet" href="resources/opensourcepos-5f6af4c5ab.min.css">
        <!-- endinject -->

        <!-- Tweaks to the UI for a particular theme should drop here  -->
        <?php if ($config['theme'] !== 'flatly' && file_exists($_SERVER['DOCUMENT_ROOT'] . '/public/css/' . esc($config['theme']) . '.css')) { ?>
            <link rel="stylesheet" href="<?= 'css/' . esc($config['theme']) . '.css' ?>">
        <?php } ?>
        <!-- inject:prod:js -->
        <script src="resources/jquery-2c872dbe60.min.js"></script>
        <script src="resources/opensourcepos-6802c36072.min.js"></script>
        <!-- endinject -->
    <?php endif; ?>

    <?= view('partial/header_js') ?>
    <?= view('partial/lang_lines') ?>

    <style>
        html {
            overflow: auto;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="topbar">
            <div class="container-fluid topbar-inner">
                <div class="navbar-left topbar-left">
                    <div id="liveclock"><?= date($config['dateformat'] . ' ' . $config['timeformat']) ?></div>
                </div>

                <div class="navbar-center topbar-center">
                    <strong><?= esc($config['company']) ?></strong>
                </div>

                <div class="navbar-right topbar-right">
                    <div class="topbar-widget">
                        <a href="<?= base_url('service_tickets') ?>" class="btn btn-default btn-sm topbar-btn" title="Customer Service Desk" aria-label="Customer Service Desk">
                            <span class="glyphicon glyphicon-earphone"></span>
                        </a>
                    </div>
                    <div class="topbar-widget">
                        <a href="<?= base_url('communications') ?>" class="btn btn-default btn-sm topbar-btn" title="Communication Hub" aria-label="Communication Hub">
                            <span class="glyphicon glyphicon-comment"></span>
                        </a>
                    </div>
                    <div class="topbar-widget">
                        <?= view('partial/bookmarks') ?>
                    </div>
                    <div class="topbar-widget">
                        <?= view('partial/notifications') ?>
                    </div>
                    <span class="topbar-divider" aria-hidden="true">|</span>
                    <?= anchor("home/changePassword/{$user_info->person_id}", esc("{$user_info->first_name} {$user_info->last_name}"), ['class' => 'modal-dlg topbar-user-link', 'data-btn-submit' => lang('Common.submit'), 'title' => lang('Employees.change_password')]) ?>
                    <span class="topbar-divider" aria-hidden="true">|</span>
                    <?= anchor('home/logout', lang('Login.logout'), ['class' => 'topbar-logout-link']) ?>
                </div>
            </div>
        </div>

        <div class="ospos-layout">
            <div class="ospos-drawer-backdrop" id="ospos-drawer-backdrop"></div>
            <style>
                .topbar {
                    position: relative;
                    z-index: 1030;
                    background: #182735;
                    color: #eee;
                    padding: 0;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                }
                .topbar .topbar-inner {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 12px;
                    min-height: 44px;
                    padding: 6px 16px !important;
                }
                .topbar .navbar-left,
                .topbar .navbar-center,
                .topbar .navbar-right {
                    float: none !important;
                    margin: 0 !important;
                }
                .topbar .topbar-left {
                    flex-shrink: 0;
                    white-space: nowrap;
                    color: #cbd5e1;
                    font-size: 12px;
                }
                .topbar .topbar-center {
                    flex: 1 1 auto;
                    text-align: center;
                    min-width: 0;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                    letter-spacing: 0.03em;
                }
                .topbar .topbar-right {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: flex-end !important;
                    gap: 10px;
                    flex-shrink: 0;
                    white-space: nowrap;
                }
                .topbar .topbar-widget {
                    display: inline-flex;
                    align-items: center;
                }
                .topbar .topbar-btn {
                    display: inline-flex !important;
                    align-items: center;
                    gap: 6px;
                    padding: 4px 10px;
                    font-size: 12px;
                    font-weight: 500;
                    line-height: 1.4;
                    color: #f8fafc !important;
                    background: rgba(255, 255, 255, 0.12) !important;
                    border: 1px solid rgba(255, 255, 255, 0.22) !important;
                    border-radius: 6px;
                    box-shadow: none !important;
                }
                .topbar .topbar-btn:hover,
                .topbar .topbar-btn:focus,
                .topbar .open > .topbar-btn {
                    background: rgba(255, 255, 255, 0.22) !important;
                    color: #ffffff !important;
                }
                .topbar .topbar-btn .badge {
                    background: rgba(255, 255, 255, 0.22);
                    color: #ffffff;
                    padding: 2px 6px;
                    font-size: 11px;
                }
                .topbar .dropdown-menu {
                    color: #1e293b;
                    z-index: 1060;
                }
                .topbar .dropdown-menu > li > a {
                    color: #1e293b;
                }
                .topbar .topbar-divider {
                    color: rgba(255, 255, 255, 0.35);
                }
                .topbar .topbar-user-link,
                .topbar .topbar-logout-link {
                    color: #5eead4;
                    font-weight: 500;
                    text-decoration: none;
                }
                .topbar .topbar-user-link:hover,
                .topbar .topbar-logout-link:hover {
                    color: #99f6e4;
                    text-decoration: underline;
                }
                @media (max-width: 991px) {
                    .topbar .topbar-center {
                        text-align: left !important;
                    }
                }
                .ospos-sidebar .sidebar-dropdown-header {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    width: 100% !important;
                }
                .ospos-sidebar .sidebar-dropdown-link {
                    flex: 1 1 auto !important;
                    display: flex !important;
                    align-items: center !important;
                    gap: 12px !important;
                    padding: 11px 10px 11px 20px !important;
                    color: #ffffff !important;
                    font-weight: 600 !important;
                    text-decoration: none !important;
                }
                .ospos-sidebar summary.sidebar-dropdown-header {
                    flex: 1 1 auto !important;
                    width: 100%;
                    background: transparent !important;
                    border: none !important;
                    padding: 11px 14px 11px 20px !important;
                    cursor: pointer !important;
                    text-align: left;
                    list-style: none;
                }
                .ospos-sidebar summary.sidebar-dropdown-header::-webkit-details-marker {
                    display: none;
                }
                .ospos-sidebar summary.sidebar-dropdown-header:focus-visible {
                    outline: 2px solid #ffffff !important;
                    outline-offset: -2px;
                }
                .ospos-sidebar .sidebar-dropdown-caret {
                    display: inline-block;
                    font-size: 18px;
                    margin-inline-start: auto;
                    transition: transform 0.2s ease;
                }
                .ospos-sidebar .sidebar-dropdown > details[open] .sidebar-dropdown-caret {
                    transform: rotate(180deg);
                }
                .ospos-sidebar .sidebar-dropdown > details:not([open]) > .sidebar-submenu {
                    display: none !important;
                }
                .ospos-sidebar .sidebar-submenu {
                    list-style: none !important;
                    margin: 2px 0 6px 0 !important;
                    padding: 4px 0 !important;
                    background: rgba(15, 23, 42, 0.35) !important;
                    border-left: 3px solid #38bdf8 !important;
                }
                .ospos-sidebar .sidebar-submenu > li > a {
                    display: flex !important;
                    align-items: center !important;
                    gap: 10px !important;
                    padding: 8px 16px 8px 28px !important;
                    font-size: 13px !important;
                    font-weight: 500 !important;
                    color: #cbd5e1 !important;
                    text-decoration: none !important;
                    transition: background 0.15s ease, color 0.15s ease;
                }
                .ospos-sidebar .sidebar-submenu > li > a:hover,
                .ospos-sidebar .sidebar-submenu > li > a:focus {
                    background: rgba(255, 255, 255, 0.08) !important;
                    color: #ffffff !important;
                }
                .ospos-sidebar .sidebar-submenu > li.active > a {
                    background: rgba(56, 189, 248, 0.16) !important;
                    color: #ffffff !important;
                    font-weight: 600 !important;
                }
                .ospos-sidebar .sidebar-submenu .submenu-icon {
                    font-size: 20px;
                    width: 24px;
                    text-align: center;
                    opacity: 0.9;
                }
            </style>
            <div class="navbar navbar-default ospos-sidebar" role="navigation">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle modern-hamburger-btn" id="mobile-hamburger-btn" aria-label="Open navigation menu" aria-controls="ospos-sidebar-collapse" aria-expanded="false">
                        <span class="sr-only">Toggle navigation</span>
                        <span class="icon-bar bar-top"></span>
                        <span class="icon-bar bar-mid"></span>
                        <span class="icon-bar bar-bot"></span>
                    </button>

                    <a class="navbar-brand" href="<?= site_url() ?>">Aza Akaunting</a>
                </div>

                <div class="navbar-collapse collapse" id="ospos-sidebar-collapse" aria-hidden="true">
                    <div class="drawer-header visible-xs">
                        <div class="drawer-user-info">
                            <div class="drawer-avatar">
                                <?= strtoupper(substr($user_info->first_name ?? 'A', 0, 1) . substr($user_info->last_name ?? 'D', 0, 1)) ?>
                            </div>
                            <div class="drawer-user-meta">
                                <span class="drawer-user-name"><?= esc(($user_info->first_name ?? '') . ' ' . ($user_info->last_name ?? '')) ?></span>
                                <span class="drawer-company-name"><?= esc($config['company']) ?></span>
                            </div>
                        </div>
                        <button type="button" class="drawer-close-btn" aria-label="Close menu">&times;</button>
                    </div>

                    <div class="drawer-nav-wrapper">
                        <ul class="nav navbar-nav ospos-sidebar-nav">
                            <?php
                                $uriSegments          = $request->getUri()->getSegments();
                                $currentSegment       = $uriSegments[0] ?? '';
                                $currentSecondSegment = $uriSegments[1] ?? '';
                                $currentThirdSegment  = $uriSegments[2] ?? '';
                                $allowedModuleMap     = [];
                                foreach ($allowed_modules as $allowedModule) {
                                    $allowedModuleMap[$allowedModule->module_id] = $allowedModule;
                                }

                                $employeeModel          = model(Employee::class);
                                $hasGrant               = static fn (string $module): bool => $employeeModel->has_module_grant($module, $user_info->person_id);
                                $canAccessEmployeeTools = $hasGrant('employees');
                                $canAccessReception     = $canAccessEmployeeTools || $hasGrant('reception_desk');
                                $canAccessPurchasing    = $hasGrant('receivings') && TenantContext::isModuleEnabled('procurement');

                                $departmentGroups = [];

                                // 1. Sales & Billing
                                $salesItems = [];
                                if ($hasGrant('sales')) {
                                    $salesItems['sales']           = ['POS Register', 'glyphicon-shopping-cart'];
                                    $salesItems['sales/manage']    = ['Sales History', 'glyphicon-list-alt'];
                                    $salesItems['credit_notes']    = ['Credit Notes', 'glyphicon-file'];
                                    $salesItems['delivery_notes']  = ['Delivery Notes', 'glyphicon-send'];
                                    $salesItems['discounts']       = ['Discounts', 'glyphicon-tag'];
                                    $salesItems['giftcards']       = ['Gift Cards', 'glyphicon-gift'];
                                    $salesItems['register_shifts'] = ['Register Shifts', 'glyphicon-time'];
                                    $salesItems['cashups']         = ['Cashups', 'glyphicon-usd'];
                                }
                                if ($salesItems !== []) {
                                    $departmentGroups[] = ['Sales & Billing', 'glyphicon-shopping-cart', $salesItems];
                                }

                                // 2. Customers
                                $customerItems = [];
                                if ($hasGrant('customers')) {
                                    $customerItems['customers'] = ['Customers', 'glyphicon-user'];
                                }
                                if ($hasGrant('messages')) {
                                    $customerItems['messages'] = ['Messages', 'glyphicon-envelope'];
                                }
                                if ($customerItems !== []) {
                                    $departmentGroups[] = ['Customers', 'glyphicon-user', $customerItems];
                                }

                                // 3. Inventory & Purchasing
                                $inventoryItems = [];
                                if ($hasGrant('items')) {
                                    $inventoryItems['items'] = ['Items', 'glyphicon-barcode'];
                                }
                                if ($hasGrant('item_kits')) {
                                    $inventoryItems['item_kits'] = ['Item Kits', 'glyphicon-th'];
                                }
                                if ($hasGrant('attributes')) {
                                    $inventoryItems['attributes'] = ['Attributes', 'glyphicon-tags'];
                                }
                                if ($hasGrant('suppliers')) {
                                    $inventoryItems['suppliers'] = ['Suppliers', 'glyphicon-road'];
                                }
                                if ($canAccessPurchasing) {
                                    $inventoryItems['purchase_orders'] = [lang('Receivings.purchase_orders') ?: 'Purchase Orders', 'glyphicon-list-alt'];
                                    $inventoryItems['receivings']      = [lang('Module.receivings') ?: 'Receivings', 'glyphicon-import'];
                                    $inventoryItems['stock_transfers'] = ['Stock Transfers', 'glyphicon-transfer'];
                                }
                                if ($inventoryItems !== []) {
                                    $departmentGroups[] = ['Inventory & Purchasing', 'glyphicon-barcode', $inventoryItems];
                                }

                                // 4. Finance & Accounting
                                $financeItems = [];
                                if ($hasGrant('reports')) {
                                    $financeItems['accounting'] = ['Accounting & GL', 'glyphicon-book'];
                                    $financeItems['reports']    = ['Reports', 'glyphicon-stats'];
                                    if ($hasGrant('reports_payments')) {
                                        $financeItems['payment_reconciliation'] = ['Payment Reconciliation', 'glyphicon-check'];
                                    }
                                }
                                if ($hasGrant('expenses')) {
                                    $financeItems['expenses'] = ['Expenses', 'glyphicon-usd'];
                                }
                                if ($hasGrant('expenses_categories')) {
                                    $financeItems['expenses_categories'] = ['Expense Categories', 'glyphicon-list'];
                                }
                                if ($hasGrant('payments') && $hasGrant('payments_receipts')) {
                                    $financeItems['payment_receipts'] = ['Payment Receipts', 'glyphicon-credit-card'];
                                }
                                if ($hasGrant('accounting') && $hasGrant('debit_notes') && TenantContext::isModuleEnabled('accounting')) {
                                    $financeItems['debit_notes'] = ['Debit Notes', 'glyphicon-file'];
                                }
                                if ($canAccessEmployeeTools) {
                                    $financeItems['assets'] = ['Fixed Assets', 'glyphicon-hdd'];
                                }
                                if ($hasGrant('taxes')) {
                                    $financeItems['taxes'] = ['Taxes', 'glyphicon-scale'];
                                }
                                if ($financeItems !== []) {
                                    $departmentGroups[] = ['Finance & Accounting', 'glyphicon-usd', $financeItems];
                                }

                                // 5. HR & Payroll
                                $hrItems = [];
                                if ($canAccessEmployeeTools) {
                                    $hrItems['employees'] = ['Employees', 'glyphicon-user'];
                                }
                                if ($hasGrant('payroll') && TenantContext::isModuleEnabled('hr')) {
                                    $hrItems['payroll'] = ['Payroll', 'glyphicon-usd'];
                                }
                                if ($hrItems !== []) {
                                    $departmentGroups[] = ['HR & Payroll', 'glyphicon-user', $hrItems];
                                }

                                // 6. Projects
                                if ($canAccessEmployeeTools) {
                                    $departmentGroups[] = ['Projects', 'glyphicon-briefcase', [
                                        'projects' => ['Projects', 'glyphicon-briefcase'],
                                    ]];
                                }

                                // 7. System & Settings
                                $adminItems = [];
                                if ($hasGrant('config')) {
                                    $adminItems['config'] = ['Configuration', 'glyphicon-cog'];
                                }
                                if ($adminItems !== []) {
                                    $departmentGroups[] = ['System & Settings', 'glyphicon-cog', $adminItems];
                                }

                                $groupedModuleIds = [];
                                foreach ($departmentGroups as [, , $groupItems]) {
                                    foreach (array_keys($groupItems) as $itemPath) {
                                        $baseSeg                    = explode('/', $itemPath)[0];
                                        $groupedModuleIds[$baseSeg] = true;
                                    }
                                }
                            ?>
                            <li class="<?= ($currentSegment === '' || $currentSegment === 'home') ? 'active' : '' ?>">
                                <a href="<?= base_url('home') ?>" title="Dashboard" class="menu-icon">
                                    <span class="menu-icon-box">
                                        <img src="<?= base_url('images/menubar/home.svg') ?>" style="border: none;" alt="Dashboard Icon">
                                    </span>
                                    <span>Dashboard</span>
                                </a>
                            </li>
                            <?php foreach ($departmentGroups as [$groupLabel, $groupIcon, $groupItems]): ?>
                                <?php
                                    $isGroupActive = false;
                                    foreach (array_keys($groupItems) as $itemPath) {
                                        if (explode('/', $itemPath)[0] === $currentSegment) {
                                            $isGroupActive = true;
                                            break;
                                        }
                                    }
                                ?>
                                <li class="sidebar-dropdown <?= $isGroupActive ? 'active' : '' ?>">
                                    <details <?= $isGroupActive ? 'open' : '' ?>>
                                        <summary class="menu-icon sidebar-dropdown-link sidebar-dropdown-header">
                                            <span class="menu-icon-box"><span class="glyphicon <?= esc($groupIcon, 'attr') ?>" aria-hidden="true"></span></span>
                                            <span><?= esc($groupLabel) ?></span>
                                            <span class="sidebar-dropdown-caret" aria-hidden="true">&#9662;</span>
                                        </summary>
                                    <ul class="sidebar-submenu">
                                        <?php foreach ($groupItems as $path => [$label, $icon]): ?>
                                            <?php
                                                $isItemActive = false;
                                                if ($path === 'sales/manage') {
                                                    $isItemActive = ($currentSegment === 'sales' && $currentSecondSegment === 'manage');
                                                } elseif ($path === 'sales') {
                                                    $isItemActive = ($currentSegment === 'sales' && $currentSecondSegment !== 'manage');
                                                } elseif ($path === 'visitors/section/appointments') {
                                                    $isItemActive = ($currentSegment === 'visitors' && $currentThirdSegment === 'appointments');
                                                } elseif ($path === 'visitors') {
                                                    $isItemActive = ($currentSegment === 'visitors' && $currentThirdSegment !== 'appointments');
                                                } else {
                                                    $isItemActive = ($currentSegment === $path);
                                                }
                                            ?>
                                            <li class="<?= $isItemActive ? 'active' : '' ?>">
                                                <a href="<?= site_url($path) ?>" <?= $isItemActive ? 'aria-current="page"' : '' ?>>
                                                    <span class="submenu-icon glyphicon <?= esc($icon, 'attr') ?>" aria-hidden="true"></span>
                                                    <span><?= esc($label) ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    </details>
                                </li>
                            <?php endforeach; ?>
                            <?php foreach ($allowed_modules as $module): ?>
                                <?php if (isset($groupedModuleIds[$module->module_id]) || in_array($module->module_id, ['home', 'office'], true)) continue; ?>
                                <li class="<?= $module->module_id === $currentSegment ? 'active' : '' ?>">
                                    <a href="<?= base_url($module->module_id) ?>" title="<?= lang("Module.{$module->module_id}") ?>" class="menu-icon">
                                        <span class="menu-icon-box">
                                            <img src="<?= base_url("images/menubar/{$module->module_id}.svg") ?>" style="border: none;" alt="Module Icon">
                                        </span>
                                        <span><?= lang('Module.' . $module->module_id) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="drawer-footer visible-xs">
                        <?= anchor("home/changePassword/{$user_info->person_id}", '<span class="glyphicon glyphicon-lock"></span> ' . lang('Employees.change_password'), ['class' => 'drawer-footer-link modal-dlg', 'data-btn-submit' => lang('Common.submit'), 'title' => lang('Employees.change_password')]) ?>
                        <?= anchor('home/logout', '<span class="glyphicon glyphicon-log-out"></span> ' . lang('Login.logout'), ['class' => 'drawer-footer-link drawer-logout-link']) ?>
                    </div>
                </div>
            </div>

            <div class="ospos-main">
                <div class="container mobile-page-gutter">
