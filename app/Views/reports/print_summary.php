<?php

$columns = [];

foreach ($headers as $header) {
    $field = array_key_first($header);
    if ($showFinancialColumns || ! in_array($field, ['cost', 'profit'], true)) {
        $columns[$field] = $header[$field];
    }
}
$totals = array_intersect_key($summary_data ?? [], $columns);
?>
<!doctype html>
<html lang="<?= esc(current_language_code(), 'attr') ?>">
<head>
    <meta charset="utf-8">
    <title><?= esc($title) ?></title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { margin: 0; color: #202630; font: 11px/1.4 "DejaVu Sans", sans-serif; }
        h1 { font-size: 22px; margin: 0; }
        .company { margin: 4px 0 0; font-size: 12px; font-weight: bold; }
        .period { margin: 4px 0 0; }
        .logo { float: right; max-width: 110px; max-height: 55px; }
        .filters { padding: 8px 0; margin: 9px 0 12px; border-top: 1px solid #c9c0c8; color: #545057; }
        .filters span { margin-right: 20px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { padding: 6px 7px; border-bottom: 1px solid #dce0e4; text-align: right; }
        thead th { background-color: #eee9ee; border-bottom: 2px solid #716372; font-weight: bold; }
        th:first-child, td:first-child { text-align: left; }
        .report-total th, .report-total td { border-top: 2px solid #716372; background-color: #eee9ee; font-weight: bold; }
        .print-action { margin-bottom: 16px; }
        @media screen { body { max-width: 1040px; margin: 28px auto; padding: 0 16px; } }
        @media print {
            body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .print-action { display: none; }
        }
    </style>
</head>
<body>
    <?php if ($showPrintButton): ?>
        <div class="print-action"><button type="button" onclick="window.print()">Print report</button></div>
    <?php endif; ?>
    <?php if ($companyLogo !== ''): ?>
        <img class="logo" src="<?= esc($companyLogo) ?>" alt="">
    <?php endif; ?>
    <h1><?= esc($title) ?></h1>
    <div class="company"><?= esc($company) ?></div>
    <p class="period"><?= esc($subtitle) ?></p>
    <div class="filters">
        <?php foreach ($report_filters as $label => $value): ?>
            <?php if ($value !== ''): ?>
                <span><strong><?= esc($label) ?></strong> <?= esc($value) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <table>
        <thead>
            <tr>
                <?php foreach ($columns as $label): ?>
                    <th scope="col"><?= esc($label) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
                <tr>
                    <?php foreach ($columns as $field => $label): ?>
                        <td><?= esc($row[$field] ?? '') ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($data === []): ?>
                <tr><td colspan="<?= count($columns) ?>">No results for the selected filters.</td></tr>
            <?php elseif ($totals !== []): ?>
                <tr class="report-total">
                    <th scope="row">Total</th>
                    <?php foreach (array_slice($columns, 1, null, true) as $field => $label): ?>
                        <td><?= isset($totals[$field]) ? esc(to_currency($totals[$field])) : '' ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php if (isset($comparison)): ?>
        <?= view('reports/period_comparison', [
            'current'          => $summary_data,
            'previous'         => $comparison,
            'comparisonPeriod' => $comparisonPeriod,
        ]) ?>
    <?php endif; ?>
</body>
</html>
