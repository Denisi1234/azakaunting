<?php
/**
 * @var array<string, mixed> $dashboard
 * @var string               $currencySymbol
 * @var string|null          $success
 * @var string|null          $error
 */
$monthLabel  = (string) ($dashboard['month_label'] ?? date('F'));
$yearLabel   = (string) ($dashboard['year_label'] ?? date('Y'));
$payDayLabel = (string) ($dashboard['pay_day_label'] ?? date('M t'));
$warnings    = $dashboard['warnings'] ?? [];
$recentRuns  = $dashboard['recent_runs'] ?? [];
$counts      = $dashboard['counts'] ?? ['all' => 0, 'draft' => 0, 'approved' => 0, 'paid' => 0];
$empCount    = (int) ($dashboard['employee_count'] ?? 0);
$configCount = (int) ($dashboard['configured_count'] ?? 0);
$fmtMoney    = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div class="aza-pay-shell is-white aza-fullbleed" id="aza-pay-shell">
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <h1 class="aza-pay-cp-title">Payroll Dashboard</h1>
        </div>
        <div class="aza-pay-cp-right">
            <a href="<?= site_url('payroll/runs') ?>" class="btn btn-default btn-sm aza-pay-d-only">Pay Runs</a>
            <a href="<?= site_url('payroll/salaryStructures') ?>" class="btn btn-default btn-sm aza-pay-d-only">Salary Structures</a>
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaNewPayRunModal">New Pay Run</button>
        </div>
    </div>

    <div class="aza-pay-dash-wrap">
        <?php if (! empty($success)): ?>
            <div class="alert alert-success alert-dismissible print_hide">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= esc($success) ?>
            </div>
        <?php endif; ?>
        <?php if (! empty($error)): ?>
            <div class="alert alert-danger alert-dismissible print_hide">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= esc($error) ?>
            </div>
        <?php endif; ?>

        <!-- Odoo Payroll Period Banner -->
        <section class="aza-pay-month-banner" aria-label="Current Payroll Period">
            <div class="aza-pay-month-text">
                <h1><?= esc($monthLabel) ?><br><?= esc($yearLabel) ?></h1>
                <div class="aza-pay-month-sub">
                    <span><?= $empCount ?> active employee<?= $empCount === 1 ? '' : 's' ?></span>
                    <span>&middot;</span>
                    <span><?= $configCount ?> salary structure<?= $configCount === 1 ? '' : 's' ?> ready</span>
                    <span>&middot;</span>
                    <a href="#" data-toggle="modal" data-target="#azaNewPayRunModal" style="font-weight:600;">+ New Pay Run</a>
                </div>
            </div>

            <div class="aza-pay-banner-art" aria-hidden="true">
                <svg width="240" height="86" viewBox="0 0 240 86" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="42" cy="34" r="18" opacity="0.55"/>
                    <path d="M42 12v44M20 34h44M26.5 18.5l31 31M57.5 18.5l-31 31" opacity="0.55"/>
                    <rect x="92" y="20" width="44" height="54" rx="5" opacity="0.5"/>
                    <line x1="101" y1="33" x2="127" y2="33" opacity="0.5"/>
                    <line x1="101" y1="43" x2="127" y2="43" opacity="0.5"/>
                    <line x1="101" y1="53" x2="119" y2="53" opacity="0.5"/>
                    <circle cx="192" cy="46" r="24" opacity="0.55"/>
                    <path d="M182 46l7 7 14-15" stroke-width="2" opacity="0.65"/>
                </svg>
            </div>
        </section>

        <!-- Timeline Alerts & Active Runs -->
        <section class="aza-pay-timeline" aria-label="Payroll Timeline">
            <?php foreach ($warnings as $warn): ?>
                <div class="aza-pay-timeline-row js-pay-warning-card" data-warning-key="<?= esc((string) $warn['key'], 'attr') ?>">
                    <div class="aza-pay-timeline-date">
                        <span><?= esc((string) $warn['date_label']) ?></span>
                        <div class="aza-pay-timeline-stem" aria-hidden="true"></div>
                    </div>

                    <div class="aza-pay-alert-card">
                        <div class="aza-pay-alert-body">
                            <h2 class="aza-pay-alert-title"><?= esc((string) $warn['title']) ?></h2>
                            <p class="aza-pay-alert-desc"><?= esc((string) $warn['description']) ?></p>
                        </div>
                        <div class="aza-pay-alert-actions">
                            <a href="<?= site_url((string) $warn['cta_url']) ?>" class="btn btn-primary btn-sm">
                                <?= esc((string) $warn['cta_label']) ?>
                            </a>
                            <button type="button" class="aza-pay-hide-link js-pay-hide-warning">Hide warning</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($recentRuns === []): ?>
                <div class="aza-pay-timeline-row">
                    <div class="aza-pay-timeline-date">
                        <span><?= esc($payDayLabel) ?></span>
                        <div class="aza-pay-timeline-stem" aria-hidden="true"></div>
                    </div>

                    <div class="aza-pay-alert-card is-run">
                        <div class="aza-pay-alert-body">
                            <h2 class="aza-pay-alert-title">Ready to Process <?= esc($monthLabel . ' ' . $yearLabel) ?> Payroll</h2>
                            <p class="aza-pay-alert-desc">Create a pay run batch to compute wages, allowances, deductions, and printable payslips.</p>
                        </div>
                        <div class="aza-pay-alert-actions">
                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaNewPayRunModal">
                                Create a Pay Run
                            </button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($recentRuns as $run): ?>
                    <?php
                    $dateBadge = $run['period_end'] !== '' ? date('M j', strtotime((string) $run['period_end'])) : $payDayLabel;
                    ?>
                    <div class="aza-pay-timeline-row">
                        <div class="aza-pay-timeline-date">
                            <span><?= esc($dateBadge) ?></span>
                            <div class="aza-pay-timeline-stem" aria-hidden="true"></div>
                        </div>

                        <div class="aza-pay-alert-card is-run">
                            <div class="aza-pay-alert-body">
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                                    <h2 class="aza-pay-alert-title" style="margin:0;">
                                        <a href="<?= site_url('payroll/items/' . (int) $run['payroll_run_id']) ?>" class="aza-pay-ref-link">
                                            <?= esc((string) $run['reference']) ?>
                                        </a>
                                    </h2>
                                    <span class="aza-pay-pill is-<?= esc((string) $run['status_tone'], 'attr') ?>">
                                        <?= esc((string) $run['status_label']) ?>
                                    </span>
                                </div>
                                <p class="aza-pay-alert-desc">
                                    <?= esc((string) $run['period_label']) ?> &middot;
                                    <?= (int) $run['employees_count'] ?> payslip<?= (int) $run['employees_count'] === 1 ? '' : 's' ?> &middot;
                                    Net: <strong><?= esc($fmtMoney((float) $run['total_net'])) ?></strong>
                                </p>
                            </div>
                            <div class="aza-pay-alert-actions" style="flex-direction:row; align-items:center;">
                                <?php if ($run['status'] === 'draft'): ?>
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm js-pay-post-action"
                                        data-url="<?= site_url('payroll/approve/' . (int) $run['payroll_run_id']) ?>"
                                        data-confirm="<?= esc(lang('Payroll.confirm_approve'), 'attr') ?>"
                                    >Approve</button>
                                <?php elseif ($run['status'] === 'approved'): ?>
                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm js-pay-post-action"
                                        data-url="<?= site_url('payroll/pay/' . (int) $run['payroll_run_id']) ?>"
                                        data-confirm="<?= esc(lang('Payroll.confirm_pay'), 'attr') ?>"
                                    >Mark Paid</button>
                                <?php endif; ?>
                                <a href="<?= site_url('payroll/items/' . (int) $run['payroll_run_id']) ?>" class="btn btn-default btn-sm">
                                    Open
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Quiet Quick Links -->
        <section class="aza-pay-quick-strip" aria-label="Payroll overview shortcuts">
            <a href="<?= site_url('payroll/runs') ?>" class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Pay Runs</span>
                <span class="aza-pay-quick-stat-val"><?= (int) ($counts['all'] ?? 0) ?></span>
            </a>
            <a href="<?= site_url('payroll/payslips') ?>" class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Payslips</span>
                <span class="aza-pay-quick-stat-val">View All</span>
            </a>
            <a href="<?= site_url('payroll/salaryStructures') ?>" class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Salary Structures</span>
                <span class="aza-pay-quick-stat-val"><?= $configCount ?> / <?= $empCount ?></span>
            </a>
            <a href="<?= site_url('payroll/report') ?>" class="aza-pay-quick-stat">
                <span class="aza-pay-quick-stat-lbl">Reporting</span>
                <span class="aza-pay-quick-stat-val">Summary</span>
            </a>
        </section>
    </div>
</div>

<?= view('payroll/_new_pay_run_modal') ?>
<?= view('partial/footer') ?>
