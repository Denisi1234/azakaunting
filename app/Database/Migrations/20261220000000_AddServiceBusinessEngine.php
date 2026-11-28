<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddServiceBusinessEngine extends Migration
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
        if (! $this->tableExists('service_requests')) {
            $this->forge->addField([
                'service_request_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'request_number'         => ['type' => 'VARCHAR', 'constraint' => 50],
                'customer_id'            => ['type' => 'INT', 'constraint' => 10],
                'lead_id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'catalog_item_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'service_ticket_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'title'                  => ['type' => 'VARCHAR', 'constraint' => 200],
                'service_category'       => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'General Services'],
                'scope_description'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'site_location'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'priority'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'requested_date'         => ['type' => 'DATE'],
                'target_completion_date' => ['type' => 'DATE', 'null' => true, 'default' => null],
                'estimated_budget'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'assigned_to'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'status'                 => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'new'],
                'quotation_doc_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'service_order_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'created_by'             => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'             => ['type' => 'DATETIME'],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('service_request_id', true);
            $this->forge->addUniqueKey(['organization_id', 'request_number'], 'svc_req_org_num_uq');
            $this->forge->addKey(['organization_id', 'customer_id', 'status']);
            $this->forge->createTable('service_requests', true);
        }

        if (! $this->tableExists('service_orders')) {
            $this->forge->addField([
                'service_order_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'order_number'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'service_request_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'customer_id'        => ['type' => 'INT', 'constraint' => 10],
                'quotation_doc_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'sales_order_doc_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'contract_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'title'              => ['type' => 'VARCHAR', 'constraint' => 200],
                'scope_summary'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'site_location'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'scheduled_start'    => ['type' => 'DATE', 'null' => true, 'default' => null],
                'scheduled_end'      => ['type' => 'DATE', 'null' => true, 'default' => null],
                'actual_start'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'actual_end'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'lead_technician_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'billing_model'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'fixed_fee'],
                'currency_code'      => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'subtotal'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'discount_total'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_total'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'billed_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
                'invoice_doc_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'notes'              => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('service_order_id', true);
            $this->forge->addUniqueKey(['organization_id', 'order_number'], 'svc_ord_org_num_uq');
            $this->forge->addKey(['organization_id', 'customer_id', 'status']);
            $this->forge->createTable('service_orders', true);
        }

        if (! $this->tableExists('service_order_items')) {
            $this->forge->addField([
                'service_order_item_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'service_order_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'line_no'               => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'catalog_item_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'description'           => ['type' => 'VARCHAR', 'constraint' => 255],
                'unit_of_measure'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'hour'],
                'quantity'              => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'delivered_quantity'    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'unit_price'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'discount_percent'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'tax_rate'              => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'line_subtotal'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_tax'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_total'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            ]);
            $this->forge->addKey('service_order_item_id', true);
            $this->forge->addKey(['organization_id', 'service_order_id']);
            $this->forge->createTable('service_order_items', true);
        }

        if (! $this->tableExists('service_delivery_records')) {
            $this->forge->addField([
                'delivery_record_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'record_number'      => ['type' => 'VARCHAR', 'constraint' => 50],
                'service_order_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'customer_id'        => ['type' => 'INT', 'constraint' => 10],
                'performed_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'service_date'       => ['type' => 'DATE'],
                'hours_worked'       => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => '0.00'],
                'progress_percent'   => ['type' => 'INT', 'constraint' => 3, 'default' => 0],
                'work_summary'       => ['type' => 'TEXT'],
                'deliverables_json'  => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'materials_used'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'site_contact_name'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'customer_signed_by' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'customer_signed_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'logged'],
                'created_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('delivery_record_id', true);
            $this->forge->addUniqueKey(['organization_id', 'record_number'], 'svc_del_org_num_uq');
            $this->forge->addKey(['organization_id', 'service_order_id']);
            $this->forge->createTable('service_delivery_records', true);
        }

        if (! $this->tableExists('service_completion_certificates')) {
            $this->forge->addField([
                'certificate_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'certificate_number'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'service_order_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'customer_id'              => ['type' => 'INT', 'constraint' => 10],
                'completion_date'          => ['type' => 'DATE'],
                'scope_delivered_summary'  => ['type' => 'TEXT'],
                'deliverables_verified'    => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'quality_rating'           => ['type' => 'TINYINT', 'constraint' => 2, 'null' => true, 'default' => null],
                'warranty_period_days'     => ['type' => 'INT', 'constraint' => 5, 'default' => 90],
                'warranty_expiry_date'     => ['type' => 'DATE', 'null' => true, 'default' => null],
                'certified_by'             => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'customer_signatory_name'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'customer_signatory_title' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'customer_signed_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'status'                   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'issued'],
                'remarks'                  => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'               => ['type' => 'DATETIME'],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('certificate_id', true);
            $this->forge->addUniqueKey(['organization_id', 'certificate_number'], 'svc_cert_org_num_uq');
            $this->forge->addKey(['organization_id', 'service_order_id']);
            $this->forge->createTable('service_completion_certificates', true);
        }

        if (! $this->tableExists('commercial_financial_postings')) {
            $this->forge->addField([
                'posting_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'source_type'         => ['type' => 'VARCHAR', 'constraint' => 30],
                'source_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'reference_number'    => ['type' => 'VARCHAR', 'constraint' => 60],
                'journal_entry_id'    => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'posting_date'        => ['type' => 'DATE'],
                'debit_account_code'  => ['type' => 'VARCHAR', 'constraint' => 20],
                'credit_account_code' => ['type' => 'VARCHAR', 'constraint' => 20],
                'gross_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'net_revenue'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'cash_collected'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'currency_code'       => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'posted'],
                'created_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'          => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('posting_id', true);
            $this->forge->addUniqueKey(['organization_id', 'source_type', 'source_id'], 'comm_fin_post_src_uq');
            $this->forge->addKey(['organization_id', 'posting_date']);
            $this->forge->createTable('commercial_financial_postings', true);
        }
    }

    public function down(): void
    {
        foreach ([
            'commercial_financial_postings',
            'service_completion_certificates',
            'service_delivery_records',
            'service_order_items',
            'service_orders',
            'service_requests',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
