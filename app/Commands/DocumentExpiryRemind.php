<?php

namespace App\Commands;

use App\Models\Document;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class DocumentExpiryRemind extends BaseCommand
{
    protected $group       = 'Documents';
    protected $name        = 'documents:remind-expiry';
    protected $description = 'Send expiry reminders and flag expired documents across organizations.';
    protected $usage       = 'documents:remind-expiry [--org <organization_id>]';
    protected $options     = [
        '--org' => 'Limit expiry reminder sweep to a single organization ID.',
    ];

    public function run(array $params): void
    {
        $db            = Database::connect();
        $documentModel = new Document($db);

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

        $totalSent = 0;

        foreach ($orgIds as $orgId) {
            $sent  = $documentModel->processExpiryReminders($orgId);
            $count = count($sent);
            $totalSent += $count;
            if ($count > 0) {
                CLI::write("Organization #{$orgId}: dispatched {$count} expiry reminder(s).", 'yellow');
            }
        }

        CLI::write("Document expiry reminder sweep complete. Total dispatched: {$totalSent}.", 'green');
    }
}
