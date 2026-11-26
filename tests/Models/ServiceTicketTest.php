<?php

namespace Tests\Models;

use App\Libraries\CrmService;
use App\Libraries\TenantProvisioningService;
use App\Models\ServiceSlaPolicy;
use App\Models\ServiceTicket;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class ServiceTicketTest extends CIUnitTestCase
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

    public function testCreateCase_LinksCustomerAppliesSlaAndRecordsJourney(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Support Test Org',
            'tenant_code'    => 'sup-test',
            'admin_username' => 'st_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $customerId = (new CrmService())->registerCustomer($orgId, $adminId, [
            'first_name'   => 'Lina',
            'last_name'    => 'Client',
            'company_name' => 'Lina Trading',
            'email'        => 'lina@trading.test',
            'phone_number' => '+971501112233',
        ]);
        $this->assertIsInt($customerId);

        $ticketModel = model(ServiceTicket::class);
        $ticketId = $ticketModel->createCase([
            'organization_id' => $orgId,
            'ticket_type'     => 'complaint',
            'priority'        => 'urgent',
            'channel'         => 'email',
            'category'        => 'delivery',
            'requester_email' => 'lina@trading.test',
            'subject'         => 'Damaged shipment arrived',
            'description'     => 'Outer carton torn upon delivery.',
            'assigned_to'     => $adminId,
        ]);

        $this->assertIsInt($ticketId);
        $details = $ticketModel->getTicketDetails($orgId, $ticketId);
        $this->assertNotNull($details);
        $this->assertSame($customerId, (int) $details['ticket']['customer_id']);
        $this->assertSame('customer', $details['ticket']['party_type']);
        $this->assertStringStartsWith('CMP-', (string) $details['ticket']['ticket_number']);
        $this->assertNotEmpty($details['ticket']['tracking_code']);
        $this->assertNotEmpty($details['ticket']['first_response_due_at']);
        $this->assertNotEmpty($details['ticket']['resolution_due_at']);
        $this->assertCount(1, $details['updates']);

        $db = Database::connect();
        $this->assertSame(1, $db->table('crm_interactions')->where('organization_id', $orgId)->where('customer_id', $customerId)->countAllResults());
        $this->assertGreaterThanOrEqual(1, $db->table('email_outbox')->where('organization_id', $orgId)->where('source_type', 'service_ticket')->countAllResults());
    }

    public function testEscalateTicket_IncrementsLevelLogsAuditAndAlertsOwner(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Escalation Co',
            'tenant_code'    => 'esc-co',
            'admin_username' => 'esc_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $ticketModel = model(ServiceTicket::class);
        $ticketId = $ticketModel->createCase([
            'organization_id' => $orgId,
            'ticket_type'     => 'support_ticket',
            'priority'        => 'normal',
            'requester_name'  => 'External Partner',
            'requester_email' => 'partner@external.test',
            'subject'         => 'API integration timeout',
            'description'     => 'Webhook endpoints return 504.',
            'reporter_id'     => $adminId,
        ]);
        $this->assertIsInt($ticketId);

        $this->assertTrue($ticketModel->assignTicket($orgId, $ticketId, null, $adminId, $adminId, 'Initial triage'));
        $updateId = $ticketModel->addUpdate($orgId, $ticketId, [
            'actor_type'  => 'staff',
            'actor_id'    => $adminId,
            'is_internal' => 0,
            'body'        => 'Investigating gateway timeout logs.',
        ]);
        $this->assertIsInt($updateId);

        $escalationId = $ticketModel->escalateTicket($orgId, $ticketId, [
            'escalated_to_employee_id' => $adminId,
            'trigger_type'             => 'customer_request',
            'reason'                   => 'Blocking live store checkout.',
            'escalated_by'             => $adminId,
            'reassign_on_escalation'   => true,
        ]);
        $this->assertIsInt($escalationId);
        $this->assertTrue($ticketModel->acknowledgeEscalation($orgId, $escalationId, $adminId));

        $details = $ticketModel->getTicketDetails($orgId, $ticketId);
        $this->assertSame('escalated', $details['ticket']['status']);
        $this->assertSame('high', $details['ticket']['priority']);
        $this->assertSame(1, (int) $details['ticket']['escalation_level']);
        $this->assertCount(1, $details['escalations']);
        $this->assertNotEmpty($details['escalations'][0]['acknowledged_at']);
    }

    public function testEvaluateSlaBreaches_FlagsOverdueCasesAndTriggersAutoEscalation(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'SLA Monitor Org',
            'tenant_code'    => 'sla-org',
            'admin_username' => 'sla_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $slaModel = model(ServiceSlaPolicy::class);
        $policyId = $slaModel->savePolicy($orgId, $adminId, [
            'code'                     => 'SLA-STRICT',
            'name'                     => 'Strict Enquiry SLA',
            'case_type'                => 'enquiry',
            'priority'                 => 'urgent',
            'first_response_minutes'   => 15,
            'resolution_minutes'       => 60,
            'escalation_after_minutes' => 30,
            'default_escalation_to'    => $adminId,
        ]);
        $this->assertIsInt($policyId);

        $ticketModel = model(ServiceTicket::class);
        $ticketId = $ticketModel->createCase([
            'organization_id' => $orgId,
            'ticket_type'     => 'enquiry',
            'priority'        => 'urgent',
            'sla_policy_id'   => $policyId,
            'requester_name'  => 'Walk-In Buyer',
            'subject'         => 'Fleet contract pricing enquiry',
            'reporter_id'     => $adminId,
        ]);
        $this->assertIsInt($ticketId);

        Database::connect()->table('service_tickets')
            ->where('ticket_id', $ticketId)
            ->update([
                'created_at'            => date('Y-m-d H:i:s', strtotime('-90 minutes')),
                'first_response_due_at' => date('Y-m-d H:i:s', strtotime('-75 minutes')),
                'resolution_due_at'     => date('Y-m-d H:i:s', strtotime('-30 minutes')),
            ]);

        $flagged = $ticketModel->evaluateSlaBreaches($orgId);
        $this->assertContains($ticketId, $flagged);

        $details = $ticketModel->getTicketDetails($orgId, $ticketId);
        $this->assertSame(1, (int) $details['ticket']['sla_breached']);
        $this->assertSame('escalated', $details['ticket']['status']);
        $this->assertSame(1, (int) $details['ticket']['escalation_level']);
    }

    public function testResolveAndRecordFeedback_TracksResolutionAndLowCsatRecovery(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'CSAT Feedback Org',
            'tenant_code'    => 'csat-org',
            'admin_username' => 'csat_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $ticketModel = model(ServiceTicket::class);
        $ticketId = $ticketModel->createCase([
            'organization_id' => $orgId,
            'ticket_type'     => 'complaint',
            'priority'        => 'high',
            'requester_name'  => 'Maya Guest',
            'requester_email' => 'maya@guest.test',
            'subject'         => 'Delayed callback',
            'assigned_to'     => $adminId,
            'reporter_id'     => $adminId,
        ]);
        $this->assertIsInt($ticketId);

        $this->assertTrue($ticketModel->resolveTicket($orgId, $ticketId, $adminId, [
            'root_cause'         => 'Shift handover gap',
            'resolution_summary' => 'Issued apology voucher and confirmed order delivery.',
            'preventive_action'  => 'Enabled automated handover checklist.',
        ]));

        $feedbackId = $ticketModel->recordFeedback($orgId, $ticketId, [
            'overall_rating'                => 2,
            'response_speed_rating'         => 1,
            'resolution_quality_rating'     => 3,
            'issue_resolved_satisfactorily' => 0,
            'comments'                      => 'Took too long to respond initially.',
        ]);
        $this->assertIsInt($feedbackId);

        $summary = $ticketModel->getDashboardSummary($orgId);
        $this->assertSame(1, $summary['pending_recovery']);
        $this->assertSame(2.0, $summary['avg_csat']);

        $this->assertTrue($ticketModel->completeFeedbackFollowUp($orgId, $feedbackId, 'Called client and waived delivery charge.', $adminId));
        $updatedSummary = $ticketModel->getDashboardSummary($orgId);
        $this->assertSame(0, $updatedSummary['pending_recovery']);
    }
}
