<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class ExpenseWorkspaceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function formatExpenseReference(int $expenseId, ?string $date = null): string
    {
        $ts   = ($date !== null && $date !== '') ? strtotime($date) : false;
        $year = $ts !== false ? date('Y', $ts) : date('Y');

        return sprintf('EXP/%s/%04d', $year, max(0, $expenseId));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeExpenseRow(array $row): array
    {
        $expenseId   = (int) ($row['expense_id'] ?? 0);
        $dateRaw     = (string) ($row['date'] ?? '');
        $dateTs      = $dateRaw !== '' ? strtotime($dateRaw) : false;
        $amount      = round((float) ($row['amount'] ?? 0.0), 2);
        $taxAmount   = round((float) ($row['tax_amount'] ?? 0.0), 2);
        $totalAmount = round($amount + $taxAmount, 2);
        $isDeleted   = (int) ($row['deleted'] ?? 0) === 1;
        $rawApproval = strtolower(trim((string) ($row['approval_status'] ?? 'approved')));

        if ($isDeleted) {
            $statusKey   = 'deleted';
            $statusLabel = 'Deleted';
            $statusTone  = 'cancelled';
        } elseif ($rawApproval === 'pending_approval') {
            $statusKey   = 'pending_approval';
            $statusLabel = 'Pending Approval';
            $statusTone  = 'warning';
        } elseif ($rawApproval === 'rejected') {
            $statusKey   = 'rejected';
            $statusLabel = 'Rejected';
            $statusTone  = 'danger';
        } else {
            $statusKey   = 'approved';
            $statusLabel = 'Approved';
            $statusTone  = 'done';
        }

        $empName = trim(((string) ($row['first_name'] ?? '')) . ' ' . ((string) ($row['last_name'] ?? '')));
        if ($empName === '') {
            $empName = 'Staff';
        }

        $description  = trim((string) ($row['description'] ?? ''));
        $categoryName = trim((string) ($row['category_name'] ?? ''));
        if ($categoryName === '') {
            $categoryName = 'General';
        }

        $title = $description !== '' ? $description : $categoryName;

        return [
            'expense_id'          => $expenseId,
            'reference'           => self::formatExpenseReference($expenseId, $dateRaw),
            'date'                => $dateRaw,
            'date_label'          => $dateTs !== false ? date('M j, Y', $dateTs) : '—',
            'date_short'          => $dateTs !== false ? date('Y-m-d H:i', $dateTs) : '',
            'title'               => $title,
            'description'         => $description,
            'expense_category_id' => (int) ($row['expense_category_id'] ?? 0),
            'category_name'       => $categoryName,
            'supplier_id'         => (int) ($row['supplier_id'] ?? 0),
            'supplier_name'       => trim((string) ($row['supplier_name'] ?? '')),
            'supplier_tax_code'   => trim((string) ($row['supplier_tax_code'] ?? '')),
            'employee_id'         => (int) ($row['employee_id'] ?? 0),
            'employee_name'       => $empName,
            'payment_type'        => trim((string) ($row['payment_type'] ?? 'Cash')) ?: 'Cash',
            'amount'              => $amount,
            'tax_amount'          => $taxAmount,
            'total_amount'        => $totalAmount,
            'approval_status'     => $statusKey,
            'status_label'        => $statusLabel,
            'status_tone'         => $statusTone,
            'deleted'             => $isDeleted,
            'department_id'       => (int) ($row['department_id'] ?? 0),
            'department_name'     => trim((string) ($row['department_name'] ?? '')),
            'cost_centre_id'      => (int) ($row['cost_centre_id'] ?? 0),
            'cost_centre_name'    => trim((string) ($row['cost_centre_name'] ?? '')),
            'cash_account_id'     => (int) ($row['cash_account_id'] ?? 0),
            'journal_entry_id'    => (int) ($row['journal_entry_id'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeCategoryRow(array $row): array
    {
        return [
            'expense_category_id'  => (int) ($row['expense_category_id'] ?? 0),
            'category_name'        => trim((string) ($row['category_name'] ?? 'Uncategorized')) ?: 'Uncategorized',
            'category_description' => trim((string) ($row['category_description'] ?? '')),
            'expenses_count'       => (int) ($row['expenses_count'] ?? 0),
            'total_spent'          => round((float) ($row['total_spent'] ?? 0.0), 2),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getWorkspaceData(
        int $orgId,
        array $filters = [],
        int $page = 1,
        int $perPage = 30,
    ): array {
        $allActive = $this->fetchExpenses($orgId, false);
        $deleted   = $this->fetchExpenses($orgId, true);

        $counts = [
            'all'              => count($allActive),
            'approved'         => 0,
            'pending_approval' => 0,
            'rejected'         => 0,
            'deleted'          => count($deleted),
            'total_spend'      => 0.0,
            'total_tax'        => 0.0,
            'pending_spend'    => 0.0,
        ];

        foreach ($allActive as $row) {
            if ($row['approval_status'] === 'pending_approval') {
                $counts['pending_approval']++;
                $counts['pending_spend'] += (float) $row['total_amount'];
            } elseif ($row['approval_status'] === 'rejected') {
                $counts['rejected']++;
            } else {
                $counts['approved']++;
            }
            $counts['total_spend'] += (float) $row['total_amount'];
            $counts['total_tax'] += (float) $row['tax_amount'];
        }
        $counts['total_spend']   = round($counts['total_spend'], 2);
        $counts['total_tax']     = round($counts['total_tax'], 2);
        $counts['pending_spend'] = round($counts['pending_spend'], 2);

        $statusFilter  = strtolower(trim((string) ($filters['status'] ?? '')));
        $paymentFilter = strtolower(trim((string) ($filters['payment'] ?? '')));
        $categoryId    = (int) ($filters['category_id'] ?? 0);
        $periodKey     = trim((string) ($filters['period'] ?? 'all'));
        $searchQuery   = strtolower(trim((string) ($filters['q'] ?? '')));

        $periodStart = '';
        $periodEnd   = '';
        if ($periodKey === 'last_7') {
            $periodStart = date('Y-m-d', strtotime('-6 days'));
            $periodEnd   = date('Y-m-d');
        } elseif ($periodKey === 'last_30') {
            $periodStart = date('Y-m-d', strtotime('-29 days'));
            $periodEnd   = date('Y-m-d');
        } elseif ($periodKey === 'month_to_date') {
            $periodStart = date('Y-m-01');
            $periodEnd   = date('Y-m-t');
        } elseif (! empty($filters['start_date']) || ! empty($filters['end_date'])) {
            $periodStart = substr((string) ($filters['start_date'] ?? ''), 0, 10);
            $periodEnd   = substr((string) ($filters['end_date'] ?? ''), 0, 10);
        }

        $sourceRows = $statusFilter === 'deleted' ? $deleted : $allActive;

        $filtered = array_values(array_filter($sourceRows, static function (array $row) use (
            $statusFilter,
            $paymentFilter,
            $categoryId,
            $periodStart,
            $periodEnd,
            $searchQuery,
        ): bool {
            if ($statusFilter !== '' && $statusFilter !== 'all' && $statusFilter !== 'deleted' && $row['approval_status'] !== $statusFilter) {
                return false;
            }

            if ($paymentFilter !== '' && ! str_contains(strtolower($row['payment_type']), $paymentFilter)) {
                return false;
            }

            if ($categoryId > 0 && (int) $row['expense_category_id'] !== $categoryId) {
                return false;
            }

            $rowDate = substr((string) $row['date'], 0, 10);
            if ($periodStart !== '' && ($rowDate === '' || $rowDate < $periodStart)) {
                return false;
            }
            if ($periodEnd !== '' && ($rowDate === '' || $rowDate > $periodEnd)) {
                return false;
            }

            if ($searchQuery !== '') {
                $hay = strtolower(implode(' ', [
                    $row['reference'],
                    $row['title'],
                    $row['category_name'],
                    $row['supplier_name'],
                    $row['employee_name'],
                    $row['payment_type'],
                    $row['status_label'],
                ]));

                return str_contains($hay, $searchQuery);
            }

            return true;
        }));

        $sumNet   = 0.0;
        $sumTax   = 0.0;
        $sumTotal = 0.0;
        $byCatMap = [];
        $byPayMap = [];

        foreach ($filtered as $row) {
            $sumNet += (float) $row['amount'];
            $sumTax += (float) $row['tax_amount'];
            $sumTotal += (float) $row['total_amount'];

            $cat = $row['category_name'];
            if (! isset($byCatMap[$cat])) {
                $byCatMap[$cat] = ['label' => $cat, 'count' => 0, 'total' => 0.0];
            }
            $byCatMap[$cat]['count']++;
            $byCatMap[$cat]['total'] += (float) $row['total_amount'];

            $pay = $row['payment_type'];
            if (! isset($byPayMap[$pay])) {
                $byPayMap[$pay] = ['label' => $pay, 'count' => 0, 'total' => 0.0];
            }
            $byPayMap[$pay]['count']++;
            $byPayMap[$pay]['total'] += (float) $row['total_amount'];
        }

        usort($byCatMap, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        usort($byPayMap, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $totalFiltered = count($filtered);
        $offset        = max(0, ($page - 1) * $perPage);
        $paged         = array_slice($filtered, $offset, $perPage);

        return [
            'expenses'      => $paged,
            'all_filtered'  => $filtered,
            'totalExpenses' => $totalFiltered,
            'counts'        => $counts,
            'sumNet'        => round($sumNet, 2),
            'sumTax'        => round($sumTax, 2),
            'sumTotal'      => round($sumTotal, 2),
            'byCategory'    => array_values($byCatMap),
            'byPayment'     => array_values($byPayMap),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCategoriesData(int $orgId, string $searchQuery = '', int $page = 1, int $perPage = 30): array
    {
        if (! $this->db->tableExists('expense_categories')) {
            return [
                'categories'      => [],
                'totalCategories' => 0,
                'totalSpend'      => 0.0,
            ];
        }

        $cats = $this->db->table('expense_categories')
            ->where('deleted', 0)
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        $aggMap = [];
        if ($this->db->tableExists('expenses')) {
            $aggBuilder = $this->db->table('expenses')
                ->select('expense_category_id, COUNT(*) AS cnt, IFNULL(SUM(amount + IFNULL(tax_amount, 0)), 0) AS total_spent', false)
                ->where('deleted', 0);

            if ($this->db->fieldExists('organization_id', 'expenses')) {
                $aggBuilder->where('organization_id', $orgId);
            }

            foreach ($aggBuilder->groupBy('expense_category_id')->get()->getResultArray() as $agg) {
                $aggMap[(int) $agg['expense_category_id']] = $agg;
            }
        }

        $all = [];

        foreach ($cats as $c) {
            $cid   = (int) ($c['expense_category_id'] ?? 0);
            $st    = $aggMap[$cid] ?? ['cnt' => 0, 'total_spent' => 0.0];
            $all[] = self::normalizeCategoryRow(array_merge($c, [
                'expenses_count' => (int) ($st['cnt'] ?? 0),
                'total_spent'    => (float) ($st['total_spent'] ?? 0.0),
            ]));
        }

        $q        = strtolower(trim($searchQuery));
        $filtered = array_values(array_filter($all, static function (array $row) use ($q): bool {
            if ($q === '') {
                return true;
            }

            return str_contains(strtolower($row['category_name'] . ' ' . $row['category_description']), $q);
        }));

        $totalSpend = 0.0;

        foreach ($filtered as $row) {
            $totalSpend += (float) $row['total_spent'];
        }

        $total  = count($filtered);
        $offset = max(0, ($page - 1) * $perPage);

        return [
            'categories'      => array_slice($filtered, $offset, $perPage),
            'all_categories'  => $all,
            'totalCategories' => $total,
            'totalSpend'      => round($totalSpend, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getEnterpriseFormLookups(int $orgId): array
    {
        $departments  = [];
        $costCentres  = [];
        $cashAccounts = [];

        if ($this->db->tableExists('departments')) {
            $b = $this->db->table('departments')->orderBy('name', 'ASC');
            if ($this->db->fieldExists('organization_id', 'departments')) {
                $b->where('organization_id', $orgId);
            }
            $departments = $b->get()->getResultArray();
        }

        if ($this->db->tableExists('cost_centres')) {
            $b = $this->db->table('cost_centres')->orderBy('name', 'ASC');
            if ($this->db->fieldExists('organization_id', 'cost_centres')) {
                $b->where('organization_id', $orgId);
            }
            $costCentres = $b->get()->getResultArray();
        }

        if ($this->db->tableExists('cash_bank_accounts')) {
            $b = $this->db->table('cash_bank_accounts')->orderBy('account_name', 'ASC');
            if ($this->db->fieldExists('organization_id', 'cash_bank_accounts')) {
                $b->where('organization_id', $orgId);
            }
            $cashAccounts = $b->get()->getResultArray();
        }

        return [
            'departments'  => $departments,
            'costCentres'  => $costCentres,
            'cashAccounts' => $cashAccounts,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchExpenses(int $orgId, bool $onlyDeleted): array
    {
        if (! $this->db->tableExists('expenses')) {
            return [];
        }

        $select = [
            'ex.expense_id',
            'ex.date',
            'ex.amount',
            'ex.tax_amount',
            'ex.payment_type',
            'ex.expense_category_id',
            'ex.description',
            'ex.employee_id',
            'ex.supplier_id',
            'ex.supplier_tax_code',
            'ex.deleted',
            'p.first_name',
            'p.last_name',
            'ec.category_name',
            's.company_name AS supplier_name',
        ];

        $hasApproval = $this->db->fieldExists('approval_status', 'expenses');
        $hasDept     = $this->db->fieldExists('department_id', 'expenses');
        $hasCost     = $this->db->fieldExists('cost_centre_id', 'expenses');
        $hasCash     = $this->db->fieldExists('cash_account_id', 'expenses');
        $hasJe       = $this->db->fieldExists('journal_entry_id', 'expenses');

        if ($hasApproval) {
            $select[] = 'ex.approval_status';
        }
        if ($hasDept) {
            $select[] = 'ex.department_id';
        }
        if ($hasCost) {
            $select[] = 'ex.cost_centre_id';
        }
        if ($hasCash) {
            $select[] = 'ex.cash_account_id';
        }
        if ($hasJe) {
            $select[] = 'ex.journal_entry_id';
        }

        $builder = $this->db->table('expenses AS ex')
            ->join('people AS p', 'p.person_id = ex.employee_id', 'LEFT')
            ->join('expense_categories AS ec', 'ec.expense_category_id = ex.expense_category_id', 'LEFT')
            ->join('suppliers AS s', 's.person_id = ex.supplier_id', 'LEFT')
            ->where('ex.deleted', $onlyDeleted ? 1 : 0);

        if ($hasDept && $this->db->tableExists('departments')) {
            $select[] = 'd.name AS department_name';
            $builder->join('departments AS d', 'd.department_id = ex.department_id', 'LEFT');
        }
        if ($hasCost && $this->db->tableExists('cost_centres')) {
            $select[] = 'cc.name AS cost_centre_name';
            $builder->join('cost_centres AS cc', 'cc.cost_centre_id = ex.cost_centre_id', 'LEFT');
        }
        if ($this->db->fieldExists('organization_id', 'expenses')) {
            $builder->where('ex.organization_id', $orgId);
        }

        $rows = $builder
            ->select(implode(', ', $select))
            ->orderBy('ex.date', 'DESC')
            ->orderBy('ex.expense_id', 'DESC')
            ->get()
            ->getResultArray();

        return array_map([self::class, 'normalizeExpenseRow'], $rows);
    }
}
