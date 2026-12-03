<?php
/**
 * @var bool        $isNew
 * @var object      $category_info
 * @var string|null $success
 * @var string|null $error
 */

use App\Libraries\AzaIcons;

$categoryId = (int) ($category_info->expense_category_id ?? NEW_ENTRY);
$catName    = trim((string) ($category_info->category_name ?? ''));
$catDesc    = (string) ($category_info->category_description ?? '');
$crumbTitle = $isNew ? 'New' : ($catName !== '' ? $catName : ('Category #' . $categoryId));
?>

<?= view('partial/header') ?>

<div class="aza-exp-shell aza-fullbleed" id="aza-exp-shell">
    <!-- Control Panel -->
    <div class="aza-exp-cp print_hide">
        <div class="aza-exp-cp-left">
            <a href="<?= site_url('expenses_categories/view/-1') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('expenses_categories') ?>" class="aza-sales-breadcrumb-parent">Expense Categories</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($crumbTitle) ?></span>
            </div>
        </div>

        <div class="aza-smart-strip aza-exp-d-only">
            <a href="<?= site_url('expenses') ?>" class="aza-smart-btn">
                <?= AzaIcons::ui('file-text', 17) ?>
                <div><strong>All Expenses</strong><span>Workspace</span></div>
            </a>
            <?php if (! $isNew): ?>
                <a href="<?= site_url('expenses?category_id=' . $categoryId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('layers', 17) ?>
                    <div><strong>Category Ledger</strong><span>Filter Expenses</span></div>
                </a>
            <?php endif; ?>
        </div>

        <div class="aza-exp-cp-right">
            <a href="<?= site_url('expenses_categories') ?>" class="btn btn-default btn-sm aza-exp-d-only">Back to Categories</a>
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

    <!-- Paper Sheet -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open("expenses_categories/save/{$categoryId}", ['id' => 'aza-expense-category-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Save Category' : 'Save' ?>
                        </button>

                        <?php if (! $isNew): ?>
                            <button
                                type="button"
                                id="aza-exp-single-delete"
                                class="btn btn-default btn-sm"
                                style="color:#b91c1c;"
                                data-single-id="<?= $categoryId ?>"
                                data-url="<?= site_url('expenses_categories/delete') ?>"
                                data-confirm="<?= esc(lang('Expenses_categories.confirm_delete'), 'attr') ?>"
                                data-redirect="<?= site_url('expenses_categories') ?>"
                            >Delete</button>
                        <?php else: ?>
                            <a href="<?= site_url('expenses_categories') ?>" class="btn btn-default btn-sm">Discard</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Category status">
                        <span class="aza-stage-step<?= $isNew ? ' is-active' : '' ?>">Draft</span>
                        <span class="aza-stage-step<?= ! $isNew ? ' is-active' : '' ?>">Active</span>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <div class="aza-exp-sheet-head">
                        <div class="aza-exp-sheet-title-wrap">
                            <div class="aza-doc-overline">Expense Category<?= ! $isNew ? ' &middot; #' . $categoryId : '' ?></div>
                            <input
                                type="text"
                                name="category_name"
                                id="aza-exp-cat-name"
                                class="aza-exp-title-input"
                                value="<?= esc($catName, 'attr') ?>"
                                placeholder="e.g. Travel &amp; Transport, Office Supplies..."
                                required
                            >
                        </div>
                    </div>

                    <div class="aza-doc-fields">
                        <div class="aza-doc-field" style="grid-column: 1 / -1;">
                            <label for="aza-exp-cat-description"><?= esc(lang('Expenses_categories.description')) ?></label>
                            <textarea
                                name="category_description"
                                id="aza-exp-cat-description"
                                class="form-control input-sm"
                                rows="4"
                                placeholder="Describe what expenses belong to this category and any accounting policy notes..."
                            ><?= esc($catDesc) ?></textarea>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
