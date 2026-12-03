<?php
/**
 * @var list<array<string, mixed>> $runs
 * @var array<string, int>         $counts
 * @var float                      $totalPaidNet
 * @var float                      $totalPendingNet
 * @var float                      $sumGross
 * @var float                      $sumNet
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$doc = EnterpriseDocumentBuilder::fromPayrollReport(
    $runs,
    $counts,
    (float) $totalPaidNet,
    (float) $totalPendingNet,
    (float) $sumGross,
    (float) $sumNet,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('payroll/reportPdf') ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('payroll/report') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('bar-chart', 14) ?> Back to Summary
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('payroll/runs') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('layers', 14) ?> All Pay Runs
</a>
<a href="<?= site_url('payroll/payslips') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('file-text', 14) ?> All Payslips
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
    'pdfUrl'             => site_url('payroll/reportPdf'),
    'backUrl'            => site_url('payroll/report'),
    'backLabel'          => 'Summary',
    'tableId'            => 'payroll_report_doc_table',
    'exportFileName'     => $doc['number'] ?: 'payroll-summary',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
