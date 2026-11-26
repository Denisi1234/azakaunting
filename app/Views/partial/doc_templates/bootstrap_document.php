<?php
/**
 * @var array       $doc
 * @var string|null $actionsHtml
 * @var string|null $tableId
 * @var string|null $exportFileName
 * @var bool|null   $usePrintDoc
 */
$showPrices   = (bool) ($doc['show_prices'] ?? true);
$showSku      = (bool) ($doc['show_sku'] ?? false);
$showDiscount = (bool) ($doc['show_discount'] ?? false);
$showTax      = (bool) ($doc['show_tax'] ?? false);
$qtyColumns   = (string) ($doc['qty_columns'] ?? 'single');
$statusTone   = (string) ($doc['status_tone'] ?? 'default');
$labelClass   = match ($statusTone) {
    'success' => 'success',
    'warning' => 'warning',
    'danger'  => 'danger',
    'info'    => 'info',
    default   => 'default',
};
$metaRows = $doc['meta_rows'] ?? [
    ['label' => (string) ($doc['number_label'] ?? 'Ref #'), 'value' => (string) ($doc['number'] ?? '')],
    ['label' => (string) ($doc['date_label'] ?? 'Date'), 'value' => (string) ($doc['date'] ?? '')],
];
if (empty($doc['meta_rows']) && ! empty($doc['valid_until'])) {
    $metaRows[] = ['label' => (string) ($doc['due_label'] ?? 'Valid Until'), 'value' => (string) $doc['valid_until']];
}
$domTableId     = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($tableId ?? 'doc_items_table'));
$exportBaseName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($exportFileName ?? (($doc['number'] ?? '') ?: ($doc['doc_kind'] ?? 'document'))));
$contactLine    = implode(' · ', array_filter([
    $doc['company_phone'] ?? '',
    $doc['company_email'] ?? '',
    $doc['company_website'] ?? '',
    ! empty($doc['company_tax_id']) ? ('TIN: ' . $doc['company_tax_id']) : '',
]));
?>
<style>
    @media print {
        .ospos-doc-panel {
            border: none !important;
            box-shadow: none !important;
            margin-bottom: 0 !important;
        }
        .ospos-doc-panel > .panel-heading {
            background: transparent !important;
            border-bottom: 1px solid #dddddd !important;
            padding: 6px 0 !important;
        }
        .ospos-doc-panel > .panel-body {
            padding: 10px 0 !important;
        }
        .fixed-table-toolbar,
        .fixed-table-pagination,
        .fixed-table-loading {
            display: none !important;
        }
        .fixed-table-container {
            border: none !important;
        }
        .ospos-doc-table-holder .table {
            width: 100% !important;
        }
        .ospos-doc-keep-together {
            page-break-inside: avoid;
            break-inside: avoid;
        }
    }
</style>

<div id="title_bar" class="btn-toolbar print_hide" style="margin-bottom: 15px;">
    <div class="pull-right">
        <?php if (! empty($actionsHtml)): ?>
            <?= $actionsHtml ?>
        <?php endif; ?>
        <button type="button" class="btn btn-info btn-sm" id="show_print_button" onclick="<?= ! empty($usePrintDoc) ? 'printdoc();' : 'window.print();' ?>">
            <span class="glyphicon glyphicon-print"></span> <?= lang('Common.print') ?>
        </button>
    </div>
</div>

<div class="panel panel-default ospos-doc-panel">
    <div class="panel-heading">
        <h3 class="panel-title pull-left">
            <strong><?= esc((string) ($doc['title'] ?? 'Document')) ?></strong>
            <?php if (! empty($doc['number'])): ?>
                &mdash; <code><?= esc((string) $doc['number']) ?></code>
            <?php endif; ?>
        </h3>
        <?php if (! empty($doc['status'])): ?>
            <span class="label label-<?= esc($labelClass) ?> pull-right"><?= esc((string) $doc['status']) ?></span>
        <?php endif; ?>
        <div class="clearfix"></div>
    </div>
    <div class="panel-body">
        <div class="row" style="margin-bottom: 15px;">
            <div class="col-sm-6">
                <?php if (! empty($doc['logo_url'])): ?>
                    <div style="margin-bottom: 8px;">
                        <img src="<?= esc((string) $doc['logo_url']) ?>" alt="Company Logo" style="max-height: 55px; max-width: 190px;">
                    </div>
                <?php endif; ?>
                <h4 style="margin-top: 0; margin-bottom: 4px;"><strong><?= esc((string) ($doc['company_name'] ?? '')) ?></strong></h4>
                <?php if (! empty($doc['company_address'])): ?>
                    <p class="text-muted small" style="margin-bottom: 4px;"><?= nl2br(esc((string) $doc['company_address'])) ?></p>
                <?php endif; ?>
                <?php if ($contactLine !== ''): ?>
                    <p class="text-muted small" style="margin-bottom: 0;"><?= esc($contactLine) ?></p>
                <?php endif; ?>
            </div>
            <div class="col-sm-6">
                <table class="table table-bordered table-condensed" style="margin-bottom: 0;">
                    <tbody>
                        <?php foreach ($metaRows as $mRow): ?>
                            <tr>
                                <th style="width: 42%; background-color: #f5f5f5;"><?= esc((string) $mRow['label']) ?></th>
                                <td class="text-right"><strong><?= esc((string) $mRow['value']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row" style="margin-bottom: 15px;">
            <div class="col-sm-<?= ! empty($doc['secondary_lines']) ? '6' : '12' ?>">
                <table class="table table-bordered table-condensed" style="margin-bottom: 0;">
                    <thead>
                        <tr class="active">
                            <th><?= esc((string) ($doc['party_label'] ?? 'Bill To')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= nl2br(esc((string) ($doc['party_info'] ?? ''))) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php if (! empty($doc['secondary_lines'])): ?>
                <div class="col-sm-6">
                    <table class="table table-bordered table-condensed" style="margin-bottom: 0;">
                        <thead>
                            <tr class="active">
                                <th colspan="2"><?= esc((string) ($doc['secondary_label'] ?? 'Details')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($doc['secondary_lines'] as $sLine): ?>
                                <tr>
                                    <td class="text-muted" style="width: 45%;"><?= esc((string) $sLine['label']) ?></td>
                                    <td class="text-right"><strong><?= esc((string) $sLine['value']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="ospos-doc-table-holder table-responsive" style="margin-bottom: 15px;">
            <table id="<?= esc($domTableId) ?>" class="table table-bordered table-striped table-condensed">
                <thead>
                    <tr>
                        <th data-field="line_no" data-align="center" class="text-center" style="width: 5%;">#</th>
                        <?php if ($showSku): ?>
                            <th data-field="sku" style="width: 14%;"><?= lang('Sales.item_number') ?></th>
                        <?php endif; ?>
                        <th data-field="description"><?= lang('Common.description') ?></th>
                        <?php if ($qtyColumns === 'delivery'): ?>
                            <th data-field="ordered_qty" data-align="center" class="text-center" style="width: 10%;">Ordered</th>
                            <th data-field="delivered_qty" data-align="center" class="text-center" style="width: 10%;">Delivered</th>
                            <th data-field="remaining_qty" data-align="center" class="text-center" style="width: 10%;">Remaining</th>
                        <?php elseif ($qtyColumns === 'lpo'): ?>
                            <th data-field="ordered_qty" data-align="center" class="text-center" style="width: 9%;">Ordered</th>
                            <th data-field="received_qty" data-align="center" class="text-center" style="width: 9%;">Received</th>
                        <?php else: ?>
                            <th data-field="qty" data-align="center" class="text-center" style="width: 9%;"><?= lang('Sales.quantity') ?></th>
                        <?php endif; ?>
                        <?php if ($showPrices): ?>
                            <th data-field="price" data-align="right" class="text-right" style="width: 13%;"><?= lang('Sales.price') ?></th>
                            <?php if ($showDiscount): ?>
                                <th data-field="discount" data-align="right" class="text-right" style="width: 10%;"><?= lang('Sales.discount') ?></th>
                            <?php endif; ?>
                            <?php if ($showTax): ?>
                                <th data-field="tax" data-align="right" class="text-right" style="width: 10%;">Tax</th>
                            <?php endif; ?>
                            <th data-field="total" data-align="right" class="text-right" style="width: 14%;"><?= lang('Sales.total') ?></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doc['items'] ?? [] as $idx => $item): ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <?php if ($showSku): ?>
                                <td><code><?= esc((string) ($item['sku'] ?? '-')) ?></code></td>
                            <?php endif; ?>
                            <td>
                                <strong><?= esc((string) ($item['name'] ?? '')) ?></strong>
                                <?php if (! empty($item['description']) && $item['description'] !== ($item['name'] ?? '')): ?>
                                    <div class="text-muted small"><?= nl2br(esc((string) $item['description'])) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($item['meta'])): ?>
                                    <div class="text-muted small"><?= esc((string) $item['meta']) ?></div>
                                <?php endif; ?>
                            </td>
                            <?php if ($qtyColumns === 'delivery'): ?>
                                <td class="text-center"><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? '0'))) ?></td>
                                <td class="text-center"><strong><?= esc((string) ($item['delivered_qty'] ?? ($item['qty'] ?? '0'))) ?></strong></td>
                                <td class="text-center"><?= esc((string) ($item['remaining_qty'] ?? '0')) ?></td>
                            <?php elseif ($qtyColumns === 'lpo'): ?>
                                <td class="text-center"><strong><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? '0'))) ?></strong></td>
                                <td class="text-center"><?= esc((string) ($item['delivered_qty'] ?? '0')) ?></td>
                            <?php else: ?>
                                <td class="text-center"><?= esc((string) ($item['qty'] ?? '1')) ?></td>
                            <?php endif; ?>
                            <?php if ($showPrices): ?>
                                <td class="text-right"><?= esc((string) ($item['price'] ?? '')) ?></td>
                                <?php if ($showDiscount): ?>
                                    <td class="text-right"><?= esc((string) ($item['discount'] ?? '-')) ?></td>
                                <?php endif; ?>
                                <?php if ($showTax): ?>
                                    <td class="text-right"><?= esc((string) ($item['tax'] ?? '-')) ?></td>
                                <?php endif; ?>
                                <td class="text-right"><strong><?= esc((string) ($item['total'] ?? '')) ?></strong></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="row ospos-doc-keep-together">
            <div class="col-sm-6">
                <?php if (! empty($doc['bank_details'])): ?>
                    <p class="small">
                        <strong><?= lang('Sales.quote_payment_details') ?>:</strong><br>
                        <?= nl2br(esc((string) $doc['bank_details'])) ?>
                    </p>
                <?php endif; ?>
                <?php if (! empty($doc['comments'])): ?>
                    <p class="small">
                        <strong><?= lang('Common.comments') ?>:</strong><br>
                        <?= nl2br(esc((string) $doc['comments'])) ?>
                    </p>
                <?php endif; ?>
                <?php if (! empty($doc['terms'])): ?>
                    <p class="small text-muted">
                        <strong><?= lang('Sales.quote_terms_and_conditions') ?>:</strong><br>
                        <?= nl2br(esc((string) $doc['terms'])) ?>
                    </p>
                <?php endif; ?>
                <?php if (! empty($doc['barcode_html'])): ?>
                    <div style="margin-top: 8px;">
                        <?= $doc['barcode_html'] ?>
                        <?php if (! empty($doc['barcode_label'])): ?>
                            <div class="small text-muted"><?= esc((string) $doc['barcode_label']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-sm-6">
                <?php if (! empty($doc['totals'])): ?>
                    <table class="table table-bordered table-condensed" style="margin-bottom: 0;">
                        <tbody>
                            <?php foreach ($doc['totals'] as $row): ?>
                                <?php $isGrand = ! empty($row['is_grand']); ?>
                                <tr class="<?= $isGrand ? 'active' : '' ?>">
                                    <td><?= $isGrand ? '<strong>' . esc((string) $row['label']) . '</strong>' : esc((string) $row['label']) ?></td>
                                    <td class="text-right"><?= $isGrand ? '<strong>' . esc((string) $row['value']) . '</strong>' : esc((string) $row['value']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! empty($doc['signatures'])): ?>
            <?php $colSize = max(3, (int) floor(12 / count($doc['signatures']))); ?>
            <div class="row ospos-doc-keep-together" style="margin-top: 24px;">
                <?php foreach ($doc['signatures'] as $sig): ?>
                    <div class="col-xs-<?= $colSize ?>">
                        <div style="border-top: 1px solid #cccccc; padding-top: 6px; margin-top: 26px;">
                            <div class="small"><strong><?= esc((string) $sig['role']) ?></strong></div>
                            <?php if (! empty($sig['name'])): ?>
                                <div class="small"><?= esc((string) $sig['name']) ?></div>
                            <?php endif; ?>
                            <div class="small text-muted"><?= esc((string) ($sig['caption'] ?? 'Signature & Date')) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        const $docTable = $('#<?= esc($domTableId, 'js') ?>');
        if ($docTable.length && typeof $docTable.bootstrapTable === 'function') {
            $docTable.bootstrapTable({
                classes: 'table table-bordered table-striped table-condensed',
                pagination: false,
                search: false,
                sortable: false,
                showColumns: false,
                showExport: true,
                exportDataType: 'all',
                exportTypes: ['csv', 'excel', 'pdf'],
                exportOptions: {
                    fileName: '<?= esc($exportBaseName, 'js') ?>'
                },
                iconsPrefix: 'glyphicon',
                iconSize: 'sm',
                escape: false
            });
        }
    });
</script>
