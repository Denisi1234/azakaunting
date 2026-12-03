<?php
/**
 * @var string $title
 * @var string $subtitle
 * @var string $chart_type
 * @var array  $summary_data_1
 */
?>

<?= view('partial/header') ?>
<?= view('reports/_odoo_report_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'       => $title,
        'cpParentLabel' => 'Reporting',
        'cpParentUrl'   => site_url('reports'),
        'cpCount'       => -1,
        'cpShowSearch'  => false,
    ]) ?>

    <div class="o-canvas">
        <div class="o-rep-sheet-wide">
            <script type="text/javascript">
                if (window.dialog_support) { dialog_support.init("a.modal-dlg"); }
            </script>

            <div id="page_title"><?= esc($title) ?></div>

            <div id="page_subtitle"><?= esc($subtitle) ?></div>

            <div class="ct-chart ct-golden-section" id="chart1"></div>

            <div id="toolbar" style="margin-top:12px;">
                <div class="pull-left form-inline" role="toolbar">
                    <button id="toggleCostProfitButton" class="btn btn-odoo-secondary btn-sm print_hide">
                        <?= lang('Reports.toggle_cost_and_profit'); ?>
                    </button>
                </div>
            </div>

            <?= view($chart_type) ?>

            <div id="chart_report_summary">
                <?php foreach ($summary_data_1 as $name => $value) { ?>
                    <div class="summary_row"><?= lang("Reports.{$name}") . ': ' . esc(to_currency($value)) ?></div>
                <?php } ?>
            </div>

            <script src="<?= base_url('js/hide_cost_profit.js') ?>"></script>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
