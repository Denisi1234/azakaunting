<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCreditNotes extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'credit_note_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'credit_note_number'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
            'customer_id'         => ['type' => 'INT', 'constraint' => 10],
            'sale_id'             => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'credit_date'         => ['type' => 'DATE'],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
            'reason'              => ['type' => 'VARCHAR', 'constraint' => 255],
            'notes'               => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'tax_total'           => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'total'               => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'applied_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'refunded_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'restock'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'restock_location_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
            'restocked_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'restocked_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'created_by'          => ['type' => 'INT', 'constraint' => 10],
            'created_at'          => ['type' => 'DATETIME'],
            'updated_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'submitted_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'submitted_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'approved_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'approved_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'approval_comment'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'issued_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'issued_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'settled_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'settled_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'cancelled_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'cancelled_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'cancel_reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'deleted'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('credit_note_id', true);
        $this->forge->addUniqueKey('credit_note_number');
        $this->forge->addKey(['customer_id', 'credit_date']);
        $this->forge->addKey(['sale_id', 'status']);
        $this->forge->addKey(['status', 'credit_date']);
        $this->forge->addForeignKey('customer_id', 'customers', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('sale_id', 'sales', 'sale_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('restock_location_id', 'stock_locations', 'location_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('updated_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('submitted_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('approved_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('issued_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('settled_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('cancelled_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('restocked_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('credit_notes', true);

        $this->forge->addField([
            'credit_note_item_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'credit_note_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'sale_line'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'item_id'             => ['type' => 'INT', 'constraint' => 10],
            'description'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'serialnumber'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
            'quantity'            => ['type' => 'DECIMAL', 'constraint' => '15,4'],
            'unit_price'          => ['type' => 'DECIMAL', 'constraint' => '15,4'],
            'discount'            => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'discount_type'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'tax_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'line_total'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'cost_price'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            'item_location'       => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
            'created_at'          => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('credit_note_item_id', true);
        $this->forge->addKey(['credit_note_id', 'sale_line']);
        $this->forge->addForeignKey('credit_note_id', 'credit_notes', 'credit_note_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('item_id', 'items', 'item_id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('item_location', 'stock_locations', 'location_id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('credit_note_items', true);

        $this->forge->addField([
            'allocation_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'credit_note_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'sale_id'        => ['type' => 'INT', 'constraint' => 10],
            'payment_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '15,4'],
            'notes'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'allocated_by'   => ['type' => 'INT', 'constraint' => 10],
            'allocated_at'   => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('allocation_id', true);
        $this->forge->addKey(['credit_note_id', 'allocated_at']);
        $this->forge->addKey(['sale_id', 'allocated_at']);
        $this->forge->addForeignKey('credit_note_id', 'credit_notes', 'credit_note_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sale_id', 'sales', 'sale_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('allocated_by', 'employees', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('credit_note_allocations', true);

        $this->forge->addField([
            'refund_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'credit_note_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '15,4'],
            'refund_method'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
            'reference'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
            'notes'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'refunded_by'    => ['type' => 'INT', 'constraint' => 10],
            'refunded_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('refund_id', true);
        $this->forge->addKey(['credit_note_id', 'refunded_at']);
        $this->forge->addForeignKey('credit_note_id', 'credit_notes', 'credit_note_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('refunded_by', 'employees', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('credit_note_refunds', true);

        $this->forge->addField([
            'event_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'credit_note_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_type'     => ['type' => 'VARCHAR', 'constraint' => 32],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => null],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'created_by'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'created_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('event_id', true);
        $this->forge->addKey(['credit_note_id', 'created_at']);
        $this->forge->addForeignKey('credit_note_id', 'credit_notes', 'credit_note_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'employees', 'person_id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('credit_note_events', true);

        $this->forge->addField([
            'attachment_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'credit_note_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'file_name'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'stored_name'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
            'file_size'      => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'uploaded_by'    => ['type' => 'INT', 'constraint' => 10],
            'created_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('attachment_id', true);
        $this->forge->addKey('credit_note_id');
        $this->forge->addForeignKey('credit_note_id', 'credit_notes', 'credit_note_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('uploaded_by', 'employees', 'person_id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('credit_note_attachments', true);

        $this->db->table('modules')->ignore(true)->insert([
            'module_id'     => 'credit_notes',
            'name_lang_key' => 'Module.credit_notes',
            'desc_lang_key' => 'Module.credit_notes_desc',
            'sort'          => 88,
        ]);

        $permissions = [
            'credit_notes'         => 'credit_notes',
            'credit_notes_approve' => 'credit_notes',
            'credit_notes_issue'   => 'credit_notes',
            'credit_notes_apply'   => 'credit_notes',
            'credit_notes_refund'  => 'credit_notes',
            'credit_notes_cancel'  => 'credit_notes',
        ];

        foreach ($permissions as $permissionId => $moduleId) {
            $this->db->table('permissions')->ignore(true)->insert([
                'permission_id' => $permissionId,
                'module_id'     => $moduleId,
            ]);
            $this->db->table('grants')->ignore(true)->insert([
                'person_id'     => 1,
                'permission_id' => $permissionId,
                'menu_group'    => 'office',
            ]);
        }

        $this->db->table('app_config')->ignore(true)->insertBatch([
            ['key' => 'credit_note_approval_threshold', 'value' => '0'],
            ['key' => 'credit_note_notification_email', 'value' => ''],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('credit_note_attachments', true);
        $this->forge->dropTable('credit_note_events', true);
        $this->forge->dropTable('credit_note_refunds', true);
        $this->forge->dropTable('credit_note_allocations', true);
        $this->forge->dropTable('credit_note_items', true);
        $this->forge->dropTable('credit_notes', true);

        $permissionIds = [
            'credit_notes',
            'credit_notes_approve',
            'credit_notes_issue',
            'credit_notes_apply',
            'credit_notes_refund',
            'credit_notes_cancel',
        ];

        $this->db->table('grants')->whereIn('permission_id', $permissionIds)->delete();
        $this->db->table('permissions')->whereIn('permission_id', $permissionIds)->delete();
        $this->db->table('modules')->where('module_id', 'credit_notes')->delete();
        $this->db->table('app_config')->whereIn('key', ['credit_note_approval_threshold', 'credit_note_notification_email'])->delete();
    }
}
