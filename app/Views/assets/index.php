<?= view('partial/header') ?>

<style>
    .asset-toolbar .asset-totals {
        margin-inline-start: 10px;
    }

    @media (max-width: 767px) {
        #title_bar.asset-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .asset-actions .btn,
        #assetCategoryFilter {
            min-height: 44px;
        }

        .asset-toolbar {
            display: grid;
            gap: 8px;
            width: 100%;
        }

        .asset-toolbar .asset-totals {
            margin: 0;
        }

        .asset-table-scroll {
            min-width: 0;
            overflow-x: auto;
        }
    }
</style>

<div id="title_bar" class="print_hide btn-toolbar asset-actions">
    <button type="button" class="btn btn-info btn-sm pull-right" data-toggle="modal" data-target="#registerAssetModal">
        <span class="glyphicon glyphicon-plus">&nbsp;</span>Register Asset
    </button>
    <a href="<?= site_url('accounting') ?>" class="btn btn-default btn-sm pull-right">
        <span class="glyphicon glyphicon-book">&nbsp;</span>Accounting &amp; GL
    </a>
</div>

<?php if ($success !== null) : ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($success) ?>
    </div>
<?php endif; ?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($error) ?>
    </div>
<?php endif; ?>

<?php
$totalAssetValue = 0.0;

foreach ($assets as $asset) {
    $totalAssetValue += (float) ($asset['purchase_cost'] ?? 0);
}
$categoryLabels = [
    'it_equipment' => 'IT Equipment',
    'vehicle'      => 'Vehicle',
    'building'     => 'Building / Facility',
    'furniture'    => 'Furniture',
];
?>

<div id="toolbar">
    <div class="pull-left form-inline asset-toolbar" role="toolbar">
        <select id="assetCategoryFilter" class="form-control input-sm">
            <option value="">All Categories</option>
            <?php foreach ($categoryLabels as $catKey => $catLabel) : ?>
                <option value="<?= esc($catKey) ?>"><?= esc($catLabel) ?></option>
            <?php endforeach; ?>
        </select>
        <span class="text-muted small asset-totals">
            Total Assets: <strong><?= esc((string) count($assets)) ?></strong>
            &nbsp;|&nbsp; Total Cost: <strong><?= esc(number_format($totalAssetValue, 2)) ?></strong>
        </span>
    </div>
</div>

<div id="table_holder" class="asset-table-scroll">
    <table id="assets_table"
           class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-columns="true"
           data-show-export="true"
           data-pagination="true"
           data-page-size="25">
        <thead>
            <tr>
                <th data-sortable="true">Asset Tag</th>
                <th data-sortable="true">Name</th>
                <th data-sortable="true">Category</th>
                <th data-sortable="true">Serial #</th>
                <th data-sortable="true" data-align="right">Purchase Cost</th>
                <th data-sortable="true">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assets as $asset) : ?>
                <?php $cat = (string) ($asset['category'] ?? ''); ?>
                <tr data-category="<?= esc($cat) ?>">
                    <td><code><?= esc($asset['asset_tag']) ?></code></td>
                    <td><strong><?= esc($asset['name']) ?></strong></td>
                    <td><?= esc($categoryLabels[$cat] ?? ucwords(str_replace('_', ' ', $cat))) ?></td>
                    <td><?= esc($asset['serial_no'] ?: '-') ?></td>
                    <td><?= esc(number_format((float) $asset['purchase_cost'], 2)) ?></td>
                    <td>
                        <span class="label label-<?= ($asset['status'] ?? 'active') === 'active' ? 'success' : 'default' ?>">
                            <?= esc(ucfirst((string) ($asset['status'] ?? 'active'))) ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Register Fixed Asset Modal -->
<div class="modal fade" id="registerAssetModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('assets/register') ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Register Fixed Asset</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-sm-4 form-group">
                            <label>Asset Tag # *</label>
                            <input type="text" name="asset_tag" class="form-control input-sm" placeholder="AST-001" required>
                        </div>
                        <div class="col-sm-8 form-group">
                            <label>Asset Name *</label>
                            <input type="text" name="name" class="form-control input-sm" placeholder="e.g. Dell POS Terminal" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label>Category</label>
                            <select name="category" class="form-control input-sm">
                                <?php foreach ($categoryLabels as $catKey => $catLabel) : ?>
                                    <option value="<?= esc($catKey) ?>"><?= esc($catLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6 form-group">
                            <label>Serial #</label>
                            <input type="text" name="serial_no" class="form-control input-sm" placeholder="Serial number">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Purchase Cost</label>
                        <input type="number" name="purchase_cost" class="form-control input-sm" step="0.01" min="0" value="0.00">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Register Asset</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    $('#assetCategoryFilter').on('change', function () {
        const selected = $(this).val();
        $('#assets_table tbody tr').each(function () {
            const rowCat = $(this).data('category');
            $(this).toggle(!selected || rowCat === selected);
        });
    });
});
</script>

<?= view('partial/footer') ?>
