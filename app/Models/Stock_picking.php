<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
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

    public function workspaceQuery(): BaseBuilder
    {
        $locations = array_keys(model(Stock_location::class)->get_allowed_locations('items'));

        return $this->db->table('stock_pickings')->whereIn('location_id', $locations === [] ? [0] : $locations);
    }

    public function findInWorkspace(int $pickingId, bool $forUpdate = false): ?array
    {
        $builder = $this->workspaceQuery()->where('picking_id', $pickingId);
        if ($forUpdate && $this->db->DBDriver === 'MySQLi') {
            return $this->db->query($builder->getCompiledSelect() . ' FOR UPDATE')->getRowArray();
        }

        return $builder->get()->getRowArray();
    }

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
        if ($this->findInWorkspace($pickingId) === null) {
            return [];
        }

        return $this->db->table('stock_picking_lines AS l')
            ->select('l.*, i.name AS item_name, i.item_number')
            ->join('items AS i', 'i.item_id = l.item_id', 'left')
            ->where('l.picking_id', $pickingId)
            ->get()
            ->getResultArray();
    }

    public function replaceLines(int $pickingId, array $lines): bool
    {
        if ($this->findInWorkspace($pickingId) === null
            || ! $this->db->table('stock_picking_lines')->where('picking_id', $pickingId)->delete()
        ) {
            return false;
        }

        foreach ($lines as $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            $demand = (float) ($line['demand_qty'] ?? 0);
            if ($itemId <= 0 || $demand <= 0) {
                continue;
            }
            if (! $this->db->table('stock_picking_lines')->insert([
                'picking_id' => $pickingId,
                'item_id'    => $itemId,
                'demand_qty' => $demand,
                'done_qty'   => (float) ($line['done_qty'] ?? 0),
            ])) {
                return false;
            }
        }

        return true;
    }

    public function validatePicking(int $pickingId, int $userId): bool
    {
        $this->db->transStart();
        $picking = $this->findInWorkspace($pickingId, forUpdate: true);
        if ($picking === null || ! in_array($picking['status'], ['draft', 'ready'], true)
            || ! in_array($picking['operation_type'], ['receipts', 'deliveries'], true)
        ) {
            $this->db->transRollback();

            return false;
        }

        $claimed = $this->workspaceQuery()->where('picking_id', $pickingId)
            ->whereIn('status', ['draft', 'ready'])->update(['status' => 'done', 'updated_at' => date('Y-m-d H:i:s')]);
        if (! $claimed || $this->db->affectedRows() !== 1) {
            $this->db->transRollback();

            return false;
        }

        $sign = $picking['operation_type'] === 'deliveries' ? -1 : 1;
        $locationId = (int) $picking['location_id'];
        $lines = $this->getLines($pickingId);
        if ($lines === []) {
            $this->db->transRollback();

            return false;
        }
        foreach ($lines as $line) {
            $doneQty = (float) ($line['done_qty'] > 0 ? $line['done_qty'] : $line['demand_qty']);
            $updated = $this->db->table('stock_picking_lines')->where('line_id', $line['line_id'])
                ->update(['done_qty' => $doneQty]);
            if (! $updated || ! $this->applyStockDelta((int) $line['item_id'], $locationId, $sign * $doneQty, $userId, $picking['reference'])) {
                $this->db->transRollback();

                return false;
            }
        }

        return $this->db->transComplete();
    }

    public function applyStockDelta(int $itemId, int $locationId, float $delta, int $userId, string $comment): bool
    {
        if (! model(Item::class)->hasCatalogItem($itemId) || ! model(Stock_location::class)->is_allowed_location($locationId)) {
            return false;
        }

        $this->db->transStart();
        if (! model(Item_quantity::class)->changeQuantity($itemId, $locationId, $delta, requireAvailableStock: true)
            || ! $this->db->table('inventory')->insert([
                'trans_items'     => $itemId,
                'trans_user'      => $userId,
                'trans_date'      => date('Y-m-d H:i:s'),
                'trans_comment'   => $comment,
                'trans_inventory' => $delta,
                'trans_location'  => $locationId,
            ])
        ) {
            $this->db->transRollback();

            return false;
        }

        return $this->db->transComplete();
    }
}
