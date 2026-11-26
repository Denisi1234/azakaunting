<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\Correspondence;
use App\Models\Document;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class CorrespondenceTest extends CIUnitTestCase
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
            'name'           => 'Corr Org ' . $slug,
            'tenant_code'    => 'corr-' . $slug . '-' . bin2hex(random_bytes(3)),
            'admin_username' => 'corr_admin_' . $slug . '_' . bin2hex(random_bytes(2)),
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

    private function createDepartment(BaseConnection $db, int $orgId, int $legalEntityId, string $name, ?int $headId = null): int
    {
        $db->table('departments')->insert([
            'organization_id'  => $orgId,
            'legal_entity_id'  => $legalEntityId,
            'name'             => $name,
            'head_employee_id' => $headId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return (int) $db->insertID();
    }

    public function testRegisterCorrespondence_HandlesIncomingLetterRoutingAndOutgoingReplyThread(): void
    {
        $tenant = $this->provisionOrg('inout');
        $orgId = $tenant['organization_id'];
        $legalEntityId = $tenant['legal_entity_id'];
        $clerkId = $tenant['admin_person_id'];
        $db = Database::connect();

        $opsHeadId = $this->createPerson($db, $orgId, 'Ops', 'Head');
        $legalHeadId = $this->createPerson($db, $orgId, 'Legal', 'Counsel');
        $opsDeptId = $this->createDepartment($db, $orgId, $legalEntityId, 'Operations', $opsHeadId);
        $legalDeptId = $this->createDepartment($db, $orgId, $legalEntityId, 'Legal', $legalHeadId);

        $model = model(Correspondence::class);
        $incomingId = $model->registerCorrespondence([
            'organization_id'      => $orgId,
            'correspondence_type'  => 'incoming_letter',
            'subject'              => 'Regulatory Compliance Inquiry',
            'sender'               => 'Tax Authority',
            'sender_organization'  => 'National Revenue Service',
            'recipient'            => 'Operations',
            'target_department_id' => $opsDeptId,
            'priority'             => 'urgent',
            'requires_response'    => true,
            'due_date'             => date('Y-m-d H:i:s', strtotime('-1 day')),
            'created_by'           => $clerkId,
        ]);

        $this->assertIsInt($incomingId);
        $incoming = $model->getCorrespondenceDetails($orgId, $incomingId);
        $this->assertStringStartsWith('INL-' . date('Y') . '-', $incoming['reference_no']);
        $this->assertStringStartsWith('TRK-' . date('Y') . '-', $incoming['tracking_code']);
        $this->assertCount(1, $model->getOverdueCorrespondences($orgId));

        $routed = $model->routeCorrespondence($orgId, $incomingId, $legalDeptId, $legalHeadId, $opsHeadId, 'Requires legal review');
        $this->assertTrue($routed);

        $routedDetails = $model->getCorrespondenceDetails($orgId, $incomingId);
        $this->assertSame('routed', $routedDetails['status']);
        $this->assertSame($legalDeptId, (int) $routedDetails['target_department_id']);

        $outgoingId = $model->registerCorrespondence([
            'organization_id'          => $orgId,
            'correspondence_type'      => 'outgoing_letter',
            'subject'                  => 'RE: Regulatory Compliance Inquiry',
            'sender'                   => 'Legal Counsel',
            'recipient'                => 'Tax Authority',
            'origin_department_id'     => $legalDeptId,
            'parent_correspondence_id' => $incomingId,
            'body'                     => 'Attached please find the requested tax compliance statements.',
            'created_by'               => $legalHeadId,
        ]);
        $this->assertIsInt($outgoingId);

        $afterReply = $model->getCorrespondenceDetails($orgId, $incomingId);
        $this->assertSame('responded', $afterReply['status']);
        $this->assertNotEmpty($afterReply['responded_at']);
        $this->assertCount(1, $afterReply['replies']);
        $this->assertCount(0, $model->getOverdueCorrespondences($orgId));

        $eventTypes = array_column($afterReply['tracking_events'], 'event_type');
        $this->assertContains('registered', $eventTypes);
        $this->assertContains('routed', $eventTypes);
        $this->assertContains('responded', $eventTypes);
    }

    public function testRegisterCorrespondence_DistributesInternalMemoAndTracksDepartmentAcknowledgements(): void
    {
        $tenant = $this->provisionOrg('memo');
        $orgId = $tenant['organization_id'];
        $legalEntityId = $tenant['legal_entity_id'];
        $db = Database::connect();

        $finHead = $this->createPerson($db, $orgId, 'Fin', 'Lead');
        $hrHead = $this->createPerson($db, $orgId, 'HR', 'Lead');
        $itHead = $this->createPerson($db, $orgId, 'IT', 'Lead');

        $finDept = $this->createDepartment($db, $orgId, $legalEntityId, 'Finance', $finHead);
        $hrDept = $this->createDepartment($db, $orgId, $legalEntityId, 'HR', $hrHead);
        $itDept = $this->createDepartment($db, $orgId, $legalEntityId, 'IT', $itHead);

        $model = model(Correspondence::class);
        $memoId = $model->registerCorrespondence([
            'organization_id'          => $orgId,
            'correspondence_type'      => 'internal_memo',
            'subject'                  => 'Q4 Budget Submission Cutoff',
            'body'                     => 'All departments must submit Q4 budget forecasts by Friday.',
            'origin_department_id'     => $finDept,
            'recipient_department_ids' => [$hrDept, $itDept],
            'requires_acknowledgement' => true,
            'created_by'               => $finHead,
        ]);

        $this->assertIsInt($memoId);
        $initial = $model->getCorrespondenceDetails($orgId, $memoId);
        $this->assertStringStartsWith('MEM-' . date('Y') . '-', $initial['reference_no']);
        $this->assertSame(2, $initial['total_recipients']);
        $this->assertSame(0, $initial['acknowledged_recipients']);

        $this->assertTrue($model->acknowledgeRecipient($orgId, $memoId, $hrHead, $hrDept, 'Noted by HR'));
        $partial = $model->getCorrespondenceDetails($orgId, $memoId);
        $this->assertSame(1, $partial['acknowledged_recipients']);
        $this->assertSame('open', $partial['status']);

        $this->assertTrue($model->acknowledgeRecipient($orgId, $memoId, $itHead, $itDept, 'Noted by IT'));
        $complete = $model->getCorrespondenceDetails($orgId, $memoId);
        $this->assertSame(2, $complete['acknowledged_recipients']);
        $this->assertSame('acknowledged', $complete['status']);
    }

    public function testRegisterCorrespondence_BroadcastsOfficialNoticeToAllDepartments(): void
    {
        $tenant = $this->provisionOrg('notice');
        $orgId = $tenant['organization_id'];
        $legalEntityId = $tenant['legal_entity_id'];
        $adminId = $tenant['admin_person_id'];
        $db = Database::connect();

        $salesHead = $this->createPerson($db, $orgId, 'Sales', 'Head');
        $salesDept = $this->createDepartment($db, $orgId, $legalEntityId, 'Sales', $salesHead);
        $this->createDepartment($db, $orgId, $legalEntityId, 'Warehouse', null);

        $model = model(Correspondence::class);
        $noticeId = $model->registerCorrespondence([
            'organization_id'           => $orgId,
            'correspondence_type'       => 'official_notice',
            'subject'                   => 'Mandatory Fire Drill & Office Closure Schedule',
            'body'                      => 'All departments must evacuate at 10:00 AM sharp.',
            'priority'                  => 'high',
            'broadcast_all_departments' => true,
            'created_by'                => $adminId,
        ]);

        $this->assertIsInt($noticeId);
        $details = $model->getCorrespondenceDetails($orgId, $noticeId);
        $this->assertStringStartsWith('NTC-' . date('Y') . '-', $details['reference_no']);
        $this->assertSame('published', $details['status']);
        $this->assertGreaterThanOrEqual(2, $details['total_recipients']);

        $salesItems = $model->getFiltered($orgId, ['department_id' => $salesDept]);
        $this->assertCount(1, $salesItems);
        $this->assertSame($noticeId, (int) $salesItems[0]['correspondence_id']);

        $notifs = $db->table('notifications')->where('person_id', $salesHead)->countAllResults();
        $this->assertGreaterThan(0, $notifs);
    }

    public function testCreateDispatch_DispatchesControlledDocumentTracksDeliveryAndLooksUpByCodes(): void
    {
        $tenant = $this->provisionOrg('dispatch');
        $orgId = $tenant['organization_id'];
        $legalEntityId = $tenant['legal_entity_id'];
        $dispatcherId = $tenant['admin_person_id'];
        $db = Database::connect();

        $courierClerk = $this->createPerson($db, $orgId, 'Mailroom', 'Clerk');
        $adminDept = $this->createDepartment($db, $orgId, $legalEntityId, 'Administration', $dispatcherId);

        $docModel = model(Document::class);
        $docId = $docModel->registerDocument([
            'organization_id' => $orgId,
            'title'           => 'Signed Vendor Master Agreement',
            'owner_id'        => $dispatcherId,
            'uploaded_by'     => $dispatcherId,
            'file_path'       => 'uploads/documents/vendor_agreement.pdf',
            'original_name'   => 'vendor_agreement.pdf',
        ]);
        $this->assertIsInt($docId);

        $corrModel = model(Correspondence::class);
        $letterId = $corrModel->registerCorrespondence([
            'organization_id'      => $orgId,
            'correspondence_type'  => 'outgoing_letter',
            'subject'              => 'Executed Vendor Contract Cover Letter',
            'origin_department_id' => $adminDept,
            'recipient'            => 'Globex Supplies Ltd',
            'linked_document_id'   => $docId,
            'created_by'           => $dispatcherId,
        ]);
        $this->assertIsInt($letterId);

        $dispatchId = $corrModel->createDispatch([
            'organization_id'    => $orgId,
            'correspondence_id'  => $letterId,
            'document_id'        => $docId,
            'from_department_id' => $adminDept,
            'recipient_name'     => 'Globex Legal Desk',
            'recipient_address'  => '400 Commerce Ave, Suite 500',
            'channel'            => 'courier',
            'carrier_name'       => 'DHL Express',
            'tracking_reference' => 'DHL-99887766',
            'status'             => 'dispatched',
            'dispatched_by'      => $dispatcherId,
        ]);
        $this->assertIsInt($dispatchId);

        $afterDispatch = $corrModel->getCorrespondenceDetails($orgId, $letterId);
        $this->assertSame('dispatched', $afterDispatch['status']);
        $this->assertCount(1, $afterDispatch['dispatches']);
        $dispatchNumber = $afterDispatch['dispatches'][0]['dispatch_number'];
        $this->assertStringStartsWith('DSP-' . date('Y') . '-', $dispatchNumber);

        $delivered = $corrModel->updateDispatchStatus($orgId, $dispatchId, 'delivered', $courierClerk, [
            'received_by_name' => 'Jane Receptionist',
            'delivery_notes'   => 'Signed hardcopy receipt',
        ]);
        $this->assertTrue($delivered);

        $afterDelivery = $corrModel->getCorrespondenceDetails($orgId, $letterId);
        $this->assertSame('delivered', $afterDelivery['status']);
        $this->assertNotNull($afterDelivery['linked_document']);
        $this->assertSame($docId, (int) $afterDelivery['linked_document']['document_id']);

        $byTracking = $corrModel->lookupByTrackingCode($orgId, $afterDelivery['tracking_code']);
        $byDispatch = $corrModel->lookupByTrackingCode($orgId, $dispatchNumber);
        $byWaybill = $corrModel->lookupByTrackingCode($orgId, 'DHL-99887766');

        $this->assertNotNull($byTracking);
        $this->assertNotNull($byDispatch);
        $this->assertNotNull($byWaybill);
        $this->assertSame($letterId, (int) $byTracking['correspondence_id']);
        $this->assertSame($letterId, (int) $byDispatch['correspondence_id']);
        $this->assertSame($letterId, (int) $byWaybill['correspondence_id']);
    }
}
