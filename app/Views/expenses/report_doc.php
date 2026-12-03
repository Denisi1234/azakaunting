<?php
/**
 * @var list<array<string, mixed>> $expenses
 * @var array<string, mixed>       $counts
 * @var float                      $sumNet
 * @var float                      $sumTax
 * @var float                      $sumTotal
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$doc = EnterpriseDocumentBuilder::fromExpensesReport(
    $expenses,
    $counts,
    (float) $sumNet,
    (float) $sumTax,
    (float) $sumTotal,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('expenses/reportPdf') ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('expenses') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> Back to Expenses
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('expenses') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> All Expenses
</a>
<a href="<?= site_url('expenses/report') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('bar-chart', 14) ?> Expense Analysis
</a>
<?php
$sidebarActionsHtml = ob_get_clean();
?>

<?= view('partial/header') ?>
<?= view('partial/print_receipt', ['print_after_sale' => false, 'selected_printer' => 'invoice_printer']) ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'                => $doc,
    'actionsHtml'        => $actionsHtml,
    'sidebarActionsHtml' => $sidebarActionsHtml,
    'pdfUrl'             => site_url('expenses/reportPdf'),
    'backUrl'            => site_url('expenses'),
    'backLabel'          => 'Expenses',
    'tableId'            => 'expense_register_doc_table',
    'exportFileName'     => $doc['number'] ?: 'expense-register',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
