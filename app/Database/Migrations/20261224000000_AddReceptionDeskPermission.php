<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReceptionDeskPermission extends Migration
{
    public function up(): void
    {
        $this->db->table('permissions')->ignore(true)->insert([
            'permission_id' => 'reception_desk',
            'module_id'     => 'employees',
        ]);
    }

    public function down(): void
    {
        $this->db->table('permissions')->where('permission_id', 'reception_desk')->delete();
    }
}
