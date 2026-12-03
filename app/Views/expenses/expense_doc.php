<?php
/**
 * @var object               $expenseInfo
 * @var array<string, mixed> $normalized
 * @var array<string, mixed> $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$expenseId = (int) ($expenseInfo->expense_id ?? ($normalized['expense_id'] ?? 0));
$doc       = EnterpriseDocumentBuilder::fromExpense($expenseInfo, $normalized, $config ?? null);

ob_start();
?>
<a href="<?= site_url('expenses/pdf/' . $expenseId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('expenses/view/' . $expenseId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Edit Expense
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('expenses/view/' . $expenseId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Expense
</a>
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
    'pdfUrl'             => site_url('expenses/pdf/' . $expenseId),
    'backUrl'            => site_url('expenses/view/' . $expenseId),
    'backLabel'          => 'Expense',
    'tableId'            => 'expense_voucher_doc_table',
    'exportFileName'     => $doc['number'] ?: 'expense-voucher',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
