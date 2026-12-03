<?php
/**
 * @var array<string, mixed> $statement
 * @var string               $start_date
 * @var string               $end_date
 * @var array<string, mixed> $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$customerId = (int) ($statement['customer']['person_id'] ?? 0);
$doc        = EnterpriseDocumentBuilder::fromCustomerStatement($statement, $start_date, $end_date, $config ?? null);
$pdfUrl     = site_url('accounting/customerStatementPdf/' . $customerId)
    . '?start_date=' . rawurlencode($start_date)
    . '&end_date=' . rawurlencode($end_date);

ob_start();
?>
<a href="<?= esc($pdfUrl, 'attr') ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('customers/view/' . $customerId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('user', 14) ?> Customer Profile
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<?= form_open('accounting/customerStatement/' . $customerId, ['method' => 'get', 'style' => 'display:flex; flex-direction:column; gap:6px; padding-bottom:8px; border-bottom:1px solid var(--aza-border, #e5e7eb);']) ?>
    <div style="font-size:11px; font-weight:600; color:var(--aza-ink-muted, #6b7280); text-transform:uppercase; letter-spacing:0.04em;">Statement Period</div>
    <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date, 'attr') ?>" aria-label="Start date">
    <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date, 'attr') ?>" aria-label="End date">
    <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Update Range</button>
<?= form_close() ?>
<a href="<?= site_url('customers/view/' . $customerId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('user', 14) ?> Customer Profile
</a>
<a href="<?= site_url('accounting/accountsReceivable') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('list', 14) ?> All Receivables
</a>
<a href="<?= site_url('customers') ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('users', 14) ?> All Customers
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
    'pdfUrl'             => $pdfUrl,
    'backUrl'            => site_url('accounting/accountsReceivable'),
    'backLabel'          => 'Receivables',
    'tableId'            => 'customer_statement_doc_table',
    'exportFileName'     => $doc['number'] ?: 'customer-statement',
    'usePrintDoc'        => true,
]) ?>
<?= view('partial/footer') ?>
