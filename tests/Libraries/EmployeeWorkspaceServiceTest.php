<?php

namespace Tests\Libraries;

use App\Libraries\EmployeeWorkspaceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EmployeeWorkspaceServiceTest extends CIUnitTestCase
{
    public function testFormatReferenceAndEmploymentTypeLabel(): void
    {
        $this->assertSame('EMP-0042', EmployeeWorkspaceService::formatEmployeeReference(42, 'EMP-0042'));
        $this->assertSame('EMP/0042', EmployeeWorkspaceService::formatEmployeeReference(42, ''));
        $this->assertSame('EMP/0000', EmployeeWorkspaceService::formatEmployeeReference(-5, null));

        $this->assertSame('Full Time', EmployeeWorkspaceService::formatEmploymentTypeLabel('full_time'));
        $this->assertSame('Part Time', EmployeeWorkspaceService::formatEmploymentTypeLabel('part_time'));
        $this->assertSame('Contract', EmployeeWorkspaceService::formatEmploymentTypeLabel('contract'));
        $this->assertSame('Unspecified', EmployeeWorkspaceService::formatEmploymentTypeLabel(null));
    }

    public function testNormalizeEmployeeRowMapsStatusesDepartmentsAndLoginFlags(): void
    {
        $active = EmployeeWorkspaceService::normalizeEmployeeRow([
            'person_id'         => 12,
            'employee_number'   => 'EMP-0012',
            'first_name'        => 'Zuhura',
            'last_name'         => 'Salim',
            'username'          => 'zuhura.salim',
            'job_title'         => 'Senior Cashier',
            'department'        => 'Sales',
            'employment_type'   => 'full_time',
            'employment_status' => 'active',
            'has_login_account' => 1,
            'hourly_rate'       => 8500.0,
            'basic_salary'      => 650000.0,
            'city'              => 'Dar es Salaam',
            'country'           => 'Tanzania',
            'deleted'           => 0,
        ]);

        $this->assertSame('EMP-0012', $active['reference']);
        $this->assertSame('Zuhura Salim', $active['full_name']);
        $this->assertSame('ZS', $active['initials']);
        $this->assertSame('Sales', $active['department_label']);
        $this->assertSame('Full Time', $active['employment_type_label']);
        $this->assertSame('Dar es Salaam, Tanzania', $active['address_summary']);
        $this->assertTrue($active['has_login_account']);
        $this->assertSame('active', $active['status_key']);
        $this->assertSame('Active', $active['status_label']);
        $this->assertSame('done', $active['status_tone']);

        $suspended = EmployeeWorkspaceService::normalizeEmployeeRow([
            'person_id'         => 13,
            'first_name'        => 'Omary',
            'last_name'         => 'Nuhu',
            'employment_status' => 'suspended',
            'has_login_account' => 0,
        ]);
        $this->assertSame('Unassigned', $suspended['department_label']);
        $this->assertFalse($suspended['has_login_account']);
        $this->assertSame('suspended', $suspended['status_key']);
        $this->assertSame('warning', $suspended['status_tone']);

        $archived = EmployeeWorkspaceService::normalizeEmployeeRow([
            'person_id' => 14,
            'deleted'   => 1,
        ]);
        $this->assertSame('Employee #14', $archived['full_name']);
        $this->assertSame('archived', $archived['status_key']);
        $this->assertSame('cancelled', $archived['status_tone']);
        $this->assertTrue($archived['deleted']);
    }
}
