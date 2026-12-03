<?php
/**
 * @var object               $item
 * @var array<string, mixed> $slip
 * @var array<string, mixed> $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$itemId = (int) ($item->payroll_item_id ?? ($slip['payroll_item_id'] ?? 0));
$runId  = (int) ($item->payroll_run_id ?? ($slip['payroll_run_id'] ?? 0));
$empId  = (int) ($item->employee_id ?? ($slip['employee_id'] ?? 0));
$doc    = EnterpriseDocumentBuilder::fromPayslip($item, $slip, $config ?? null);

ob_start();
?>
<a href="<?= site_url('payroll/payslipPdf/' . $itemId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('payroll/payslip/' . $itemId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Edit Payslip
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('payroll/payslip/' . $itemId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Payslip
</a>
<?php if ($runId > 0): ?>
    <a href="<?= site_url('payroll/items/' . $runId) ?>" class="btn btn-default btn-sm">
        <?= AzaIcons::ui('layers', 14) ?> Open Pay Run
    </a>
<?php endif; ?>
<?php if ($empId > 0): ?>
    <a href="<?= site_url('salary_structures/view/' . $empId) ?>" class="btn btn-default btn-sm">
        <?= AzaIcons::ui('user', 14) ?> Salary Structure
    </a>
<?php endif; ?>
<a href="<?= site_url('payroll/payslips') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> All Payslips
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
    'pdfUrl'             => site_url('payroll/payslipPdf/' . $itemId),
    'backUrl'            => site_url('payroll/payslip/' . $itemId),
    'backLabel'          => 'Payslip',
    'tableId'            => 'payroll_payslip_doc_table',
    'exportFileName'     => $doc['number'] ?: 'payslip',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
