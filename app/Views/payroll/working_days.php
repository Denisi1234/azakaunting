<?php
/** @var array<string, mixed> $schedule */

use App\Libraries\AzaIcons;

$monthYm    = (string) ($schedule['month_ym'] ?? date('Y-m'));
$monthLabel = (string) ($schedule['month_label'] ?? date('F Y'));
$prevMonth  = (string) ($schedule['prev_month'] ?? date('Y-m', strtotime('-1 month')));
$nextMonth  = (string) ($schedule['next_month'] ?? date('Y-m', strtotime('+1 month')));
$daysCount  = (int) ($schedule['days_count'] ?? 30);
$rows       = $schedule['rows'] ?? [];
$grandHours = (float) ($schedule['grand_hours'] ?? 0.0);
?>

<?= view('partial/header') ?>

<div class="aza-pay-shell is-white aza-fullbleed" id="aza-pay-shell">
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <a href="<?= site_url('timeclocks') ?>" class="btn btn-primary btn-sm">New</a>
            <h1 class="aza-pay-cp-title">Time Off &amp; Working Days</h1>
        </div>

        <div class="aza-pay-cp-center" id="aza-pay-search-slot">
            <div class="aza-sales-search-form">
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        id="aza-pay-live-search"
                        class="aza-sales-search-input"
                        placeholder="Search employee..."
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>

        <div class="aza-pay-cp-right">
            <span class="aza-sales-pager aza-pay-d-only" id="aza-pay-pager-count">
                1&ndash;<?= count($rows) ?> / <?= count($rows) ?>
            </span>
            <button type="button" class="aza-cp-icon-btn aza-pay-m-only" id="aza-pay-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <div class="aza-pay-gantt-bar print_hide">
        <div class="btn-group btn-group-sm">
            <a href="<?= site_url('payroll/workingDays?month=' . urlencode($prevMonth)) ?>" class="btn btn-default" aria-label="Previous month">&larr;</a>
            <a href="<?= site_url('payroll/workingDays?month=' . urlencode($nextMonth)) ?>" class="btn btn-default" aria-label="Next month">&rarr;</a>
        </div>
        <span class="btn btn-default btn-sm" style="cursor:default; font-weight:600;"><?= esc($monthLabel) ?></span>
        <a href="<?= site_url('payroll/workingDays?month=' . urlencode(date('Y-m'))) ?>" class="btn btn-default btn-sm">Today</a>
    </div>

    <div class="aza-pay-gantt-wrap">
        <table class="aza-pay-gantt-table">
            <thead>
                <tr>
                    <th class="aza-pay-gantt-emp-col" rowspan="2">Employee</th>
                    <th colspan="<?= $daysCount ?>" style="text-align:center;"><?= esc($monthLabel) ?></th>
                </tr>
                <tr>
                    <?php for ($d = 1; $d <= $daysCount; $d++): ?>
                        <th><?= $d ?></th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="<?= $daysCount + 1 ?>" class="text-center text-muted" style="padding:28px;">
                            No active employees found for <?= esc($monthLabel) ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $init      = strtoupper(substr((string) $row['name'], 0, 1));
                        $searchStr = strtolower((string) $row['name'] . ' ' . ($row['department'] ?? ''));
                        ?>
                        <tr data-pay-search="<?= esc($searchStr, 'attr') ?>">
                            <td class="aza-pay-gantt-emp-col">
                                <div class="aza-pay-gantt-emp-cell">
                                    <span style="display:flex; align-items:center; gap:8px; min-width:0;">
                                        <span class="aza-pay-gantt-avatar"><?= esc($init) ?></span>
                                        <a href="<?= site_url('salary_structures/view/' . (int) $row['employee_id']) ?>" style="font-weight:500; color:#111827; text-decoration:none;">
                                            <?= esc($row['name']) ?>
                                        </a>
                                    </span>
                                    <span style="font-size:12px; color:#6b7280; font-variant-numeric:tabular-nums;">
                                        <?= number_format((float) $row['total_hours'], 0) ?>h
                                    </span>
                                </div>
                            </td>
                            <?php for ($d = 1; $d <= $daysCount; $d++): ?>
                                <?php $hrs = (float) ($row['daily_hours'][$d] ?? 0.0); ?>
                                <td class="<?= $hrs > 0 ? 'aza-pay-gantt-cell-active' : '' ?>" title="<?= $hrs > 0 ? esc($hrs . ' hrs', 'attr') : '' ?>">
                                    <?= $hrs > 0 ? esc((string) round($hrs, 1)) : '' ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr style="background:#fafafa; font-weight:700;">
                    <td class="aza-pay-gantt-emp-col">
                        <div class="aza-pay-gantt-emp-cell">
                            <span>Total</span>
                            <span><?= number_format($grandHours, 1) ?>h</span>
                        </div>
                    </td>
                    <td colspan="<?= $daysCount ?>" style="text-align:left; padding-left:12px; color:#6b7280; font-weight:500;">
                        Clocked attendance hours pulled from Timeclocks for <?= esc($monthLabel) ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?= view('partial/footer') ?>
