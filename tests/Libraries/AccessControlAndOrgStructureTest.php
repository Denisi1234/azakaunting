<?php

namespace Tests\Libraries;

use App\Libraries\AccessControlService;
use App\Libraries\TenantContext;
use App\Libraries\TenantProvisioningService;
use App\Libraries\TotpService;
use App\Models\Department;
use App\Models\Role;
use App\Models\UserAccount;
use App\Models\UserSession;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class AccessControlAndOrgStructureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace   = null;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
        TenantContext::setOrganizationId(null);
    }

    public function testTotpService_VerifiesValidCode(): void
    {
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        $now = 1700000000;
        $code = $totp->getCode($secret, $now);

        $this->assertTrue($totp->verifyCode($secret, $code, 1, $now));
        $this->assertFalse($totp->verifyCode($secret, '000000', 0, $now));
    }

    public function testAccessControlService_InheritsDepartmentAndAppliesExceptions(): void
    {
        $service = new TenantProvisioningService();
        $tenant = $service->registerOrganization([
            'name'           => 'Org Identity Co',
            'tenant_code'    => 'org-id',
            'admin_username' => 'id_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $db = Database::connect();

        $deptModel = model(Department::class);
        $parentDeptId = (int) $deptModel->insert([
            'organization_id' => $orgId,
            'legal_entity_id' => $tenant['legal_entity_id'],
            'name'            => 'Finance Division',
            'unit_type'       => 'department',
            'created_at'      => date('Y-m-d H:i:s'),
        ], true);
        $sectionId = (int) $deptModel->insert([
            'organization_id'      => $orgId,
            'legal_entity_id'      => $tenant['legal_entity_id'],
            'parent_department_id' => $parentDeptId,
            'name'                 => 'Payroll Section',
            'unit_type'            => 'section',
            'created_at'           => date('Y-m-d H:i:s'),
        ], true);

        $db->table('people')->insert(['first_name' => 'Sam', 'last_name' => 'Staff', 'organization_id' => $orgId]);
        $personId = (int) $db->insertID();
        $db->table('employees')->insert([
            'person_id'         => $personId,
            'username'          => 'sam_staff',
            'password'          => password_hash('pass', PASSWORD_DEFAULT),
            'hash_version'      => 2,
            'has_login_account' => 0,
            'organization_id'   => $orgId,
        ]);
        $db->table('employee_assignments')->insert([
            'organization_id' => $orgId,
            'employee_id'     => $personId,
            'position_id'     => 0,
            'department_id'   => $sectionId,
            'assignment_type' => 'primary',
            'is_primary'      => 1,
            'status'          => 'active',
        ]);

        $roleModel = model(Role::class);
        $roleModel->grantDepartmentPermission($orgId, $parentDeptId, 'reports');
        $roleModel->grantDepartmentPermission($orgId, $parentDeptId, 'sales');
        $roleModel->setPermissionException($orgId, $personId, 'sales', 'deny');
        $roleModel->setPermissionException($orgId, $personId, 'expenses', 'allow');

        $acl = new AccessControlService($db);
        $this->assertTrue($acl->hasEffectivePermission($personId, 'reports', $orgId));
        $this->assertTrue($acl->hasEffectivePermission($personId, 'expenses', $orgId));
        $this->assertFalse($acl->hasEffectivePermission($personId, 'sales', $orgId));

        $externalAccountId = model(UserAccount::class)->createAccount([
            'organization_id' => $orgId,
            'person_id'       => null,
            'account_type'    => 'external',
            'username'        => 'ext_partner',
            'password_hash'   => password_hash('extpass', PASSWORD_DEFAULT),
        ]);
        $this->assertIsInt($externalAccountId);

        $sessionModel = model(UserSession::class);
        $token = $sessionModel->recordLogin($orgId, $externalAccountId, null, '127.0.0.1', 'Mozilla/5.0');
        $this->assertTrue($sessionModel->isTokenActive($token));
        $active = $sessionModel->getActiveSessions($orgId);
        $this->assertNotEmpty($active);
        $this->assertTrue($sessionModel->revokeSession((int) $active[0]['session_row_id'], $orgId));
        $this->assertFalse($sessionModel->isTokenActive($token));
    }
}
