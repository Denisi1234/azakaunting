<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Migration_CreateOdooInventoryTables extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('stock_pickings')) {
            $this->forge->addField([
                'picking_id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'reference' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                ],
                'operation_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'default'    => 'receipts',
                ],
                'partner_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'location_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'scheduled_date' => [
                    'type' => 'DATETIME',
                ],
                'source_document' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'is_urgent' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'default'    => 'draft',
                ],
                'note' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('picking_id', true);
            $this->forge->addKey('operation_type');
            $this->forge->addKey('status');
            $this->forge->createTable('stock_pickings', true);
        }

        if (! $this->db->tableExists('stock_picking_lines')) {
            $this->forge->addField([
                'line_id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'picking_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'item_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'demand_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
                'done_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
            ]);
            $this->forge->addKey('line_id', true);
            $this->forge->addKey('picking_id');
            $this->forge->addKey('item_id');
            $this->forge->createTable('stock_picking_lines', true);
        }

        if (! $this->db->tableExists('stock_scraps')) {
            $this->forge->addField([
                'scrap_id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'reference' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                ],
                'item_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'location_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'quantity' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 1,
                ],
                'reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],











                
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'default'    => 'draft',
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('scrap_id', true);
            $this->forge->addKey('item_id');
            $this->forge->createTable('stock_scraps', true);
        }

        if (! $this->db->tableExists('stock_adjustments')) {
            $this->forge->addField([
                'adjustment_id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'item_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'location_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'theoretical_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
                'counted_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
                'difference_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'default'    => 'applied',
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('adjustment_id', true);
            $this->forge->addKey('item_id');
            $this->forge->createTable('stock_adjustments', true);
        }

        if (! $this->db->tableExists('reordering_rules')) {
            $this->forge->addField([
                'rule_id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'item_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'location_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'min_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
                'max_qty' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'default'    => 0,
                ],
                'active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('rule_id', true);
            $this->forge->addKey('item_id');
            $this->forge->createTable('reordering_rules', true);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('reordering_rules', true);
        $this->forge->dropTable('stock_adjustments', true);
        $this->forge->dropTable('stock_scraps', true);
        $this->forge->dropTable('stock_picking_lines', true);
        $this->forge->dropTable('stock_pickings', true);
    }
}
