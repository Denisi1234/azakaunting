<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\ServiceSlaPolicy;
use App\Models\ServiceTicket;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class ServiceTicketsControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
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

    public function testServiceDeskLifecycle_CreatesAssignsRepliesEscalatesResolvesAndExportsCsv(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Service Ctrl Co',
            'tenant_code'    => 'svc-ctrl',
            'admin_username' => 'svc_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $session = [
            'person_id'       => $adminId,
            'organization_id' => $orgId,
        ];

        $createRes = $this->withSession($session)->post('/service_tickets/create', [
            'ticket_type'     => 'enquiry',
            'party_type'      => 'external',
            'requester_name'  => 'Rami Prospective',
            'requester_email' => 'rami@prospect.test',
            'channel'         => 'phone',
            'category'        => 'pricing_quote',
            'priority'        => 'high',
            'subject'         => 'Corporate bulk pricing enquiry',
            'description'     => 'Needs quote for 20 POS terminals.',
        ]);
        $this->assertTrue($createRes->isRedirect());

        $tickets = model(ServiceTicket::class)->getFiltered($orgId);
        $this->assertCount(1, $tickets);
        $ticketId = (int) $tickets[0]['ticket_id'];

        $this->assertTrue($this->withSession($session)->post('/service_tickets/assign', [
            'ticket_id'   => (string) $ticketId,
            'assigned_to' => (string) $adminId,
            'note'        => 'Assigned to enterprise sales lead',
        ])->isRedirect());

        $this->assertTrue($this->withSession($session)->post('/service_tickets/reply', [
            'ticket_id'   => (string) $ticketId,
            'is_internal' => '0',
            'next_status' => 'in_progress',
            'body'        => 'Preparing tiered pricing schedule.',
        ])->isRedirect());

        $this->assertTrue($this->withSession($session)->post('/service_tickets/convert_to_crm', [
            'ticket_id' => (string) $ticketId,
        ])->isRedirect());

        $this->assertTrue($this->withSession($session)->post('/service_tickets/escalate', [
            'ticket_id'                => (string) $ticketId,
            'escalated_to_employee_id' => (string) $adminId,
            'reason'                   => 'Requires custom volume discount approval.',
        ])->isRedirect());

        $this->assertTrue($this->withSession($session)->post('/service_tickets/resolve', [
            'ticket_id'          => (string) $ticketId,
            'root_cause'         => 'Volume approval required',
            'resolution_summary' => 'Approved 12% bulk discount and emailed quotation.',
            'preventive_action'  => 'Published bulk pricing matrix.',
        ])->isRedirect());

        $this->assertTrue($this->withSession($session)->post('/service_tickets/submit_feedback', [
            'ticket_id'      => (string) $ticketId,
            'overall_rating' => '5',
            'comments'       => 'Very responsive team!',
        ])->isRedirect());

        $viewRes = $this->withSession($session)->get('/service_tickets?ticket_id=' . $ticketId);
        $viewRes->assertOK();
        $viewRes->assertSee('Corporate bulk pricing enquiry');
        $viewRes->assertSee('Approved 12% bulk discount');

        $csvRes = $this->withSession($session)->get('/service_tickets/export');
        $csvRes->assertOK();
        $this->assertStringContainsString('Corporate bulk pricing enquiry', (string) $csvRes->getBody());
    }

    public function testSlaPolicyManagement_SavesPolicyAndRunsSweep(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'SLA Ctrl Co',
            'tenant_code'    => 'sla-ctrl',
            'admin_username' => 'slac_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $session = [
            'person_id'       => $adminId,
            'organization_id' => $orgId,
        ];

        $this->assertTrue($this->withSession($session)->post('/service_tickets/save_sla', [
            'code'                     => 'SLA-VIP-COMP',
            'name'                     => 'VIP Complaint Guarantee',
            'case_type'                => 'complaint',
            'priority'                 => 'urgent',
            'first_response_minutes'   => '15',
            'resolution_minutes'       => '90',
            'escalation_after_minutes' => '45',
            'default_escalation_to'    => (string) $adminId,
        ])->isRedirect());

        $policies = model(ServiceSlaPolicy::class)->getByOrganization($orgId);
        $codes = array_column($policies, 'code');
        $this->assertContains('SLA-VIP-COMP', $codes);

        $this->assertTrue($this->withSession($session)->post('/service_tickets/run_sla_check')->isRedirect());
        $slasPage = $this->withSession($session)->get('/service_tickets/section/slas');
        $slasPage->assertOK();
        $slasPage->assertSee('VIP Complaint Guarantee');
    }
}
