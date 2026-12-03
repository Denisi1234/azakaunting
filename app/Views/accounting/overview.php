<?php
/**
 * @var list<array<string, mixed>> $kpis
 * @var list<array<string, mixed>> $journals
 * @var string                     $periodLabel
 * @var string                     $currencySymbol
 * @var string|null                $lock_date
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$months   = ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
?>

<?= view('partial/header') ?>

<div class="aza-acc-shell aza-fullbleed" id="aza-acc-overview-shell">
    <!-- Minimal Odoo 19 Dashboard Control Panel -->
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <h1 class="aza-acc-title">Dashboard</h1>
        </div>
        <div class="aza-acc-cp-center" id="aza-acc-overview-search">
            <form method="get" action="<?= site_url('accounting/invoices') ?>" class="aza-sales-search-form">
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        id="aza-acc-dash-q"
                        name="q"
                        class="aza-sales-search-input"
                        placeholder="Search invoices, customers, or journals..."
                        aria-label="Search accounting"
                    >
                </div>
            </form>
        </div>
        <div class="aza-acc-cp-right">
            <span class="aza-acc-cp-pager aza-acc-d-only">1&ndash;<?= count($journals) ?> / <?= count($journals) ?></span>
            <a href="<?= site_url('sales/order/new') ?>" class="btn btn-primary btn-sm aza-acc-m-only">New Invoice</a>
        </div>
    </div>

    <div class="aza-acc-container">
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

        <!-- Quiet Minimal 5-KPI Strip (Label + Number, Zero Clutter) -->
        <section class="aza-acc-kpi-strip" aria-label="Financial summary">
            <?php foreach ($kpis as $kpi): ?>
                <a href="<?= site_url((string) $kpi['url']) ?>" class="aza-acc-kpi-card">
                    <span class="aza-acc-kpi-label"><?= esc(str_replace(' (30d)', '', (string) $kpi['label'])) ?></span>
                    <span class="aza-acc-kpi-value"><?= esc($fmtMoney((float) $kpi['value'])) ?></span>
                </a>
            <?php endforeach; ?>
        </section>

        <!-- Spacious 2-Column Odoo 19 Journal Cards -->
        <section class="aza-acc-journals-grid" aria-label="Accounting journals">
            <?php foreach ($journals as $journal): ?>
                <?php
                $isPlum = in_array((string) $journal['id'], ['sales_journal', 'gl_journal', 'statements_journal'], true);
                ?>
                <article class="aza-journal-card <?= $isPlum ? 'is-plum' : 'is-teal' ?>">
                    <div>
                        <div class="aza-journal-head">
                            <div>
                                <a href="<?= site_url((string) $journal['secondary_url']) ?>" class="aza-journal-title">
                                    <?= esc((string) $journal['title']) ?>
                                </a>
                                <?php if (in_array((string) $journal['id'], ['purchase_journal', 'bank_journal'], true)): ?>
                                    <div class="aza-journal-sub"><?= esc((string) $journal['subtitle']) ?></div>
                                <?php endif; ?>
                            </div>
                            <a href="<?= site_url((string) $journal['secondary_url']) ?>" class="aza-journal-more" aria-label="Open <?= esc((string) $journal['title'], 'attr') ?>">
                                <?= AzaIcons::ui('more-vertical', 15) ?>
                            </a>
                        </div>

                        <div class="aza-journal-body" style="margin-top:14px;">
                            <div class="aza-journal-actions">
                                <a href="<?= site_url((string) $journal['primary_url']) ?>" class="btn btn-primary btn-sm">
                                    <?= esc((string) $journal['primary_label']) ?>
                                </a>
                            </div>

                            <div class="aza-journal-metrics">
                                <?php foreach ($journal['metrics'] as $metric): ?>
                                    <a href="<?= site_url((string) $metric['url']) ?>" class="aza-journal-metric-link">
                                        <span><?= esc((string) $metric['label']) ?></span>
                                        <span class="aza-journal-metric-val"><?= esc((string) $metric['value']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                                <?php if ($journal['amount_value'] !== null): ?>
                                    <a href="<?= site_url((string) $journal['secondary_url']) ?>" class="aza-journal-metric-link">
                                        <span><?= esc((string) $journal['amount_label']) ?></span>
                                        <span class="aza-journal-metric-val"><?= esc($fmtMoney((float) $journal['amount_value'])) ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($journal['id'] === 'sales_journal'): ?>
                        <div class="aza-journal-months" aria-hidden="true">
                            <?php foreach ($months as $mo): ?>
                                <span><?= esc($mo) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
</div>

<?= view('partial/footer') ?>
