<?php

namespace App\Database\Migrations;

use App\Libraries\LoginPhone;
use CodeIgniter\Database\Migration;

class AddTenantAccountPrivacy extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('account_erased_at', 'people')) {
            $this->forge->addColumn('people', [
                'account_erased_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
        }

        $candidates = $this->db->table('organizations')
            ->select('organizations.organization_id, people.phone_number')
            ->join('employees', 'employees.organization_id = organizations.organization_id AND employees.deleted = 0')
            ->join('grants', 'grants.person_id = employees.person_id')
            ->join('people', 'people.person_id = employees.person_id')
            ->where('grants.permission_id', 'config')
            ->groupStart()->where('organizations.phone', null)->orWhere('organizations.phone', '')->groupEnd()
            ->get()->getResultArray();

        $phonesByOrganization = [];
        foreach ($candidates as $candidate) {
            $phone = LoginPhone::normalize($candidate['phone_number']);
            if ($phone !== null) {
                $phonesByOrganization[$candidate['organization_id']][$phone] = true;
            }
        }
        foreach ($phonesByOrganization as $organizationId => $phones) {
            if (count($phones) === 1) {
                $this->db->table('organizations')->where('organization_id', $organizationId)
                    ->groupStart()->where('phone', null)->orWhere('phone', '')->groupEnd()
                    ->update(['phone' => array_key_first($phones)]);
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropColumn('people', 'account_erased_at');
    }
}
