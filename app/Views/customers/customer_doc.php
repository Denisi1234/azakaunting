<?php
/**
 * @var object                     $personInfo
 * @var array<string, mixed>       $normalized
 * @var list<array<string, mixed>> $outstandingSales
 * @var object|null                $stats
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$customerId = (int) ($personInfo->person_id ?? ($normalized['person_id'] ?? 0));
$doc        = EnterpriseDocumentBuilder::fromCustomerProfile(
    $personInfo,
    $normalized,
    $outstandingSales,
    $stats,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('customers/pdf/' . $customerId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('customers/view/' . $customerId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Edit Customer
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('customers/view/' . $customerId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Profile
</a>
<a href="<?= site_url('accounting/customerStatement/' . $customerId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('file-text', 14) ?> Full Ledger Statement
</a>
<a href="<?= site_url('customers') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> All Customers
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
    'pdfUrl'             => site_url('customers/pdf/' . $customerId),
    'backUrl'            => site_url('customers/view/' . $customerId),
    'backLabel'          => 'Customer',
    'tableId'            => 'customer_profile_doc_table',
    'exportFileName'     => $doc['number'] ?: 'customer-profile',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
