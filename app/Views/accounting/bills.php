<?php
/**
 * @var string                     $searchQuery
 * @var list<array<string, mixed>> $bills
 * @var int                        $totalBills
 * @var float                      $sumTotal
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 */

use App\Libraries\AzaIcons;

$startIdx = $totalBills > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalBills, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalBills;

$buildUrl = static function (array $overrides = []) use ($searchQuery, $page): string {
    $params = [
        'q'    => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'page' => $overrides['page'] ?? $page,
    ];

    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }

    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    $qs = http_build_query($params);

    return site_url('accounting/bills') . ($qs !== '' ? '?' . $qs : '');
};

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div
    class="aza-acc-shell aza-fullbleed"
    id="aza-acc-list-shell"
    data-view-key="aza_acc_bills_view"
    data-view-mode="list"
>
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <a href="<?= site_url('receivings') ?>" class="btn btn-primary btn-sm">New Bill</a>
            <h1 class="aza-acc-title aza-acc-d-only">Vendor Bills</h1>
        </div>

        <div class="aza-acc-cp-center" id="aza-acc-search-slot">
            <form method="get" action="<?= site_url('accounting/bills') ?>" class="aza-sales-search-form">
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        id="aza-acc-bill-search"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search vendor bills or suppliers..."
                        aria-label="Search vendor bills"
                    >
                </div>
            </form>
        </div>

        <div class="aza-acc-cp-right">
            <div class="aza-sales-pager aza-acc-d-only">
                <span><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalBills ?></span>
                <div class="aza-bi-segmented">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-seg-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-seg-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-bi-segmented" role="group" aria-label="View mode">
                <button type="button" class="aza-bi-seg-btn" data-acc-view="list" aria-label="List view" title="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-acc-view="kanban" aria-label="Kanban view" title="Kanban view">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </button>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-acc-m-only" id="aza-acc-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <div class="aza-acc-table-wrap">
        <table class="aza-acc-table">
            <thead>
                <tr>
                    <th>Bill Number</th>
                    <th>Vendor</th>
                    <th>Bill Date</th>
                    <th>Payment Method</th>
                    <th class="is-num">Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bills === []): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding:36px 16px;">
                            No vendor bills recorded yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bills as $bill): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('receivings/receipt/' . (int) $bill['receiving_id']) ?>" class="aza-acc-ref-link">
                                    <?= esc((string) $bill['reference']) ?>
                                </a>
                            </td>
                            <td><?= esc((string) $bill['supplier_name']) ?></td>
                            <td><?= esc((string) $bill['bill_date']) ?></td>
                            <td><?= esc((string) $bill['payment_type']) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $bill['total'])) ?></strong></td>
                            <td>
                                <span class="label label-<?= esc($bill['state_tone'] === 'muted' ? 'default' : (string) $bill['state_tone'], 'attr') ?>">
                                    <?= esc((string) $bill['state_label']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($bills !== []): ?>
                <tfoot>
                    <tr>
                        <td colspan="4">Total (<?= $totalBills ?>)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumTotal)) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <div class="aza-acc-kanban">
        <?php if ($bills === []): ?>
            <div class="aza-acc-card text-center text-muted" style="padding:32px 16px;">
                No vendor bills found.
            </div>
        <?php else: ?>
            <?php foreach ($bills as $bill): ?>
                <article class="aza-acc-card">
                    <div class="aza-acc-card-row">
                        <a href="<?= site_url('receivings/receipt/' . (int) $bill['receiving_id']) ?>" class="aza-acc-card-customer" style="text-decoration:none;">
                            <?= esc((string) $bill['supplier_name']) ?>
                        </a>
                        <span class="aza-acc-card-amount"><?= esc($fmtMoney((float) $bill['total'])) ?></span>
                    </div>
                    <div class="aza-acc-card-row">
                        <div class="aza-acc-card-meta">
                            <strong><?= esc((string) $bill['reference']) ?></strong>
                            <span>&middot;</span>
                            <span><?= esc((string) $bill['bill_date']) ?></span>
                        </div>
                        <span class="label label-<?= esc($bill['state_tone'] === 'muted' ? 'default' : (string) $bill['state_tone'], 'attr') ?>">
                            <?= esc((string) $bill['state_label']) ?>
                        </span>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?= view('partial/footer') ?>
