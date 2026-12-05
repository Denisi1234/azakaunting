<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

class PosRefund
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function findReceipt(int $saleId, bool $lock = false): ?array
    {
        if ($saleId < 1) {
            return null;
        }

        $builder = $this->salesQuery()->where('sale_id', $saleId);
        if ($lock && $this->db->DBDriver === 'MySQLi') {
            $result = $this->db->query($builder->getCompiledSelect() . ' FOR UPDATE');

            return $result === false ? null : $result->getRowArray();
        }

        return $builder->get()->getRowArray();
    }

    public function hasCompletedRefund(int $saleId, bool $lock = false): bool
    {
        if (! $this->db->fieldExists('return_of_sale_id', 'sales')) {
            return false;
        }

        $builder = $this->completedReturns($saleId)->select('sale_id')->limit(1);
        if ($lock && $this->db->DBDriver === 'MySQLi') {
            $result = $this->db->query($builder->getCompiledSelect() . ' FOR UPDATE');

            return $result === false || $result->getRowArray() !== null;
        }

        return $builder->get()->getRowArray() !== null;
    }

    public function getAvailable(int $saleId, int $locationId, bool $lock = false): ?array
    {
        if (! $this->db->fieldExists('return_of_sale_id', 'sales')
            || ! $this->db->fieldExists('return_of_line', 'sales_items')
        ) {
            return null;
        }
        $receipt = $this->findReceipt($saleId, $lock);
        if ($receipt === null || (int) $receipt['sale_status'] !== COMPLETED || (int) $receipt['sale_type'] !== SALE_TYPE_POS
            || ! empty($receipt['deleted'])
        ) {
            return null;
        }

        if ($this->db->tableExists('credit_notes') && $this->db->table('credit_notes')->where('sale_id', $saleId)
            ->where('deleted', 0)->where('status !=', 'cancelled')->countAllResults() > 0
        ) {
            return null;
        }
        // Earlier terminal refunds carried a receipt number only in their comment.
        if ($this->salesQuery()->where('sale_type', SALE_TYPE_RETURN)->where('sale_status', COMPLETED)
            ->where('return_of_sale_id', null)->where('comment', 'Refund of POS ' . $saleId)->countAllResults() > 0
        ) {
            return null;
        }

        $paidCash = $this->getCashPaid($saleId);
        if ($paidCash === null || $paidCash <= 0) {
            return null;
        }
        $returnedRows = $this->db->table('sales_items')
            ->select('return_of_line, -SUM(quantity_purchased) AS quantity', false)
            ->whereIn('sale_id', $this->completedReturns($saleId)->select('sale_id'))
            ->groupBy('return_of_line')->get()->getResultArray();
        $returned = array_column($returnedRows, 'quantity', 'return_of_line');
        $returnedCash = $this->db->table('sales_payments')
            ->select('SUM(payment_amount - COALESCE(cash_refund, 0)) AS amount', false)
            ->whereIn('sale_id', $this->completedReturns($saleId)->select('sale_id'))
            ->where('payment_type', lang('Sales.cash'))->where('cash_adjustment', CASH_ADJUSTMENT_FALSE)
            ->get()->getRowArray();
        $cashRemaining = round($paidCash + (float) ($returnedCash['amount'] ?? 0), 4);

        $lines = $this->db->table('sales_items AS si')->select('si.*, i.name, i.stock_type')
            ->join('items AS i', 'i.item_id = si.item_id')
            ->where('si.sale_id', $saleId)->where('si.item_location', $locationId)
            ->where('si.quantity_purchased >', 0);
        if ($this->db->fieldExists('organization_id', 'items')) {
            $lines->where('i.organization_id', TenantContext::getOrganizationId());
        }

        $available = [];
        foreach ($lines->orderBy('si.line', 'ASC')->get()->getResultArray() as $line) {
            $lineNumber = (int) $line['line'];
            $line['returned_quantity'] = (float) ($returned[$lineNumber] ?? 0);
            $line['available_quantity'] = round((float) $line['quantity_purchased'] - $line['returned_quantity'], 4);
            if ($line['available_quantity'] > 0) {
                $available[$lineNumber] = $line;
            }
        }

        return ['receipt' => $receipt, 'lines' => $available, 'cash_remaining' => $cashRemaining];
    }

    public function prepare(int $saleId, int $locationId, array $quantities, int $decimals, bool $lock = false): ?array
    {
        $available = $this->getAvailable($saleId, $locationId, $lock);
        if ($available === null || $quantities === []) {
            return null;
        }

        $sourceTaxes = [];
        foreach ($this->db->table('sales_items_taxes')->where('sale_id', $saleId)->get()->getResultArray() as $tax) {
            $sourceTaxes[(int) $tax['line']][] = $tax;
        }

        $items = [];
        $itemTaxes = [];
        $taxSummary = [];
        $subtotal = 0.0;
        $excludedTax = 0.0;
        foreach ($quantities as $lineNumber => $value) {
            $source = $available['lines'][$lineNumber] ?? null;
            if ($source === null || ! is_numeric($value) || ! is_finite((float) $value)) {
                return null;
            }
            $quantity = round((float) $value, 4);
            if ($quantity <= 0 || $quantity > $source['available_quantity']
                || ((string) $source['serialnumber'] !== '' && floor($quantity) !== $quantity)
            ) {
                return null;
            }

            $unitPrice = (float) $source['item_unit_price'];
            $discount = (float) $source['discount'];
            $discountType = (int) $source['discount_type'];
            $sold = (float) $source['quantity_purchased'];
            $returned = $source['returned_quantity'];
            $unitSubtotal = $discountType === PERCENT ? $unitPrice * (1 - $discount / 100) : $unitPrice - $discount;
            if ($unitSubtotal < 0) {
                return null;
            }
            $lineSubtotal = $this->proratedAmount(round($unitSubtotal * $sold, $decimals), $sold, $returned, $quantity, $decimals);
            $subtotal += $lineSubtotal;
            $refundLine = count($items) + 1;
            $items[$refundLine] = [
                'item_id' => (int) $source['item_id'],
                'item_location' => $locationId,
                'line' => $refundLine,
                'return_of_line' => (int) $lineNumber,
                'name' => $source['name'],
                'quantity' => -$quantity,
                'price' => $unitPrice,
                'discount' => $discount,
                'discount_type' => $discountType,
                'cost_price' => (float) $source['item_cost_price'],
                'description' => (string) $source['description'],
                'serialnumber' => (string) $source['serialnumber'],
                'print_option' => $source['print_option'],
            ];

            foreach ($sourceTaxes[$lineNumber] ?? [] as $tax) {
                $amount = $this->proratedAmount((float) $tax['item_tax_amount'], $sold, $returned, $quantity, 4);
                $tax['line'] = $refundLine;
                $tax['item_tax_amount'] = -$amount;
                $itemTaxes[] = $tax;
                if ((string) $tax['tax_type'] === Tax_lib::TAX_TYPE_EXCLUDED) {
                    $excludedTax += $amount;
                }
                $key = implode('|', [$tax['name'], $tax['tax_type'], $tax['percent'], $tax['cascade_sequence']]);
                $taxSummary[$key] ??= [
                    'tax_type' => $tax['tax_type'],
                    'tax_group' => $tax['name'],
                    'sale_tax_basis' => 0.0,
                    'sale_tax_amount' => 0.0,
                    'print_sequence' => $tax['cascade_sequence'],
                    'name' => $tax['name'],
                    'tax_rate' => $tax['percent'],
                    'sales_tax_code_id' => $tax['sales_tax_code_id'],
                    'jurisdiction_id' => $tax['jurisdiction_id'],
                    'tax_category_id' => $tax['tax_category_id'],
                    'rounding_code' => $tax['rounding_code'],
                ];
                $taxSummary[$key]['sale_tax_basis'] -= $lineSubtotal;
                $taxSummary[$key]['sale_tax_amount'] -= $amount;
            }
        }

        $amount = round($subtotal + $excludedTax, $decimals);
        if ($amount < 0 || $amount > round($available['cash_remaining'], $decimals)) {
            return null;
        }

        return [
            'items' => $items,
            'amount' => $amount,
            'taxes' => [array_values($taxSummary), $itemTaxes],
            'customer_id' => (int) ($available['receipt']['customer_id'] ?? NEW_ENTRY),
        ];
    }

    private function getCashPaid(int $saleId): ?float
    {
        $payments = $this->db->table('sales_payments')->where('sale_id', $saleId)
            ->where('cash_adjustment', CASH_ADJUSTMENT_FALSE)->get()->getResultArray();
        $cash = 0.0;
        foreach ($payments as $payment) {
            $amount = (float) $payment['payment_amount'] - (float) ($payment['cash_refund'] ?? 0);
            if ($amount !== 0.0 && $payment['payment_type'] !== lang('Sales.cash')) {
                return null;
            }
            $cash += $amount;
        }

        return $cash;
    }

    private function completedReturns(int $saleId): BaseBuilder
    {
        return $this->salesQuery()->where('return_of_sale_id', $saleId)
            ->where('sale_type', SALE_TYPE_RETURN)->where('sale_status', COMPLETED);
    }

    private function salesQuery(): BaseBuilder
    {
        $builder = $this->db->table('sales');
        if ($this->db->fieldExists('organization_id', 'sales')) {
            $builder->where('organization_id', TenantContext::getOrganizationId());
        }

        return $builder;
    }

    private function proratedAmount(float $total, float $sold, float $returned, float $quantity, int $decimals): float
    {
        return round($total * ($returned + $quantity) / $sold, $decimals)
            - round($total * $returned / $sold, $decimals);
    }
}
