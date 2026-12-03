<?php
/**
 * @var object               $personInfo
 * @var array<string, mixed> $normalized
 * @var array<string, mixed> $activity
 * @var array<string, mixed> $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$employeeId = (int) ($personInfo->person_id ?? ($normalized['person_id'] ?? 0));
$doc        = EnterpriseDocumentBuilder::fromEmployeeProfile(
    $personInfo,
    $normalized,
    $activity,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('employees/pdf/' . $employeeId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('employees/view/' . $employeeId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Edit Employee
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('employees/view/' . $employeeId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Profile
</a>
<a href="<?= site_url('employees') ?>" class="btn btn-default btn-sm">Employees Directory</a>
<?php
$mobileActionsHtml = ob_get_clean();

echo view('partial/doc_templates/bootstrap_document', [
    'doc'                 => $doc,
    'breadcrumbParent'    => 'Employees',
    'breadcrumbParentUrl' => site_url('employees'),
    'breadcrumbCurrent'   => (string) ($normalized['reference'] ?? ($doc['number'] ?? 'Dossier')),
    'backUrl'             => site_url('employees'),
    'actionsHtml'         => $actionsHtml,
    'mobileActionsHtml'   => $mobileActionsHtml,
    'mobileTitle'         => (string) ($doc['title'] ?? 'Employee Profile'),
]);
