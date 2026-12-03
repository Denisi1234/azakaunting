<?php
$activeNav ??= 'overview';
?>
<div class="odoo-inv-topbar">
    <div class="odoo-inv-nav-left">
        <a href="<?= site_url('inventory') ?>" class="odoo-inv-brand">
            <span class="glyphicon glyphicon-inbox"></span> Inventory
        </a>
        <a href="<?= site_url('inventory') ?>" class="odoo-inv-link <?= $activeNav === 'overview' ? 'is-active' : '' ?>">Overview</a>
        <div class="dropdown odoo-inv-dropdown">
            <a href="#" class="odoo-inv-link dropdown-toggle <?= $activeNav === 'operations' ? 'is-active' : '' ?>" data-toggle="dropdown">
                Operations <span class="caret"></span>
            </a>
            <ul class="dropdown-menu">
                <li><a href="<?= site_url('inventory/operations/receipts') ?>">Receipts</a></li>
                <li><a href="<?= site_url('inventory/operations/deliveries') ?>">Deliveries</a></li>
                <li><a href="<?= site_url('inventory/operations/internal') ?>">Internal Transfers</a></li>
                <li class="divider"></li>
                <li><a href="<?= site_url('inventory/physical_inventory') ?>">Physical Inventory</a></li>
                <li><a href="<?= site_url('inventory/scrap') ?>">Scrap</a></li>
                <li><a href="<?= site_url('inventory/replenishment') ?>">Replenishment</a></li>
            </ul>
        </div>
        <div class="dropdown odoo-inv-dropdown">
            <a href="#" class="odoo-inv-link dropdown-toggle <?= $activeNav === 'products' ? 'is-active' : '' ?>" data-toggle="dropdown">
                Products <span class="caret"></span>
            </a>
            <ul class="dropdown-menu">
                <li><a href="<?= site_url('inventory/products') ?>">Products</a></li>
                <li><a href="<?= site_url('item_kits') ?>">Product Kits</a></li>
            </ul>
        </div>
        <div class="dropdown odoo-inv-dropdown">
            <a href="#" class="odoo-inv-link dropdown-toggle <?= $activeNav === 'reporting' ? 'is-active' : '' ?>" data-toggle="dropdown">
                Reporting <span class="caret"></span>
            </a>
            <ul class="dropdown-menu">
                <li><a href="<?= site_url('inventory/reporting/stock') ?>">Stock</a></li>
                <li><a href="<?= site_url('inventory/reporting/moves') ?>">Moves History</a></li>
                <li><a href="<?= site_url('inventory/reporting/analysis') ?>">Moves Analysis</a></li>
                <li><a href="<?= site_url('inventory/reporting/returns') ?>">Returns</a></li>
            </ul>
        </div>
        <div class="dropdown odoo-inv-dropdown">
            <a href="#" class="odoo-inv-link dropdown-toggle <?= $activeNav === 'config' ? 'is-active' : '' ?>" data-toggle="dropdown">
                Configuration <span class="caret"></span>
            </a>
            <ul class="dropdown-menu">
                <li><a href="<?= site_url('inventory/config/warehouses') ?>">Warehouses</a></li>
                <li><a href="<?= site_url('inventory/config/operation_types') ?>">Operations Types</a></li>
                <li><a href="<?= site_url('inventory/config/categories') ?>">Categories</a></li>
                <li class="divider"></li>
                <li><a href="<?= site_url('config') ?>">Settings</a></li>
            </ul>
        </div>
    </div>
</div>
<style>
.odoo-inv-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 14px;
    margin-bottom: 14px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}
.odoo-inv-nav-left {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.odoo-inv-brand {
    font-weight: 700;
    font-size: 15px;
    color: #0f172a;
    text-decoration: none !important;
}
.odoo-inv-link {
    font-size: 13px;
    font-weight: 500;
    color: #475569;
    text-decoration: none !important;
    padding: 4px 8px;
    border-radius: 5px;
}
.odoo-inv-link:hover, .odoo-inv-link.is-active {
    background: #f3edf2;
    color: #714B67;
    font-weight: 600;
}
.odoo-inv-dropdown {
    display: inline-block;
}
.odoo-inv-theme .btn-primary {
    background-color: #714B67 !important;
    border-color: #714B67 !important;
    color: #fff !important;
}
.odoo-inv-theme .btn-primary:hover {
    background-color: #5d3c54 !important;
    border-color: #5d3c54 !important;
}
@media (max-width: 767px) {
    .odoo-inv-topbar {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 8px 10px;
    }
    .odoo-inv-nav-left {
        flex-wrap: nowrap;
        white-space: nowrap;
        gap: 6px;
    }
    #invSearchInput {
        width: 100% !important;
    }
}
</style>
