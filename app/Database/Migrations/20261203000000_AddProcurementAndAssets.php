<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProcurementAndAssets extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'requisition_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'request_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'requester_id'    => ['type' => 'INT', 'constraint' => 10],
            'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'item_name'       => ['type' => 'VARCHAR', 'constraint' => 200],
            'quantity'        => ['type' => 'INT', 'constraint' => 10, 'default' => 1],
            'estimated_cost'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('requisition_id', true);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('purchase_requisitions', true);

        $this->forge->addField([
            'asset_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'asset_tag'       => ['type' => 'VARCHAR', 'constraint' => 64],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 200],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 60],
            'serial_no'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
            'purchase_cost'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'custodian_id'    => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'location_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'available'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('asset_id', true);
        $this->forge->addKey(['organization_id', 'asset_tag']);
        $this->forge->createTable('assets', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('assets', true);
        $this->forge->dropTable('purchase_requisitions', true);
    }
}
