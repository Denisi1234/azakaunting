<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$showDocumentTemplates = request()->getGet('tab') === 'document_templates';
$sections              = [
    ['id' => 'info_tab', 'label' => lang('Config.info'), 'title' => lang('Config.info_configuration'), 'icon' => 'glyphicon-home', 'view' => 'configs/info_config', 'active' => ! $showDocumentTemplates],
    ['id' => 'general_tab', 'label' => lang('Config.general'), 'title' => lang('Config.general_configuration'), 'icon' => 'glyphicon-cog', 'view' => 'configs/general_config', 'active' => false],
    ['id' => 'tax_tab', 'label' => lang('Config.tax'), 'title' => lang('Config.tax_configuration'), 'icon' => 'glyphicon-briefcase', 'view' => 'configs/tax_config', 'active' => false],
    ['id' => 'locale_tab', 'label' => lang('Config.locale'), 'title' => lang('Config.locale_configuration'), 'icon' => 'glyphicon-globe', 'view' => 'configs/locale_config', 'active' => false],
    ['id' => 'barcode_tab', 'label' => lang('Config.barcode'), 'title' => lang('Config.barcode_configuration'), 'icon' => 'glyphicon-barcode', 'view' => 'configs/barcode_config', 'active' => false],
    ['id' => 'stock_tab', 'label' => lang('Config.location'), 'title' => lang('Config.location_configuration'), 'icon' => 'glyphicon-map-marker', 'view' => 'configs/stock_config', 'active' => false],
    ['id' => 'receipt_tab', 'label' => lang('Config.receipt'), 'title' => lang('Config.receipt_configuration'), 'icon' => 'glyphicon-list-alt', 'view' => 'configs/receipt_config', 'active' => false],
    ['id' => 'invoice_tab', 'label' => lang('Config.invoice'), 'title' => lang('Config.invoice_configuration'), 'icon' => 'glyphicon-file', 'view' => 'configs/invoice_config', 'active' => false],
    ['id' => 'document_templates_tab', 'label' => 'Document Templates', 'title' => 'Document Templates', 'icon' => 'glyphicon-duplicate', 'view' => 'configs/document_templates_config', 'active' => $showDocumentTemplates],
    ['id' => 'shortcuts_tab', 'label' => lang('Config.shortcuts'), 'title' => lang('Config.shortcuts_configuration'), 'icon' => 'glyphicon-flash', 'view' => 'configs/shortcuts_config', 'active' => false],
    ['id' => 'reward_tab', 'label' => lang('Config.reward'), 'title' => lang('Config.reward_configuration'), 'icon' => 'glyphicon-gift', 'view' => 'configs/reward_config', 'active' => false],
];
?>

<?php if (ENVIRONMENT === 'development' || get_cookie('debug') === 'true' || request()->getGet('debug') === 'true') : ?>
    <!-- inject:config:debug:js -->
    <script src="resources/js/bootstrap-tagsinput-855a7c7670.js"></script>
    <script src="resources/js/clipboard-908af414ab.js"></script>
    <!-- endinject -->
<?php else : ?>
    <!-- inject:config:prod:js -->
    <script src="resources/bootstrap-tagsinput-0c955a2c2e.min.js"></script>
    <script src="resources/clipboard-15f52a1ee5.min.js"></script>
    <!-- endinject -->
<?php endif; ?>

<script type="text/javascript">
    if (window.dialog_support) { dialog_support.init("a.modal-dlg"); }
</script>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'        => 'Settings',
        'cpExtraActions' => '<button type="button" id="oSettingsSaveBtn" class="btn btn-odoo-primary btn-sm">Save</button>',
        'cpCount'        => count($sections),
    ]) ?>

    <div class="o-canvas">
        <div class="o-settings-layout">
            <aside class="o-settings-sidebar" aria-label="Settings sections">
                <ul class="nav o-settings-nav" data-tabs="tabs" role="tablist">
                    <?php foreach ($sections as $sec): ?>
                        <li class="<?= $sec['active'] ? 'active' : '' ?>" role="presentation" data-o-search="<?= esc(strtolower($sec['label'] . ' ' . $sec['title']), 'attr') ?>">
                            <a data-toggle="tab" href="#<?= esc($sec['id'], 'attr') ?>" title="<?= esc($sec['title'], 'attr') ?>">
                                <span class="glyphicon <?= esc($sec['icon'], 'attr') ?>"></span>
                                <span><?= esc($sec['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </aside>

            <section class="o-settings-content">
                <div class="tab-content">
                    <?php foreach ($sections as $sec): ?>
                        <div class="tab-pane fade<?= $sec['active'] ? ' in active' : '' ?>" id="<?= esc($sec['id'], 'attr') ?>">
                            <div class="o-settings-section-bar">
                                <span><?= esc($sec['title']) ?></span>
                            </div>
                            <div class="o-settings-pane-body">
                                <?= view($sec['view']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>
</div>

<style>
.o-settings-layout {
    display: flex;
    align-items: flex-start;
    gap: 16px;
}
.o-settings-sidebar {
    width: 230px;
    flex: 0 0 230px;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 8px;
    position: sticky;
    top: calc(var(--aza-topbar-h, 46px) + 60px);
}
.o-settings-nav > li {
    margin-bottom: 2px;
}
.o-settings-nav > li > a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px !important;
    border-radius: 6px;
    color: #374151 !important;
    font-size: 13.5px;
    font-weight: 500;
    border: 0 !important;
}
.o-settings-nav > li > a:hover {
    background: #f1f3f5 !important;
    color: #212529 !important;
}
.o-settings-nav > li.active > a,
.o-settings-nav > li.active > a:hover,
.o-settings-nav > li.active > a:focus {
    background: #e6f2f3 !important;
    color: #017E84 !important;
    font-weight: 600;
}
.o-settings-content {
    flex: 1 1 auto;
    min-width: 0;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
}
.o-settings-section-bar {
    background: #f1f3f5;
    border-bottom: 1px solid #dee2e6;
    padding: 10px 18px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #495057;
}
.o-settings-pane-body {
    padding: 18px 20px;
}
.o-settings-pane-body #config_wrapper .btn-primary {
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.14), rgba(255, 255, 255, 0)) #714B67 !important;
    border-color: #714B67 !important;
    border-radius: 6px !important;
}
.o-settings-pane-body #config_wrapper .btn-primary:hover {
    background: #52374b !important;
}
.o-settings-pane-body #config_wrapper .form-group {
    margin-bottom: 14px;
}
@media (max-width: 900px) {
    .o-settings-layout {
        flex-direction: column;
        gap: 12px;
    }
    .o-settings-sidebar {
        width: 100%;
        flex: none;
        position: static;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 6px 8px;
    }
    .o-settings-nav {
        display: flex;
        flex-wrap: nowrap;
        white-space: nowrap;
        gap: 4px;
    }
    .o-settings-nav > li {
        margin-bottom: 0;
        flex-shrink: 0;
    }
    .o-settings-content {
        width: 100%;
    }
}
@media (max-width: 767px) {
    .o-settings-sidebar,
    .o-settings-content {
        border-radius: 0;
        border-left: 0;
        border-right: 0;
    }
    .o-settings-layout {
        margin: -10px -12px 0;
    }
    .o-settings-pane-body {
        padding: 14px 12px;
    }
    .o-settings-pane-body .form-horizontal [class*="col-xs-"] {
        width: 100% !important;
        float: none !important;
        text-align: left !important;
        margin-bottom: 6px;
    }
    .o-settings-pane-body .form-horizontal .control-label {
        margin-bottom: 4px;
    }
    .o-settings-pane-body input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    .o-settings-pane-body select,
    .o-settings-pane-body textarea,
    .o-settings-pane-body .input-group,
    .o-settings-pane-body .bootstrap-tagsinput {
        max-width: 100%;
        width: 100%;
    }
    .o-settings-pane-body #config_wrapper .btn-primary.pull-right {
        float: none !important;
        width: 100%;
        margin-top: 8px;
    }
    .o-settings-pane-body .stock_location_row {
        padding: 10px 12px;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        background: #f8f9fa;
    }
    .o-settings-pane-body .add_stock_location,
    .o-settings-pane-body .remove_stock_location {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0 !important;
        border: 1px solid #ced4da;
        border-radius: 6px;
        background: #ffffff;
        margin-top: 6px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const saveBtn = document.getElementById('oSettingsSaveBtn');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            const activePane = document.querySelector('.o-settings-content .tab-pane.active');
            if (!activePane) return;
            const submitBtn = activePane.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn) {
                submitBtn.click();
            } else {
                const form = activePane.querySelector('form');
                if (form) form.submit();
            }
        });
    }

    function filterActiveSettings(raw) {
        const q = (raw || '').trim().toLowerCase();
        const activePane = document.querySelector('.o-settings-content .tab-pane.active');
        if (!activePane) return;
        activePane.querySelectorAll('#config_wrapper .form-group').forEach(function (fg) {
            if (fg.querySelector('input[type="submit"], button[type="submit"]')) return;
            const txt = (fg.textContent || '').toLowerCase();
            fg.style.display = (!q || txt.includes(q)) ? '' : 'none';
        });
    }

    ['oDesktopSearchInput', 'oMobileSearchInput'].forEach(function (id) {
        const inp = document.getElementById(id);
        if (inp) {
            inp.addEventListener('input', function () {
                filterActiveSettings(this.value);
            });
        }
    });
});
</script>

<?= view('partial/footer') ?>
