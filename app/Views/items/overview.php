<?php

use App\Libraries\AzaIcons;

/**
 * @var int   $product_count
 * @var int   $low_stock_count
 * @var int   $pending_transfers
 * @var int   $draft_pos_count
 * @var array $stock_locations
 */
?>

<?= view('partial/header') ?>

<div class="aza-inv-shell aza-fullbleed">
    <div class="aza-inv-cp print_hide">
        <div class="aza-inv-cp-left">
            <a href="<?= site_url('items') ?>" class="btn btn-primary btn-sm">
                <?= AzaIcons::ui('layout-grid', 14) ?> Products
            </a>
            <div class="aza-inv-breadcrumb aza-inv-d-only">
                <span>Inventory Overview</span>
            </div>
        </div>
        <div class="aza-inv-cp-right">
            <a href="<?= site_url('stock_transfers') ?>" class="btn btn-default btn-sm aza-inv-d-only">Stock Transfers</a>
            <a href="<?= site_url('purchase_orders/replenishment') ?>" class="btn btn-default btn-sm aza-inv-d-only">Replenishment</a>
            <a href="<?= site_url('reports/inventory_low') ?>" class="btn btn-default btn-sm">Low Stock (<?= (int) $low_stock_count ?>)</a>
        </div>
    </div>

    <div class="aza-inv-canvas">
        <div class="aza-inv-container">
            <div class="aza-inv-op-grid">
                <!-- Receipts Card -->
                <div class="aza-inv-op-card" style="--aza-inv-accent: #017E84;">
                    <div class="aza-inv-op-head">
                        <div>
                            <h2 class="aza-inv-op-title">Receipts</h2>
                            <div class="aza-inv-op-sub">Incoming supplier deliveries</div>
                        </div>
                        <?= AzaIcons::ui('download', 18) ?>
                    </div>
                    <div class="aza-inv-op-body">
                        <a href="<?= site_url('receivings') ?>" class="btn btn-primary btn-sm">Open Receipts</a>
                        <div class="aza-inv-op-stats">
                            <span>Open POs: <strong><?= (int) $draft_pos_count ?></strong></span>
                            <span>Locations: <strong><?= count($stock_locations) ?></strong></span>
                        </div>
                    </div>
                </div>

                <!-- Internal Transfers Card -->
                <div class="aza-inv-op-card" style="--aza-inv-accent: #714B67;">
                    <div class="aza-inv-op-head">
                        <div>
                            <h2 class="aza-inv-op-title">Internal Transfers</h2>
                            <div class="aza-inv-op-sub">Move stock between warehouses</div>
                        </div>
                        <?= AzaIcons::ui('truck', 18) ?>
                    </div>
                    <div class="aza-inv-op-body">
                        <a href="<?= site_url('stock_transfers') ?>" class="btn btn-primary btn-sm">
                            <?= (int) $pending_transfers > 0 ? ((int) $pending_transfers . ' To Process') : 'View Transfers' ?>
                        </a>
                        <div class="aza-inv-op-stats">
                            <span>Active: <strong><?= (int) $pending_transfers ?></strong></span>
                        </div>
                    </div>
                </div>

                <!-- Delivery Orders Card -->
                <div class="aza-inv-op-card" style="--aza-inv-accent: #2B7DE9;">
                    <div class="aza-inv-op-head">
                        <div>
                            <h2 class="aza-inv-op-title">Delivery Orders</h2>
                            <div class="aza-inv-op-sub">Outgoing customer shipments</div>
                        </div>
                        <?= AzaIcons::ui('upload', 18) ?>
                    </div>
                    <div class="aza-inv-op-body">
                        <a href="<?= site_url('delivery_notes') ?>" class="btn btn-primary btn-sm">Open Deliveries</a>
                        <div class="aza-inv-op-stats">
                            <span>Catalog SKUs: <strong><?= (int) $product_count ?></strong></span>
                        </div>
                    </div>
                </div>

                <!-- Replenishment & Low Stock Card -->
                <div class="aza-inv-op-card" style="--aza-inv-accent: #D97706;">
                    <div class="aza-inv-op-head">
                        <div>
                            <h2 class="aza-inv-op-title">Replenishment</h2>
                            <div class="aza-inv-op-sub">Items below minimum reorder level</div>
                        </div>
                        <?= AzaIcons::ui('refresh', 18) ?>
                    </div>
                    <div class="aza-inv-op-body">
                        <a href="<?= site_url('purchase_orders/replenishment') ?>" class="btn btn-primary btn-sm">
                            <?= (int) $low_stock_count > 0 ? ((int) $low_stock_count . ' Low Stock') : 'Check Stock' ?>
                        </a>
                        <div class="aza-inv-op-stats">
                            <span>Below Min: <strong><?= (int) $low_stock_count ?></strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
