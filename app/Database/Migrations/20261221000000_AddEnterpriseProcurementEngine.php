<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEnterpriseProcurementEngine extends Migration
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
        if (! $this->tableExists('procurement_supplier_profiles')) {
            $this->forge->addField([
                'supplier_profile_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'         => ['type' => 'INT', 'constraint' => 10],
                'vendor_code'         => ['type' => 'VARCHAR', 'constraint' => 50],
                'legal_name'          => ['type' => 'VARCHAR', 'constraint' => 200],
                'category'            => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'General Goods'],
                'tax_id'              => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'registration_no'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'contact_name'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'email'               => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'phone'               => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'default' => null],
                'address'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'bank_name'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'bank_account_no'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'payment_terms'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Net 30 Days'],
                'credit_limit'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'currency_code'       => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'evaluation_score'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'rating_tier'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unrated'],
                'approval_status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'approved_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'          => ['type' => 'DATETIME'],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('supplier_profile_id', true);
            $this->forge->addUniqueKey(['organization_id', 'vendor_code'], 'proc_sup_org_code_uq');
            $this->forge->addKey(['organization_id', 'supplier_id']);
            $this->forge->createTable('procurement_supplier_profiles', true);
        }

        if (! $this->tableExists('procurement_supplier_evaluations')) {
            $this->forge->addField([
                'evaluation_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'      => ['type' => 'INT', 'constraint' => 10],
                'evaluation_date'  => ['type' => 'DATE'],
                'period_label'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Q4'],
                'quality_score'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'delivery_score'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'price_score'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'compliance_score' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'weighted_score'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'rating_tier'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'B'],
                'remarks'          => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'evaluated_by'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'       => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('evaluation_id', true);
            $this->forge->addKey(['organization_id', 'supplier_id']);
            $this->forge->createTable('procurement_supplier_evaluations', true);
        }

        if (! $this->tableExists('procurement_rfqs')) {
            $this->forge->addField([
                'rfq_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'rfq_number'           => ['type' => 'VARCHAR', 'constraint' => 50],
                'requisition_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'title'                => ['type' => 'VARCHAR', 'constraint' => 200],
                'issue_date'           => ['type' => 'DATE'],
                'submission_deadline'  => ['type' => 'DATE'],
                'delivery_location'    => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'default' => null],
                'currency_code'        => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'terms_notes'          => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
                'awarded_quotation_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'awarded_po_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'created_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'           => ['type' => 'DATETIME'],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('rfq_id', true);
            $this->forge->addUniqueKey(['organization_id', 'rfq_number'], 'proc_rfq_org_num_uq');
            $this->forge->createTable('procurement_rfqs', true);
        }

        if (! $this->tableExists('procurement_rfq_items')) {
            $this->forge->addField([
                'rfq_item_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'rfq_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'line_no'         => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'item_id'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255],
                'unit_of_measure' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unit'],
                'quantity'        => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'target_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            ]);
            $this->forge->addKey('rfq_item_id', true);
            $this->forge->addKey(['organization_id', 'rfq_id']);
            $this->forge->createTable('procurement_rfq_items', true);
        }

        if (! $this->tableExists('procurement_rfq_invitations')) {
            $this->forge->addField([
                'invitation_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'rfq_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'     => ['type' => 'INT', 'constraint' => 10],
                'invited_at'      => ['type' => 'DATETIME'],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'invited'],
            ]);
            $this->forge->addKey('invitation_id', true);
            $this->forge->addKey(['organization_id', 'rfq_id', 'supplier_id']);
            $this->forge->createTable('procurement_rfq_invitations', true);
        }

        if (! $this->tableExists('procurement_supplier_quotations')) {
            $this->forge->addField([
                'quotation_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'quotation_number'   => ['type' => 'VARCHAR', 'constraint' => 50],
                'rfq_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'        => ['type' => 'INT', 'constraint' => 10],
                'supplier_reference' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'quote_date'         => ['type' => 'DATE'],
                'valid_until'        => ['type' => 'DATE', 'null' => true, 'default' => null],
                'lead_time_days'     => ['type' => 'INT', 'constraint' => 5, 'default' => 7],
                'payment_terms'      => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Net 30 Days'],
                'currency_code'      => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'subtotal'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_total'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'shipping_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'submitted'],
                'notes'              => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('quotation_id', true);
            $this->forge->addUniqueKey(['organization_id', 'quotation_number'], 'proc_sqt_org_num_uq');
            $this->forge->addKey(['organization_id', 'rfq_id', 'supplier_id']);
            $this->forge->createTable('procurement_supplier_quotations', true);
        }

        if (! $this->tableExists('procurement_supplier_quotation_items')) {
            $this->forge->addField([
                'quotation_item_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'quotation_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'rfq_item_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'line_no'           => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'item_id'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'description'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'quantity'          => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'unit_price'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_rate'          => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'line_subtotal'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_tax'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_total'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            ]);
            $this->forge->addKey('quotation_item_id', true);
            $this->forge->addKey(['organization_id', 'quotation_id']);
            $this->forge->createTable('procurement_supplier_quotation_items', true);
        }

        if (! $this->tableExists('procurement_purchase_orders')) {
            $this->forge->addField([
                'po_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'po_number'         => ['type' => 'VARCHAR', 'constraint' => 50],
                'requisition_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'rfq_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'quotation_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'supplier_id'       => ['type' => 'INT', 'constraint' => 10],
                'order_date'        => ['type' => 'DATE'],
                'expected_date'     => ['type' => 'DATE', 'null' => true, 'default' => null],
                'delivery_location' => ['type' => 'VARCHAR', 'constraint' => 200, 'default' => 'Main Warehouse'],
                'payment_terms'     => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Net 30 Days'],
                'currency_code'     => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'subtotal'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_total'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'shipping_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'received_value'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'approved'],
                'approved_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'notes'             => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'        => ['type' => 'DATETIME'],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('po_id', true);
            $this->forge->addUniqueKey(['organization_id', 'po_number'], 'proc_po_org_num_uq');
            $this->forge->addKey(['organization_id', 'supplier_id', 'status']);
            $this->forge->createTable('procurement_purchase_orders', true);
        }

        if (! $this->tableExists('procurement_purchase_order_items')) {
            $this->forge->addField([
                'po_item_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'po_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'line_no'           => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'item_id'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'description'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'ordered_quantity'  => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'received_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'returned_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'unit_cost'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_rate'          => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'line_subtotal'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_tax'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'line_total'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            ]);
            $this->forge->addKey('po_item_id', true);
            $this->forge->addKey(['organization_id', 'po_id']);
            $this->forge->createTable('procurement_purchase_order_items', true);
        }

        if (! $this->tableExists('procurement_grns')) {
            $this->forge->addField([
                'grn_id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'grn_number'            => ['type' => 'VARCHAR', 'constraint' => 50],
                'po_id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'supplier_id'           => ['type' => 'INT', 'constraint' => 10],
                'received_date'         => ['type' => 'DATE'],
                'warehouse_name'        => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => 'Main Warehouse'],
                'supplier_delivery_ref' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'inspection_status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'passed'],
                'accepted_value'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'received_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'notes'                 => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'            => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('grn_id', true);
            $this->forge->addUniqueKey(['organization_id', 'grn_number'], 'proc_grn_org_num_uq');
            $this->forge->addKey(['organization_id', 'po_id']);
            $this->forge->createTable('procurement_grns', true);
        }

        if (! $this->tableExists('procurement_grn_items')) {
            $this->forge->addField([
                'grn_item_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'grn_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'po_item_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'description'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'ordered_quantity'  => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'received_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'accepted_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'rejected_quantity' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '0.000'],
                'unit_cost'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_rate'          => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'accepted_total'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'batch_number'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'rejection_reason'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('grn_item_id', true);
            $this->forge->addKey(['organization_id', 'grn_id']);
            $this->forge->createTable('procurement_grn_items', true);
        }

        if (! $this->tableExists('procurement_supplier_invoices')) {
            $this->forge->addField([
                'supplier_invoice_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'voucher_number'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'vendor_invoice_no'    => ['type' => 'VARCHAR', 'constraint' => 80],
                'po_id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'grn_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'supplier_id'          => ['type' => 'INT', 'constraint' => 10],
                'invoice_date'         => ['type' => 'DATE'],
                'due_date'             => ['type' => 'DATE'],
                'currency_code'        => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'subtotal'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_total'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'return_credit_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'amount_paid'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'balance_due'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'match_status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
                'variance_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'recorded'],
                'journal_entry_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'notes'                => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'           => ['type' => 'DATETIME'],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('supplier_invoice_id', true);
            $this->forge->addUniqueKey(['organization_id', 'voucher_number'], 'proc_sinv_org_num_uq');
            $this->forge->addKey(['organization_id', 'supplier_id', 'status']);
            $this->forge->createTable('procurement_supplier_invoices', true);
        }

        if (! $this->tableExists('procurement_purchase_returns')) {
            $this->forge->addField([
                'return_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'return_number'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'po_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'grn_id'              => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'supplier_invoice_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'supplier_id'         => ['type' => 'INT', 'constraint' => 10],
                'return_date'         => ['type' => 'DATE'],
                'reason'              => ['type' => 'VARCHAR', 'constraint' => 255],
                'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_total'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_credit'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'dispatched'],
                'created_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'          => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('return_id', true);
            $this->forge->addUniqueKey(['organization_id', 'return_number'], 'proc_prn_org_num_uq');
            $this->forge->addKey(['organization_id', 'po_id']);
            $this->forge->createTable('procurement_purchase_returns', true);
        }

        if (! $this->tableExists('procurement_purchase_return_items')) {
            $this->forge->addField([
                'return_item_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'return_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'po_item_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255],
                'quantity'        => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'unit_cost'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tax_rate'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'line_total'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            ]);
            $this->forge->addKey('return_item_id', true);
            $this->forge->addKey(['organization_id', 'return_id']);
            $this->forge->createTable('procurement_purchase_return_items', true);
        }

        if (! $this->tableExists('procurement_payment_requests')) {
            $this->forge->addField([
                'payment_request_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'request_number'      => ['type' => 'VARCHAR', 'constraint' => 50],
                'supplier_id'         => ['type' => 'INT', 'constraint' => 10],
                'supplier_invoice_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'request_date'        => ['type' => 'DATE'],
                'amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'payment_method'      => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'bank_transfer'],
                'bank_details'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'payment_reference'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'requested'],
                'requested_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'paid_by'             => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'paid_at'             => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'journal_entry_id'    => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'notes'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'          => ['type' => 'DATETIME'],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('payment_request_id', true);
            $this->forge->addUniqueKey(['organization_id', 'request_number'], 'proc_spr_org_num_uq');
            $this->forge->addKey(['organization_id', 'supplier_id', 'status']);
            $this->forge->createTable('procurement_payment_requests', true);
        }
    }

    public function down(): void
    {
        foreach ([
            'procurement_payment_requests',
            'procurement_purchase_return_items',
            'procurement_purchase_returns',
            'procurement_supplier_invoices',
            'procurement_grn_items',
            'procurement_grns',
            'procurement_purchase_order_items',
            'procurement_purchase_orders',
            'procurement_supplier_quotation_items',
            'procurement_supplier_quotations',
            'procurement_rfq_invitations',
            'procurement_rfq_items',
            'procurement_rfqs',
            'procurement_supplier_evaluations',
            'procurement_supplier_profiles',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
