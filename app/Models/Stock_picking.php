<?php

namespace App\Models;

use CodeIgniter\Model;

class Stock_picking extends Model
{
    protected $table            = 'stock_pickings';
    protected $primaryKey       = 'picking_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $allowedFields    = [
        'reference',
        'operation_type',
        'partner_name',
        'location_id',
        'scheduled_date',
        'source_document',
        'is_urgent',
        'status',
        'note',
        'created_by',
    ];

    public function generateReference(string $operationType): string
    {
        $prefix = match ($operationType) {
            'deliveries' => 'WH/OUT/',
            'internal'   => 'WH/INT/',
            default      => 'WH/IN/',
        };

        $count = $this->where('operation_type', $operationType)->countAllResults() + 1;

        return $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    public function getLines(int $pickingId): array
    {
        return $this->db->table('stock_picking_lines AS l')
            ->select('l.*, i.name AS item_name, i.item_number')
            ->join('items AS i', 'i.item_id = l.item_id', 'left')
            ->where('l.picking_id', $pickingId)
            ->get()
            ->getResultArray();
    }

    public function replaceLines(int $pickingId, array $lines): void
    {
        $this->db->table('stock_picking_lines')->where('picking_id', $pickingId)->delete();

        foreach ($lines as $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            $demand = (float) ($line['demand_qty'] ?? 0);
            if ($itemId <= 0 || $demand <= 0) {
                continue;
            }
            $this->db->table('stock_picking_lines')->insert([
                'picking_id' => $pickingId,
                'item_id'    => $itemId,
                'demand_qty' => $demand,
                'done_qty'   => (float) ($line['done_qty'] ?? 0),
            ]);
        }
    }

    public function validatePicking(int $pickingId, int $userId): bool
    {
        $picking = $this->find($pickingId);
        if (! $picking || in_array($picking['status'], ['done', 'cancelled'], true)) {
            return false;
        }

        $lines      = $this->getLines($pickingId);
        $sign       = $picking['operation_type'] === 'deliveries' ? -1 : ($picking['operation_type'] === 'receipts' ? 1 : 0);
        $locationId = (int) ($picking['location_id'] ?: 1);

        foreach ($lines as $line) {
            $doneQty = (float) ($line['done_qty'] > 0 ? $line['done_qty'] : $line['demand_qty']);
            $this->db->table('stock_picking_lines')
                ->where('line_id', $line['line_id'])
                ->update(['done_qty' => $doneQty]);

            if ($sign !== 0 && $doneQty > 0) {
                $delta = $sign * $doneQty;
                $this->applyStockDelta((int) $line['item_id'], $locationId, $delta, $userId, $picking['reference']);
            }
        }

        return (bool) $this->update($pickingId, ['status' => 'done']);
    }

    public function applyStockDelta(int $itemId, int $locationId, float $delta, int $userId, string $comment): void
    {
        $qtyRow = $this->db->table('item_quantities')
            ->where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->get()
            ->getRowArray();

        if ($qtyRow) {
            $this->db->table('item_quantities')
                ->where('item_id', $itemId)
                ->where('location_id', $locationId)
                ->update(['quantity' => (float) $qtyRow['quantity'] + $delta]);
        } else {
            $this->db->table('item_quantities')->insert([
                'item_id'     => $itemId,
                'location_id' => $locationId,
                'quantity'    => $delta,
            ]);
        }

        $this->db->table('inventory')->insert([
            'trans_items'     => $itemId,
            'trans_user'      => $userId,
            'trans_date'      => date('Y-m-d H:i:s'),
            'trans_comment'   => $comment,
            'trans_inventory' => $delta,
            'trans_location'  => $locationId,
        ]);
    }
}
