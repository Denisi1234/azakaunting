<?php
/**
 * @var array<string, mixed>       $runData
 * @var list<array<string, mixed>> $items
 * @var float                      $sumBasic
 * @var float                      $sumAllowances
 * @var float                      $sumDeductions
 * @var float                      $sumNet
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$runId = (int) ($runData['payroll_run_id'] ?? 0);
$doc   = EnterpriseDocumentBuilder::fromPayRun(
    $runData,
    $items,
    (float) $sumBasic,
    (float) $sumAllowances,
    (float) $sumDeductions,
    (float) $sumNet,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('payroll/runPdf/' . $runId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('payroll/items/' . $runId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Open Pay Run
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('payroll/items/' . $runId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('layers', 14) ?> Manage Payslips
</a>
<a href="<?= site_url('payroll/runs') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> All Pay Runs
</a>
<a href="<?= site_url('payroll/report') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('bar-chart', 14) ?> Payroll Summary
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
    'pdfUrl'             => site_url('payroll/runPdf/' . $runId),
    'backUrl'            => site_url('payroll/items/' . $runId),
    'backLabel'          => 'Pay Run',
    'tableId'            => 'payroll_run_doc_table',
    'exportFileName'     => $doc['number'] ?: 'pay-run',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
