<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class CustomerWorkspaceService
{
    private const AVATAR_TONES = ['plum', 'teal', 'amber', 'slate'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function formatCustomerReference(int $personId): string
    {
        return sprintf('CUS/%04d', max(0, $personId));
    }

    public static function computeInitials(string $displayName): string
    {
        $parts = preg_split('/\s+/', trim($displayName)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            return 'CU';
        }

        if (count($parts) === 1) {
            return strtoupper(substr($parts[0], 0, 2));
        }

        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeCustomerRow(array $row): array
    {
        $personId    = (int) ($row['person_id'] ?? 0);
        $firstName   = trim((string) ($row['first_name'] ?? ''));
        $lastName    = trim((string) ($row['last_name'] ?? ''));
        $fullName    = trim($firstName . ' ' . $lastName);
        $companyName = trim((string) ($row['company_name'] ?? ''));
        $displayName = $fullName !== '' ? $fullName : ($companyName !== '' ? $companyName : ('Customer #' . max(0, $personId)));

        $city           = trim((string) ($row['city'] ?? ''));
        $state          = trim((string) ($row['state'] ?? ''));
        $country        = trim((string) ($row['country'] ?? ''));
        $addressParts   = array_values(array_filter([$city, $state, $country], static fn (string $val): bool => $val !== ''));
        $addressSummary = implode(', ', $addressParts);

        $creditLimitRaw = $row['credit_limit'] ?? null;
        $creditLimit    = ($creditLimitRaw !== null && $creditLimitRaw !== '') ? round((float) $creditLimitRaw, 2) : null;
        $balance        = round((float) ($row['outstanding_balance'] ?? 0.0), 2);
        $overLimit      = (bool) ($row['over_limit'] ?? ($creditLimit !== null && $balance > $creditLimit));
        $isDeleted      = (int) ($row['deleted'] ?? 0) === 1;

        if ($isDeleted) {
            $statusKey   = 'archived';
            $statusLabel = 'Archived';
            $statusTone  = 'cancelled';
        } elseif ($overLimit) {
            $statusKey   = 'over_limit';
            $statusLabel = 'Over Limit';
            $statusTone  = 'danger';
        } elseif ($balance > 0.01) {
            $statusKey   = 'with_balance';
            $statusLabel = 'Balance Due';
            $statusTone  = 'warning';
        } else {
            $statusKey   = 'active';
            $statusLabel = 'Active';
            $statusTone  = 'done';
        }

        $lastSaleRaw = (string) ($row['last_sale_date'] ?? '');
        $lastSaleTs  = $lastSaleRaw !== '' ? strtotime($lastSaleRaw) : false;

        return [
            'person_id'           => $personId,
            'reference'           => self::formatCustomerReference($personId),
            'first_name'          => $firstName,
            'last_name'           => $lastName,
            'full_name'           => $fullName,
            'company_name'        => $companyName,
            'is_company'          => $companyName !== '',
            'display_name'        => $displayName,
            'initials'            => self::computeInitials($displayName),
            'avatar_tone'         => self::AVATAR_TONES[abs($personId) % count(self::AVATAR_TONES)],
            'email'               => trim((string) ($row['email'] ?? '')),
            'phone_number'        => trim((string) ($row['phone_number'] ?? '')),
            'address_1'           => trim((string) ($row['address_1'] ?? '')),
            'address_2'           => trim((string) ($row['address_2'] ?? '')),
            'city'                => $city,
            'state'               => $state,
            'zip'                 => trim((string) ($row['zip'] ?? '')),
            'country'             => $country,
            'address_summary'     => $addressSummary,
            'account_number'      => trim((string) ($row['account_number'] ?? '')),
            'tax_id'              => trim((string) ($row['tax_id'] ?? '')),
            'discount'            => round((float) ($row['discount'] ?? 0.0), 2),
            'discount_type'       => (int) ($row['discount_type'] ?? PERCENT),
            'credit_limit'        => $creditLimit,
            'credit_terms_days'   => max(0, (int) ($row['credit_terms_days'] ?? 30)),
            'points'              => (int) round((float) ($row['points'] ?? 0)),
            'package_id'          => (int) ($row['package_id'] ?? 0),
            'package_name'        => trim((string) ($row['package_name'] ?? '')),
            'taxable'             => (int) ($row['taxable'] ?? 0) === 1,
            'consent'             => (int) ($row['consent'] ?? 0) === 1,
            'sales_count'         => (int) ($row['sales_count'] ?? 0),
            'total_spent'         => round((float) ($row['total_spent'] ?? 0.0), 2),
            'last_sale_date'      => $lastSaleRaw,
            'last_sale_label'     => $lastSaleTs !== false ? date('M j, Y', $lastSaleTs) : '—',
            'outstanding_balance' => $balance,
            'over_limit'          => $overLimit,
            'status_key'          => $statusKey,
            'status_label'        => $statusLabel,
            'status_tone'         => $statusTone,
            'deleted'             => $isDeleted,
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
        int $perPage = 24,
    ): array {
        $allActive = $this->fetchCustomers($orgId, false);
        $archived  = $this->fetchCustomers($orgId, true);

        $counts = [
            'all'              => count($allActive),
            'companies'        => 0,
            'individuals'      => 0,
            'with_balance'     => 0,
            'over_limit'       => 0,
            'archived'         => count($archived),
            'total_spent'      => 0.0,
            'total_receivable' => 0.0,
            'total_points'     => 0,
        ];

        foreach ($allActive as $row) {
            if ($row['is_company']) {
                $counts['companies']++;
            } else {
                $counts['individuals']++;
            }
            if ((float) $row['outstanding_balance'] > 0.01) {
                $counts['with_balance']++;
            }
            if ($row['over_limit']) {
                $counts['over_limit']++;
            }
            $counts['total_spent'] += (float) $row['total_spent'];
            $counts['total_receivable'] += (float) $row['outstanding_balance'];
            $counts['total_points'] += (int) $row['points'];
        }
        $counts['total_spent']      = round($counts['total_spent'], 2);
        $counts['total_receivable'] = round($counts['total_receivable'], 2);

        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $packageId    = (int) ($filters['package_id'] ?? 0);
        $searchQuery  = strtolower(trim((string) ($filters['q'] ?? '')));
        $sortKey      = strtolower(trim((string) ($filters['sort'] ?? 'name')));

        $source   = $statusFilter === 'archived' ? $archived : $allActive;
        $filtered = [];

        foreach ($source as $row) {
            if ($statusFilter === 'companies' && ! $row['is_company']) {
                continue;
            }
            if ($statusFilter === 'individuals' && $row['is_company']) {
                continue;
            }
            if ($statusFilter === 'with_balance' && (float) $row['outstanding_balance'] <= 0.01) {
                continue;
            }
            if ($statusFilter === 'over_limit' && ! $row['over_limit']) {
                continue;
            }
            if ($packageId > 0 && (int) $row['package_id'] !== $packageId) {
                continue;
            }
            if ($searchQuery !== '') {
                $haystack = strtolower(implode(' ', [
                    $row['reference'],
                    $row['full_name'],
                    $row['company_name'],
                    $row['email'],
                    $row['phone_number'],
                    $row['account_number'],
                    $row['tax_id'],
                    $row['city'],
                    $row['country'],
                    $row['package_name'],
                ]));
                if (! str_contains($haystack, $searchQuery)) {
                    continue;
                }
            }

            $filtered[] = $row;
        }

        usort($filtered, static function (array $a, array $b) use ($sortKey): int {
            return match ($sortKey) {
                'spent'   => ($b['total_spent'] <=> $a['total_spent']) ?: strcmp($a['display_name'], $b['display_name']),
                'balance' => ($b['outstanding_balance'] <=> $a['outstanding_balance']) ?: strcmp($a['display_name'], $b['display_name']),
                'recent'  => strcmp((string) $b['last_sale_date'], (string) $a['last_sale_date']) ?: ($b['person_id'] <=> $a['person_id']),
                default   => strcasecmp($a['display_name'], $b['display_name']),
            };
        });

        $sumTotalSpent = 0.0;
        $sumReceivable = 0.0;
        $totalPoints   = 0;
        $cityMap       = [];

        foreach ($filtered as $row) {
            $sumTotalSpent += (float) $row['total_spent'];
            $sumReceivable += (float) $row['outstanding_balance'];
            $totalPoints += (int) $row['points'];

            $cityLabel = $row['city'] !== '' ? $row['city'] : 'Unspecified Location';
            if (! isset($cityMap[$cityLabel])) {
                $cityMap[$cityLabel] = ['label' => $cityLabel, 'count' => 0, 'total' => 0.0];
            }
            $cityMap[$cityLabel]['count']++;
            $cityMap[$cityLabel]['total'] += (float) $row['total_spent'];
        }

        $byCity = array_values($cityMap);
        usort($byCity, static fn (array $a, array $b): int => ($b['total'] <=> $a['total']) ?: ($b['count'] <=> $a['count']));

        $topSpenders = $filtered;
        usort($topSpenders, static fn (array $a, array $b): int => ($b['total_spent'] <=> $a['total_spent']) ?: strcasecmp($a['display_name'], $b['display_name']));
        $topSpenders = array_slice($topSpenders, 0, 8);

        $total     = count($filtered);
        $offset    = max(0, ($page - 1) * $perPage);
        $paginated = array_slice($filtered, $offset, $perPage);

        return [
            'customers'      => $paginated,
            'all_filtered'   => $filtered,
            'totalCustomers' => $total,
            'counts'         => $counts,
            'sumTotalSpent'  => round($sumTotalSpent, 2),
            'sumReceivable'  => round($sumReceivable, 2),
            'totalPoints'    => $totalPoints,
            'byCity'         => $byCity,
            'topSpenders'    => $topSpenders,
            'packages'       => $this->fetchRewardPackages(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getCustomerRecentSales(int $orgId, int $customerId, int $limit = 10): array
    {
        if ($customerId <= 0 || ! $this->db->tableExists('sales')) {
            return [];
        }

        $builder = $this->db->table('sales AS s')
            ->select('s.sale_id, s.sale_time, s.invoice_number, s.sale_status, s.sale_type, COALESCE(SUM(sp.payment_amount - COALESCE(sp.cash_refund, 0)), 0) AS paid_total', false)
            ->join('sales_payments AS sp', 'sp.sale_id = s.sale_id', 'left')
            ->where('s.customer_id', $customerId);

        if ($this->db->fieldExists('organization_id', 'sales')) {
            $builder->where('s.organization_id', $orgId);
        }

        $rows = $builder->groupBy('s.sale_id')
            ->orderBy('s.sale_time', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $out = [];

        foreach ($rows as $row) {
            $saleId  = (int) ($row['sale_id'] ?? 0);
            $invNo   = trim((string) ($row['invoice_number'] ?? ''));
            $timeRaw = (string) ($row['sale_time'] ?? '');
            $ts      = $timeRaw !== '' ? strtotime($timeRaw) : false;

            $out[] = [
                'sale_id'    => $saleId,
                'reference'  => $invNo !== '' ? $invNo : ('SALE-' . $saleId),
                'date_label' => $ts !== false ? date('M j, Y H:i', $ts) : '—',
                'total'      => round((float) ($row['paid_total'] ?? 0.0), 2),
                'status'     => (int) ($row['sale_status'] ?? 0) === COMPLETED ? 'Completed' : 'Draft / Open',
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchCustomers(int $orgId, bool $deleted = false): array
    {
        $hasCustOrg     = $this->db->fieldExists('organization_id', 'customers');
        $hasSalesOrg    = $this->db->fieldExists('organization_id', 'sales');
        $hasRewardsTbl  = $this->db->tableExists('customer_rewards');
        $rewardsJoinSql = $hasRewardsTbl ? 'package_name' : "'' AS package_name";

        $builder = $this->db->table('customers AS c')
            ->select('c.*, p.first_name, p.last_name, p.gender, p.phone_number, p.email, p.address_1, p.address_2, p.city, p.state, p.zip, p.country, p.comments, ' . $rewardsJoinSql, false)
            ->join('people AS p', 'p.person_id = c.person_id')
            ->where('c.deleted', $deleted ? 1 : 0);

        if ($hasRewardsTbl) {
            $builder->join('customer_rewards AS cr', 'cr.package_id = c.package_id', 'left');
        }
        if ($hasCustOrg) {
            $builder->where('c.organization_id', $orgId);
        }

        $rows = $builder->orderBy('p.first_name', 'ASC')->orderBy('p.last_name', 'ASC')->get()->getResultArray();
        if ($rows === []) {
            return [];
        }

        // Batch aggregate lifetime purchases & sales counts
        $salesMap     = [];
        $salesBuilder = $this->db->table('sales AS s')
            ->select('s.customer_id, COUNT(DISTINCT s.sale_id) AS sales_count, MAX(s.sale_time) AS last_sale_date, COALESCE(SUM(sp.payment_amount - COALESCE(sp.cash_refund, 0)), 0) AS total_spent', false)
            ->join('sales_payments AS sp', 'sp.sale_id = s.sale_id', 'left')
            ->where('s.sale_status', COMPLETED)
            ->where('s.customer_id IS NOT NULL', null, false);
        if ($hasSalesOrg) {
            $salesBuilder->where('s.organization_id', $orgId);
        }

        foreach ($salesBuilder->groupBy('s.customer_id')->get()->getResultArray() as $sRow) {
            $cid            = (int) ($sRow['customer_id'] ?? 0);
            $salesMap[$cid] = $sRow;
        }

        // Reuse FinanceControlService AR ageing calculation when fetching active customers
        $receivablesMap = [];
        if (! $deleted && $this->db->tableExists('sales_items')) {
            $arRows = (new FinanceControlService())->getReceivablesDetail($orgId, date('Y-m-d'));

            foreach ($arRows as $ar) {
                $cid                  = (int) ($ar['person_id'] ?? 0);
                $receivablesMap[$cid] = [
                    'outstanding_balance' => (float) ($ar['aging']['total'] ?? 0.0),
                    'over_limit'          => ! empty($ar['over_limit']),
                ];
            }
        }

        $out = [];

        foreach ($rows as $row) {
            $cid = (int) ($row['person_id'] ?? 0);
            if (isset($salesMap[$cid])) {
                $row['sales_count']    = (int) ($salesMap[$cid]['sales_count'] ?? 0);
                $row['last_sale_date'] = $salesMap[$cid]['last_sale_date'] ?? '';
                $row['total_spent']    = (float) ($salesMap[$cid]['total_spent'] ?? 0.0);
            }
            if (isset($receivablesMap[$cid])) {
                $row['outstanding_balance'] = $receivablesMap[$cid]['outstanding_balance'];
                $row['over_limit']          = $receivablesMap[$cid]['over_limit'];
            }
            $out[] = self::normalizeCustomerRow($row);
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchRewardPackages(): array
    {
        if (! $this->db->tableExists('customer_rewards')) {
            return [];
        }

        $builder = $this->db->table('customer_rewards')->select('package_id, package_name');
        if ($this->db->fieldExists('deleted', 'customer_rewards')) {
            $builder->where('deleted', 0);
        }

        return $builder->orderBy('package_name', 'ASC')->get()->getResultArray();
    }
}
