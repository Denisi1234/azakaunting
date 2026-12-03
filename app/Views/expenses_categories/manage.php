<?php
/**
 * @var list<array<string, mixed>> $categories
 * @var int                        $totalCategories
 * @var float                      $totalSpend
 * @var string                     $searchQuery
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalCategories > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalCategories, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalCategories;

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

    return site_url('expenses_categories') . ($qs !== '' ? '?' . $qs : '');
};

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$sumCount = 0;

foreach ($categories as $catRow) {
    $sumCount += (int) ($catRow['expenses_count'] ?? 0);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-exp-shell aza-fullbleed"
    id="aza-exp-shell"
    data-view-key="aza_expense_categories_view"
    data-view-mode="list"
>
    <!-- Odoo 3-Slot Control Panel -->
    <div class="aza-exp-cp print_hide">
        <div class="aza-exp-cp-left">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaNewExpCategoryModal">New</button>
            <h1 class="aza-exp-cp-title">Expense Categories</h1>
            <div class="dropdown">
                <button type="button" class="aza-exp-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Category actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="<?= site_url('expenses_categories/view/-1') ?>">New Category (Full Form)</a></li>
                    <li><a href="<?= site_url('expenses') ?>">Back to Expenses</a></li>
                    <li><a href="<?= site_url('expenses/report') ?>">Expense Analysis</a></li>
                    <li class="divider"></li>
                    <li>
                        <a
                            href="#"
                            id="aza-exp-delete-selected"
                            data-url="<?= site_url('expenses_categories/delete') ?>"
                            data-confirm="<?= esc(lang('Expenses_categories.confirm_delete'), 'attr') ?>"
                            style="color:#b91c1c;"
                        >Delete Selected</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="aza-exp-cp-center" id="aza-exp-search-slot">
            <form method="get" action="<?= site_url('expenses_categories') ?>" class="aza-sales-search-form">
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        id="aza-exp-live-search"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search category name or description..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-exp-cp-right">
            <div class="aza-sales-pager aza-exp-d-only">
                <span id="aza-exp-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalCategories ?></span>
                <div class="aza-bi-steppers">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-view-switcher aza-exp-d-only" role="group" aria-label="View switcher">
                <button type="button" class="is-active" data-exp-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" data-exp-view="kanban" title="Kanban view" aria-label="Kanban view">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </button>
            </div>

            <a href="<?= site_url('expenses') ?>" class="btn btn-default btn-sm aza-exp-d-only">Expenses</a>

            <button type="button" class="aza-cp-icon-btn aza-exp-m-only" id="aza-exp-m-search-btn" aria-label="Search">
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

    <!-- KPI Summary Strip -->
    <div class="aza-exp-kpi-strip print_hide">
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Active Categories</span>
            <span class="aza-exp-kpi-val"><?= $totalCategories ?></span>
            <span class="aza-exp-kpi-sub">Configured expense buckets</span>
        </div>
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Categorized Expenses</span>
            <span class="aza-exp-kpi-val"><?= $sumCount ?></span>
            <span class="aza-exp-kpi-sub">Records on this page</span>
        </div>
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Total Categorized Spend</span>
            <span class="aza-exp-kpi-val" style="color:#017E84;"><?= esc($fmtMoney($totalSpend)) ?></span>
            <span class="aza-exp-kpi-sub">Active spend across categories</span>
        </div>
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Quick Actions</span>
            <span class="aza-exp-kpi-val" style="font-size:15px;">
                <a href="<?= site_url('expenses/report') ?>" style="color:#714B67; text-decoration:none;">Open Analysis &rarr;</a>
            </span>
            <span class="aza-exp-kpi-sub">Category breakdown &amp; ledger</span>
        </div>
    </div>

    <?php if ($categories === []): ?>
        <div class="aza-exp-empty">
            <div class="aza-exp-empty-ico"><?= AzaIcons::ui('layers', 28) ?></div>
            <h2><?= esc(lang('Expenses_categories.no_expenses_categories_to_display')) ?></h2>
            <p>Organize operational spend with clear Odoo-style expense categories for reporting and GL mapping.</p>
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaNewExpCategoryModal">
                <?= esc(lang('Expenses_categories.new')) ?>
            </button>
        </div>
    <?php else: ?>
        <!-- High-Density List View -->
        <div class="aza-exp-table-wrap">
            <table class="aza-exp-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="aza-exp-select-all" aria-label="Select all"></th>
                        <th><?= esc(lang('Expenses_categories.name')) ?></th>
                        <th><?= esc(lang('Expenses_categories.description')) ?></th>
                        <th class="is-num">Expenses</th>
                        <th class="is-num">Total Spend</th>
                        <th class="is-num print_hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $catId     = (int) $cat['expense_category_id'];
                        $editUrl   = site_url('expenses_categories/view/' . $catId);
                        $filterUrl = site_url('expenses?category_id=' . $catId);
                        $searchStr = strtolower(implode(' ', [
                            (string) $cat['category_name'],
                            (string) $cat['category_description'],
                        ]));
                        ?>
                        <tr class="js-exp-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-exp-search="<?= esc($searchStr, 'attr') ?>">
                            <td onclick="event.stopPropagation();">
                                <input type="checkbox" class="js-exp-row-check" value="<?= $catId ?>" aria-label="Select category">
                            </td>
                            <td>
                                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-exp-ref-link"><?= esc($cat['category_name']) ?></a>
                            </td>
                            <td class="text-muted">
                                <?= esc($cat['category_description'] !== '' ? $cat['category_description'] : '—') ?>
                            </td>
                            <td class="is-num">
                                <a href="<?= esc($filterUrl, 'attr') ?>" class="aza-exp-cat-tag"><?= (int) $cat['expenses_count'] ?></a>
                            </td>
                            <td class="is-num">
                                <strong><?= esc($fmtMoney((float) $cat['total_spent'])) ?></strong>
                            </td>
                            <td class="is-num print_hide" onclick="event.stopPropagation();">
                                <a href="<?= esc($editUrl, 'attr') ?>" class="btn btn-default btn-xs">Edit</a>
                                <a href="<?= esc($filterUrl, 'attr') ?>" class="btn btn-default btn-xs">Expenses</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <td><strong>Page Total (<?= count($categories) ?> categories)</strong></td>
                        <td></td>
                        <td class="is-num"><strong><?= $sumCount ?></strong></td>
                        <td class="is-num"><strong><?= esc($fmtMoney($totalSpend)) ?></strong></td>
                        <td class="print_hide"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Mobile / Grid Kanban View -->
        <div class="aza-exp-kanban">
            <?php foreach ($categories as $cat): ?>
                <?php
                $catId     = (int) $cat['expense_category_id'];
                $editUrl   = site_url('expenses_categories/view/' . $catId);
                $searchStr = strtolower(implode(' ', [
                    (string) $cat['category_name'],
                    (string) $cat['category_description'],
                ]));
                ?>
                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-exp-card" data-exp-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-exp-card-top">
                        <span class="aza-exp-card-title"><?= esc($cat['category_name']) ?></span>
                        <span class="aza-exp-card-amount"><?= esc($fmtMoney((float) $cat['total_spent'])) ?></span>
                    </div>
                    <div class="aza-exp-card-row">
                        <span class="aza-exp-card-meta">
                            <?= esc($cat['category_description'] !== '' ? $cat['category_description'] : 'No description provided') ?>
                        </span>
                    </div>
                    <div class="aza-exp-card-foot">
                        <span class="aza-exp-card-meta"><?= (int) $cat['expenses_count'] ?> expense<?= (int) $cat['expenses_count'] === 1 ? '' : 's' ?></span>
                        <span class="aza-exp-pill is-done">Active</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Quick New Category Modal -->
<div class="modal fade print_hide" id="azaNewExpCategoryModal" tabindex="-1" role="dialog" aria-labelledby="azaNewExpCategoryTitle">
    <div class="modal-dialog" role="document" style="max-width:460px;">
        <div class="modal-content">
            <?= form_open('expenses_categories/save/-1') ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    <h4 class="modal-title" id="azaNewExpCategoryTitle"><?= esc(lang('Expenses_categories.new')) ?></h4>
                </div>
                <div class="modal-body" style="padding:18px 20px;">
                    <div class="form-group">
                        <label for="aza-modal-cat-name"><?= esc(lang('Expenses_categories.name')) ?></label>
                        <input type="text" name="category_name" id="aza-modal-cat-name" class="form-control input-sm" required placeholder="e.g. Travel &amp; Transport">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="aza-modal-cat-desc"><?= esc(lang('Expenses_categories.description')) ?></label>
                        <textarea name="category_description" id="aza-modal-cat-desc" class="form-control input-sm" rows="3" placeholder="Optional category accounting notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="display:flex; justify-content:flex-start; gap:8px;">
                    <button type="submit" class="btn btn-primary btn-sm">Create Category</button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Discard</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
