<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class TenantAccountErasure
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function erase(int $organizationId, int $personId): void
    {
        if ($organizationId <= 0 || $personId <= 0) {
            throw new DomainException('Choose a tenant account to delete.');
        }

        if (! $this->db->transBegin()) {
            throw new RuntimeException('Could not start account deletion.');
        }

        try {
            $organizations = $this->db->protectIdentifiers('organizations', true);
            $people = $this->db->protectIdentifiers('people', true);
            $organization = $this->db->query("SELECT phone FROM {$organizations} WHERE organization_id = ? FOR UPDATE", [$organizationId])
                ->getRowArray();
            $person = $this->db->query(
                "SELECT phone_number, account_erased_at FROM {$people} WHERE person_id = ? AND organization_id = ? FOR UPDATE",
                [$personId, $organizationId]
            )->getRowArray();

            if ($organization === null || $person === null || $person['account_erased_at'] !== null) {
                throw new DomainException('This tenant account could not be found.');
            }

            $employee = $this->db->table('employees')->select('has_login_account')
                ->where('organization_id', $organizationId)->where('person_id', $personId)->get()->getRowArray();
            $accountIds = array_column(
                $this->db->table('user_accounts')->select('account_id')->where('person_id', $personId)->get()->getResultArray(),
                'account_id'
            );
            if ($accountIds === [] && (int) ($employee['has_login_account'] ?? 0) !== 1) {
                throw new DomainException('This person has no tenant login account.');
            }

            $this->checkRemainingAdministrator($organizationId, $personId);
            $this->removePersonalRecords($personId, $accountIds);
            $this->clearCopiedPhone($organizationId, (string) $person['phone_number'], $organization['phone']);
            $this->anonymizeProfiles($personId);

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Account deletion failed.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    private function checkRemainingAdministrator(int $organizationId, int $personId): void
    {
        $administrators = $this->db->table('employees')
            ->select('employees.person_id')
            ->join('grants', 'grants.person_id = employees.person_id')
            ->where('employees.organization_id', $organizationId)
            ->where('employees.deleted', 0)
            ->where('employees.has_login_account', 1)
            ->where('grants.permission_id', 'config')
            ->get()->getResultArray();
        $adminIds = array_unique(array_map('intval', array_column($administrators, 'person_id')));
        if ($adminIds === [$personId]) {
            throw new DomainException('Assign another administrator to this organization before deleting its last administrator.');
        }
    }

    private function removePersonalRecords(int $personId, array $accountIds): void
    {
        $sessions = $this->db->table('user_sessions')->where('person_id', $personId);
        if ($accountIds !== []) {
            $sessions->orWhereIn('account_id', $accountIds);
            $this->db->table('user_roles')->whereIn('account_id', $accountIds)->delete();
        }
        $sessions->delete();
        $this->db->table('user_accounts')->where('person_id', $personId)->delete();

        foreach ([
            'grants', 'user_permission_exceptions', 'password_reset_tokens', 'bookmarks', 'notifications',
            'notification_preferences', 'conversation_participants', 'announcement_reads', 'meeting_participants', 'customers_points',
        ] as $table) {
            $this->db->table($table)->where('person_id', $personId)->delete();
        }
        $this->db->table('email_outbox')->where('to_person_id', $personId)->delete();
        $this->db->table('audit_log')->where('employee_id', $personId)->update(['ip_address' => null]);
        $this->db->table('hr_particular_changes')->where('employee_id', $personId)->delete();
        $this->db->table('conversation_messages')->where('sender_id', $personId)->update([
            'body'       => '',
            'sender_id'  => null,
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function clearCopiedPhone(int $organizationId, string $personalPhone, ?string $organizationPhone): void
    {
        $phone = LoginPhone::normalize($personalPhone);
        if ($phone === null) {
            return;
        }
        $numbers = LoginPhone::matchingNumbers($phone);
        if (TenantProvisioningService::normalizeBusinessPhone($organizationPhone ?? '') === $phone) {
            $this->db->table('organizations')->where('organization_id', $organizationId)->update(['phone' => null]);
        }
        $branches = $this->db->table('branches')->select('branch_id, phone')
            ->where('organization_id', $organizationId)->where('phone IS NOT NULL')->get()->getResultArray();
        foreach ($branches as $branch) {
            if (TenantProvisioningService::normalizeBusinessPhone($branch['phone']) === $phone) {
                $this->db->table('branches')->where('branch_id', $branch['branch_id'])->update(['phone' => null]);
            }
        }
        $this->db->table('organization_settings')->where('organization_id', $organizationId)
            ->where('setting_key', 'phone')->whereIn('setting_value', $numbers)->delete();
    }

    private function anonymizeProfiles(int $personId): void
    {
        $this->db->table('people')->where('person_id', $personId)->update([
            'first_name'        => 'Deleted',
            'last_name'         => 'user',
            'gender'            => null,
            'phone_number'      => '',
            'email'             => '',
            'address_1'         => '',
            'address_2'         => '',
            'city'              => '',
            'state'             => '',
            'zip'               => '',
            'country'           => '',
            'comments'          => '',
            'account_erased_at' => date('Y-m-d H:i:s'),
        ]);

        // Existing receipts and ledger records refer to these IDs through foreign keys.
        $this->db->table('employees')->where('person_id', $personId)->update([
            'deleted'                    => 1,
            'has_login_account'          => 0,
            'username'                   => '!erased-' . $personId,
            'password'                   => '',
            'employee_number'            => null,
            'job_title'                  => null,
            'department'                 => null,
            'hire_date'                  => null,
            'employment_type'            => null,
            'hourly_rate'                 => null,
            'emergency_contact_name'     => null,
            'emergency_contact_phone'    => null,
            'emergency_contact_relation' => null,
        ]);
        $this->db->table('customers')->where('person_id', $personId)->update([
            'deleted'        => 1,
            'company_name'   => null,
            'account_number' => null,
            'tax_id'         => '',
            'consent'        => 0,
            'points'         => null,
        ]);
        $this->db->table('suppliers')->where('person_id', $personId)->update([
            'deleted'        => 1,
            'company_name'   => '',
            'agency_name'    => '',
            'account_number' => null,
            'tax_id'         => '',
        ]);
    }
}
