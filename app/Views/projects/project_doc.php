<?php
/**
 * @var array<string, mixed>       $project
 * @var list<array<string, mixed>> $wbsTasks
 * @var list<array<string, mixed>> $timesheets
 * @var list<array<string, mixed>> $expenses
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

$projectId = (int) ($project['project_id'] ?? 0);
$doc       = EnterpriseDocumentBuilder::fromProjectProfile(
    $project,
    $wbsTasks,
    $timesheets,
    $expenses,
    $config ?? null,
);

ob_start();
?>
<a href="<?= site_url('projects/pdf/' . $projectId) ?>" target="_blank" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a href="<?= site_url('projects/view/' . $projectId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Project
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a href="<?= site_url('projects/view/' . $projectId) ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Back to Project
</a>
<a href="<?= site_url('projects') ?>" class="btn btn-default btn-sm">Portfolio</a>
<?php
$mobileActionsHtml = ob_get_clean();

echo view('partial/doc_templates/bootstrap_document', [
    'doc'                 => $doc,
    'breadcrumbParent'    => 'Projects',
    'breadcrumbParentUrl' => site_url('projects'),
    'breadcrumbCurrent'   => (string) ($project['project_number'] ?? ($doc['number'] ?? 'Dossier')),
    'backUrl'             => site_url('projects'),
    'actionsHtml'         => $actionsHtml,
    'mobileActionsHtml'   => $mobileActionsHtml,
    'mobileTitle'         => (string) ($doc['title'] ?? 'Project Dossier'),
]);
