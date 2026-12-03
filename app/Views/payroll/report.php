<?php
/**
 * @var list<array<string, mixed>> $runs
 * @var array<string, int>         $counts
 * @var float                      $sumGross
 * @var float                      $sumNet
 * @var float                      $totalPaidNet
 * @var float                      $totalPendingNet
 * @var int                        $totalEmployees
 * @var string                     $currencySymbol
 */

use App\Libraries\AzaIcons;

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$maxGraph = 1.0;

foreach ($runs as $r) {
    $maxGraph = max($maxGraph, (float) $r['total_gross'], (float) $r['total_net']);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-pay-shell aza-fullbleed"
    id="aza-pay-shell"
    data-view-key="aza_pay_report_view"
    data-view-mode="list"
>
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaNewPayRunModal">New Pay Run</button>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('payroll') ?>" class="aza-sales-breadcrumb-parent">Payroll</a>
                <span class="aza-sales-breadcrumb-curr">Payroll Summary</span>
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
                        placeholder="Search run ref, period, status..."
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>

        <div class="aza-pay-cp-right">
            <span class="aza-sales-pager aza-pay-d-only" id="aza-pay-pager-count">
                1&ndash;<?= count($runs) ?> / <?= count($runs) ?>
            </span>

            <div class="aza-bi-segmented aza-pay-d-only" role="group" aria-label="View switcher">
                <button type="button" class="aza-bi-seg-btn is-active" data-pay-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-pay-view="graph" title="Graph view" aria-label="Graph view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
            </div>

            <a href="<?= site_url('payroll/reportPrint') ?>" class="btn btn-default btn-sm aza-pay-d-only">
                <?= AzaIcons::ui('printer', 14) ?>
                <span>Print</span>
            </a>

            <button type="button" class="aza-cp-icon-btn aza-pay-m-only" id="aza-pay-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <div class="aza-acc-container" style="padding-bottom:14px;">
        <section class="aza-pay-quick-strip" style="margin-top:0; margin-bottom:14px;" aria-label="Payroll totals">
            <div class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Total Pay Runs</span>
                <span class="aza-pay-quick-stat-val"><?= (int) ($counts['all'] ?? count($runs)) ?></span>
            </div>
            <div class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Paid Net Payroll</span>
                <span class="aza-pay-quick-stat-val" style="color:#15803d;"><?= esc($fmtMoney($totalPaidNet)) ?></span>
            </div>
            <div class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Pending Approval / Payout</span>
                <span class="aza-pay-quick-stat-val" style="color:#b45309;"><?= esc($fmtMoney($totalPendingNet)) ?></span>
            </div>
            <div class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Payslips Processed</span>
                <span class="aza-pay-quick-stat-val"><?= $totalEmployees ?></span>
            </div>
        </section>
    </div>

    <?php if ($runs === []): ?>
        <div class="aza-pay-empty">
            <h2>No Payroll Summary Data Yet.</h2>
            <p>Create your first pay run to track gross costs, deductions, and net payouts over time.</p>
            <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#azaNewPayRunModal">Create a Pay Run</button>
        </div>
    <?php else: ?>
        <div class="aza-pay-table-wrap">
            <table class="aza-pay-table">
                <thead>
                    <tr>
                        <th>Pay Run</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th class="is-num">Employees</th>
                        <th class="is-num">Gross Cost</th>
                        <th class="is-num">Deductions</th>
                        <th class="is-num">Net Pay</th>
                        <th class="is-num print_hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($runs as $run): ?>
                        <?php
                        $runUrl    = site_url('payroll/items/' . (int) $run['payroll_run_id']);
                        $searchStr = strtolower($run['reference'] . ' ' . $run['period_label'] . ' ' . $run['status_label']);
                        ?>
                        <tr class="js-pay-clickable-row" data-href="<?= esc($runUrl, 'attr') ?>" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                            <td><a href="<?= esc($runUrl, 'attr') ?>" class="aza-pay-ref-link"><?= esc($run['reference']) ?></a></td>
                            <td><?= esc($run['period_label']) ?></td>
                            <td><span class="aza-pay-pill is-<?= esc($run['status_tone'], 'attr') ?>"><?= esc($run['status_label']) ?></span></td>
                            <td class="is-num"><?= (int) $run['employees_count'] ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $run['total_gross'])) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $run['total_deductions'])) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $run['total_net'])) ?></strong></td>
                            <td class="is-num print_hide">
                                <a href="<?= esc($runUrl, 'attr') ?>" class="btn btn-default btn-xs">View Payslips</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3">Total (<?= count($runs) ?>)</td>
                        <td class="is-num"><?= $totalEmployees ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumGross)) ?></td>
                        <td></td>
                        <td class="is-num"><?= esc($fmtMoney($sumNet)) ?></td>
                        <td class="print_hide"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="aza-pay-kanban">
            <?php foreach ($runs as $run): ?>
                <?php
                $runUrl    = site_url('payroll/items/' . (int) $run['payroll_run_id']);
                $searchStr = strtolower($run['reference'] . ' ' . $run['period_label'] . ' ' . $run['status_label']);
                ?>
                <a href="<?= esc($runUrl, 'attr') ?>" class="aza-pay-card" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-title"><?= esc($run['reference']) ?></span>
                        <span class="aza-pay-card-amount"><?= esc($fmtMoney((float) $run['total_net'])) ?></span>
                    </div>
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-meta"><?= esc($run['period_label']) ?></span>
                        <span class="aza-pay-pill is-<?= esc($run['status_tone'], 'attr') ?>"><?= esc($run['status_label']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="aza-pay-graph-wrap">
            <div class="aza-pay-graph-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
                    <h3 style="margin:0; font-size:15px; font-weight:600;">Payroll Cost vs Net Disbursement</h3>
                    <div style="display:flex; gap:14px; font-size:12px; color:#6b7280;">
                        <span><i style="display:inline-block;width:10px;height:10px;background:#cbb4c5;border-radius:2px;margin-right:4px;"></i>Gross Cost</span>
                        <span><i style="display:inline-block;width:10px;height:10px;background:#714B67;border-radius:2px;margin-right:4px;"></i>Net Pay</span>
                    </div>
                </div>
                <div class="aza-pay-graph-bars">
                    <?php foreach (array_slice(array_reverse($runs), -12) as $run): ?>
                        <?php
                        $grossPct = max(4, (int) round(((float) $run['total_gross'] / $maxGraph) * 100));
                        $netPct   = max(4, (int) round(((float) $run['total_net'] / $maxGraph) * 100));
                        ?>
                        <div class="aza-pay-graph-col">
                            <div class="aza-pay-graph-pair" title="<?= esc($run['reference'] . ': Net ' . $fmtMoney((float) $run['total_net']), 'attr') ?>">
                                <div class="aza-pay-graph-bar is-gross" style="height:<?= $grossPct ?>%;"></div>
                                <div class="aza-pay-graph-bar is-net" style="height:<?= $netPct ?>%;"></div>
                            </div>
                            <span class="aza-pay-graph-lbl"><?= esc($run['reference']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= view('payroll/_new_pay_run_modal') ?>
<?= view('partial/footer') ?>
