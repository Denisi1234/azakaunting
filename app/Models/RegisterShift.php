<?php

namespace App\Models;

use App\Libraries\TenantContext;
use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class RegisterShift extends Model
{
    use TenantScopedTrait;

    protected $table            = 'register_shifts';
    protected $primaryKey       = 'register_shift_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'employee_id',
        'location_id',
        'opened_at',
        'opening_cash',
        'closed_at',
        'closed_by',
        'closing_cash',
        'expected_cash',
        'cash_variance',
        'opening_note',
        'closing_note',
        'opening_witness_id',
        'closing_witness_id',
        'variance_approval_status',
        'variance_approved_by',
        'variance_approved_at',
        'active_key',
    ];

    public function getActive(int $employeeId, int $locationId): ?array
    {
        $builder = $this->db->table('register_shifts')
            ->where('employee_id', $employeeId)
            ->where('location_id', $locationId)
            ->where('active_key IS NOT NULL', null, false);
        $this->applyTenantScope($builder);

        return $builder->get()->getRowArray() ?: null;
    }

    public function getShift(int $shiftId): ?object
    {
        $builder = $this->db->table('register_shifts')
            ->select('register_shifts.*, people.first_name, people.last_name, stock_locations.location_name')
            ->join('people', 'people.person_id = register_shifts.employee_id')
            ->join('stock_locations', 'stock_locations.location_id = register_shifts.location_id')
            ->where('register_shift_id', $shiftId);
        $this->applyTenantScope($builder);

        return $builder->get()->getRow();
    }

    public function getExpectedCash(int $shiftId): float
    {
        $salesPaymentsTable = $this->db->prefixTable('sales_payments');
        $cashSales          = $this->db->table('sales_payments')
            ->select("SUM({$salesPaymentsTable}.payment_amount - COALESCE({$salesPaymentsTable}.cash_refund, 0)) AS amount", false)
            ->join('sales', 'sales.sale_id = sales_payments.sale_id')
            ->where('sales.register_shift_id', $shiftId)
            ->where('sales.sale_status', COMPLETED)
            ->where('sales_payments.payment_type', lang('Sales.cash'))
            ->get()
            ->getRow();
        $movements = $this->db->table('register_shift_movements')
            ->select("SUM(CASE WHEN movement_type = 'in' THEN amount ELSE -amount END) AS amount", false)
            ->where('register_shift_id', $shiftId)
            ->get()
            ->getRow();
        $shift = $this->find($shiftId);

        return (float) ($shift['opening_cash'] ?? 0) + (float) ($cashSales->amount ?? 0) + (float) ($movements->amount ?? 0);
    }

    public function openShift(int $employeeId, int $locationId, float $openingCash, ?string $note, ?int $witnessId = null): false|int
    {
        if (! $this->isValidCashAmount($openingCash) || ! $this->isValidWitness($witnessId, $employeeId)) {
            return false;
        }

        $this->db->transBegin();
        $activeKey = $employeeId . ':' . $locationId;
        $active    = $this->db->table('register_shifts')
            ->where('active_key', $activeKey)
            ->get()
            ->getRow();

        if ($active !== null) {
            $orgId = TenantContext::getOrganizationId();
            if (! property_exists($active, 'organization_id') || (int) $active->organization_id === $orgId) {
                $this->db->transRollback();

                return false;
            }

            $this->db->table('register_shifts')
                ->where('register_shift_id', (int) $active->register_shift_id)
                ->update(['active_key' => null]);
        }

        $shiftId = $this->insert($this->withTenantOrganization([
            'employee_id'        => $employeeId,
            'location_id'        => $locationId,
            'opened_at'          => date('Y-m-d H:i:s'),
            'opening_cash'       => $openingCash,
            'opening_note'       => $note === null ? null : mb_substr(trim($note), 0, 255),
            'opening_witness_id' => $witnessId,
            'active_key'         => $activeKey,
        ]));

        if ($shiftId === false) {
            log_message('error', 'RegisterShift::openShift insert failed: ' . json_encode($this->db->error()));
            $this->db->transRollback();

            return false;
        }

        return $this->db->transComplete() ? (int) $shiftId : false;
    }

    public function closeShift(int $shiftId, int $employeeId, float $closingCash, ?string $note, ?int $witnessId = null): bool
    {
        if (! $this->isValidCashAmount($closingCash) || ! $this->isValidWitness($witnessId, $employeeId)) {
            return false;
        }

        $this->db->transBegin();
        if (! $this->lockActiveShift($shiftId, $employeeId)) {
            $this->db->transRollback();

            return false;
        }

        $expectedCash = round($this->getExpectedCash($shiftId), 2);
        $variance     = round(round($closingCash, 2) - $expectedCash, 2);
        $hasVariance  = $variance !== 0.0;
        $note         = $note === null ? null : mb_substr(trim($note), 0, 255);
        if ($hasVariance && ($note === null || $note === '')) {
            $this->db->transRollback();

            return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('register_shifts')
            ->where('register_shift_id', $shiftId)
            ->where('employee_id', $employeeId)
            ->where('active_key IS NOT NULL', null, false)
            ->update([
                'closed_at'                => $now,
                'closed_by'                => $employeeId,
                'closing_cash'             => $closingCash,
                'expected_cash'            => $expectedCash,
                'cash_variance'            => $variance,
                'closing_note'             => $note,
                'closing_witness_id'       => $witnessId,
                'variance_approval_status' => $hasVariance ? 'pending' : 'approved',
                'variance_approved_by'     => null,
                'variance_approved_at'     => null,
                'active_key'               => null,
            ]);

        return $this->db->transComplete();
    }

    public function approveVariance(int $shiftId, int $approverId, array $allowedLocationIds): bool
    {
        if ($allowedLocationIds === []) {
            return false;
        }

        $approveBuilder = $this->db->table('register_shifts')
            ->where('register_shift_id', $shiftId)
            ->whereIn('location_id', $allowedLocationIds)
            ->where('active_key', null)
            ->where('closed_at !=', null)
            ->where('variance_approval_status', 'pending')
            ->where('cash_variance !=', 0)
            ->where('employee_id !=', $approverId)
            ->where('closed_by !=', $approverId);
        $this->applyTenantScope($approveBuilder);
        $updated = $approveBuilder->update([
            'variance_approval_status' => 'approved',
            'variance_approved_by'     => $approverId,
            'variance_approved_at'     => date('Y-m-d H:i:s'),
        ]);

        return $updated && $this->db->affectedRows() === 1;
    }

    public function addMovement(int $shiftId, int $employeeId, string $type, float $amount, string $reason, string $category = 'regular', ?string $referenceNo = null): bool
    {
        if (! in_array($category, ['regular', 'safe_drop', 'cash_in_transit'], true)) {
            return false;
        }

        if ($category !== 'regular') {
            $type = 'out';
        }

        $amount = round($amount, 2);
        $reason = trim($reason);
        if (! in_array($type, ['in', 'out'], true) || ! $this->isValidCashAmount($amount) || $amount === 0.0 || $reason === '') {
            return false;
        }

        $this->db->transStart();
        if (! $this->lockActiveShift($shiftId, $employeeId)
            || ($type === 'out' && $amount > round($this->getExpectedCash($shiftId), 2))
        ) {
            $this->db->transRollback();

            return false;
        }

        $this->db->table('register_shift_movements')->insert([
            'register_shift_id' => $shiftId,
            'employee_id'       => $employeeId,
            'movement_type'     => $type,
            'movement_category' => $category,
            'reference_no'      => $referenceNo === null ? null : (mb_substr(trim($referenceNo), 0, 64) ?: null),
            'amount'            => $amount,
            'reason'            => mb_substr($reason, 0, 255),
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        return $this->db->transComplete();
    }

    private function lockActiveShift(int $shiftId, int $employeeId): bool
    {
        $builder = $this->db->table('register_shifts')->select('register_shift_id')
            ->where('register_shift_id', $shiftId)
            ->where('employee_id', $employeeId)
            ->where('active_key !=', null);
        $lock = $this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';

        return $this->db->query($builder->getCompiledSelect() . $lock)->getRow() !== null;
    }

    private function isValidCashAmount(float $amount): bool
    {
        return is_finite($amount) && $amount >= 0 && $amount < 1.0e13;
    }

    private function isValidWitness(?int $witnessId, int $employeeId): bool
    {
        return $witnessId === null || ($witnessId !== $employeeId && model(Employee::class)->exists($witnessId));
    }

    public function getMovements(int $shiftId): array
    {
        return $this->db->table('register_shift_movements')
            ->select('register_shift_movements.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = register_shift_movements.employee_id')
            ->where('register_shift_id', $shiftId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResult();
    }

    public function getHistory(?int $employeeId, array $locationIds, int $limit = 20): array
    {
        if ($locationIds === []) {
            return [];
        }

        $builder = $this->db->table('register_shifts')
            ->select('register_shifts.*, stock_locations.location_name, people.first_name, people.last_name')
            ->join('stock_locations', 'stock_locations.location_id = register_shifts.location_id')
            ->join('people', 'people.person_id = register_shifts.employee_id')
            ->whereIn('register_shifts.location_id', $locationIds)
            ->where('register_shifts.active_key', null)
            ->orderBy('register_shifts.opened_at', 'DESC')
            ->limit($limit);

        if ($employeeId !== null) {
            $builder->where('register_shifts.employee_id', $employeeId);
        }

        return $builder->get()->getResult();
    }
}
