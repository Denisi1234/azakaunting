<?php

use App\Libraries\DocumentTemplateHelper;

/**
 * @var string $title
 * @var string $subtitle
 * @var array  $summary_data
 * @var array  $headers
 * @var array  $data
 * @var array  $config
 */
?>

<?= view('partial/header') ?>
<?= view('reports/_odoo_report_shell') ?>
<?= DocumentTemplateHelper::renderStyleTag() ?>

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

            <div id="toolbar">
                <div class="pull-left form-inline" role="toolbar" style="display:flex; flex-wrap:wrap; gap:6px;">
                    <button id="toggleCostProfitButton" class="btn btn-odoo-secondary btn-sm print_hide">
                        <?= lang('Reports.toggle_cost_and_profit'); ?>
                    </button>
                    <?php if (! empty($report_export)): ?>
                        <button type="button" class="btn btn-odoo-secondary btn-sm print_hide" id="compare-report" aria-pressed="<?= isset($comparison) ? 'true' : 'false' ?>"><?= isset($comparison) ? 'Clear comparison' : 'Compare previous period' ?></button>
                        <button type="button" class="btn btn-odoo-secondary btn-sm print_hide" data-report-export="print">Print</button>
                        <button type="button" class="btn btn-odoo-secondary btn-sm print_hide" data-report-export="pdf">PDF</button>
                        <button type="button" class="btn btn-odoo-secondary btn-sm print_hide" data-report-export="xlsx">Excel</button>
                    <?php endif; ?>
                </div>
            </div>

<div id="table_holder">
    <table id="table"></table>
</div>

<div id="report_summary">
    <?php
    foreach ($summary_data as $name => $value) {
        if ($name === 'total_quantity') {
            ?>
            <div class="summary_row"><?= lang("Reports.{$name}") . ': ' . esc($value) ?></div>
        <?php } else { ?>
            <div class="summary_row"><?= lang("Reports.{$name}") . ': ' . to_currency($value) ?></div>
            <?php
        }
    }
?>
</div>

<?php if (isset($comparison)): ?>
    <?= view('reports/period_comparison', [
        'current'          => $summary_data,
        'previous'         => $comparison,
        'comparisonPeriod' => $comparisonPeriod,
    ]) ?>
<?php endif; ?>

<script type="text/javascript">
    $(document).ready(function () {
        <?= view('partial/bootstrap_tables_locale') ?>
        <?= view('partial/visibility_js') ?>

        $('#table')
            .addClass("table-striped")
            .addClass("table-bordered")
            .bootstrapTable({
                columns: applyColumnVisibility(<?= transform_headers(esc($headers), true, false) ?>),
                stickyHeader: true,
                stickyHeaderOffsetLeft: $('#table').offset().left + 'px',
                stickyHeaderOffsetRight: $('#table').offset().right + 'px',
                pageSize: <?= $config['lines_per_page'] ?>,
                sortable: true,
                showExport: true,
                exportDataType: 'all',
                exportTypes: ['json', 'xml', 'csv', 'txt', 'sql', 'xlsx', 'pdf'],
                pagination: true,
                showColumns: true,
                data: <?= json_encode($data) ?>,
                iconSize: 'sm',
                paginationVAlign: 'bottom',
                escape: true,
                search: true,
                loadingTemplate: function (loadingMessage) {
                    return '<div class="loading-message text-center"><span class="glyphicon glyphicon-refresh glyphicon-refresh-animate"></span><span role="status">' + loadingMessage + '</span></div>';
                },
                loadingFontSize: '1em'
            });

        $('[data-report-export]').on('click', function () {
            const format = this.dataset.reportExport;
            if (format === 'xlsx') {
                const comparison = document.getElementById('report-period-comparison');
                if (comparison && window.XLSX) {
                    const table = $('#table');
                    const columns = table.bootstrapTable('getVisibleColumns');
                    const rows = table.bootstrapTable('getData', {useCurrentPage: false});
                    const workbook = XLSX.utils.book_new();
                    const values = [columns.map(column => column.title)];
                    rows.forEach(row => values.push(columns.map(column => row[column.field] ?? '')));
                    XLSX.utils.book_append_sheet(workbook, XLSX.utils.aoa_to_sheet(values), 'Sales Summary');
                    XLSX.utils.book_append_sheet(workbook, XLSX.utils.table_to_sheet(comparison), 'Period Comparison');
                    XLSX.writeFile(workbook, 'sales-summary.xlsx');
                    return;
                }
                $('#table').bootstrapTable('exportTable', {type: 'xlsx', fileName: 'sales-summary'});
                return;
            }

            const columns = $('#table').bootstrapTable('getVisibleColumns');
            const url = new URL(window.location.href);
            url.searchParams.set('export', format);
            url.searchParams.set('financial', columns.some(column => ['cost', 'profit'].includes(column.field)) ? '1' : '0');
            if (format === 'print') {
                window.open(url.href, '_blank', 'noopener');
            } else {
                window.location.assign(url.href);
            }
        });
        $('#compare-report').on('click', function () {
            const url = new URL(window.location.href);
            if (url.searchParams.get('compare') === 'previous') {
                url.searchParams.delete('compare');
            } else {
                url.searchParams.set('compare', 'previous');
            }
            window.location.assign(url.href);
        });
    });
</script>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
