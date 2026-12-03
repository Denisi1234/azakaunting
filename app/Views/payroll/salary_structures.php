<?php
/**
 * @var list<array<string, mixed>> $structures
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$palette  = ['#d99b26', '#714B67', '#017E84', '#2B7DE9', '#E86F52', '#15803d'];
$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div
    class="aza-pay-shell aza-fullbleed"
    id="aza-pay-shell"
    data-view-key="aza_pay_structures_view"
    data-view-mode="list"
>
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <a href="<?= site_url('employees/view/-1') ?>" class="btn btn-primary btn-sm">New Employee</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('payroll') ?>" class="aza-sales-breadcrumb-parent">Payroll</a>
                <span class="aza-sales-breadcrumb-curr">Salary Structures</span>
            </div>
        </div>

        <div class="aza-pay-cp-center" id="aza-pay-search-slot">
            <div class="aza-sales-search-form">
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        id="aza-pay-live-search"
                        class="aza-sales-search-input"
                        placeholder="Search employee, pay type, department..."
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>

        <div class="aza-pay-cp-right">
            <span class="aza-sales-pager aza-pay-d-only" id="aza-pay-pager-count">
                1&ndash;<?= count($structures) ?> / <?= count($structures) ?>
            </span>

            <div class="aza-bi-segmented aza-pay-d-only" role="group" aria-label="View switcher">
                <button type="button" class="aza-bi-seg-btn is-active" data-pay-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-pay-view="kanban" title="Kanban view" aria-label="Kanban view">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </button>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-pay-m-only" id="aza-pay-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($structures === []): ?>
        <div class="aza-pay-empty">
            <h2>No Active Employees Found.</h2>
            <p>Add employees first to configure their salary structures, wages, allowances, and deductions.</p>
            <a href="<?= site_url('employees/view/-1') ?>" class="btn btn-default btn-sm">Add Employee</a>
        </div>
    <?php else: ?>
        <div class="aza-pay-table-wrap">
            <table class="aza-pay-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Pay Type</th>
                        <th class="is-num">Basic Salary</th>
                        <th class="is-num">Hourly Rate</th>
                        <th class="is-num">Allowances</th>
                        <th class="is-num">Deductions</th>
                        <th class="is-num">Est. Net</th>
                        <th>Status</th>
                        <th class="is-num print_hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($structures as $s): ?>
                        <?php
                        $editUrl   = site_url('salary_structures/view/' . (int) $s['employee_id']);
                        $init      = strtoupper(substr((string) $s['name'], 0, 1));
                        $bg        = $palette[((int) $s['employee_id']) % count($palette)];
                        $searchStr = strtolower($s['name'] . ' ' . $s['username'] . ' ' . $s['pay_type'] . ' ' . ($s['department'] ?? '') . ' ' . ($s['notes'] ?? ''));
                        ?>
                        <tr class="js-pay-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                            <td>
                                <span style="display:inline-flex; align-items:center; gap:9px;">
                                    <span class="aza-pay-gantt-avatar" style="background:<?= esc($bg, 'attr') ?>;"><?= esc($init) ?></span>
                                    <a href="<?= esc($editUrl, 'attr') ?>" class="aza-pay-ref-link"><?= esc($s['name']) ?></a>
                                    <?php if ($s['username'] !== ''): ?>
                                        <span class="text-muted small">(<?= esc($s['username']) ?>)</span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <span class="aza-pay-pill <?= $s['pay_type'] === 'hourly' ? 'is-ready' : 'is-draft' ?>">
                                    <?= esc(ucfirst((string) $s['pay_type'])) ?>
                                </span>
                            </td>
                            <td class="is-num"><?= esc($fmtMoney((float) $s['basic_salary'])) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $s['hourly_rate'])) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $s['allowances'])) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $s['deductions'])) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $s['net_estimate'])) ?></strong></td>
                            <td>
                                <span class="aza-pay-pill <?= $s['is_configured'] ? 'is-done' : 'is-cancelled' ?>">
                                    <?= $s['is_configured'] ? 'Configured' : 'Missing Wage' ?>
                                </span>
                            </td>
                            <td class="is-num print_hide">
                                <a href="<?= esc($editUrl, 'attr') ?>" class="btn btn-default btn-xs">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="aza-pay-kanban">
            <?php foreach ($structures as $s): ?>
                <?php
                $editUrl   = site_url('salary_structures/view/' . (int) $s['employee_id']);
                $searchStr = strtolower($s['name'] . ' ' . $s['username'] . ' ' . $s['pay_type'] . ' ' . ($s['department'] ?? ''));
                ?>
                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-pay-card" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-title"><?= esc($s['name']) ?></span>
                        <span class="aza-pay-card-amount"><?= esc($fmtMoney((float) $s['net_estimate'])) ?></span>
                    </div>
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-meta"><?= esc(ucfirst((string) $s['pay_type'])) ?> &middot; <?= esc($s['department'] ?: 'Staff') ?></span>
                        <span class="aza-pay-pill <?= $s['is_configured'] ? 'is-done' : 'is-cancelled' ?>">
                            <?= $s['is_configured'] ? 'Configured' : 'Missing Wage' ?>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?= view('partial/footer') ?>
