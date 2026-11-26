<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCommercialSalesLifecycle extends Migration
{
    private function tableExists(string $table): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$this->db->database, $realTable],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    public function up(): void
    {
        if (! $this->tableExists('commercial_leads')) {
            $this->forge->addField([
                'lead_id'                  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'lead_number'              => ['type' => 'VARCHAR', 'constraint' => 40],
                'company_name'             => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'contact_name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'email'                    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'phone'                    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'source'                   => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'inbound'],
                'estimated_value'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'                   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'new'],
                'owner_id'                 => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'customer_id'              => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'converted_opportunity_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'notes'                    => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'next_follow_up_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'               => ['type' => 'DATETIME'],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('lead_id', true);
            $this->forge->addUniqueKey(['organization_id', 'lead_number'], 'commercial_leads_org_num_uq');
            $this->forge->addKey(['organization_id', 'status']);
            $this->forge->createTable('commercial_leads', true);
        }

        if (! $this->tableExists('commercial_opportunities')) {
            $this->forge->addField([
                'opportunity_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'opportunity_number'  => ['type' => 'VARCHAR', 'constraint' => 40],
                'lead_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'customer_id'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'title'               => ['type' => 'VARCHAR', 'constraint' => 200],
                'stage'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'qualification'],
                'probability'         => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 25],
                'expected_value'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'weighted_value'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'expected_close_date' => ['type' => 'DATE', 'null' => true, 'default' => null],
                'owner_id'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'lost_reason'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'notes'               => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'closed_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'          => ['type' => 'DATETIME'],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('opportunity_id', true);
            $this->forge->addUniqueKey(['organization_id', 'opportunity_number'], 'commercial_opps_org_num_uq');
            $this->forge->addKey(['organization_id', 'stage']);
            $this->forge->addKey(['organization_id', 'customer_id']);
            $this->forge->createTable('commercial_opportunities', true);
        }

        if (! $this->tableExists('commercial_documents')) {
            $this->forge->addField([
                'commercial_doc_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'doc_type'             => ['type' => 'VARCHAR', 'constraint' => 30],
                'doc_number'           => ['type' => 'VARCHAR', 'constraint' => 50],
                'customer_id'          => ['type' => 'INT', 'constraint' => 10],
                'opportunity_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'source_document_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'salesperson_id'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'department_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'issue_date'           => ['type' => 'DATE'],
                'due_date'             => ['type' => 'DATE', 'null' => true, 'default' => null],
                'valid_until'          => ['type' => 'DATE', 'null' => true, 'default' => null],
                'currency_code'        => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'tax_registration_no'  => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'subtotal'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'discount_total'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_total'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'amount_paid'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'credit_applied'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'balance_due'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'draft'],
                'delivery_address'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'transport_details'    => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'default' => null],
                'received_by_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'delivered_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'return_reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'restock_items'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'terms_and_conditions' => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'notes'                => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'           => ['type' => 'DATETIME'],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('commercial_doc_id', true);
            $this->forge->addUniqueKey(['organization_id', 'doc_number'], 'commercial_docs_org_num_uq');
            $this->forge->addKey(['organization_id', 'doc_type', 'status']);
            $this->forge->addKey(['organization_id', 'customer_id', 'doc_type']);
            $this->forge->addKey(['organization_id', 'source_document_id']);
            $this->forge->createTable('commercial_documents', true);
        }

        if (! $this->tableExists('commercial_document_items')) {
            $this->forge->addField([
                'doc_item_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'commercial_doc_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'line_no'            => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'item_id'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'description'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'quantity'           => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'delivered_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'returned_quantity'  => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'unit_price'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'discount_percent'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'tax_rate'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'line_subtotal'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_tax'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_total'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            ]);
            $this->forge->addKey('doc_item_id', true);
            $this->forge->addKey(['organization_id', 'commercial_doc_id']);
            $this->forge->createTable('commercial_document_items', true);
        }

        if (! $this->tableExists('commercial_receipts')) {
            $this->forge->addField([
                'commercial_receipt_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'receipt_number'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'customer_id'           => ['type' => 'INT', 'constraint' => 10],
                'invoice_doc_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'payment_date'          => ['type' => 'DATE'],
                'amount'                => ['type' => 'DECIMAL', 'constraint' => '15,2'],
                'payment_method'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'bank_transfer'],
                'reference_no'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'deposit_account'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'received_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'posted'],
                'notes'                 => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'            => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('commercial_receipt_id', true);
            $this->forge->addUniqueKey(['organization_id', 'receipt_number'], 'commercial_receipts_org_num_uq');
            $this->forge->addKey(['organization_id', 'customer_id', 'payment_date']);
            $this->forge->addKey(['organization_id', 'invoice_doc_id']);
            $this->forge->createTable('commercial_receipts', true);
        }
    }

    public function down(): void
    {
        foreach ([
            'commercial_receipts',
            'commercial_document_items',
            'commercial_documents',
            'commercial_opportunities',
            'commercial_leads',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
