<?php

namespace App\Libraries;

use App\Models\AccountingModel;
use App\Models\AuditLog;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class AccountingPeriodService
{
    private BaseConnection $db;
    private AccountingPostingService $posting;

    public function __construct(?BaseConnection $db = null, ?AccountingPostingService $posting = null)
    {
        $this->db      = $db ?? Database::connect();
        $this->posting = $posting ?? new AccountingPostingService($this->db);
    }

    public function getAccountingPeriods(int $organizationId): array
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return [];
        }

        return $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->orderBy('start_date', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function saveAccountingPeriod(int $organizationId, array $data): false|int
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return false;
        }

        $code  = strtoupper(trim((string) ($data['period_code'] ?? '')));
        $name  = trim((string) ($data['name'] ?? ''));
        $start = trim((string) ($data['start_date'] ?? ''));
        $end   = trim((string) ($data['end_date'] ?? ''));
        $fy    = (int) ($data['fiscal_year'] ?? (int) substr($start, 0, 4));
        if ($code === '' || $name === '' || $start === '' || $end === '' || $end < $start) {
            return false;
        }

        $existing = $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->where('period_code', $code)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return (int) $existing['period_id'];
        }

        $inserted = $this->db->table('accounting_periods')->insert([
            'organization_id' => $organizationId,
            'fiscal_year'     => $fy,
            'period_code'     => $code,
            'name'            => mb_substr($name, 0, 100),
            'start_date'      => $start,
            'end_date'        => $end,
            'is_year_end'     => ! empty($data['is_year_end']) ? 1 : 0,
            'status'          => 'open',
            'notes'           => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function closeAccountingPeriod(int $organizationId, int $periodId, int $actorId, bool $closeToRetainedEarnings = false): array
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return ['success' => false, 'message' => 'Accounting periods table unavailable.'];
        }

        $period = $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->where('period_id', $periodId)
            ->get()
            ->getRowArray();
        if ($period === null || in_array($period['status'], ['closed', 'locked'], true)) {
            return ['success' => false, 'message' => 'Period is invalid or already closed.'];
        }

        if ($this->db->tableExists('journal_entries') && $this->db->tableExists('journal_entry_lines')) {
            $linesTable = $this->db->prefixTable('journal_entry_lines');
            $tbRow      = $this->db->table('journal_entry_lines')
                ->select("SUM({$linesTable}.debit) AS total_debit, SUM({$linesTable}.credit) AS total_credit", false)
                ->join('journal_entries', 'journal_entries.journal_entry_id = journal_entry_lines.journal_entry_id')
                ->where('journal_entries.organization_id', $organizationId)
                ->where('journal_entries.entry_date >=', $period['start_date'])
                ->where('journal_entries.entry_date <=', $period['end_date'])
                ->get()
                ->getRowArray();
            $imbalance = abs((float) ($tbRow['total_debit'] ?? 0) - (float) ($tbRow['total_credit'] ?? 0));
            if ($imbalance > 0.01) {
                return ['success' => false, 'message' => 'Cannot close period: Trial Balance is out of balance by ' . number_format($imbalance, 2) . '.'];
            }
        }

        $draftJournals = $this->db->table('journal_entries')
            ->where('status', 'draft')
            ->where('entry_date >=', $period['start_date'])
            ->where('entry_date <=', $period['end_date'])
            ->countAllResults();
        if ($draftJournals > 0) {
            return ['success' => false, 'message' => 'Cannot close period with unposted draft journal entries.'];
        }

        $closingEntryId = null;
        $netIncome      = 0.0;

        if ($closeToRetainedEarnings) {
            $pl         = (new AccountingModel($this->db))->getLedgerProfitLoss($organizationId, $period['start_date'], $period['end_date']);
            $netIncome  = round((float) $pl['net_profit'], 4);
            $retainedId = $this->posting->ensureAccount($organizationId, '3000', 'Owner Equity & Retained Earnings', 'equity', 'credit');
            $lines      = [];

            foreach ($pl['revenue_lines'] as $r) {
                $bal = round((float) $r['amount'], 4);
                if (abs($bal) > 0.001) {
                    $lines[] = [
                        'account_id' => (int) $r['account_id'],
                        'debit'      => $bal > 0 ? $bal : 0,
                        'credit'     => $bal < 0 ? abs($bal) : 0,
                        'memo'       => 'Close revenue ' . $period['period_code'],
                    ];
                }
            }

            foreach ($pl['expense_lines'] as $e) {
                $bal = round((float) $e['amount'], 4);
                if (abs($bal) > 0.001) {
                    $lines[] = [
                        'account_id' => (int) $e['account_id'],
                        'debit'      => $bal < 0 ? abs($bal) : 0,
                        'credit'     => $bal > 0 ? $bal : 0,
                        'memo'       => 'Close expense ' . $period['period_code'],
                    ];
                }
            }

            if ($lines !== [] && abs($netIncome) > 0.001) {
                $lines[] = [
                    'account_id' => $retainedId,
                    'debit'      => $netIncome < 0 ? abs($netIncome) : 0,
                    'credit'     => $netIncome > 0 ? $netIncome : 0,
                    'memo'       => 'Transfer net income to Retained Earnings (' . $period['period_code'] . ')',
                ];
                $je = $this->posting->postBalancedJournal([
                    'organization_id' => $organizationId,
                    'entry_date'      => $period['end_date'],
                    'description'     => 'Period Closing Entry ' . $period['period_code'],
                    'reference'       => 'CLOSE-' . $period['period_code'],
                    'entry_type'      => 'closing',
                    'source_type'     => 'period_close',
                    'source_id'       => $periodId,
                    'ignore_lock'     => true,
                    'created_by'      => $actorId,
                    'lines'           => $lines,
                ]);
                if ($je > 0) {
                    $closingEntryId = $je;
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('accounting_periods')->where('period_id', $periodId)->update([
            'status'                   => 'closed',
            'closing_journal_entry_id' => $closingEntryId,
            'net_income_closed'        => $netIncome,
            'closed_by'                => $actorId,
            'closed_at'                => $now,
        ]);

        (new AccountingModel($this->db))->setLockDate($period['end_date']);
        if ($this->db->tableExists('audit_logs')) {
            model(AuditLog::class)->record($organizationId, $actorId, 'accounting_period_closed', 'accounting_period', $periodId, null, [
                'period_code'      => $period['period_code'],
                'closing_entry_id' => $closingEntryId,
                'net_income'       => $netIncome,
            ]);
        }

        return ['success' => true, 'closing_entry_id' => $closingEntryId, 'net_income' => $netIncome];
    }
}
