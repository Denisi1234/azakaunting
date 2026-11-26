<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandProcurement extends Migration
{
    private function tableExists(string $table): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query('SELECT COUNT(*) AS cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?', [$this->db->database, $realTable])->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query('SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$this->db->database, $realTable, $column])->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    public function up(): void
    {
        if (! $this->columnExists('purchase_orders', 'supplier_reference')) {
            $this->forge->addColumn('purchase_orders', [
                'supplier_reference'   => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'payment_terms'        => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'delivery_location_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'shipping_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'discount'             => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'discount_type'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tax'                  => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'total'                => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'project_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'budget_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true, 'default' => null],
                'budget_checked'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'revision'             => ['type' => 'INT', 'constraint' => 10, 'default' => 1],
                'attachment'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'rfq_sent_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'sent_by'              => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'sent_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'rejected_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'rejected_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'rejection_reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'closed_by'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'closed_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
        }

        if (! $this->columnExists('purchase_order_items', 'line_total')) {
            $this->forge->addColumn('purchase_order_items', [
                'discount'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'discount_type' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tax'           => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'line_total'    => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            ]);
        }

        if (! $this->tableExists('purchase_order_revisions')) {
            $this->forge->addField([
                'revision_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'purchase_order_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'revision'          => ['type' => 'INT', 'constraint' => 10],
                'snapshot'          => ['type' => 'LONGTEXT'],
                'reason'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_by'        => ['type' => 'INT', 'constraint' => 10],
                'created_at'        => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('revision_id', true);
            $this->forge->addKey(['purchase_order_id', 'revision']);
            $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'purchase_order_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'RESTRICT');
            $this->forge->createTable('purchase_order_revisions', true);
        }

        if (! $this->tableExists('purchase_order_quotations')) {
            $this->forge->addField([
                'quotation_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'purchase_order_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'        => ['type' => 'INT', 'constraint' => 10],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'requested'],
                'supplier_reference' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'amount'             => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true, 'default' => null],
                'lead_time_days'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'valid_until'        => ['type' => 'DATE', 'null' => true, 'default' => null],
                'notes'              => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'         => ['type' => 'INT', 'constraint' => 10],
                'created_at'         => ['type' => 'DATETIME'],
                'received_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('quotation_id', true);
            $this->forge->addKey(['purchase_order_id', 'status']);
            $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'purchase_order_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('supplier_id', 'suppliers', 'person_id', 'RESTRICT', 'RESTRICT');
            $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'RESTRICT');
            $this->forge->createTable('purchase_order_quotations', true);
        }

        if (! $this->tableExists('purchase_order_invoices')) {
            $this->forge->addField([
                'invoice_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'purchase_order_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'       => ['type' => 'INT', 'constraint' => 10],
                'invoice_number'    => ['type' => 'VARCHAR', 'constraint' => 64],
                'invoice_date'      => ['type' => 'DATE'],
                'invoice_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,4'],
                'received_value'    => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'variance'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'match_status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'paid_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'payment_status'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unpaid'],
                'notes'             => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'        => ['type' => 'INT', 'constraint' => 10],
                'created_at'        => ['type' => 'DATETIME'],
                'matched_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'matched_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('invoice_id', true);
            $this->forge->addUniqueKey(['purchase_order_id', 'invoice_number']);
            $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'purchase_order_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('supplier_id', 'suppliers', 'person_id', 'RESTRICT', 'RESTRICT');
            $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'RESTRICT');
            $this->forge->addForeignKey('matched_by', 'employees', 'person_id', 'SET NULL', 'RESTRICT');
            $this->forge->createTable('purchase_order_invoices', true);
        }

        if (! $this->tableExists('purchase_order_invoice_payments')) {
            $this->forge->addField([
                'payment_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'invoice_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'amount'         => ['type' => 'DECIMAL', 'constraint' => '15,4'],
                'payment_date'   => ['type' => 'DATE'],
                'payment_method' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true, 'default' => null],
                'reference'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'created_by'     => ['type' => 'INT', 'constraint' => 10],
                'created_at'     => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('payment_id', true);
            $this->forge->addKey('invoice_id');
            $this->forge->addForeignKey('invoice_id', 'purchase_order_invoices', 'invoice_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'RESTRICT');
            $this->forge->createTable('purchase_order_invoice_payments', true);
        }

        if (! $this->tableExists('purchase_order_events')) {
            $this->forge->addField([
                'event_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'purchase_order_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'event_type'        => ['type' => 'VARCHAR', 'constraint' => 32],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true, 'default' => null],
                'description'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'        => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('event_id', true);
            $this->forge->addKey('purchase_order_id');
            $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'purchase_order_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'SET NULL', 'RESTRICT');
            $this->forge->createTable('purchase_order_events', true);
        }

        $this->db->table('purchase_orders')->where('status', 'ordered')->update(['status' => 'sent_to_supplier']);
        $this->db->table('purchase_orders')->where('status', 'received')->update(['status' => 'fully_received']);
        $this->db->query('UPDATE ' . $this->db->prefixTable('purchase_orders') . ' po SET po.total = (SELECT COALESCE(SUM(poi.unit_cost * poi.ordered_quantity), 0) FROM ' . $this->db->prefixTable('purchase_order_items') . ' poi WHERE poi.purchase_order_id = po.purchase_order_id) WHERE po.total = 0');
    }

    public function down(): void
    {
        $this->forge->dropTable('purchase_order_events', true);
        $this->forge->dropTable('purchase_order_invoice_payments', true);
        $this->forge->dropTable('purchase_order_invoices', true);
        $this->forge->dropTable('purchase_order_quotations', true);
        $this->forge->dropTable('purchase_order_revisions', true);

        if ($this->columnExists('purchase_order_items', 'line_total')) {
            $this->forge->dropColumn('purchase_order_items', ['discount', 'discount_type', 'tax', 'line_total']);
        }

        if ($this->columnExists('purchase_orders', 'supplier_reference')) {
            $this->forge->dropColumn('purchase_orders', [
                'supplier_reference', 'payment_terms', 'delivery_location_id', 'shipping_cost', 'discount',
                'discount_type', 'tax', 'total', 'project_id', 'budget_amount', 'budget_checked', 'revision',
                'attachment', 'rfq_sent_at', 'sent_by', 'sent_at', 'rejected_by', 'rejected_at', 'rejection_reason',
                'closed_by', 'closed_at',
            ]);
        }
    }
}
