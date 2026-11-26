<?php

namespace Tests\Controllers;

use App\Libraries\CrmService;
use App\Libraries\TenantProvisioningService;
use App\Models\ServiceTicket;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class PortalControllerTest extends CIUnitTestCase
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

    public function testPublicSupportPortal_VisitorOrExternalPartySubmitsTracksRepliesAndSubmitsFeedback(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Public Helpdesk Org',
            'tenant_code'    => 'public-desk',
            'admin_username' => 'pd_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];

        $portalRes = $this->get('/portal/support/public-desk');
        $portalRes->assertOK();
        $portalRes->assertSee('Public Helpdesk Org');

        $submitRes = $this->post('/portal/support/submit', [
            'organization_id'   => (string) $orgId,
            'tenant_code'       => 'public-desk',
            'ticket_type'       => 'complaint',
            'party_type'        => 'visitor',
            'category'          => 'service_quality',
            'priority'          => 'high',
            'requester_name'    => 'Tariq Visitor',
            'requester_email'   => 'tariq@visitor.test',
            'requester_phone'   => '+971504445566',
            'requester_company' => 'Visitor Holdings',
            'subject'           => 'Reception wait time exceeded 30 minutes',
            'description'       => 'Arrived on time for 10am meeting but host alert was delayed.',
        ]);
        $this->assertTrue($submitRes->isRedirect());

        $ticketModel = model(ServiceTicket::class);
        $tickets = $ticketModel->getFiltered($orgId);
        $this->assertCount(1, $tickets);
        $ticket = $tickets[0];
        $ticketId = (int) $ticket['ticket_id'];
        $ticketNumber = (string) $ticket['ticket_number'];
        $trackingCode = (string) $ticket['tracking_code'];

        $ticketModel->addUpdate($orgId, $ticketId, [
            'actor_type'  => 'staff',
            'actor_id'    => $tenant['admin_person_id'],
            'is_internal' => 1,
            'body'        => 'Internal note: should stay hidden from external portal.',
        ]);

        $trackRes = $this->get('/portal/support/public-desk?ticket_number=' . $ticketNumber . '&tracking_code=' . $trackingCode);
        $trackRes->assertOK();
        $trackRes->assertSee('Reception wait time exceeded 30 minutes');
        $trackRes->assertDontSee('should stay hidden from external portal');

        $replyRes = $this->post('/portal/support/reply', [
            'organization_id' => (string) $orgId,
            'tenant_code'     => 'public-desk',
            'ticket_number'   => $ticketNumber,
            'tracking_code'   => $trackingCode,
            'body'            => 'Thank you for checking on this.',
        ]);
        $this->assertTrue($replyRes->isRedirect());

        $fbRes = $this->post('/portal/support/feedback', [
            'organization_id'       => (string) $orgId,
            'tenant_code'           => 'public-desk',
            'ticket_number'         => $ticketNumber,
            'tracking_code'         => $trackingCode,
            'overall_rating'        => '4',
            'response_speed_rating' => '4',
            'would_recommend'       => '8',
            'comments'              => 'Resolved professionally.',
        ]);
        $this->assertTrue($fbRes->isRedirect());

        $details = $ticketModel->getTicketDetails($orgId, $ticketId, true);
        $this->assertCount(1, $details['feedback']);
        $this->assertSame(4, (int) $details['feedback'][0]['overall_rating']);

        $ticketModel->resolveTicket($orgId, $ticketId, $tenant['admin_person_id'], [
            'resolution_summary' => 'Reassigned receptionist backup.',
        ]);
        $reopenRes = $this->post('/portal/support/decision', [
            'organization_id' => (string) $orgId,
            'tenant_code'     => 'public-desk',
            'ticket_number'   => $ticketNumber,
            'tracking_code'   => $trackingCode,
            'decision'        => 'reopen',
            'reason'          => 'Need written apology from host manager.',
        ]);
        $this->assertTrue($reopenRes->isRedirect());
        $this->assertSame('reopened', $ticketModel->asArray()->find($ticketId)['status']);

        $ticketModel->resolveTicket($orgId, $ticketId, $tenant['admin_person_id'], [
            'resolution_summary' => 'Host manager apologized in writing.',
        ]);
        $closeRes = $this->post('/portal/support/decision', [
            'organization_id' => (string) $orgId,
            'tenant_code'     => 'public-desk',
            'ticket_number'   => $ticketNumber,
            'tracking_code'   => $trackingCode,
            'decision'        => 'confirm_close',
        ]);
        $this->assertTrue($closeRes->isRedirect());
        $this->assertSame('closed', $ticketModel->asArray()->find($ticketId)['status']);
    }

    public function testCustomerPortal_RequiresValidTokenAndManagesCustomerTickets(): void
    {
        $tenant = (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Client Portal Org',
            'tenant_code'    => 'client-portal',
            'admin_username' => 'cp_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $customerId = (new CrmService())->registerCustomer($orgId, $adminId, [
            'first_name'   => 'Zainab',
            'last_name'    => 'Account',
            'company_name' => 'Zainab Retail',
            'email'        => 'zainab@retail.test',
        ]);
        $this->assertIsInt($customerId);

        $token = 'cust-secret-token-123';
        Database::connect()->table('customers')->where('person_id', $customerId)->update(['portal_token' => $token]);

        $deniedRes = $this->get('/portal/customer/' . $customerId . '?token=wrong-token');
        $this->assertSame(403, $deniedRes->response()->getStatusCode());

        $this->assertTrue($this->post('/portal/customer/' . $customerId . '/ticket?token=' . $token, [
            'ticket_type' => 'enquiry',
            'category'    => 'billing',
            'priority'    => 'normal',
            'subject'     => 'Need tax invoice copy for Q4',
            'description' => 'Please upload stamped PDF copy.',
        ])->isRedirect());

        $customerPage = $this->get('/portal/customer/' . $customerId . '?token=' . $token);
        $customerPage->assertOK();
        $customerPage->assertSee('Need tax invoice copy for Q4');
    }
}
