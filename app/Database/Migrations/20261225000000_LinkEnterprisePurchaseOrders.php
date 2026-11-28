<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LinkEnterprisePurchaseOrders extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('purchase_orders', [
            'enterprise_po_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'unique' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('purchase_orders', 'enterprise_po_id');
    }
}
