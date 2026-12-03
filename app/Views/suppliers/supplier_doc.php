<?php
/**
 * @var object                     $personInfo
 * @var array<string, mixed>       $normalized
 * @var list<array<string, mixed>> $recentActivity
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$supplierId = (int) ($personInfo->person_id ?? ($normalized['person_id'] ?? 0));
$doc        = EnterpriseDocumentBuilder::fromSupplierProfile(
    $personInfo,
    $normalized,
    $recentActivity,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('suppliers/pdf/' . $supplierId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('suppliers/view/' . $supplierId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Edit Supplier
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('suppliers/view/' . $supplierId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Profile
</a>
<a href="<?= site_url('accounting/accountsPayable') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('file-text', 14) ?> Accounts Payable
</a>
<a href="<?= site_url('suppliers') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> All Suppliers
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
    'pdfUrl'             => site_url('suppliers/pdf/' . $supplierId),
    'backUrl'            => site_url('suppliers/view/' . $supplierId),
    'backLabel'          => 'Supplier',
    'tableId'            => 'supplier_profile_doc_table',
    'exportFileName'     => $doc['number'] ?: 'supplier-profile',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
