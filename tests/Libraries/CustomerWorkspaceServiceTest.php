<?php

namespace Tests\Libraries;

use App\Libraries\CustomerWorkspaceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class CustomerWorkspaceServiceTest extends CIUnitTestCase
{
    public function testFormatCustomerReferenceAndComputeInitials(): void
    {
        $this->assertSame('CUS/0007', CustomerWorkspaceService::formatCustomerReference(7));
        $this->assertSame('CUS/0000', CustomerWorkspaceService::formatCustomerReference(-2));

        $this->assertSame('AH', CustomerWorkspaceService::computeInitials('Amina Hassan'));
        $this->assertSame('KI', CustomerWorkspaceService::computeInitials('Kilimanjaro'));
        $this->assertSame('CU', CustomerWorkspaceService::computeInitials('   '));
    }

    public function testNormalizeCustomerRowMapsStatusesAndCreditFlags(): void
    {
        $overLimit = CustomerWorkspaceService::normalizeCustomerRow([
            'person_id'           => 15,
            'first_name'          => 'Neema',
            'last_name'           => 'Lucas',
            'company_name'        => 'Kibo Foods Ltd',
            'email'               => 'neema@kibo.co.tz',
            'phone_number'        => '+255712000111',
            'city'                => 'Arusha',
            'country'             => 'Tanzania',
            'credit_limit'        => 100000.0,
            'credit_terms_days'   => 30,
            'outstanding_balance' => 125000.0,
            'total_spent'         => 540000.0,
            'sales_count'         => 6,
            'points'              => 420,
            'taxable'             => 1,
            'consent'             => 1,
            'deleted'             => 0,
        ]);

        $this->assertSame('CUS/0015', $overLimit['reference']);
        $this->assertSame('NL', $overLimit['initials']);
        $this->assertTrue($overLimit['is_company']);
        $this->assertSame('Arusha, Tanzania', $overLimit['address_summary']);
        $this->assertTrue($overLimit['over_limit']);
        $this->assertSame('over_limit', $overLimit['status_key']);
        $this->assertSame('Over Limit', $overLimit['status_label']);
        $this->assertSame('danger', $overLimit['status_tone']);

        $balanceDue = CustomerWorkspaceService::normalizeCustomerRow([
            'person_id'           => 16,
            'first_name'          => 'Juma',
            'last_name'           => 'Salum',
            'credit_limit'        => 500000.0,
            'outstanding_balance' => 45000.0,
        ]);
        $this->assertSame('with_balance', $balanceDue['status_key']);
        $this->assertSame('Balance Due', $balanceDue['status_label']);
        $this->assertSame('warning', $balanceDue['status_tone']);

        $active = CustomerWorkspaceService::normalizeCustomerRow([
            'person_id'  => 17,
            'first_name' => 'Grace',
            'last_name'  => 'Mtei',
        ]);
        $this->assertSame('active', $active['status_key']);
        $this->assertSame('Active', $active['status_label']);
        $this->assertSame('done', $active['status_tone']);

        $archived = CustomerWorkspaceService::normalizeCustomerRow([
            'person_id' => 18,
            'deleted'   => 1,
        ]);
        $this->assertSame('archived', $archived['status_key']);
        $this->assertSame('Archived', $archived['status_label']);
        $this->assertTrue($archived['deleted']);
        $this->assertSame('Customer #18', $archived['display_name']);
    }
}
