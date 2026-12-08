<?php

namespace App\Models;

use App\Libraries\TenantContext;
use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class PaymentReconciliation extends Model
{
    use TenantScopedTrait;

    protected $table            = 'payment_reconciliations';
    protected $primaryKey       = 'reconciliation_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'business_date',
        'location_id',
        'payment_type',
        'expected_amount',
        'collected_amount',
        'note',
        'reconciled_by',
        'reconciled_at',
        'approval_status',
        'approved_by',
        'approved_at',
    ];

    public function getDailySummary(string $businessDate, array $locationIds): array
    {
        if ($locationIds === []) {
            return [];
        }

        $nextDate            = date('Y-m-d', strtotime($businessDate . ' +1 day'));
        $paymentTypes        = array_values(array_diff(array_values(get_payment_options()), [lang('Sales.due')]));
        $defaultLocationId   = (int) reset($locationIds);
        $salesPaymentsTable  = $this->db->prefixTable('sales_payments');
        $salesTable          = $this->db->prefixTable('sales');
        $registerShiftsTable = $this->db->prefixTable('register_shifts');
        $locationExpr        = "COALESCE({$registerShiftsTable}.location_id, {$defaultLocationId})";
        $paymentTimeExpr     = "COALESCE({$salesPaymentsTable}.payment_time, {$salesTable}.sale_time)";
        $expectedBuilder     = $this->db->table('sales_payments')
            ->select("{$locationExpr} AS location_id", false)
            ->select('sales_payments.payment_type')
            ->select("SUM({$salesPaymentsTable}.payment_amount - COALESCE({$salesPaymentsTable}.cash_refund, 0)) AS expected_amount", false)
            ->join('sales', 'sales.sale_id = sales_payments.sale_id')
            ->join('register_shifts', 'register_shifts.register_shift_id = sales.register_shift_id', 'left')
            ->where('sales.sale_status', COMPLETED)
            ->where("{$paymentTimeExpr} >=", $businessDate . ' 00:00:00')
            ->where("{$paymentTimeExpr} <", $nextDate . ' 00:00:00')
            ->whereIn($locationExpr, $locationIds, false)
            ->whereIn('sales_payments.payment_type', $paymentTypes);
        if ($this->hasTenantColumn('sales')) {
            $expectedBuilder->where('sales.organization_id', TenantContext::getOrganizationId());
        }
        $expectedRows = $expectedBuilder
            ->groupBy([$locationExpr, "{$salesPaymentsTable}.payment_type"], false)
            ->get()
            ->getResultArray();

        $savedBuilder = $this->db->table('payment_reconciliations')
            ->select('payment_reconciliations.*, people.first_name, people.last_name, approver.first_name AS approver_first_name, approver.last_name AS approver_last_name')
            ->join('people', 'people.person_id = payment_reconciliations.reconciled_by')
            ->join('people AS approver', 'approver.person_id = payment_reconciliations.approved_by', 'left')
            ->where('business_date', $businessDate)
            ->whereIn('location_id', $locationIds);
        $this->applyTenantScope($savedBuilder);
        $savedRows = $savedBuilder
            ->get()
            ->getResultArray();
        $saved = [];

        foreach ($savedRows as $row) {
            $saved[$row['location_id'] . '|' . $row['payment_type']] = $row;
        }

        $summary = [];

        foreach ($expectedRows as $row) {
            $key            = $row['location_id'] . '|' . $row['payment_type'];
            $reconciliation = $saved[$key] ?? null;
            $collected      = $reconciliation === null ? null : (float) $reconciliation['collected_amount'];
            $summary[$key]  = [
                'reconciliation_id' => $reconciliation['reconciliation_id'] ?? null,
                'location_id'       => (int) $row['location_id'],
                'payment_type'      => $row['payment_type'],
                'expected_amount'   => (float) $row['expected_amount'],
                'collected_amount'  => $collected,
                'variance'          => $collected === null ? null : $collected - (float) $row['expected_amount'],
                'note'              => $reconciliation['note'] ?? '',
                'reconciled_at'     => $reconciliation['reconciled_at'] ?? null,
                'reconciled_by_id'  => isset($reconciliation['reconciled_by']) ? (int) $reconciliation['reconciled_by'] : null,
                'reconciled_by'     => isset($reconciliation['first_name']) ? $reconciliation['first_name'] . ' ' . $reconciliation['last_name'] : '',
                'approval_status'   => $reconciliation['approval_status'] ?? null,
                'approved_by'       => isset($reconciliation['approver_first_name']) ? $reconciliation['approver_first_name'] . ' ' . $reconciliation['approver_last_name'] : '',
                'approved_at'       => $reconciliation['approved_at'] ?? null,
            ];
        }

        foreach ($savedRows as $row) {
            $summaryKey = $row['location_id'] . '|' . $row['payment_type'];
            if (isset($summary[$summaryKey])) {
                continue;
            }

            $summary[$summaryKey] = [
                'reconciliation_id' => $row['reconciliation_id'],
                'location_id'       => (int) $row['location_id'],
                'payment_type'      => $row['payment_type'],
                'expected_amount'   => 0.0,
                'collected_amount'  => (float) $row['collected_amount'],
                'variance'          => (float) $row['collected_amount'],
                'note'              => $row['note'] ?? '',
                'reconciled_at'     => $row['reconciled_at'],
                'reconciled_by_id'  => (int) $row['reconciled_by'],
                'reconciled_by'     => $row['first_name'] . ' ' . $row['last_name'],
                'approval_status'   => $row['approval_status'] ?? 'pending',
                'approved_by'       => isset($row['approver_first_name']) ? $row['approver_first_name'] . ' ' . $row['approver_last_name'] : '',
                'approved_at'       => $row['approved_at'] ?? null,
            ];
        }

        return array_values($summary);
    }

    public function saveCollectedAmount(
        string $businessDate,
        int $locationId,
        string $paymentType,
        float $expectedAmount,
        float $collectedAmount,
        ?string $note,
        int $employeeId,
    ): bool {
        $existingBuilder = $this->db->table('payment_reconciliations')
            ->where('business_date', $businessDate)
            ->where('location_id', $locationId)
            ->where('payment_type', $paymentType);
        $this->applyTenantScope($existingBuilder);
        $existing    = $existingBuilder->get()->getRowArray() ?: null;
        $now         = date('Y-m-d H:i:s');
        $hasVariance = abs(round($collectedAmount - $expectedAmount, 2)) > 0.0;
        $data        = $this->withTenantOrganization([
            'business_date'    => $businessDate,
            'location_id'      => $locationId,
            'payment_type'     => $paymentType,
            'expected_amount'  => $expectedAmount,
            'collected_amount' => $collectedAmount,
            'note'             => $note,
            'reconciled_by'    => $employeeId,
            'reconciled_at'    => $now,
            'approval_status'  => $hasVariance ? 'pending' : 'approved',
            'approved_by'      => $hasVariance ? null : $employeeId,
            'approved_at'      => $hasVariance ? null : $now,
        ]);

        if ($existing !== null) {
            return $this->update($existing['reconciliation_id'], $data);
        }

        return $this->insert($data) !== false;
    }

    public function isCashierForDayLocationPayment(string $businessDate, int $locationId, string $paymentType, int $employeeId): bool
    {
        $nextDate = date('Y-m-d', strtotime($businessDate . ' +1 day'));
        $builder  = $this->db->table('sales_payments')
            ->join('sales', 'sales.sale_id = sales_payments.sale_id')
            ->join('register_shifts', 'register_shifts.register_shift_id = sales.register_shift_id')
            ->where('sales.sale_time >=', $businessDate . ' 00:00:00')
            ->where('sales.sale_time <', $nextDate . ' 00:00:00')
            ->where('register_shifts.location_id', $locationId)
            ->where('sales_payments.payment_type', $paymentType)
            ->where('sales.employee_id', $employeeId);
        if ($this->hasTenantColumn('sales')) {
            $builder->where('sales.organization_id', TenantContext::getOrganizationId());
        }

        return $builder->countAllResults() > 0;
    }

    public function approve(int $reconciliationId, int $approverId): bool
    {
        $builder = $this->db->table('payment_reconciliations')
            ->where('reconciliation_id', $reconciliationId);
        $this->applyTenantScope($builder);
        $existing = $builder->get()->getRowArray();
        if ($existing === null || ($existing['approval_status'] ?? 'pending') === 'approved') {
            return false;
        }

        if ((int) $existing['reconciled_by'] === $approverId) {
            return false;
        }

        return $this->update($reconciliationId, [
            'approval_status' => 'approved',
            'approved_by'     => $approverId,
            'approved_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
