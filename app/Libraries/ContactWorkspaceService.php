<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class ContactWorkspaceService
{
    private const AVATAR_TONES = ['plum', 'teal', 'amber', 'slate'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function formatSupplierReference(int $personId): string
    {
        return sprintf('SUP/%04d', max(0, $personId));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeSupplierRow(array $row): array
    {
        $personId       = (int) ($row['person_id'] ?? 0);
        $companyName    = trim((string) ($row['company_name'] ?? ''));
        $agencyName     = trim((string) ($row['agency_name'] ?? ''));
        $firstName      = trim((string) ($row['first_name'] ?? ''));
        $lastName       = trim((string) ($row['last_name'] ?? ''));
        $contactName    = trim($firstName . ' ' . $lastName);
        $displayName    = $companyName !== '' ? $companyName : ($contactName !== '' ? $contactName : ('Supplier #' . max(0, $personId)));
        $categoryCode   = (int) ($row['category'] ?? GOODS_SUPPLIER);
        $categoryLabel  = $categoryCode === COST_SUPPLIER ? 'Cost Supplier' : 'Goods Supplier';
        $city           = trim((string) ($row['city'] ?? ''));
        $state          = trim((string) ($row['state'] ?? ''));
        $country        = trim((string) ($row['country'] ?? ''));
        $addressParts   = array_values(array_filter([$city, $state, $country], static fn (string $v): bool => $v !== ''));
        $addressSummary = implode(', ', $addressParts);

        $payableBalance = round((float) ($row['payable_balance'] ?? 0.0), 2);
        $totalPurchases = round((float) ($row['total_purchases'] ?? 0.0), 2);
        $isDeleted      = (int) ($row['deleted'] ?? 0) === 1;

        if ($isDeleted) {
            $statusKey   = 'archived';
            $statusLabel = 'Archived';
            $statusTone  = 'cancelled';
        } elseif ($payableBalance > 0.01) {
            $statusKey   = 'with_balance';
            $statusLabel = 'Payable Due';
            $statusTone  = 'warning';
        } else {
            $statusKey   = 'active';
            $statusLabel = 'Active';
            $statusTone  = 'done';
        }

        return [
            'person_id'       => $personId,
            'reference'       => self::formatSupplierReference($personId),
            'company_name'    => $companyName,
            'agency_name'     => $agencyName,
            'first_name'      => $firstName,
            'last_name'       => $lastName,
            'contact_name'    => $contactName,
            'display_name'    => $displayName,
            'is_company'      => $companyName !== '',
            'initials'        => CustomerWorkspaceService::computeInitials($displayName),
            'avatar_tone'     => self::AVATAR_TONES[abs($personId) % count(self::AVATAR_TONES)],
            'category'        => $categoryCode,
            'category_label'  => $categoryLabel,
            'email'           => trim((string) ($row['email'] ?? '')),
            'phone_number'    => trim((string) ($row['phone_number'] ?? '')),
            'address_1'       => trim((string) ($row['address_1'] ?? '')),
            'address_2'       => trim((string) ($row['address_2'] ?? '')),
            'city'            => $city,
            'state'           => $state,
            'zip'             => trim((string) ($row['zip'] ?? '')),
            'country'         => $country,
            'address_summary' => $addressSummary,
            'account_number'  => trim((string) ($row['account_number'] ?? '')),
            'tax_id'          => trim((string) ($row['tax_id'] ?? '')),
            'purchases_count' => (int) ($row['purchases_count'] ?? 0),
            'total_purchases' => $totalPurchases,
            'payable_balance' => $payableBalance,
            'status_key'      => $statusKey,
            'status_label'    => $statusLabel,
            'status_tone'     => $statusTone,
            'deleted'         => $isDeleted,
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeDirectoryEntry(array $row, string $partnerType): array
    {
        $isSupplier = $partnerType === 'supplier';
        $personId   = (int) ($row['person_id'] ?? 0);

        return [
            'uid'          => $partnerType . '-' . $personId,
            'person_id'    => $personId,
            'partner_type' => $partnerType,
            'type_label'   => $isSupplier ? 'Supplier' : 'Customer',
            'type_tone'    => $isSupplier ? 'amber' : 'teal',
            'reference'    => (string) ($row['reference'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? 'Contact'),
            'subtitle'     => $isSupplier
                ? trim((string) ($row['contact_name'] ?? '') ?: (string) ($row['category_label'] ?? ''))
                : trim((string) ($row['company_name'] ?? '')),
            'company_name'    => (string) ($row['company_name'] ?? ''),
            'is_company'      => ! empty($row['is_company']),
            'initials'        => (string) ($row['initials'] ?? 'CT'),
            'avatar_tone'     => (string) ($row['avatar_tone'] ?? 'plum'),
            'email'           => (string) ($row['email'] ?? ''),
            'phone_number'    => (string) ($row['phone_number'] ?? ''),
            'city'            => (string) ($row['city'] ?? ''),
            'address_summary' => (string) ($row['address_summary'] ?? ''),
            'volume_label'    => $isSupplier ? 'Purchased' : 'Sales',
            'volume_amount'   => $isSupplier ? (float) ($row['total_purchases'] ?? 0.0) : (float) ($row['total_spent'] ?? 0.0),
            'balance_amount'  => $isSupplier ? (float) ($row['payable_balance'] ?? 0.0) : (float) ($row['outstanding_balance'] ?? 0.0),
            'balance_label'   => $isSupplier ? 'Payable' : 'Receivable',
            'status_key'      => (string) ($row['status_key'] ?? 'active'),
            'status_label'    => (string) ($row['status_label'] ?? 'Active'),
            'status_tone'     => (string) ($row['status_tone'] ?? 'done'),
            'deleted'         => ! empty($row['deleted']),
            'view_url'        => ($isSupplier ? 'suppliers/view/' : 'customers/view/') . $personId,
            'print_url'       => ($isSupplier ? 'suppliers/print/' : 'customers/print/') . $personId,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getSuppliersWorkspaceData(
        int $orgId,
        array $filters = [],
        int $page = 1,
        int $perPage = 24,
    ): array {
        $allActive = $this->fetchSuppliers($orgId, false);
        $archived  = $this->fetchSuppliers($orgId, true);

        $counts = [
            'all'           => count($allActive),
            'goods'         => 0,
            'cost'          => 0,
            'with_balance'  => 0,
            'archived'      => count($archived),
            'total_spend'   => 0.0,
            'total_payable' => 0.0,
        ];

        foreach ($allActive as $row) {
            if ((int) $row['category'] === COST_SUPPLIER) {
                $counts['cost']++;
            } else {
                $counts['goods']++;
            }
            if ((float) $row['payable_balance'] > 0.01) {
                $counts['with_balance']++;
            }
            $counts['total_spend'] += (float) $row['total_purchases'];
            $counts['total_payable'] += (float) $row['payable_balance'];
        }
        $counts['total_spend']   = round($counts['total_spend'], 2);
        $counts['total_payable'] = round($counts['total_payable'], 2);

        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $searchQuery  = strtolower(trim((string) ($filters['q'] ?? '')));
        $sortKey      = strtolower(trim((string) ($filters['sort'] ?? 'name')));

        $source   = $statusFilter === 'archived' ? $archived : $allActive;
        $filtered = [];

        foreach ($source as $row) {
            if ($statusFilter === 'goods' && (int) $row['category'] !== GOODS_SUPPLIER) {
                continue;
            }
            if ($statusFilter === 'cost' && (int) $row['category'] !== COST_SUPPLIER) {
                continue;
            }
            if ($statusFilter === 'with_balance' && (float) $row['payable_balance'] <= 0.01) {
                continue;
            }
            if ($searchQuery !== '') {
                $haystack = strtolower(implode(' ', [
                    $row['reference'],
                    $row['display_name'],
                    $row['agency_name'],
                    $row['contact_name'],
                    $row['category_label'],
                    $row['email'],
                    $row['phone_number'],
                    $row['account_number'],
                    $row['tax_id'],
                    $row['city'],
                    $row['country'],
                ]));
                if (! str_contains($haystack, $searchQuery)) {
                    continue;
                }
            }
            $filtered[] = $row;
        }

        usort($filtered, static function (array $a, array $b) use ($sortKey): int {
            return match ($sortKey) {
                'spend'   => ($b['total_purchases'] <=> $a['total_purchases']) ?: strcasecmp($a['display_name'], $b['display_name']),
                'balance' => ($b['payable_balance'] <=> $a['payable_balance']) ?: strcasecmp($a['display_name'], $b['display_name']),
                default   => strcasecmp($a['display_name'], $b['display_name']),
            };
        });

        $sumPurchases = 0.0;
        $sumPayable   = 0.0;
        $cityMap      = [];

        foreach ($filtered as $row) {
            $sumPurchases += (float) $row['total_purchases'];
            $sumPayable += (float) $row['payable_balance'];
            $cityLabel = $row['city'] !== '' ? $row['city'] : 'Unspecified Location';
            if (! isset($cityMap[$cityLabel])) {
                $cityMap[$cityLabel] = ['label' => $cityLabel, 'count' => 0, 'total' => 0.0];
            }
            $cityMap[$cityLabel]['count']++;
            $cityMap[$cityLabel]['total'] += (float) $row['total_purchases'];
        }

        $byCity = array_values($cityMap);
        usort($byCity, static fn (array $a, array $b): int => ($b['total'] <=> $a['total']) ?: ($b['count'] <=> $a['count']));

        $topSuppliers = $filtered;
        usort($topSuppliers, static fn (array $a, array $b): int => ($b['total_purchases'] <=> $a['total_purchases']) ?: strcasecmp($a['display_name'], $b['display_name']));
        $topSuppliers = array_slice($topSuppliers, 0, 8);

        $total     = count($filtered);
        $offset    = max(0, ($page - 1) * $perPage);
        $paginated = array_slice($filtered, $offset, $perPage);

        return [
            'suppliers'      => $paginated,
            'totalSuppliers' => $total,
            'counts'         => $counts,
            'sumPurchases'   => round($sumPurchases, 2),
            'sumPayable'     => round($sumPayable, 2),
            'byCity'         => $byCity,
            'topSuppliers'   => $topSuppliers,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getUnifiedDirectory(
        int $orgId,
        array $filters = [],
        int $page = 1,
        int $perPage = 24,
        bool $canCustomers = true,
        bool $canSuppliers = true,
    ): array {
        $customerService = new CustomerWorkspaceService($this->db);
        $customers       = $canCustomers ? $customerService->fetchCustomers($orgId, false) : [];
        $suppliers       = $canSuppliers ? $this->fetchSuppliers($orgId, false) : [];
        $archivedCust    = $canCustomers ? $customerService->fetchCustomers($orgId, true) : [];
        $archivedSup     = $canSuppliers ? $this->fetchSuppliers($orgId, true) : [];

        $entries  = [];
        $archived = [];

        foreach ($customers as $c) {
            $entries[] = self::normalizeDirectoryEntry($c, 'customer');
        }

        foreach ($suppliers as $s) {
            $entries[] = self::normalizeDirectoryEntry($s, 'supplier');
        }

        foreach ($archivedCust as $c) {
            $archived[] = self::normalizeDirectoryEntry($c, 'customer');
        }

        foreach ($archivedSup as $s) {
            $archived[] = self::normalizeDirectoryEntry($s, 'supplier');
        }

        $counts = [
            'all'          => count($entries),
            'customers'    => count($customers),
            'suppliers'    => count($suppliers),
            'companies'    => 0,
            'individuals'  => 0,
            'with_balance' => 0,
            'archived'     => count($archived),
            'receivable'   => 0.0,
            'payable'      => 0.0,
        ];

        foreach ($entries as $entry) {
            if ($entry['is_company']) {
                $counts['companies']++;
            } else {
                $counts['individuals']++;
            }
            if ((float) $entry['balance_amount'] > 0.01) {
                $counts['with_balance']++;
                if ($entry['partner_type'] === 'customer') {
                    $counts['receivable'] += (float) $entry['balance_amount'];
                } else {
                    $counts['payable'] += (float) $entry['balance_amount'];
                }
            }
        }
        $counts['receivable'] = round($counts['receivable'], 2);
        $counts['payable']    = round($counts['payable'], 2);

        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $searchQuery  = strtolower(trim((string) ($filters['q'] ?? '')));
        $sortKey      = strtolower(trim((string) ($filters['sort'] ?? 'name')));

        $source   = $statusFilter === 'archived' ? $archived : $entries;
        $filtered = [];

        foreach ($source as $entry) {
            if ($statusFilter === 'customers' && $entry['partner_type'] !== 'customer') {
                continue;
            }
            if ($statusFilter === 'suppliers' && $entry['partner_type'] !== 'supplier') {
                continue;
            }
            if ($statusFilter === 'companies' && ! $entry['is_company']) {
                continue;
            }
            if ($statusFilter === 'individuals' && $entry['is_company']) {
                continue;
            }
            if ($statusFilter === 'with_balance' && (float) $entry['balance_amount'] <= 0.01) {
                continue;
            }
            if ($searchQuery !== '') {
                $haystack = strtolower(implode(' ', [
                    $entry['reference'],
                    $entry['display_name'],
                    $entry['subtitle'],
                    $entry['company_name'],
                    $entry['type_label'],
                    $entry['email'],
                    $entry['phone_number'],
                    $entry['city'],
                ]));
                if (! str_contains($haystack, $searchQuery)) {
                    continue;
                }
            }

            $filtered[] = $entry;
        }

        usort($filtered, static function (array $a, array $b) use ($sortKey): int {
            return match ($sortKey) {
                'volume'  => ($b['volume_amount'] <=> $a['volume_amount']) ?: strcasecmp($a['display_name'], $b['display_name']),
                'balance' => ($b['balance_amount'] <=> $a['balance_amount']) ?: strcasecmp($a['display_name'], $b['display_name']),
                default   => strcasecmp($a['display_name'], $b['display_name']),
            };
        });

        $cityMap = [];

        foreach ($filtered as $entry) {
            $cityLabel = $entry['city'] !== '' ? $entry['city'] : 'Unspecified Location';
            if (! isset($cityMap[$cityLabel])) {
                $cityMap[$cityLabel] = ['label' => $cityLabel, 'count' => 0, 'total' => 0.0];
            }
            $cityMap[$cityLabel]['count']++;
            $cityMap[$cityLabel]['total'] += (float) $entry['volume_amount'];
        }
        $byCity = array_values($cityMap);
        usort($byCity, static fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: ($b['total'] <=> $a['total']));

        $total     = count($filtered);
        $offset    = max(0, ($page - 1) * $perPage);
        $paginated = array_slice($filtered, $offset, $perPage);

        return [
            'contacts'      => $paginated,
            'totalContacts' => $total,
            'counts'        => $counts,
            'byCity'        => $byCity,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchSuppliers(int $orgId, bool $deleted = false): array
    {
        $hasSupOrg = $this->db->fieldExists('organization_id', 'suppliers');
        $hasRecOrg = $this->db->fieldExists('organization_id', 'receivings');
        $hasRecTbl = $this->db->tableExists('receivings') && $this->db->tableExists('receivings_items');
        $hasExpTbl = $this->db->tableExists('expenses');
        $hasExpOrg = $hasExpTbl && $this->db->fieldExists('organization_id', 'expenses');

        $builder = $this->db->table('suppliers AS s')
            ->select('s.*, p.first_name, p.last_name, p.gender, p.phone_number, p.email, p.address_1, p.address_2, p.city, p.state, p.zip, p.country, p.comments')
            ->join('people AS p', 'p.person_id = s.person_id')
            ->where('s.deleted', $deleted ? 1 : 0);

        if ($hasSupOrg) {
            $builder->where('s.organization_id', $orgId);
        }

        $rows = $builder->orderBy('s.company_name', 'ASC')->orderBy('p.last_name', 'ASC')->get()->getResultArray();
        if ($rows === []) {
            return [];
        }

        $purchMap = [];
        if ($hasRecTbl) {
            $recBuilder = $this->db->table('receivings AS r')
                ->select('r.supplier_id, COUNT(DISTINCT r.receiving_id) AS rec_count, COALESCE(SUM(ri.quantity_purchased * ri.item_unit_price), 0) AS rec_total', false)
                ->join('receivings_items AS ri', 'ri.receiving_id = r.receiving_id', 'left')
                ->where('r.supplier_id IS NOT NULL', null, false);
            if ($hasRecOrg) {
                $recBuilder->where('r.organization_id', $orgId);
            }

            foreach ($recBuilder->groupBy('r.supplier_id')->get()->getResultArray() as $recRow) {
                $sid            = (int) ($recRow['supplier_id'] ?? 0);
                $purchMap[$sid] = [
                    'count' => (int) ($recRow['rec_count'] ?? 0),
                    'total' => (float) ($recRow['rec_total'] ?? 0.0),
                ];
            }
        }

        if ($hasExpTbl) {
            $expBuilder = $this->db->table('expenses AS e')
                ->select('e.supplier_id, COUNT(*) AS exp_count, COALESCE(SUM(e.amount + e.tax_amount), 0) AS exp_total', false)
                ->where('e.deleted', 0)
                ->where('e.supplier_id IS NOT NULL', null, false);
            if ($hasExpOrg) {
                $expBuilder->where('e.organization_id', $orgId);
            }

            foreach ($expBuilder->groupBy('e.supplier_id')->get()->getResultArray() as $expRow) {
                $sid = (int) ($expRow['supplier_id'] ?? 0);
                if (! isset($purchMap[$sid])) {
                    $purchMap[$sid] = ['count' => 0, 'total' => 0.0];
                }
                $purchMap[$sid]['count'] += (int) ($expRow['exp_count'] ?? 0);
                $purchMap[$sid]['total'] += (float) ($expRow['exp_total'] ?? 0.0);
            }
        }

        $payableMap = [];
        if (! $deleted) {
            $ap = (new FinanceControlService())->getPayablesDetail($orgId, date('Y-m-d'));

            foreach ($ap['supplier_aging'] ?? [] as $apRow) {
                $sid              = (int) ($apRow['supplier_id'] ?? 0);
                $payableMap[$sid] = (float) ($apRow['total'] ?? 0.0);
            }
        }

        $out = [];

        foreach ($rows as $row) {
            $sid = (int) ($row['person_id'] ?? 0);
            if (isset($purchMap[$sid])) {
                $row['purchases_count'] = $purchMap[$sid]['count'];
                $row['total_purchases'] = $purchMap[$sid]['total'];
            }
            if (isset($payableMap[$sid])) {
                $row['payable_balance'] = $payableMap[$sid];
            }
            $out[] = self::normalizeSupplierRow($row);
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSupplierRecentActivity(int $orgId, int $supplierId, int $limit = 10): array
    {
        if ($supplierId <= 0) {
            return [];
        }

        $items = [];
        if ($this->db->tableExists('receivings') && $this->db->tableExists('receivings_items')) {
            $recBuilder = $this->db->table('receivings AS r')
                ->select('r.receiving_id, r.receiving_time, r.reference, COALESCE(SUM(ri.quantity_purchased * ri.item_unit_price), 0) AS total', false)
                ->join('receivings_items AS ri', 'ri.receiving_id = r.receiving_id', 'left')
                ->where('r.supplier_id', $supplierId);
            if ($this->db->fieldExists('organization_id', 'receivings')) {
                $recBuilder->where('r.organization_id', $orgId);
            }

            foreach ($recBuilder->groupBy('r.receiving_id')->orderBy('r.receiving_time', 'DESC')->limit($limit)->get()->getResultArray() as $r) {
                $ts      = strtotime((string) ($r['receiving_time'] ?? ''));
                $items[] = [
                    'kind'       => 'Receiving',
                    'reference'  => trim((string) ($r['reference'] ?? '')) ?: ('RCV-' . (int) $r['receiving_id']),
                    'date_raw'   => (string) ($r['receiving_time'] ?? ''),
                    'date_label' => $ts !== false ? date('M j, Y', $ts) : '—',
                    'amount'     => round((float) ($r['total'] ?? 0.0), 2),
                ];
            }
        }

        if ($this->db->tableExists('expenses')) {
            $expBuilder = $this->db->table('expenses AS e')
                ->select('e.expense_id, e.date, e.description, (e.amount + e.tax_amount) AS total', false)
                ->where('e.supplier_id', $supplierId)
                ->where('e.deleted', 0);
            if ($this->db->fieldExists('organization_id', 'expenses')) {
                $expBuilder->where('e.organization_id', $orgId);
            }

            foreach ($expBuilder->orderBy('e.date', 'DESC')->limit($limit)->get()->getResultArray() as $e) {
                $ts      = strtotime((string) ($e['date'] ?? ''));
                $items[] = [
                    'kind'       => 'Expense',
                    'reference'  => ExpenseWorkspaceService::formatExpenseReference((int) $e['expense_id'], (string) ($e['date'] ?? '')),
                    'date_raw'   => (string) ($e['date'] ?? ''),
                    'date_label' => $ts !== false ? date('M j, Y', $ts) : '—',
                    'amount'     => round((float) ($e['total'] ?? 0.0), 2),
                ];
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['date_raw'], $a['date_raw']));

        return array_slice($items, 0, $limit);
    }

    /**
     * @return list<array{name: string, type: string, phone: string}>
     */
    public function getMessageRecipients(int $orgId): array
    {
        $recipients = [];
        $customers  = (new CustomerWorkspaceService($this->db))->fetchCustomers($orgId, false);

        foreach ($customers as $c) {
            if ($c['phone_number'] !== '') {
                $recipients[] = [
                    'name'  => $c['display_name'],
                    'type'  => 'Customer',
                    'phone' => $c['phone_number'],
                ];
            }
        }
        $suppliers = $this->fetchSuppliers($orgId, false);

        foreach ($suppliers as $s) {
            if ($s['phone_number'] !== '') {
                $recipients[] = [
                    'name'  => $s['display_name'],
                    'type'  => 'Supplier',
                    'phone' => $s['phone_number'],
                ];
            }
        }

        return array_slice($recipients, 0, 50);
    }
}
