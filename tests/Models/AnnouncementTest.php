<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\Announcement;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class AnnouncementTest extends CIUnitTestCase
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
    }

    public function testPublishAndAcknowledge_ScopesByDepartmentAndTracksCompliance(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Noticeboard Inc',
            'tenant_code'    => 'notice-inc',
            'admin_username' => 'nb_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $authorId = $tenant['admin_person_id'];

        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->table('people')->insert(['first_name' => 'HR', 'last_name' => 'Staff', 'email' => 'hrstaff@notice.test', 'organization_id' => $orgId]);
        $hrEmpId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'Sales', 'last_name' => 'Staff', 'email' => 'salesstaff@notice.test', 'organization_id' => $orgId]);
        $salesEmpId = (int) $db->insertID();

        $db->table('departments')->insert(['organization_id' => $orgId, 'legal_entity_id' => $tenant['legal_entity_id'], 'name' => 'HR', 'created_at' => $now]);
        $hrDeptId = (int) $db->insertID();
        $db->table('departments')->insert(['organization_id' => $orgId, 'legal_entity_id' => $tenant['legal_entity_id'], 'name' => 'Sales', 'created_at' => $now]);
        $salesDeptId = (int) $db->insertID();

        $db->table('employee_assignments')->insertBatch([
            ['organization_id' => $orgId, 'employee_id' => $hrEmpId, 'department_id' => $hrDeptId, 'is_primary' => 1, 'status' => 'active'],
            ['organization_id' => $orgId, 'employee_id' => $salesEmpId, 'department_id' => $salesDeptId, 'is_primary' => 1, 'status' => 'active'],
        ]);

        $model = model(Announcement::class);
        $hrOnlyId = $model->publish([
            'organization_id'          => $orgId,
            'title'                    => 'HR Payroll Policy Update',
            'body'                     => 'Updated payroll cutoff schedule.',
            'audience_type'            => 'department',
            'audience_id'              => $hrDeptId,
            'priority'                 => 'critical',
            'requires_acknowledgement' => true,
            'is_pinned'                => true,
            'send_email'               => true,
            'created_by'               => $authorId,
        ]);

        $this->assertIsInt($hrOnlyId);
        $this->assertCount(1, $model->getVisibleForPerson($orgId, $hrEmpId));
        $this->assertCount(0, $model->getVisibleForPerson($orgId, $salesEmpId));

        $this->assertFalse($model->acknowledge($orgId, $hrOnlyId, $salesEmpId));
        $this->assertTrue($model->acknowledge($orgId, $hrOnlyId, $hrEmpId));

        $stats = $model->getStats($orgId, $hrOnlyId);
        $this->assertSame(1, $stats['audience']);
        $this->assertSame(1, $stats['read']);
        $this->assertSame(1, $stats['acknowledged']);

        $scheduledId = $model->publish([
            'organization_id' => $orgId,
            'title'           => 'Future Holiday Notice',
            'body'            => 'Office closed next month.',
            'audience_type'   => 'all',
            'publish_at'      => date('Y-m-d H:i:s', strtotime('+2 hours')),
            'created_by'      => $authorId,
        ]);
        $this->assertIsInt($scheduledId);
        $this->assertCount(0, $model->getVisibleForPerson($orgId, $salesEmpId));

        $db->table('announcements')->where('announcement_id', $scheduledId)->update(['publish_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        $this->assertSame(1, $model->releaseScheduled($orgId));
        $this->assertCount(1, $model->getVisibleForPerson($orgId, $salesEmpId));
    }
}
