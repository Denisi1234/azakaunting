<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPosRefundAndPaymentVerification extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('return_of_sale_id', 'sales')) {
            $this->forge->addColumn('sales', [
                'return_of_sale_id' => ['type' => 'INT', 'null' => true],
            ]);
        }
        if (! $this->db->fieldExists('return_of_line', 'sales_items')) {
            $this->forge->addColumn('sales_items', [
                'return_of_line' => ['type' => 'INT', 'null' => true],
            ]);
        }
        if (! isset($this->db->getIndexData('sales')['sales_return_receipt_idx'])) {
            $this->forge->addKey('return_of_sale_id', false, false, 'sales_return_receipt_idx');
            $this->forge->processIndexes('sales');
        }

        $this->forge->addField([
            'provider' => ['type' => 'VARCHAR', 'constraint' => 24],
            'confirmation_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'sale_id' => ['type' => 'INT'],
            'amount' => ['type' => 'DECIMAL', 'constraint' => '15,4'],
            'currency' => ['type' => 'CHAR', 'constraint' => 3],
            'verified_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['provider', 'confirmation_code'], true);
        $this->forge->addKey('sale_id');
        $this->forge->addForeignKey('sale_id', 'sales', 'sale_id', onUpdate: 'RESTRICT', onDelete: 'RESTRICT');
        $this->forge->createTable('pos_payment_confirmations', true);
        $this->db->resetDataCache();
    }

    public function down(): void
    {
        $this->forge->dropTable('pos_payment_confirmations', true);
        $this->forge->dropKey('sales', 'sales_return_receipt_idx', prefixKeyName: false);
        $this->forge->dropColumn('sales_items', 'return_of_line');
        $this->forge->dropColumn('sales', 'return_of_sale_id');
    }
}
