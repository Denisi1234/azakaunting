<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInventoryWarehouseEngine extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'category_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'code'               => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'               => ['type' => 'VARCHAR', 'constraint' => 120],
            'parent_category_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description'        => ['type' => 'TEXT', 'null' => true],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('category_id', true);
        $this->forge->addUniqueKey(['organization_id', 'code']);
        $this->forge->createTable('wh_categories', true);

        $this->forge->addField([
            'uom_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'code'              => ['type' => 'VARCHAR', 'constraint' => 24],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 80],
            'base_uom_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'conversion_factor' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 1.0000],
            'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('uom_id', true);
        $this->forge->addUniqueKey(['organization_id', 'code']);
        $this->forge->createTable('wh_units', true);

        $this->forge->addField([
            'warehouse_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'code'                 => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'                 => ['type' => 'VARCHAR', 'constraint' => 140],
            'warehouse_type'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'main'],
            'branch_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'manager_id'           => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'address'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'contact_phone'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'capacity_units'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'allow_negative_stock' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_default'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('warehouse_id', true);
        $this->forge->addUniqueKey(['organization_id', 'code']);
        $this->forge->createTable('wh_warehouses', true);

        $this->forge->addField([
            'item_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'sku'              => ['type' => 'VARCHAR', 'constraint' => 60],
            'barcode'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 180],
            'description'      => ['type' => 'TEXT', 'null' => true],
            'category_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'uom_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'item_type'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'finished_good'],
            'valuation_method' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'weighted_average'],
            'standard_cost'    => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'selling_price'    => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'reorder_level'    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 10.000],
            'reorder_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 25.000],
            'safety_stock'     => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 5.000],
            'max_stock_level'  => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'track_batches'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'track_serials'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'shelf_life_days'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'pos_item_id'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'       => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('item_id', true);
        $this->forge->addUniqueKey(['organization_id', 'sku']);
        $this->forge->addKey(['organization_id', 'category_id']);
        $this->forge->createTable('wh_items', true);

        $this->forge->addField([
            'balance_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'on_hand_qty'       => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'reserved_qty'      => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'available_qty'     => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'in_transit_qty'    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'average_unit_cost' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'total_value'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'bin_location'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'last_movement_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('balance_id', true);
        $this->forge->addUniqueKey(['organization_id', 'warehouse_id', 'item_id']);
        $this->forge->createTable('wh_stock_balances', true);

        $this->forge->addField([
            'rule_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'warehouse_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'safety_stock'     => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'reorder_level'    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'reorder_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'max_stock_level'  => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('rule_id', true);
        $this->forge->addUniqueKey(['organization_id', 'warehouse_id', 'item_id']);
        $this->forge->createTable('wh_reorder_rules', true);

        $this->forge->addField([
            'batch_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_number'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'manufactured_date' => ['type' => 'DATE', 'null' => true],
            'expiry_date'       => ['type' => 'DATE', 'null' => true],
            'initial_qty'       => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'remaining_qty'     => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'unit_cost'         => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'notes'             => ['type' => 'TEXT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('batch_id', true);
        $this->forge->addUniqueKey(['organization_id', 'warehouse_id', 'item_id', 'batch_number']);
        $this->forge->addKey(['organization_id', 'expiry_date']);
        $this->forge->createTable('wh_batches', true);

        $this->forge->addField([
            'serial_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'item_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'serial_number'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'in_stock'],
            'unit_cost'       => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'reference_doc'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('serial_id', true);
        $this->forge->addUniqueKey(['organization_id', 'item_id', 'serial_number']);
        $this->forge->addKey(['organization_id', 'warehouse_id', 'status']);
        $this->forge->createTable('wh_serial_numbers', true);

        $this->forge->addField([
            'movement_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'movement_number'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'movement_type'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'warehouse_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'quantity_change'  => ['type' => 'DECIMAL', 'constraint' => '15,3'],
            'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'total_cost'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'balance_after'    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'reference_type'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'reference_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'reason_code'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'journal_entry_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_by'       => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'movement_date'    => ['type' => 'DATE'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('movement_id', true);
        $this->forge->addKey(['organization_id', 'warehouse_id', 'item_id']);
        $this->forge->addKey(['organization_id', 'movement_type']);
        $this->forge->createTable('wh_stock_movements', true);

        $this->forge->addField([
            'layer_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'warehouse_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'source_movement_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'received_at'        => ['type' => 'DATETIME'],
            'initial_qty'        => ['type' => 'DECIMAL', 'constraint' => '15,3'],
            'remaining_qty'      => ['type' => 'DECIMAL', 'constraint' => '15,3'],
            'unit_cost'          => ['type' => 'DECIMAL', 'constraint' => '15,4'],
        ]);
        $this->forge->addKey('layer_id', true);
        $this->forge->addKey(['organization_id', 'warehouse_id', 'item_id', 'received_at']);
        $this->forge->createTable('wh_cost_layers', true);

        $this->forge->addField([
            'reservation_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'reservation_number'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'warehouse_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'quantity'              => ['type' => 'DECIMAL', 'constraint' => '15,3'],
            'reference_type'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'sales_order'],
            'reference_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'reference_label'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'expires_at'            => ['type' => 'DATE', 'null' => true],
            'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'fulfilled_movement_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'notes'                 => ['type' => 'TEXT', 'null' => true],
            'created_by'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('reservation_id', true);
        $this->forge->addUniqueKey(['organization_id', 'reservation_number']);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('wh_reservations', true);

        $this->forge->addField([
            'transfer_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'transfer_number'          => ['type' => 'VARCHAR', 'constraint' => 50],
            'source_warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'destination_warehouse_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'transfer_date'            => ['type' => 'DATE'],
            'status'                   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'draft'],
            'total_value'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'dispatched_by'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'dispatched_at'            => ['type' => 'DATETIME', 'null' => true],
            'received_by'              => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'received_at'              => ['type' => 'DATETIME', 'null' => true],
            'notes'                    => ['type' => 'TEXT', 'null' => true],
            'created_by'               => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'               => ['type' => 'DATETIME', 'null' => true],
            'updated_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('transfer_id', true);
        $this->forge->addUniqueKey(['organization_id', 'transfer_number']);
        $this->forge->createTable('wh_transfers', true);

        $this->forge->addField([
            'transfer_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'transfer_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_number'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'requested_qty'    => ['type' => 'DECIMAL', 'constraint' => '15,3'],
            'dispatched_qty'   => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'received_qty'     => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'line_value'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
        ]);
        $this->forge->addKey('transfer_item_id', true);
        $this->forge->addKey(['organization_id', 'transfer_id']);
        $this->forge->createTable('wh_transfer_items', true);

        $this->forge->addField([
            'stocktake_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'stocktake_number'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'warehouse_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'count_date'           => ['type' => 'DATE'],
            'scope_label'          => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'Full Warehouse Count'],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'open'],
            'total_items_counted'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'total_variance_value' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'posted_by'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'posted_at'            => ['type' => 'DATETIME', 'null' => true],
            'notes'                => ['type' => 'TEXT', 'null' => true],
            'created_by'           => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('stocktake_id', true);
        $this->forge->addUniqueKey(['organization_id', 'stocktake_number']);
        $this->forge->createTable('wh_stocktakes', true);

        $this->forge->addField([
            'line_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'stocktake_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'system_qty'      => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'counted_qty'     => ['type' => 'DECIMAL', 'constraint' => '15,3', 'null' => true],
            'variance_qty'    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 0.000],
            'unit_cost'       => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0.0000],
            'variance_value'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('line_id', true);
        $this->forge->addKey(['organization_id', 'stocktake_id']);
        $this->forge->createTable('wh_stocktake_lines', true);
    }

    public function down(): void
    {
        $tables = [
            'wh_stocktake_lines',
            'wh_stocktakes',
            'wh_transfer_items',
            'wh_transfers',
            'wh_reservations',
            'wh_cost_layers',
            'wh_stock_movements',
            'wh_serial_numbers',
            'wh_batches',
            'wh_reorder_rules',
            'wh_stock_balances',
            'wh_items',
            'wh_warehouses',
            'wh_units',
            'wh_categories',
        ];

        foreach ($tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
