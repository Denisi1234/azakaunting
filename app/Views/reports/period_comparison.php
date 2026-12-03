<?php
$currentTotal  = (float) ($current['total'] ?? 0);
$previousTotal = (float) ($previous['total'] ?? 0);
$change        = $currentTotal - $previousTotal;
?>
<table class="table table-condensed" id="report-period-comparison">
    <caption>Previous period comparison · <?= esc($comparisonPeriod) ?></caption>
    <thead><tr>
        <th scope="col">Measure</th><th scope="col">Current period</th><th scope="col">Previous period</th><th scope="col">Difference</th><th scope="col">Change</th>
    </tr></thead>
    <tbody><tr>
        <th scope="row">Sales total</th>
        <td data-t="n" data-v="<?= esc($currentTotal) ?>"><?= esc(to_currency($currentTotal)) ?></td>
        <td data-t="n" data-v="<?= esc($previousTotal) ?>"><?= esc(to_currency($previousTotal)) ?></td>
        <td data-t="n" data-v="<?= esc($change) ?>"><?= esc(to_currency($change)) ?></td>
        <td><?= $previousTotal === 0.0 ? '—' : esc(number_format(100 * $change / abs($previousTotal), 1) . '%') ?></td>
    </tr></tbody>
</table>
