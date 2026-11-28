<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentReceipts extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'receipt_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'receipt_number'        => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'customer_id'           => ['type' => 'INT', 'constraint' => 10],
            'payment_date'          => ['type' => 'DATE'],
            'invoice_reference'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'payment_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'payment_method'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'transaction_reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'received_by'           => ['type' => 'INT', 'constraint' => 10],
            'deposit_account'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'attachment'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'                => ['type' => 'ENUM', 'constraint' => "'draft', 'confirmed', 'reversed', 'refunded'", 'default' => 'draft'],
            'reversal_receipt_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'refund_receipt_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            'created_by'            => ['type' => 'INT', 'constraint' => 10],
            'updated_by'            => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'deleted'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('receipt_id', true);
        $this->forge->addKey(['customer_id', 'payment_date']);
        $this->forge->addKey(['created_by', 'payment_date']);
        $this->forge->addForeignKey('customer_id', 'customers', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('received_by', 'employees', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('reversal_receipt_id', 'payment_receipts', 'receipt_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('refund_receipt_id', 'payment_receipts', 'receipt_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'NO ACTION');
        $this->forge->addForeignKey('updated_by', 'employees', 'person_id', 'SET NULL', 'NO ACTION');
        $this->forge->createTable('payment_receipts', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_receipts', true);
    }
}
