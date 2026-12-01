<?php
/**
 * @var object          $user_info
 * @var array           $allowed_modules
 * @var IncomingRequest $request
 * @var array           $config
 */

use App\Libraries\BrandLogo;
use App\Libraries\TenantContext;
use App\Models\Employee;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Database;
use Config\Services;

$request = Services::request();
?>

<!doctype html>
<html lang="<?= current_language_code() ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <base href="<?= base_url() ?>">
    <title><?= esc($config['company']) . ' | Aza Akaunting ' . esc(config('App')->application_version) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#2c3e50">
    <?php $theme = (empty($config['theme']) ? 'flatly' : esc($config['theme'])); ?>
    <link rel="stylesheet" href="resources/bootswatch/<?= "{$theme}" ?>/bootstrap.min.css">

    <?php
    $useDebugAssets = get_cookie('debug') === 'true'
        || $request->getGet('debug') === 'true'
        || ! file_exists(FCPATH . 'resources/opensourcepos-6802c36072.min.js');
?>
    <?php if ($useDebugAssets) : ?>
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
        <link rel="stylesheet" href="resources/opensourcepos-29f0a925cc.min.css">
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
        /* Immediate Action Feedback (Mobile, Tablet & Desktop) */
        #ospos-nav-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            z-index: 4000;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.15s ease;
        }
        #ospos-nav-progress.is-active {
            opacity: 1;
        }
        #ospos-nav-progress .ospos-nav-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #38bdf8, #1d4ed8);
            transition: width 0.25s ease;
        }
        #ospos-nav-progress.is-active .ospos-nav-progress-bar {
            width: 78%;
            transition: width 3.5s cubic-bezier(0.1, 0.7, 0.2, 1);
        }
        #ospos-nav-progress.is-finishing .ospos-nav-progress-bar {
            width: 100%;
            transition: width 0.15s ease;
        }
        #ospos-loading-indicator {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 4001;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.15s ease, visibility 0.15s ease;
        }
        #ospos-loading-indicator.is-visible {
            opacity: 1;
            visibility: visible;
        }
        #ospos-loading-indicator .ospos-cycle-loader {
            width: 38px;
            height: 38px;
            border: 3px solid rgba(15, 23, 42, 0.14);
            border-top-color: #1d4ed8;
            border-radius: 50%;
            animation: ospos-spin 0.7s linear infinite;
        }
        /* Unify bootstrap-table loading overlay with the same clean circular loader */
        .fixed-table-loading {
            background: rgba(255, 255, 255, 0.78) !important;
            color: transparent !important;
            font-size: 0 !important;
        }
        .fixed-table-loading::after {
            content: "";
            display: block;
            position: absolute;
            top: 50%;
            left: 50%;
            width: 32px;
            height: 32px;
            margin: -16px 0 0 -16px;
            border: 3px solid rgba(15, 23, 42, 0.14);
            border-top-color: #1d4ed8;
            border-radius: 50%;
            animation: ospos-spin 0.7s linear infinite;
        }
        .fixed-table-loading .loading-wrap,
        .fixed-table-loading .loading-text {
            display: none !important;
        }
        .btn:not(:disabled):not(.is-pending):active,
        .ospos-sidebar .menu-icon:active,
        .ospos-sidebar .sidebar-submenu > li > a:active,
        .nav-tabs > li > a:active {
            transform: scale(0.98);
            opacity: 0.88;
        }
        .btn.is-pending,
        button.is-pending {
            position: relative;
            cursor: wait !important;
            opacity: 0.85;
            pointer-events: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .ospos-btn-spinner {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: ospos-spin 0.65s linear infinite;
            flex-shrink: 0;
        }
        @keyframes ospos-spin {
            to { transform: rotate(360deg); }
        }
        tr.is-row-pending {
            opacity: 0.6;
            transition: opacity 0.15s ease;
        }
        .ospos-results-busy {
            position: relative;
        }
        .ospos-results-busy::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #1d4ed8, transparent);
            background-size: 50% 100%;
            animation: ospos-indeterminate 1s linear infinite;
            z-index: 20;
            pointer-events: none;
        }
        @keyframes ospos-indeterminate {
            from { background-position: -100% 0; }
            to { background-position: 200% 0; }
        }
        .ospos-inline-error {
            margin-top: 8px;
            margin-bottom: 8px;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
        }
        @media screen and (max-width: 767px) {
            .ospos-pos-dashboard {
                padding: 12px 8px 16px;
            }
            .ospos-pos-dashboard .dash-page-title {
                margin-bottom: 12px;
                font-size: 24px;
            }
            .ospos-pos-dashboard .dash-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                margin-bottom: 14px;
            }
            .ospos-pos-dashboard .dash-kpi-card {
                min-width: 0;
                min-height: 0;
                padding: 12px;
                border-radius: 12px;
                border: 1px solid #e9e6f4;
            }
            .ospos-pos-dashboard .dash-kpi-icon {
                width: 32px;
                height: 32px;
                border-radius: 8px;
                margin-bottom: 6px;
                font-size: 15px;
                color: #172033;
            }
            .ospos-pos-dashboard .dash-kpi-label {
                color: #4b5563;
                font-size: 13.5px;
                font-weight: 600;
                line-height: 1.3;
                margin-bottom: 4px;
            }
            .ospos-pos-dashboard .dash-kpi-value {
                font-size: clamp(17px, 4.8vw, 22px);
                font-variant-numeric: tabular-nums;
                overflow-wrap: anywhere;
            }
            .ospos-pos-dashboard .dash-kpi-foot {
                flex-wrap: wrap;
                gap: 2px 4px;
                font-size: 12.5px;
                line-height: 1.35;
            }
            .ospos-pos-dashboard .dash-trend-up {
                color: #0f766e;
            }
            .ospos-pos-dashboard .dash-trend-down {
                color: #b91c1c;
            }
            .ospos-pos-dashboard .dash-chart-card {
                min-width: 0;
                padding: 14px;
                border-radius: 14px;
            }
            .ospos-pos-dashboard .dash-card-head {
                flex-direction: row;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }
            .ospos-pos-dashboard .dash-card-title {
                font-size: 18px;
            }
            .ospos-pos-dashboard .dash-select {
                width: auto;
                max-width: 100%;
                min-height: 44px;
                font-size: 16px;
            }
            .ospos-pos-dashboard .dash-sales-chart {
                height: 200px;
                min-width: 0;
            }
            .ospos-pos-dashboard #dash-sales-chart .ct-label {
                font-size: 11.5px;
                color: #4b5563;
            }
            .ospos-pos-dashboard #dash-sales-chart .ct-bar {
                stroke-width: 4px;
            }
            .ospos-pos-dashboard .dash-chart-legend {
                justify-content: flex-start;
                gap: 6px 12px;
                font-size: 12.5px;
            }
            .ospos-pos-dashboard .dash-chart-legend span {
                white-space: nowrap;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            #ospos-nav-progress .ospos-nav-progress-bar,
            .ospos-btn-spinner,
            .ospos-results-busy::before,
            .btn:active,
            .ospos-sidebar .menu-icon:active {
                animation: none !important;
                transition: none !important;
                transform: none !important;
            }
        }
    </style>
</head>

<body>
    <div id="ospos-nav-progress" aria-hidden="true"><div class="ospos-nav-progress-bar"></div></div>
    <div id="ospos-loading-indicator" role="status" aria-live="polite" aria-hidden="true">
        <span class="ospos-cycle-loader" aria-hidden="true"></span>
        <span class="sr-only ospos-loading-text">Loading…</span>
    </div>
    <div id="ospos-sr-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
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
                        max-width: 50vw;
                    }
                }
                @media (max-width: 767px) {
                    .topbar .topbar-inner {
                        padding: 6px 10px !important;
                        gap: 8px;
                        min-height: 40px;
                    }
                    .topbar .topbar-left {
                        display: none !important;
                    }
                    .topbar .topbar-center {
                        font-size: 13px;
                        font-weight: 700;
                        max-width: 44vw;
                        letter-spacing: normal;
                    }
                    .topbar .topbar-right {
                        gap: 6px;
                        font-size: 11px;
                    }
                    .topbar .topbar-user-link {
                        max-width: 105px;
                        overflow: hidden;
                        text-overflow: ellipsis;
                        display: inline-block;
                        vertical-align: middle;
                        white-space: nowrap;
                    }
                }
                @media (max-width: 480px) {
                    .topbar .topbar-center {
                        max-width: 38vw;
                    }
                    .topbar .topbar-divider {
                        display: none !important;
                    }
                    .topbar .topbar-user-link {
                        max-width: 75px;
                    }
                    .topbar .topbar-logout-link {
                        padding: 2px 6px;
                        border-radius: 4px;
                        background: rgba(239, 68, 68, 0.2);
                        color: #fca5a5 !important;
                    }
                }
                @media (min-width: 992px) {
                    .ospos-sidebar .sidebar-dropdown-link {
                        color: #ffffff !important;
                    }
                    .ospos-sidebar .sidebar-submenu {
                        background: rgba(15, 23, 42, 0.35) !important;
                        border-left: 3px solid #38bdf8 !important;
                    }
                    .ospos-sidebar .sidebar-submenu > li > a {
                        color: #cbd5e1 !important;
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
                }
                @media (max-width: 991px) {
                    .ospos-sidebar .sidebar-dropdown-link,
                    .ospos-sidebar summary.sidebar-dropdown-header {
                        color: #1e293b !important;
                        padding: 11px 14px !important;
                        border-radius: 10px !important;
                        min-height: 44px;
                    }
                    .ospos-sidebar summary.sidebar-dropdown-header:hover,
                    .ospos-sidebar summary.sidebar-dropdown-header:focus {
                        background: #f1f5f9 !important;
                        color: #0f172a !important;
                    }
                    .ospos-sidebar .sidebar-dropdown.active > details > summary.sidebar-dropdown-header {
                        background: #eff6ff !important;
                        color: #1d4ed8 !important;
                    }
                    .ospos-sidebar .sidebar-submenu {
                        background: #f8fafc !important;
                        border-left: 3px solid #1d4ed8 !important;
                        border-radius: 0 8px 8px 0 !important;
                        margin: 2px 8px 6px 12px !important;
                    }
                    .ospos-sidebar .sidebar-submenu > li > a {
                        color: #334155 !important;
                        padding: 10px 14px !important;
                        min-height: 42px;
                    }
                    .ospos-sidebar .sidebar-submenu > li > a:hover,
                    .ospos-sidebar .sidebar-submenu > li > a:focus {
                        background: #f1f5f9 !important;
                        color: #0f172a !important;
                    }
                    .ospos-sidebar .sidebar-submenu > li.active > a {
                        background: #eff6ff !important;
                        color: #1d4ed8 !important;
                        font-weight: 600 !important;
                    }
                    .modern-hamburger-btn {
                        background: transparent !important;
                        border: 1px solid transparent !important;
                        border-radius: 6px !important;
                        box-shadow: none !important;
                        color: #1e293b !important;
                        width: 40px !important;
                        height: 40px !important;
                        padding: 0 !important;
                        top: 6px !important;
                        left: 10px !important;
                        display: flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                    }
                    .modern-hamburger-btn:hover,
                    .modern-hamburger-btn:focus {
                        background: #f1f5f9 !important;
                        color: #0f172a !important;
                        outline: none;
                    }
                    .modern-hamburger-btn:focus-visible {
                        outline: 2px solid #0f172a !important;
                        outline-offset: 2px;
                    }
                    .drawer-header {
                        background: #ffffff !important;
                        color: #0f172a !important;
                        border-bottom: 1px solid #e2e8f0 !important;
                        padding: 12px 14px !important;
                    }
                    .drawer-avatar {
                        width: 36px !important;
                        height: 36px !important;
                        border-radius: 8px !important;
                        background: #ffffff !important;
                        color: #334155 !important;
                        border: 1px solid #e2e8f0 !important;
                        box-shadow: none !important;
                        padding: 3px !important;
                        overflow: hidden !important;
                    }
                    .drawer-avatar img {
                        width: 100%;
                        height: 100%;
                        object-fit: contain;
                        display: block;
                    }
                    .drawer-user-name {
                        color: #0f172a !important;
                    }
                    .drawer-company-name {
                        color: #64748b !important;
                    }
                    .drawer-close-btn {
                        background: transparent !important;
                        border: 1px solid transparent !important;
                        border-radius: 6px !important;
                        color: #1e293b !important;
                        width: 40px !important;
                        height: 40px !important;
                        padding: 0 !important;
                        display: flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                        box-shadow: none !important;
                    }
                    .drawer-close-btn:hover,
                    .drawer-close-btn:focus {
                        background: #f1f5f9 !important;
                        color: #0f172a !important;
                        outline: none;
                    }
                    .drawer-close-btn:focus-visible {
                        outline: 2px solid #0f172a !important;
                        outline-offset: 2px;
                    }
                    #ospos-drawer-backdrop {
                        -webkit-backdrop-filter: none;
                        backdrop-filter: none;
                        transition: none;
                    }
                    body.drawer-open,
                    body.drawer-open .wrapper,
                    body.drawer-open .ospos-main {
                        overflow: hidden !important;
                        touch-action: none;
                    }
                    html,
                    body,
                    .wrapper,
                    .ospos-layout,
                    .ospos-main {
                        overflow-x: hidden !important;
                        max-width: 100vw !important;
                    }
                    .ospos-main > .mobile-page-gutter,
                    .ospos-main > .container-fluid {
                        padding-right: 14px !important;
                        padding-left: 14px !important;
                        max-width: 100%;
                    }
                    #title_bar {
                        display: flex;
                        flex-wrap: wrap;
                        align-items: center;
                        gap: 8px;
                        height: auto;
                        min-height: 0;
                        margin-bottom: 12px;
                    }
                    #title_bar .pull-right,
                    #title_bar .pull-left {
                        float: none !important;
                        margin-right: 0 !important;
                        margin-left: 0 !important;
                    }
                    #title_bar form.form-inline {
                        display: flex;
                        flex-wrap: wrap;
                        align-items: center;
                        gap: 6px;
                        width: 100%;
                    }
                    #toolbar .pull-left,
                    #toolbar .pull-right {
                        float: none !important;
                        width: 100%;
                    }
                    #toolbar .btn-toolbar {
                        display: flex !important;
                        flex-wrap: wrap !important;
                        align-items: center !important;
                        gap: 6px !important;
                        margin-left: 0 !important;
                    }
                    #toolbar .btn-toolbar > .btn,
                    #toolbar .btn-toolbar > .btn-group {
                        float: none !important;
                        margin-left: 0 !important;
                        border-radius: 2px !important;
                    }
                    .fixed-table-toolbar {
                        display: flex !important;
                        flex-wrap: wrap !important;
                        align-items: center !important;
                        justify-content: space-between !important;
                        gap: 8px !important;
                        margin-bottom: 10px !important;
                    }
                    .fixed-table-toolbar .bs-bars {
                        float: none !important;
                        margin: 0 !important;
                        flex: 1 1 auto !important;
                    }
                    .fixed-table-toolbar .columns {
                        float: none !important;
                        margin: 0 !important;
                        margin-left: auto !important;
                    }
                    .fixed-table-toolbar .columns .btn {
                        border-radius: 2px !important;
                    }
                    .fixed-table-toolbar .search {
                        float: none !important;
                        width: 100% !important;
                        margin: 0 !important;
                    }
                    .fixed-table-toolbar .search input {
                        border-radius: 2px !important;
                    }
                    #toolbar .form-inline {
                        display: flex;
                        flex-wrap: wrap;
                        align-items: center;
                        gap: 8px;
                    }
                    .panel-body,
                    .table-responsive,
                    #table_holder,
                    .fixed-table-body {
                        overflow-x: auto;
                        -webkit-overflow-scrolling: touch;
                        max-width: 100%;
                    }
                    .dropdown-menu {
                        max-width: calc(100vw - 24px);
                        white-space: normal;
                    }
                    .dropdown-menu > li > a {
                        white-space: normal;
                        padding-top: 8px;
                        padding-bottom: 8px;
                    }
                    .table td .btn,
                    .table td a.btn,
                    .table td a[title] {
                        min-height: 36px;
                        min-width: 36px;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                    }
                    /* Sticky identifying first column for dense accounting/report tables */
                    .panel-body > table.table th:first-child,
                    .panel-body > table.table td:first-child,
                    .table-responsive > table.table th:first-child,
                    .table-responsive > table.table td:first-child {
                        position: sticky;
                        left: 0;
                        background: #ffffff;
                        z-index: 2;
                        box-shadow: 2px 0 4px rgba(15, 23, 42, 0.06);
                    }
                    .panel-body > table.table thead th:first-child,
                    .table-responsive > table.table thead th:first-child {
                        background: #f8fafc;
                        z-index: 3;
                    }
                    /* POS / Register & Receivings stacked mobile layout */
                    #register_wrapper,
                    #overall_sale {
                        float: none !important;
                        width: 100% !important;
                        margin-left: 0 !important;
                    }
                    #overall_sale {
                        margin-top: 12px;
                    }
                    /* Report listing & detail list-groups comfortable tap targets */
                    .list-group-item {
                        min-height: 44px;
                        display: flex;
                        align-items: center;
                        gap: 8px;
                    }
                    /* Dialogs & modals sized for mobile viewports + software keyboard */
                    .modal-dialog {
                        width: calc(100vw - 16px) !important;
                        max-width: calc(100vw - 16px) !important;
                        margin: 8px auto !important;
                    }
                    .modal-content {
                        border-radius: 14px !important;
                        overflow: hidden;
                        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2) !important;
                    }
                    .modal-header {
                        position: sticky !important;
                        top: 0 !important;
                        background: #ffffff !important;
                        z-index: 10 !important;
                        border-bottom: 1px solid #e2e8f0 !important;
                        padding: 12px 16px !important;
                    }
                    .modal-header .close {
                        min-width: 38px;
                        min-height: 38px;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 24px;
                    }
                    .modal-body {
                        max-height: calc(100dvh - 150px) !important;
                        overflow-y: auto !important;
                        -webkit-overflow-scrolling: touch;
                        padding: 14px 16px !important;
                    }
                    .modal-body .form-group {
                        margin-bottom: 14px;
                    }
                    .modal-body .control-label {
                        text-align: left !important;
                        display: block !important;
                        margin-bottom: 4px !important;
                        font-size: 13px !important;
                        font-weight: 600 !important;
                        color: #334155 !important;
                    }
                    .modal-body .form-control {
                        width: 100% !important;
                        min-height: 42px !important;
                        font-size: 16px !important;
                        border-radius: 8px !important;
                    }
                    .modal-footer {
                        position: sticky !important;
                        bottom: 0 !important;
                        background: #ffffff !important;
                        z-index: 10 !important;
                        border-top: 1px solid #e2e8f0 !important;
                        padding: 10px 16px !important;
                        box-shadow: 0 -3px 12px rgba(15, 23, 42, 0.06);
                        display: flex !important;
                        flex-wrap: wrap !important;
                        gap: 8px !important;
                    }
                    .modal-footer .btn {
                        flex: 1 1 auto;
                        min-height: 42px !important;
                        margin: 0 !important;
                        font-size: 14px !important;
                        font-weight: 600 !important;
                    }
                    /* Mobile Table Pagination & Search */
                    .fixed-table-pagination {
                        display: flex !important;
                        flex-direction: column !important;
                        align-items: center !important;
                        text-align: center !important;
                        gap: 8px !important;
                        padding: 8px 0 !important;
                    }
                    .fixed-table-pagination .pagination-detail,
                    .fixed-table-pagination div.pagination {
                        float: none !important;
                        margin: 4px 0 !important;
                        width: 100% !important;
                        display: flex !important;
                        justify-content: center !important;
                        flex-wrap: wrap !important;
                    }
                    .fixed-table-pagination .pagination {
                        margin: 0 !important;
                    }
                    .pagination > li > a,
                    .pagination > li > span {
                        padding: 8px 12px !important;
                        min-height: 40px !important;
                        min-width: 40px !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                        font-size: 14px !important;
                        border-radius: 6px !important;
                        margin: 0 2px !important;
                    }
                    /* Mobile collapsible filter toggle */
                    .mobile-filter-toggle-btn {
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                        min-height: 40px;
                        padding: 6px 12px;
                        border-radius: 8px;
                        font-weight: 600;
                        margin-bottom: 8px;
                    }
                    .mobile-filter-toggle-btn .filter-count-badge {
                        background: #1d4ed8;
                        color: #ffffff;
                        border-radius: 999px;
                        padding: 1px 7px;
                        font-size: 11px;
                        font-weight: 700;
                    }
                    #toolbar.mobile-filters-collapsed .form-inline {
                        display: none !important;
                    }
                    /* Settings & multi-tab pages: clean horizontal scrollable tabs on phones */
                    .nav-tabs:not(.accounting-dropdown-tabs) {
                        display: flex;
                        flex-wrap: nowrap;
                        overflow-x: auto;
                        -webkit-overflow-scrolling: touch;
                        gap: 6px;
                        border-bottom: 1px solid #e2e8f0;
                        padding-bottom: 6px;
                    }
                    .nav-tabs:not(.accounting-dropdown-tabs) > li {
                        flex: 0 0 auto;
                        float: none;
                        margin-bottom: 0;
                    }
                    .nav-tabs:not(.accounting-dropdown-tabs) > li > a {
                        min-height: 40px;
                        white-space: nowrap;
                        padding: 8px 14px;
                        border-radius: 8px;
                        border: 1px solid #e2e8f0;
                        background: #f8fafc;
                    }
                    /* Keep validation errors clearly visible beside inputs */
                    label.error,
                    .help-block.error,
                    .text-danger {
                        display: block;
                        margin-top: 4px;
                        font-size: 12px;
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
                    outline: 2px solid #38bdf8 !important;
                    outline-offset: -2px;
                }
                .ospos-sidebar .sidebar-dropdown-caret {
                    display: inline-block;
                    font-size: 16px;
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
                }
                .ospos-sidebar .sidebar-submenu > li > a {
                    display: flex !important;
                    align-items: center !important;
                    gap: 10px !important;
                    padding: 8px 16px 8px 28px !important;
                    font-size: 13px !important;
                    font-weight: 500 !important;
                    text-decoration: none !important;
                    transition: background 0.15s ease, color 0.15s ease;
                }
                .ospos-sidebar .sidebar-submenu .submenu-icon {
                    font-size: 16px;
                    width: 22px;
                    text-align: center;
                    opacity: 0.9;
                }
                html, body, .wrapper, .ospos-layout {
                    height: auto !important;
                    min-height: 100% !important;
                }
                .ospos-main {
                    display: flex !important;
                    flex-direction: column !important;
                    height: auto !important;
                    min-height: calc(100vh - 52px) !important;
                    overflow: visible !important;
                }
                .ospos-main > .container {
                    flex: 1 0 auto !important;
                    height: auto !important;
                    width: 100%;
                }
                .ospos-main .fixed-table-container {
                    height: auto !important;
                    padding-bottom: 0 !important;
                }
                #footer {
                    position: relative !important;
                    bottom: auto !important;
                    left: auto !important;
                    right: auto !important;
                    height: auto !important;
                    margin-top: auto !important;
                    padding-top: 24px !important;
                    clear: both !important;
                    flex-shrink: 0;
                    width: 100%;
                    z-index: 1;
                }
                #footer .jumbotron.push-spaces {
                    padding: 14px 20px !important;
                    margin-bottom: 0 !important;
                    border-radius: 0 !important;
                    text-align: center;
                    font-size: 13px;
                }
                @media screen and (min-width: 768px) {
                    html, body, .wrapper {
                        height: 100vh !important;
                        min-height: 0 !important;
                        max-height: 100vh !important;
                        overflow: hidden !important;
                    }
                    .ospos-layout {
                        display: flex !important;
                        height: calc(100vh - 52px) !important;
                        min-height: 0 !important;
                        max-height: calc(100vh - 52px) !important;
                        overflow: hidden !important;
                    }
                    .ospos-sidebar {
                        position: relative !important;
                        top: 0 !important;
                        height: calc(100vh - 52px) !important;
                        min-height: 0 !important;
                        max-height: calc(100vh - 52px) !important;
                        overflow-y: auto !important;
                        overflow-x: hidden !important;
                        overscroll-behavior: contain;
                        flex-shrink: 0 !important;
                    }
                    .ospos-sidebar #ospos-sidebar-collapse {
                        height: auto !important;
                        max-height: none !important;
                        overflow: visible !important;
                    }
                    .ospos-main {
                        display: block !important;
                        flex: 1 1 auto !important;
                        height: calc(100vh - 52px) !important;
                        min-height: 0 !important;
                        max-height: calc(100vh - 52px) !important;
                        overflow-y: auto !important;
                        overflow-x: hidden !important;
                        overscroll-behavior: contain;
                    }
                    .ospos-main > .container {
                        display: block !important;
                        height: auto !important;
                        overflow: visible !important;
                    }
                }
                @media print {
                    html, body, *, *::before, *::after {
                        color-adjust: exact !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    html, body, .wrapper, .ospos-layout, .ospos-main, .ospos-main > .container {
                        height: auto !important;
                        min-height: 0 !important;
                        max-height: none !important;
                        overflow: visible !important;
                        background: #fff !important;
                    }
                    .topbar, .ospos-sidebar, .ospos-drawer-backdrop, .print_hide, #footer,
                    #ospos-nav-progress, #ospos-loading-indicator,
                    #debug-icon, #toolbarContainer, .fixed-table-toolbar, .fixed-table-pagination {
                        display: none !important;
                    }
                    .ospos-layout { display: block !important; }
                    .ospos-main, .ospos-main .container {
                        width: 100% !important;
                        max-width: 100% !important;
                        margin: 0 !important;
                        padding: 0 !important;
                    }
                    a[href]:after { content: "" !important; }
                }
                @media (max-width: 991px) {
                    .ospos-sidebar .drawer-footer {
                        flex-direction: column;
                        align-items: stretch;
                        gap: 0;
                        padding: 4px 12px max(4px, env(safe-area-inset-bottom));
                    }
                    .ospos-sidebar .drawer-footer .drawer-footer-link {
                        flex: none;
                        justify-content: flex-start;
                        gap: 10px;
                        min-height: 44px;
                        padding: 0 10px;
                        border: 0;
                        border-radius: 4px;
                        background: transparent !important;
                        font-weight: 500;
                    }
                    .ospos-sidebar .drawer-footer .drawer-footer-link:hover,
                    .ospos-sidebar .drawer-footer .drawer-footer-link:focus-visible {
                        background: #e9eef2 !important;
                    }
                    .ospos-sidebar.flatly-navigation .drawer-footer .drawer-footer-link:hover,
                    .ospos-sidebar.flatly-navigation .drawer-footer .drawer-footer-link:focus-visible {
                        background: rgba(255, 255, 255, 0.12) !important;
                    }
                    .ospos-sidebar.flatly-navigation {
                        --drawer-primary: #2c3e50;
                        --drawer-accent: #18bc9c;
                        --drawer-highlight: rgba(24, 188, 156, 0.16);
                    }
                    .flatly-navigation .navbar-header,
                    .flatly-navigation .drawer-header,
                    .ospos-sidebar.flatly-navigation #ospos-sidebar-collapse,
                    .flatly-navigation .drawer-nav-wrapper,
                    .flatly-navigation .drawer-footer {
                        background: var(--drawer-primary) !important;
                    }
                    .flatly-navigation #ospos-mobile-page-title,
                    .flatly-navigation .modern-hamburger-btn,
                    .flatly-navigation .drawer-close-btn,
                    .flatly-navigation .drawer-user-name {
                        color: #fff !important;
                    }
                    .flatly-navigation .drawer-company-name {
                        color: #dce5ed !important;
                    }
                    .flatly-navigation .modern-hamburger-btn:hover,
                    .flatly-navigation .modern-hamburger-btn:focus,
                    .flatly-navigation .drawer-close-btn:hover,
                    .flatly-navigation .drawer-close-btn:focus {
                        background: rgba(255, 255, 255, 0.15) !important;
                    }
                    .flatly-navigation .modern-hamburger-btn:focus-visible,
                    .flatly-navigation .drawer-close-btn:focus-visible {
                        outline-color: #fff !important;
                    }
                    .ospos-sidebar.flatly-navigation .ospos-sidebar-nav > li > a,
                    .ospos-sidebar.flatly-navigation summary.sidebar-dropdown-header,
                    .ospos-sidebar.flatly-navigation .sidebar-dropdown-link,
                    .ospos-sidebar.flatly-navigation .sidebar-submenu > li > a,
                    .flatly-navigation .drawer-footer-link {
                        color: #f4f8fa !important;
                    }
                    .ospos-sidebar.flatly-navigation .ospos-sidebar-nav a:hover,
                    .ospos-sidebar.flatly-navigation .ospos-sidebar-nav a:focus-visible,
                    .ospos-sidebar.flatly-navigation summary.sidebar-dropdown-header:hover,
                    .ospos-sidebar.flatly-navigation summary.sidebar-dropdown-header:focus-visible,
                    .flatly-navigation .drawer-footer-link:hover,
                    .flatly-navigation .drawer-footer-link:focus-visible {
                        background: rgba(255, 255, 255, 0.15) !important;
                    }
                    .flatly-navigation .drawer-header,
                    .flatly-navigation .drawer-footer,
                    .flatly-navigation .drawer-footer-link {
                        border-color: rgba(255, 255, 255, 0.22) !important;
                    }
                    .ospos-sidebar.flatly-navigation .sidebar-dropdown.active > details > summary.sidebar-dropdown-header {
                        background: transparent !important;
                        color: #fff !important;
                    }
                    .ospos-sidebar.flatly-navigation .ospos-sidebar-nav > li.active > a,
                    .ospos-sidebar.flatly-navigation .sidebar-submenu > li.active > a {
                        background: var(--drawer-highlight) !important;
                        color: #fff !important;
                    }
                    .ospos-sidebar.flatly-navigation .ospos-sidebar-nav .menu-icon-box {
                        background: rgba(255, 255, 255, 0.08) !important;
                    }
                    .ospos-sidebar.flatly-navigation .sidebar-submenu {
                        background: rgba(0, 0, 0, 0.15) !important;
                        border-left-color: var(--drawer-accent) !important;
                    }
                    #ospos-sidebar-collapse {
                        width: 310px !important;
                        max-width: 86vw !important;
                        height: 100dvh !important;
                        max-height: 100dvh !important;
                    }
                    .ospos-sidebar .drawer-header {
                        padding: 18px 16px !important;
                    }
                    .ospos-sidebar .drawer-avatar {
                        width: 44px !important;
                        height: 44px !important;
                    }
                    .ospos-sidebar .drawer-user-name {
                        font-size: 17px !important;
                    }
                    .ospos-sidebar .drawer-company-name {
                        font-size: 14px !important;
                        margin-top: 3px !important;
                    }
                    .ospos-sidebar .drawer-nav-wrapper {
                        flex: 1 1 auto !important;
                        padding: 14px 12px !important;
                        display: flex !important;
                        flex-direction: column !important;
                    }
                    .ospos-sidebar .ospos-sidebar-nav {
                        display: flex !important;
                        flex-direction: column !important;
                        gap: 8px !important;
                        flex: 1 0 auto !important;
                        justify-content: flex-start !important;
                    }
                    .ospos-sidebar .ospos-sidebar-nav > li {
                        margin-bottom: 0 !important;
                    }
                    .ospos-sidebar .ospos-sidebar-nav > li > a,
                    .ospos-sidebar .sidebar-dropdown-link,
                    .ospos-sidebar summary.sidebar-dropdown-header {
                        min-height: 54px !important;
                        padding: 14px 16px !important;
                        gap: 14px !important;
                        font-size: 16.5px !important;
                        line-height: 1.3 !important;
                        border-radius: 10px !important;
                    }
                    .ospos-sidebar .ospos-sidebar-nav .menu-icon-box {
                        width: 34px !important;
                        height: 34px !important;
                        font-size: 17px !important;
                        border-radius: 8px !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                        flex-shrink: 0 !important;
                    }
                    .ospos-sidebar .sidebar-dropdown-caret {
                        font-size: 18px !important;
                    }
                    .ospos-sidebar .sidebar-submenu {
                        padding: 6px 0 !important;
                        margin: 4px 6px 8px 16px !important;
                    }
                    .ospos-sidebar .sidebar-submenu > li > a {
                        min-height: 46px !important;
                        padding: 12px 16px !important;
                        font-size: 15.5px !important;
                        gap: 12px !important;
                    }
                    .ospos-sidebar .drawer-footer {
                        padding: 12px 14px max(14px, env(safe-area-inset-bottom)) !important;
                        gap: 6px !important;
                    }
                    .ospos-sidebar .drawer-footer .drawer-footer-link {
                        min-height: 48px !important;
                        padding: 10px 14px !important;
                        font-size: 15.5px !important;
                        gap: 12px !important;
                        border-radius: 8px !important;
                    }
                }
                @media screen and (max-width: 767px) {
                    html, body, .wrapper {
                        font-size: 15px !important;
                        line-height: 1.5;
                    }
                    #page_title {
                        font-size: 23px !important;
                    }
                    h3 {
                        font-size: 20px;
                    }
                    h4, .panel-title {
                        font-size: 17px;
                    }
                    .topbar .topbar-inner {
                        min-height: 48px !important;
                        padding: 8px 12px !important;
                        gap: 10px !important;
                    }
                    .topbar .topbar-center {
                        font-size: 16px !important;
                        max-width: 40vw !important;
                    }
                    .topbar .topbar-right {
                        font-size: 15px !important;
                        gap: 8px !important;
                    }
                    .topbar .topbar-user-link {
                        font-size: 15px !important;
                        max-width: 115px !important;
                    }
                    .topbar .topbar-logout-link {
                        font-size: 15px !important;
                        padding: 5px 10px !important;
                        border-radius: 6px !important;
                        font-weight: 600 !important;
                    }
                    .topbar .topbar-btn {
                        font-size: 15px !important;
                        padding: 6px 10px !important;
                    }
                    .topbar .topbar-btn .badge {
                        font-size: 12px !important;
                    }
                    #ospos-mobile-page-title {
                        font-size: 20px !important;
                    }
                    .panel-body,
                    .table,
                    .table th,
                    .table td,
                    .list-group-item,
                    .alert,
                    .dropdown-menu,
                    .dropdown-menu > li > a,
                    .nav-tabs > li > a {
                        font-size: 14.5px !important;
                    }
                    label,
                    .control-label,
                    .modal-body .control-label {
                        font-size: 14.5px !important;
                    }
                    .form-control,
                    .input-sm,
                    select.form-control,
                    textarea.form-control {
                        font-size: 16px !important;
                    }
                    .btn,
                    .btn-sm,
                    #title_bar .btn,
                    .modal-footer .btn {
                        font-size: 14.5px !important;
                    }
                    .btn-xs {
                        font-size: 13px !important;
                    }
                    small,
                    .small,
                    .help-block,
                    label.error,
                    .help-block.error,
                    .text-danger,
                    #footer .jumbotron.push-spaces {
                        font-size: 13px !important;
                    }
                    .badge,
                    .label {
                        font-size: 12.5px !important;
                    }
                }
            </style>
            <div class="navbar navbar-default ospos-sidebar<?= $theme === 'flatly' ? ' flatly-navigation' : '' ?>" role="navigation">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle modern-hamburger-btn" id="mobile-hamburger-btn" aria-label="Open navigation menu" aria-controls="ospos-sidebar-collapse" aria-expanded="false">
                        <span class="sr-only">Toggle navigation</span>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <line x1="4" y1="6" x2="20" y2="6"></line>
                            <line x1="4" y1="12" x2="20" y2="12"></line>
                            <line x1="4" y1="18" x2="20" y2="18"></line>
                        </svg>
                    </button>

                    <a class="navbar-brand" href="<?= site_url() ?>" id="ospos-mobile-page-title">Aza Akaunting</a>
                </div>

                <div class="navbar-collapse collapse" id="ospos-sidebar-collapse" aria-hidden="true">
                    <div class="drawer-header">
                        <div class="drawer-user-info">
                            <div class="drawer-avatar">
                                <img src="<?= esc(BrandLogo::url($config ?? null), 'attr') ?>" alt="<?= esc($config['company'], 'attr') ?>">
                            </div>
                            <div class="drawer-user-meta">
                                <span class="drawer-user-name"><?= esc(($user_info->first_name ?? '') . ' ' . ($user_info->last_name ?? '')) ?></span>
                                <span class="drawer-company-name"><?= esc($config['company']) ?></span>
                            </div>
                        </div>
                        <button type="button" class="drawer-close-btn" aria-label="Close menu">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                            </svg>
                        </button>
                    </div>

                    <div class="drawer-nav-wrapper">
                        <ul class="nav navbar-nav ospos-sidebar-nav">
                            <?php
                            $uriSegments = $request->getUri()->getSegments();
$currentSegment                          = $uriSegments[0] ?? '';
$currentSecondSegment                    = $uriSegments[1] ?? '';
$currentThirdSegment                     = $uriSegments[2] ?? '';
$allowedModuleMap                        = [];

foreach ($allowed_modules as $allowedModule) {
    $allowedModuleMap[$allowedModule->module_id] = $allowedModule;
}

$grantRows = Database::connect()
    ->table('grants')
    ->select('permission_id')
    ->where('person_id', $user_info->person_id)
    ->get()
    ->getResultArray();
$grantedPermissions = [];

foreach ($grantRows as $grantRow) {
    $grantedPermissions[(string) $grantRow['permission_id']] = true;
}
$hasGrant               = static fn (string $module): bool => isset($grantedPermissions[$module]);
$canAccessEmployeeTools = $hasGrant('employees');
$canAccessReception     = $canAccessEmployeeTools || $hasGrant('reception_desk');
$canAccessPurchasing    = $hasGrant('receivings') && TenantContext::isModuleEnabled('procurement');

$departmentGroups = [];

// Keep account settings visible even when company configuration is restricted.
$settingsItems = [
    "home/changePassword/{$user_info->person_id}" => [lang('Employees.change_password'), 'glyphicon-lock', true],
];
if (model(Employee::class)->has_module_grant('config', (int) $user_info->person_id)) {
    $settingsItems = [
        'config'                       => ['Configuration', 'glyphicon-cog'],
        'config?tab=document_templates' => ['Document Templates', 'glyphicon-file'],
        'stores'                       => ['Stores / Branches', 'glyphicon-home'],
    ] + $settingsItems;
}
$departmentGroups[] = ['Settings', 'glyphicon-cog', $settingsItems];

// 1. POS / Register
$posItems = [];
if ($hasGrant('sales')) {
    $posItems['sales']           = ['Point of Sale', 'glyphicon-shopping-cart'];
    $posItems['sales_terminal']  = ['Sales Terminal', 'glyphicon-barcode'];
    $posItems['register_shifts'] = ['Register Shifts', 'glyphicon-time'];
    $posItems['cashups']         = ['Cashups', 'glyphicon-usd'];
    $posItems['giftcards']       = ['Gift Cards', 'glyphicon-gift'];
    $posItems['discounts']       = ['Discounts', 'glyphicon-tag'];
}
if ($posItems !== []) {
    $departmentGroups[] = ['POS / Register', 'glyphicon-shopping-cart', $posItems];
}

// 2. Sales & Invoicing
$salesItems = [];
if ($hasGrant('sales')) {
    $salesItems['sales/mode/sale_invoice']       = ['Invoices', 'glyphicon-file'];
    $salesItems['sales/mode/sale_quote']         = ['Proforma / Quotes', 'glyphicon-duplicate'];
    $salesItems['payment_receipts']              = ['Invoice Payments', 'glyphicon-credit-card'];
    $salesItems['sales/manage']                  = ['Sales Receipts / History', 'glyphicon-list-alt'];
    $salesItems['accounting/accountsReceivable'] = ['Accounts Receivable', 'glyphicon-log-in'];
    $salesItems['credit_notes']                  = ['Credit Memos', 'glyphicon-minus-sign'];
    $salesItems['sales/mode/return']             = ['Sales Refunds', 'glyphicon-retweet'];
    $salesItems['delivery_notes']                = ['Delivery Notes', 'glyphicon-send'];
}
if ($salesItems !== []) {
    $departmentGroups[] = ['Sales & Invoicing', 'glyphicon-file', $salesItems];
}

// 3. Customers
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

// 4. Product & Services
$inventoryItems = [];
if ($hasGrant('items')) {
    $inventoryItems['items']              = ['Inventory', 'glyphicon-barcode'];
    $inventoryItems['items?stock_type=1'] = ['Non-inventory', 'glyphicon-inbox'];
    $inventoryItems['items?item_type=1']  = ['Service', 'glyphicon-wrench'];
}
if ($hasGrant('item_kits')) {
    $inventoryItems['item_kits'] = ['Bundle', 'glyphicon-th'];
}
if ($hasGrant('attributes')) {
    $inventoryItems['attributes'] = ['Attributes', 'glyphicon-tags'];
}
if ($canAccessPurchasing) {
    $inventoryItems['stock_transfers'] = ['Stock Transfers', 'glyphicon-transfer'];
    $inventoryItems['purchase_orders/replenishment'] = ['Replenishment', 'glyphicon-refresh'];
}
if ($inventoryItems !== []) {
    $departmentGroups[] = ['Product & Services', 'glyphicon-barcode', $inventoryItems];
}

// 5. Purchases & Expenses
$purchaseExpenseItems = [];
if ($hasGrant('expenses')) {
    $purchaseExpenseItems['expenses'] = ['Expenses', 'glyphicon-usd'];
}
if ($hasGrant('expenses_categories')) {
    $purchaseExpenseItems['expenses_categories'] = ['Expense Categories', 'glyphicon-list'];
}
if ($hasGrant('suppliers')) {
    $purchaseExpenseItems['suppliers'] = ['Suppliers', 'glyphicon-road'];
}
if ($canAccessPurchasing) {
    $purchaseExpenseItems['purchase_orders'] = [lang('Receivings.purchase_orders') ?: 'Purchase Orders', 'glyphicon-list-alt'];
    $purchaseExpenseItems['receivings']      = [lang('Module.receivings') ?: 'Receivings / Bills', 'glyphicon-import'];
}
if ($hasGrant('reports')) {
    $purchaseExpenseItems['accounting/accountsPayable'] = ['Accounts Payable', 'glyphicon-log-out'];
}
if ($purchaseExpenseItems !== []) {
    $departmentGroups[] = ['Purchases & Expenses', 'glyphicon-usd', $purchaseExpenseItems];
}

// 6. Finance & Accounting
$financeItems = [];
if ($hasGrant('reports')) {
    $financeItems['accounting/profitLoss']         = ['Profit & Loss', 'glyphicon-stats'];
    $financeItems['accounting/balanceSheet']       = ['Balance Sheet', 'glyphicon-equalizer'];
    $financeItems['accounting/trialBalance']       = ['Trial Balance', 'glyphicon-list-alt'];
    $financeItems['accounting/chartOfAccounts']    = ['Chart of Accounts', 'glyphicon-th-list'];
    $financeItems['accounting/cashBank']           = ['Cash & Bank', 'glyphicon-piggy-bank'];
    $financeItems['accounting/bankReconciliation'] = ['Bank Reconciliation', 'glyphicon-check'];
    $financeItems['accounting']                    = ['Accounting & GL Hub', 'glyphicon-book'];
    if ($hasGrant('reports_payments')) {
        $financeItems['payment_reconciliation'] = ['Payment Reconciliation', 'glyphicon-check'];
    }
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
    $departmentGroups[] = ['Finance & Accounting', 'glyphicon-book', $financeItems];
}

// 7. Reports
if ($hasGrant('reports')) {
    $departmentGroups[] = ['Reports', 'glyphicon-stats', [
        'reports'            => ['Operational Reports', 'glyphicon-stats'],
        'analytics/business' => ['Business Analytics', 'glyphicon-signal'],
        'analytics/projects' => ['Project Dashboard', 'glyphicon-briefcase'],
        'analytics/hr'       => ['HR Analytics', 'glyphicon-user'],
        'analytics/progress' => ['Business On-Progress', 'glyphicon-tasks'],
    ]];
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

$groupedModuleIds = [];

foreach ($departmentGroups as [, , $groupItems]) {
    foreach (array_keys($groupItems) as $itemPath) {
        $baseSeg                    = explode('/', explode('?', $itemPath, 2)[0], 2)[0];
        $groupedModuleIds[$baseSeg] = true;
    }
}
?>
                            <?php
    $currentPath  = trim(implode('/', $uriSegments), '/');
$currentQuery     = $request->getUri()->getQuery();
$isMenuPathActive = static function (string $path) use ($currentPath, $currentSegment, $currentSecondSegment, $currentThirdSegment, $currentQuery): bool {
    [$itemPath, $itemQuery] = array_pad(explode('?', $path, 2), 2, '');
    $itemPath               = trim($itemPath, '/');

    if ($itemQuery !== '') {
        if ($currentPath !== $itemPath) {
            return false;
        }
        parse_str($itemQuery, $expectedParams);
        parse_str($currentQuery, $actualParams);

        foreach ($expectedParams as $key => $val) {
            if (($actualParams[$key] ?? null) !== $val) {
                return false;
            }
        }

        return true;
    }

    if ($itemPath === 'items') {
        parse_str($currentQuery, $actualParams);

        return $currentSegment === 'items'
            && ! isset($actualParams['stock_type'])
            && ! isset($actualParams['item_type']);
    }

    if ($itemPath === 'sales/quick') {
        return $currentSegment === 'sales' && $currentSecondSegment === 'quick';
    }
    if ($itemPath === 'sales/manage') {
        return $currentSegment === 'sales' && $currentSecondSegment === 'manage';
    }
    if ($itemPath === 'sales') {
        return $currentSegment === 'sales'
            && $currentSecondSegment !== 'manage'
            && $currentSecondSegment !== 'quick'
            && $currentSecondSegment !== 'mode';
    }
    if ($itemPath === 'accounting/accountsReceivable') {
        return $currentSegment === 'accounting' && $currentSecondSegment === 'accountsReceivable';
    }
    if ($itemPath === 'accounting') {
        return $currentSegment === 'accounting' && $currentSecondSegment !== 'accountsReceivable';
    }
    if ($itemPath === 'visitors/section/appointments') {
        return $currentSegment === 'visitors' && $currentThirdSegment === 'appointments';
    }
    if ($itemPath === 'visitors') {
        return $currentSegment === 'visitors' && $currentThirdSegment !== 'appointments';
    }

    if (str_contains($itemPath, '/')) {
        return $currentPath === $itemPath || str_starts_with($currentPath, $itemPath . '/');
    }

    return $currentSegment === $itemPath;
};
?>
                            <li class="<?= ($currentSegment === '' || $currentSegment === 'home') ? 'active' : '' ?>">
                                <a href="<?= base_url('home') ?>" title="Dashboard" class="menu-icon" <?= ($currentSegment === '' || $currentSegment === 'home') ? 'aria-current="page"' : '' ?>>
                                    <span class="menu-icon-box">
                                        <span class="glyphicon glyphicon-dashboard" style="color: #38bdf8;" aria-hidden="true"></span>
                                    </span>
                                    <span>Dashboard</span>
                                </a>
                            </li>
                            <?php
    $groupIconColors = [
        'Dashboard Analytics'  => '#38bdf8',
        'POS / Register'       => '#10b981',
        'Sales & Invoicing'    => '#22c55e',
        'Customers'            => '#a78bfa',
        'Product & Services'   => '#f59e0b',
        'Purchases & Expenses' => '#f87171',
        'Finance & Accounting' => '#60a5fa',
        'Reports'              => '#2dd4bf',
        'HR & Payroll'         => '#f472b6',
        'Projects'             => '#facc15',
        'Settings'             => '#94a3b8',
    ];
?>
                            <?php foreach ($departmentGroups as [$groupLabel, $groupIcon, $groupItems]): ?>
                                <?php
        $isGroupActive = false;

                                foreach (array_keys($groupItems) as $itemPath) {
                                    if ($isMenuPathActive($itemPath)) {
                                        $isGroupActive = true;
                                        break;
                                    }
                                }
                                $firstPath = (string) array_key_first($groupItems);
                                $iconColor = $groupIconColors[$groupLabel] ?? '#38bdf8';
                                ?>
                                <?php if (count($groupItems) === 1 && $groupLabel !== 'Settings'): ?>
                                    <li class="<?= $isGroupActive ? 'active' : '' ?>">
                                        <a href="<?= site_url($firstPath) ?>" class="menu-icon" <?= $isGroupActive ? 'aria-current="page"' : '' ?>>
                                            <span class="menu-icon-box"><span class="glyphicon <?= esc($groupIcon, 'attr') ?>" style="color: <?= esc($iconColor, 'attr') ?>;" aria-hidden="true"></span></span>
                                            <span><?= esc($groupLabel) ?></span>
                                        </a>
                                    </li>
                                <?php else: ?>
                                <li class="sidebar-dropdown <?= $isGroupActive ? 'active' : '' ?>">
                                    <details <?= $isGroupActive ? 'open' : '' ?>>
                                        <summary class="menu-icon sidebar-dropdown-link sidebar-dropdown-header">
                                            <span class="menu-icon-box"><span class="glyphicon <?= esc($groupIcon, 'attr') ?>" style="color: <?= esc($iconColor, 'attr') ?>;" aria-hidden="true"></span></span>
                                            <span><?= esc($groupLabel) ?></span>
                                            <span class="sidebar-dropdown-caret" aria-hidden="true">&#9662;</span>
                                        </summary>
                                    <ul class="sidebar-submenu">
                                        <?php foreach ($groupItems as $path => $item): ?>
                                            <?php
                                            [$label, $icon] = $item;
                                            $isPasswordDialog = $item[2] ?? false;
                                            $isItemActive = $isMenuPathActive($path);
                                            ?>
                                            <li class="<?= $isItemActive ? 'active' : '' ?>">
                                                <a href="<?= site_url($path) ?>" <?= $isItemActive ? 'aria-current="page"' : '' ?><?= $isPasswordDialog ? ' class="modal-dlg" data-btn-submit="' . esc(lang('Common.submit'), 'attr') . '" title="' . esc($label, 'attr') . '"' : '' ?>>
                                                    <span class="submenu-icon glyphicon <?= esc($icon, 'attr') ?>" style="color: <?= esc($iconColor, 'attr') ?>;" aria-hidden="true"></span>
                                                    <span><?= esc($label) ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    </details>
                                </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php
                            $moduleFallbackIcons = [
                                'timeclocks'     => ['glyphicon-time', '#f472b6'],
                                'config'         => ['glyphicon-cog', '#94a3b8'],
                                'visitors'       => ['glyphicon-log-in', '#38bdf8'],
                                'communications' => ['glyphicon-bullhorn', '#a78bfa'],
                                'stores'         => ['glyphicon-home', '#60a5fa'],
                            ];
                            ?>
                            <?php foreach ($allowed_modules as $module): ?>
                                <?php if (isset($groupedModuleIds[$module->module_id]) || in_array($module->module_id, ['home', 'office', 'reports', 'expenses', 'expenses_categories'], true)) {
                                    continue;
                                } ?>
                                <?php [$fallbackIcon, $fallbackColor] = $moduleFallbackIcons[$module->module_id] ?? ['glyphicon-th-large', '#94a3b8']; ?>
                                <li class="<?= $module->module_id === $currentSegment ? 'active' : '' ?>">
                                    <a href="<?= base_url($module->module_id) ?>" title="<?= lang("Module.{$module->module_id}") ?>" class="menu-icon" <?= $module->module_id === $currentSegment ? 'aria-current="page"' : '' ?>>
                                        <span class="menu-icon-box">
                                            <span class="glyphicon <?= esc($fallbackIcon, 'attr') ?>" style="color: <?= esc($fallbackColor, 'attr') ?>;" aria-hidden="true"></span>
                                        </span>
                                        <span><?= lang('Module.' . $module->module_id) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="drawer-footer">
                        <?= anchor("home/changePassword/{$user_info->person_id}", '<span class="glyphicon glyphicon-lock"></span> ' . lang('Employees.change_password'), ['class' => 'drawer-footer-link modal-dlg', 'data-btn-submit' => lang('Common.submit'), 'title' => lang('Employees.change_password')]) ?>
                        <?= anchor('home/logout', '<span class="glyphicon glyphicon-log-out"></span> ' . lang('Login.logout'), ['class' => 'drawer-footer-link drawer-logout-link']) ?>
                    </div>
                </div>
            </div>

            <script>
            (function() {
                const sidebar = document.querySelector('.ospos-sidebar');

                function isNavLink(a) {
                    if (!a || !a.href || a.target === '_blank' || a.hasAttribute('download')) return false;
                    if (a.classList.contains('modal-dlg') || a.hasAttribute('data-toggle')) return false;
                    const rawHref = a.getAttribute('href') || '';
                    if (rawHref === '' || rawHref.startsWith('#') || rawHref.startsWith('javascript:')) return false;
                    if (a.origin !== window.location.origin) return false;
                    if (a.href === window.location.href) return false;
                    return !/logout|delete|remove|cancel|pdf|export|print|send|changePassword/i.test(a.pathname);
                }

                document.addEventListener('click', function(e) {
                    const a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                    if (!isNavLink(a) || e.metaKey || e.ctrlKey || e.shiftKey) return;
                    if (sidebar && sidebar.contains(a)) {
                        sidebar.querySelectorAll('li.active').forEach(li => li.classList.remove('active'));
                        const li = a.closest('li');
                        if (li) li.classList.add('active');
                    }
                    const bar = document.getElementById('ospos-nav-progress');
                    if (bar) bar.style.opacity = '1';
                });
            })();
            </script>

            <div class="ospos-main">
                <div class="container mobile-page-gutter">
