<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryNotes extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'delivery_note_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'delivery_note_number'        => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'customer_id'                 => ['type' => 'INT', 'constraint' => 10],
            'supplier_id'                 => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'sales_order_id'              => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'original_sales_order_number' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'invoice_id'                  => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'original_invoice_number'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'quotation_id'                => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'original_quotation_number'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'delivery_date'               => ['type' => 'DATE'],
            'warehouse_id'                => ['type' => 'INT', 'constraint' => 10],
            'delivery_address'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'delivery_person_id'          => ['type' => 'INT', 'constraint' => 10],
            'transport_details'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'ordered_quantity'            => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0],
            'delivered_quantity'          => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0],
            'remaining_quantity'          => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0],
            'batch_number'                => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'serial_numbers'              => ['type' => 'TEXT', 'null' => true],
            'delivery_notes'              => ['type' => 'TEXT', 'null' => true],
            'status'                      => ['type' => 'ENUM', 'constraint' => "'draft', 'being_prepared', 'ready_for_dispatch', 'prepared', 'dispatched', 'in_transit', 'delivered', 'partially_delivered', 'failed', 'returned'", 'default' => 'draft'],
            'expected_delivery_date'      => ['type' => 'DATE', 'null' => true],
            'actual_delivery_date'        => ['type' => 'DATE', 'null' => true],
            'delivery_person_signature'   => ['type' => 'TEXT', 'null' => true],
            'receiver_name'               => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'receiver_phone'              => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'proof_of_delivery'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'delivery_confirmation'       => ['type' => 'TEXT', 'null' => true],
            'delivery_discrepancies'      => ['type' => 'TEXT', 'null' => true],
            'damage_report'               => ['type' => 'TEXT', 'null' => true],
            'delivery_rejection_reason'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'                  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                  => ['type' => 'DATETIME', 'null' => true],
            'created_by'                  => ['type' => 'INT', 'constraint' => 10],
            'updated_by'                  => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'deleted'                     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('delivery_note_id', true);
        $this->forge->addKey(['customer_id', 'delivery_date']);
        $this->forge->addKey(['supplier_id', 'delivery_date']);
        $this->forge->addKey(['sales_order_id', 'delivery_date']);
        $this->forge->addKey(['created_by', 'delivery_date']);
        $this->forge->addUniqueKey(['customer_id', 'supplier_id', 'original_sales_order_number'], 'delivery_note_unique_ref');
        $this->forge->addForeignKey('customer_id', 'customers', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('sales_order_id', 'sales', 'sale_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('invoice_id', 'sales', 'sale_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('quotation_id', 'sales', 'sale_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('warehouse_id', 'stock_locations', 'location_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('delivery_person_id', 'employees', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'NO ACTION');
        $this->forge->addForeignKey('updated_by', 'employees', 'person_id', 'SET NULL', 'NO ACTION');
        $this->forge->createTable('delivery_notes', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('delivery_notes', true);
    }
}
