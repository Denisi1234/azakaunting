<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDebitNotes extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'debit_note_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'debit_note_number'       => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'customer_id'             => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'supplier_id'             => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'original_invoice_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'original_invoice_number' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'debit_note_date'         => ['type' => 'DATE'],
            'approval_date'           => ['type' => 'DATE', 'null' => true],
            'reason_code'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'description'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'adjustment_reason'       => ['type' => 'TEXT', 'null' => true],
            'additional_charge'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'quantity'                => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 1, 'null' => true],
            'unit_price'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'tax_amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'tax_type'                => ['type' => 'ENUM', 'constraint' => "'taxable', 'tax_exempt'", 'default' => 'taxable'],
            'supporting_documents'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'approval_details'        => ['type' => 'TEXT', 'null' => true],
            'approver_id'             => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'status'                  => ['type' => 'ENUM', 'constraint' => "'draft', 'pending_approval', 'approved', 'issued', 'settled', 'cancelled'", 'default' => 'draft'],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME', 'null' => true],
            'created_by'              => ['type' => 'INT', 'constraint' => 10],
            'updated_by'              => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'deleted'                 => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('debit_note_id', true);
        $this->forge->addKey(['customer_id', 'debit_note_date']);
        $this->forge->addKey(['supplier_id', 'debit_note_date']);
        $this->forge->addKey(['created_by', 'debit_note_date']);
        $this->forge->addUniqueKey(['customer_id', 'supplier_id', 'original_invoice_number'], 'debit_note_unique_ref');
        $this->forge->addForeignKey('customer_id', 'customers', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('original_invoice_id', 'sales', 'sale_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('approver_id', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'NO ACTION');
        $this->forge->addForeignKey('updated_by', 'employees', 'person_id', 'SET NULL', 'NO ACTION');
        $this->forge->createTable('debit_notes', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('debit_notes', true);
    }
}
