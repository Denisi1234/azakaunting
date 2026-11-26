<?php

namespace Tests\Models;

use App\Libraries\ApprovalWorkflowService;
use App\Libraries\TenantProvisioningService;
use App\Models\Document;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class DocumentTest extends CIUnitTestCase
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

    private function provisionOrg(string $slug): array
    {
        return (new TenantProvisioningService())->registerOrganization([
            'name'           => 'DMS Org ' . $slug,
            'tenant_code'    => 'dms-' . $slug . '-' . bin2hex(random_bytes(3)),
            'admin_username' => 'dms_admin_' . $slug . '_' . bin2hex(random_bytes(2)),
            'admin_password' => 'pass123',
        ]);
    }

    private function createPerson(BaseConnection $db, int $orgId, string $first, string $last): int
    {
        $db->table('people')->insert([
            'first_name'      => $first,
            'last_name'       => $last,
            'organization_id' => $orgId,
        ]);

        return (int) $db->insertID();
    }

    public function testRegisterDocument_AssignsSequentialNumberByCategoryAndTracksVersionControl(): void
    {
        $tenant = $this->provisionOrg('ver');
        $orgId = $tenant['organization_id'];
        $ownerId = $tenant['admin_person_id'];

        $model = model(Document::class);
        $catId = $model->saveCategory($orgId, [
            'code'                  => 'SEC',
            'name'                  => 'Security Policies',
            'number_prefix'         => 'SEC',
            'retention_days'        => 1825,
            'default_reminder_days' => 45,
            'requires_approval'     => 1,
        ]);
        $this->assertIsInt($catId);

        $doc1Id = $model->registerDocument([
            'organization_id' => $orgId,
            'title'           => 'Access Control Policy',
            'category_id'     => $catId,
            'owner_id'        => $ownerId,
            'uploaded_by'     => $ownerId,
            'file_path'       => 'uploads/documents/policy_v1.pdf',
            'original_name'   => 'policy_v1.pdf',
            'mime_type'       => 'application/pdf',
            'size_bytes'      => 1024,
            'checksum_sha256' => hash('sha256', 'v1-content'),
        ]);
        $doc2Id = $model->registerDocument([
            'organization_id' => $orgId,
            'title'           => 'Data Retention Policy',
            'category_id'     => $catId,
            'owner_id'        => $ownerId,
            'uploaded_by'     => $ownerId,
            'file_path'       => 'uploads/documents/retention_v1.pdf',
            'original_name'   => 'retention_v1.pdf',
        ]);

        $this->assertIsInt($doc1Id);
        $this->assertIsInt($doc2Id);

        $doc1 = $model->getDocumentDetails($orgId, $doc1Id);
        $doc2 = $model->getDocumentDetails($orgId, $doc2Id);
        $year = date('Y');
        $this->assertSame("SEC-{$year}-0001", $doc1['document_number']);
        $this->assertSame("SEC-{$year}-0002", $doc2['document_number']);
        $this->assertCount(1, $doc1['versions']);

        $v11 = $model->addVersion($orgId, $doc1Id, [
            'file_path'       => 'uploads/documents/policy_v1_1.pdf',
            'original_name'   => 'policy_v1_1.pdf',
            'size_bytes'      => 1200,
            'checksum_sha256' => hash('sha256', 'v1.1-content'),
        ], $ownerId, 'Clarified MFA section', false);
        $this->assertTrue($v11['success']);
        $this->assertSame('1.1', $v11['version_label']);

        $v20 = $model->addVersion($orgId, $doc1Id, [
            'file_path'       => 'uploads/documents/policy_v2.pdf',
            'original_name'   => 'policy_v2.pdf',
            'size_bytes'      => 2048,
            'checksum_sha256' => hash('sha256', 'v2-content'),
        ], $ownerId, 'Annual major overhaul', true);
        $this->assertTrue($v20['success']);
        $this->assertSame('2.0', $v20['version_label']);

        $initialVersionId = (int) $doc1['versions'][0]['version_id'];
        $restored = $model->restoreVersion($orgId, $doc1Id, $initialVersionId, $ownerId, 'Rollback to baseline');
        $this->assertTrue($restored['success']);
        $this->assertSame(4, $restored['version_number']);
        $this->assertSame('2.1', $restored['version_label']);

        $afterRollback = $model->getDocumentDetails($orgId, $doc1Id);
        $this->assertCount(4, $afterRollback['versions']);
        $this->assertSame('uploads/documents/policy_v1.pdf', $afterRollback['file_path']);
    }

    public function testGenerateFromTemplate_RendersPlaceholdersAssignsNumberAndSetsExpiry(): void
    {
        $tenant = $this->provisionOrg('tpl');
        $orgId = $tenant['organization_id'];
        $ownerId = $tenant['admin_person_id'];

        $model = model(Document::class);
        $catId = $model->saveCategory($orgId, [
            'code'          => 'CTR',
            'name'          => 'Contracts',
            'number_prefix' => 'CTR',
        ]);

        $templateId = $model->saveTemplate($orgId, [
            'category_id'         => $catId,
            'code'                => 'NDA_STD',
            'name'                => 'Standard Mutual NDA',
            'body_template'       => "Ref: {{document_number}}\nParties: {{company_name}} and {{counterparty}}\nEffective: {{effective_date}}",
            'default_visibility'  => 'department',
            'default_expiry_days' => 365,
            'created_by'          => $ownerId,
        ]);
        $this->assertIsInt($templateId);

        $generated = $model->generateFromTemplate($orgId, $templateId, $ownerId, [
            'company_name' => 'Aza Corp',
            'counterparty' => 'Vendor XYZ',
        ], [
            'title'          => 'Vendor XYZ NDA',
            'effective_date' => '2026-12-01',
        ]);

        $this->assertTrue($generated['success']);
        $this->assertStringStartsWith('CTR-' . date('Y') . '-', $generated['document_number']);
        $this->assertStringContainsString($generated['document_number'], $generated['rendered_content']);
        $this->assertStringContainsString('Aza Corp and Vendor XYZ', $generated['rendered_content']);

        $doc = $model->getDocumentDetails($orgId, (int) $generated['document_id']);
        $this->assertSame($templateId, (int) $doc['template_id']);
        $this->assertNotEmpty($doc['checksum_sha256']);
        $this->assertNotEmpty($doc['expires_at']);
    }

    public function testSubmitForApproval_IntegratesWithApprovalWorkflowAndUpdatesDocumentStatus(): void
    {
        $tenant = $this->provisionOrg('appr');
        $orgId = $tenant['organization_id'];
        $db = Database::connect();

        $authorId = $this->createPerson($db, $orgId, 'Doc', 'Author');
        $reviewerId = $this->createPerson($db, $orgId, 'Legal', 'Reviewer');
        $directorId = $this->createPerson($db, $orgId, 'Compliance', 'Director');

        $workflowService = new ApprovalWorkflowService($db);
        $workflowService->createWorkflowWithSteps($orgId, 'document', null, 0.0, null, [
            ['step_name' => 'Legal Review', 'assignment_strategy' => 'user', 'approver_user_id' => $reviewerId, 'approver_role' => 'legal'],
            ['step_name' => 'Compliance Signoff', 'assignment_strategy' => 'user', 'approver_user_id' => $directorId, 'approver_role' => 'compliance'],
        ], ['entity_type' => 'document']);

        $model = model(Document::class);
        $docId = $model->registerDocument([
            'organization_id' => $orgId,
            'title'           => 'SOP-101 Cash Handling',
            'owner_id'        => $authorId,
            'uploaded_by'     => $authorId,
            'file_path'       => 'uploads/documents/sop101.pdf',
            'original_name'   => 'sop101.pdf',
        ]);
        $this->assertIsInt($docId);

        $submitted = $model->submitForApproval($orgId, $docId, $authorId);
        $this->assertTrue($submitted['success']);
        $this->assertSame('pending_approval', $submitted['status']);
        $this->assertSame(2, $submitted['total_steps']);

        $selfApprove = $model->decideApproval($orgId, $docId, $authorId, 'approved');
        $this->assertFalse($selfApprove['success']);

        $returned = $model->decideApproval($orgId, $docId, $reviewerId, 'returned', 'Add dual-custody paragraph');
        $this->assertTrue($returned['success']);
        $this->assertSame('returned', $returned['document_status']);

        $resub = $model->resubmitForApproval($orgId, $docId, $authorId, 'Added dual-custody paragraph');
        $this->assertTrue($resub['success']);
        $this->assertSame('pending_approval', $resub['document_status']);

        $step1 = $model->decideApproval($orgId, $docId, $reviewerId, 'approved', 'Legal OK');
        $this->assertTrue($step1['success']);
        $this->assertSame('pending_approval', $step1['document_status']);

        $step2 = $model->decideApproval($orgId, $docId, $directorId, 'approved', 'Compliance OK');
        $this->assertTrue($step2['success']);
        $this->assertSame('approved', $step2['document_status']);

        $final = $model->getDocumentDetails($orgId, $docId);
        $this->assertSame('approved', $final['status']);
        $this->assertSame($directorId, (int) $final['approved_by']);
        $this->assertNotEmpty($final['workflow_history']);
    }

    public function testGrantShare_EnforcesUserDepartmentRoleVisibilityAndExpiryPermissions(): void
    {
        $tenant = $this->provisionOrg('share');
        $orgId = $tenant['organization_id'];
        $db = Database::connect();

        $ownerId = $this->createPerson($db, $orgId, 'Doc', 'Owner');
        $userViewer = $this->createPerson($db, $orgId, 'Direct', 'Viewer');
        $deptMember = $this->createPerson($db, $orgId, 'ChildDept', 'Member');
        $roleEditor = $this->createPerson($db, $orgId, 'Role', 'Editor');
        $outsider = $this->createPerson($db, $orgId, 'NoAccess', 'User');

        $db->table('departments')->insert([
            'organization_id' => $orgId,
            'legal_entity_id' => $tenant['legal_entity_id'],
            'name'            => 'Finance Division',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $parentDeptId = (int) $db->insertID();

        $db->table('departments')->insert([
            'organization_id'      => $orgId,
            'legal_entity_id'      => $tenant['legal_entity_id'],
            'parent_department_id' => $parentDeptId,
            'name'                 => 'Accounts Payable',
            'created_at'           => date('Y-m-d H:i:s'),
        ]);
        $childDeptId = (int) $db->insertID();

        $db->table('employee_assignments')->insert([
            'organization_id' => $orgId,
            'employee_id'     => $deptMember,
            'position_id'     => 0,
            'department_id'   => $childDeptId,
            'is_primary'      => 1,
            'status'          => 'active',
        ]);

        $db->table('roles')->insert([
            'organization_id' => $orgId,
            'code'            => 'doc_editor',
            'name'            => 'Document Editor',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $roleId = (int) $db->insertID();

        $db->table('user_accounts')->insert([
            'organization_id' => $orgId,
            'person_id'       => $roleEditor,
            'account_type'    => 'employee',
            'username'        => 'role_ed_' . $orgId,
            'password_hash'   => password_hash('pw', PASSWORD_DEFAULT),
            'status'          => 'active',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $accountId = (int) $db->insertID();
        $db->table('user_roles')->insert([
            'organization_id' => $orgId,
            'account_id'      => $accountId,
            'role_id'         => $roleId,
        ]);

        $model = model(Document::class);
        $docId = $model->registerDocument([
            'organization_id' => $orgId,
            'title'           => 'Confidential Audit Memo',
            'owner_id'        => $ownerId,
            'uploaded_by'     => $ownerId,
            'visibility'      => 'private',
            'file_path'       => 'uploads/documents/memo.pdf',
        ]);

        $this->assertTrue($model->canAccess($orgId, $docId, $ownerId, 'manage'));
        $this->assertFalse($model->canAccess($orgId, $docId, $outsider, 'view'));

        $userShareId = $model->grantShare($orgId, $docId, 'user', $userViewer, 'view', $ownerId);
        $this->assertIsInt($userShareId);
        $this->assertTrue($model->canAccess($orgId, $docId, $userViewer, 'view'));
        $this->assertFalse($model->canAccess($orgId, $docId, $userViewer, 'download'));

        $model->grantShare($orgId, $docId, 'department', $parentDeptId, 'download', $ownerId);
        $this->assertTrue($model->canAccess($orgId, $docId, $deptMember, 'download'));
        $this->assertFalse($model->canAccess($orgId, $docId, $deptMember, 'edit'));

        $model->grantShare($orgId, $docId, 'role', $roleId, 'edit', $ownerId);
        $this->assertTrue($model->canAccess($orgId, $docId, $roleEditor, 'edit'));

        $model->grantShare($orgId, $docId, 'user', $outsider, 'view', $ownerId, date('Y-m-d H:i:s', strtotime('-1 hour')));
        $this->assertFalse($model->canAccess($orgId, $docId, $outsider, 'view'));

        $this->assertTrue($model->revokeShare($orgId, $userShareId));
        $this->assertFalse($model->canAccess($orgId, $docId, $userViewer, 'view'));
    }

    public function testProcessExpiryReminders_NotifiesOwnerAndDeptHeadAndFlagsExpired(): void
    {
        $tenant = $this->provisionOrg('exp');
        $orgId = $tenant['organization_id'];
        $db = Database::connect();

        $ownerId = $this->createPerson($db, $orgId, 'License', 'Custodian');
        $headId = $this->createPerson($db, $orgId, 'Dept', 'Head');

        $db->table('departments')->insert([
            'organization_id'  => $orgId,
            'legal_entity_id'  => $tenant['legal_entity_id'],
            'name'             => 'Compliance',
            'head_employee_id' => $headId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $deptId = (int) $db->insertID();

        $model = model(Document::class);
        $soonId = $model->registerDocument([
            'organization_id'      => $orgId,
            'title'                => 'Business Operating Permit',
            'department_id'        => $deptId,
            'owner_id'             => $ownerId,
            'uploaded_by'          => $ownerId,
            'expires_at'           => date('Y-m-d H:i:s', strtotime('+10 days')),
            'reminder_days_before' => 30,
        ]);

        $expiredId = $model->registerDocument([
            'organization_id'      => $orgId,
            'title'                => 'Fire Safety Certificate',
            'department_id'        => $deptId,
            'owner_id'             => $ownerId,
            'uploaded_by'          => $ownerId,
            'expires_at'           => date('Y-m-d H:i:s', strtotime('-2 days')),
            'reminder_days_before' => 30,
            'status'               => 'approved',
        ]);

        $firstSweep = $model->processExpiryReminders($orgId);
        $this->assertCount(2, $firstSweep);

        $secondSweep = $model->processExpiryReminders($orgId);
        $this->assertCount(0, $secondSweep);

        $expiredDoc = $model->asArray()->find($expiredId);
        $this->assertSame('expired', $expiredDoc['status']);

        $ownerNotifs = $db->table('notifications')->where('person_id', $ownerId)->countAllResults();
        $headNotifs = $db->table('notifications')->where('person_id', $headId)->countAllResults();
        $this->assertGreaterThanOrEqual(2, $ownerNotifs);
        $this->assertGreaterThanOrEqual(2, $headNotifs);

        $soonDetails = $model->getDocumentDetails($orgId, $soonId);
        $this->assertNotEmpty($soonDetails['reminders']);
    }

    public function testArchiveDocument_LocksVersioningCalculatesRetentionAndRestoresCleanly(): void
    {
        $tenant = $this->provisionOrg('arch');
        $orgId = $tenant['organization_id'];
        $ownerId = $tenant['admin_person_id'];

        $model = model(Document::class);
        $catId = $model->saveCategory($orgId, [
            'code'           => 'TAX',
            'name'           => 'Tax Filings',
            'number_prefix'  => 'TAX',
            'retention_days' => 2555,
        ]);

        $docId = $model->registerDocument([
            'organization_id' => $orgId,
            'title'           => 'FY2025 Annual Tax Filing',
            'category_id'     => $catId,
            'owner_id'        => $ownerId,
            'uploaded_by'     => $ownerId,
            'file_path'       => 'uploads/documents/tax2025.pdf',
        ]);

        $this->assertTrue($model->archiveDocument($orgId, $docId, $ownerId, 'Closed fiscal year'));
        $archived = $model->getDocumentDetails($orgId, $docId);
        $this->assertSame('archived', $archived['status']);
        $this->assertSame(1, (int) $archived['is_archived']);
        $this->assertNotEmpty($archived['retention_until']);

        $blockedVersion = $model->addVersion($orgId, $docId, ['file_path' => 'uploads/documents/tax2025_v2.pdf'], $ownerId);
        $this->assertFalse($blockedVersion['success']);

        $this->assertTrue($model->restoreFromArchive($orgId, $docId, $ownerId));
        $restored = $model->getDocumentDetails($orgId, $docId);
        $this->assertSame(0, (int) $restored['is_archived']);
        $this->assertSame('draft', $restored['status']);
    }
}
