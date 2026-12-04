<?php
/** @var string $controller_name */
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>

<div class="aza-accounting-shell aza-fullbleed">
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <a href="<?= site_url('accounting') ?>" class="btn btn-default btn-sm aza-acc-d-only">Overview</a>
            <h1 class="aza-acc-title">Tax Configuration</h1>
        </div>
        <div class="aza-acc-cp-right">
            <a href="<?= site_url('accounting/taxCompliance') ?>" class="btn btn-default btn-sm">Tax &amp; Compliance</a>
        </div>
    </div>

    <div class="aza-accounting-body">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div style="margin-bottom:14px;">
                <div class="aza-doc-overline">Configuration</div>
                <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Tax Codes, Jurisdictions, Categories &amp; Rates</h2>
            </div>

            <ul class="nav nav-tabs" data-tabs="tabs" role="tablist">
                <li class="active" role="presentation">
                    <a data-toggle="tab" href="#tax_codes_tab" role="tab" title="<?= esc(lang(ucfirst($controller_name) . '.tax_codes_configuration'), 'attr') ?>">
                        <?= esc(lang(ucfirst($controller_name) . '.tax_codes')) ?>
                    </a>
                </li>
                <li role="presentation">
                    <a data-toggle="tab" href="#tax_jurisdictions_tab" role="tab" title="<?= esc(lang(ucfirst($controller_name) . '.tax_jurisdictions_configuration'), 'attr') ?>">
                        <?= esc(lang(ucfirst($controller_name) . '.tax_jurisdictions')) ?>
                    </a>
                </li>
                <li role="presentation">
                    <a data-toggle="tab" href="#tax_categories_tab" role="tab" title="<?= esc(lang(ucfirst($controller_name) . '.tax_categories_configuration'), 'attr') ?>">
                        <?= esc(lang(ucfirst($controller_name) . '.tax_categories')) ?>
                    </a>
                </li>
                <li role="presentation">
                    <a data-toggle="tab" href="#tax_rates_tab" role="tab" title="<?= esc(lang(ucfirst($controller_name) . '.tax_rate_configuration'), 'attr') ?>">
                        <?= esc(lang(ucfirst($controller_name) . '.tax_rates')) ?>
                    </a>
                </li>
            </ul>

            <div class="tab-content" style="padding-top:14px;">
                <div class="tab-pane fade in active" id="tax_codes_tab">
                    <?= view('taxes/tax_codes') ?>
                </div>
                <div class="tab-pane" id="tax_jurisdictions_tab">
                    <?= view('taxes/tax_jurisdictions') ?>
                </div>
                <div class="tab-pane" id="tax_categories_tab">
                    <?= view('taxes/tax_categories') ?>
                </div>
                <div class="tab-pane" id="tax_rates_tab">
                    <?= view('taxes/tax_rates') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
