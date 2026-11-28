<?php

namespace App\Commands;

use App\Libraries\ApprovalWorkflowService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class WorkflowEscalate extends BaseCommand
{
    protected $group       = 'Workflow';
    protected $name        = 'workflow:escalate';
    protected $description = 'Escalate overdue approval workflow steps whose SLA deadlines have passed.';
    protected $usage       = 'workflow:escalate [--org <organization_id>]';
    protected $options     = [
        '--org' => 'Limit escalation sweep to a single organization ID.',
    ];

    public function run(array $params): void
    {
        $db              = Database::connect();
        $workflowService = new ApprovalWorkflowService($db);

        $orgOption = CLI::getOption('org');
        $orgIds    = [];

        if ($orgOption !== null && (int) $orgOption > 0) {
            $orgIds[] = (int) $orgOption;
        } elseif ($db->tableExists('organizations')) {
            $rows = $db->table('organizations')
                ->select('organization_id')
                ->whereIn('status', ['active', 'trial'])
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $orgIds[] = (int) $row['organization_id'];
            }
        } else {
            $orgIds[] = 1;
        }

        $totalEscalated = 0;

        foreach ($orgIds as $orgId) {
            $escalated = $workflowService->escalateOverdueSteps($orgId);
            $count     = count($escalated);
            $totalEscalated += $count;
            if ($count > 0) {
                CLI::write("Organization #{$orgId}: escalated {$count} overdue workflow step(s).", 'yellow');
            }
        }

        CLI::write("Workflow escalation sweep complete. Total escalated: {$totalEscalated}.", 'green');
    }
}
