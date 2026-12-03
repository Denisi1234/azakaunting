<?php

namespace Tests\Libraries;

use App\Libraries\ContactWorkspaceService;
use App\Libraries\CustomerWorkspaceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ContactWorkspaceServiceTest extends CIUnitTestCase
{
    public function testFormatSupplierReferenceAndNormalizeRow(): void
    {
        $this->assertSame('SUP/0009', ContactWorkspaceService::formatSupplierReference(9));
        $this->assertSame('SUP/0000', ContactWorkspaceService::formatSupplierReference(-3));

        $dueVendor = ContactWorkspaceService::normalizeSupplierRow([
            'person_id'       => 9,
            'company_name'    => 'Serengeti Wholesale Ltd',
            'agency_name'     => 'Northern Hub',
            'first_name'      => 'Said',
            'last_name'       => 'Juma',
            'category'        => COST_SUPPLIER,
            'email'           => 'ap@serengeti.co.tz',
            'phone_number'    => '+255754100200',
            'city'            => 'Mwanza',
            'country'         => 'Tanzania',
            'purchases_count' => 4,
            'total_purchases' => 840000.0,
            'payable_balance' => 125000.0,
            'deleted'         => 0,
        ]);

        $this->assertSame('SUP/0009', $dueVendor['reference']);
        $this->assertSame('Serengeti Wholesale Ltd', $dueVendor['display_name']);
        $this->assertSame('Said Juma', $dueVendor['contact_name']);
        $this->assertSame('SW', $dueVendor['initials']);
        $this->assertSame('Cost Supplier', $dueVendor['category_label']);
        $this->assertSame('Mwanza, Tanzania', $dueVendor['address_summary']);
        $this->assertSame('with_balance', $dueVendor['status_key']);
        $this->assertSame('Payable Due', $dueVendor['status_label']);
        $this->assertSame('warning', $dueVendor['status_tone']);

        $activeVendor = ContactWorkspaceService::normalizeSupplierRow([
            'person_id'  => 10,
            'first_name' => 'Asha',
            'last_name'  => 'Bakari',
            'category'   => GOODS_SUPPLIER,
        ]);
        $this->assertSame('Asha Bakari', $activeVendor['display_name']);
        $this->assertFalse($activeVendor['is_company']);
        $this->assertSame('Goods Supplier', $activeVendor['category_label']);
        $this->assertSame('active', $activeVendor['status_key']);
        $this->assertSame('done', $activeVendor['status_tone']);

        $archivedVendor = ContactWorkspaceService::normalizeSupplierRow([
            'person_id' => 11,
            'deleted'   => 1,
        ]);
        $this->assertSame('Supplier #11', $archivedVendor['display_name']);
        $this->assertSame('archived', $archivedVendor['status_key']);
        $this->assertSame('cancelled', $archivedVendor['status_tone']);
        $this->assertTrue($archivedVendor['deleted']);
    }

    public function testNormalizeDirectoryEntryMapsCustomerAndSupplierPartners(): void
    {
        $customerRow = CustomerWorkspaceService::normalizeCustomerRow([
            'person_id'           => 4,
            'first_name'          => 'Kassim',
            'last_name'           => 'Mwinyi',
            'company_name'        => 'Pwani Distributors',
            'email'               => 'kassim@pwani.co.tz',
            'phone_number'        => '+255713111222',
            'city'                => 'Dar es Salaam',
            'total_spent'         => 620000.0,
            'outstanding_balance' => 45000.0,
        ]);

        $customerEntry = ContactWorkspaceService::normalizeDirectoryEntry($customerRow, 'customer');
        $this->assertSame('customer-4', $customerEntry['uid']);
        $this->assertSame('Customer', $customerEntry['type_label']);
        $this->assertSame('teal', $customerEntry['type_tone']);
        $this->assertSame('Pwani Distributors', $customerEntry['subtitle']);
        $this->assertSame('Sales', $customerEntry['volume_label']);
        $this->assertSame(620000.0, $customerEntry['volume_amount']);
        $this->assertSame('Receivable', $customerEntry['balance_label']);
        $this->assertSame(45000.0, $customerEntry['balance_amount']);
        $this->assertSame('customers/view/4', $customerEntry['view_url']);
        $this->assertSame('customers/print/4', $customerEntry['print_url']);

        $supplierRow = ContactWorkspaceService::normalizeSupplierRow([
            'person_id'       => 9,
            'company_name'    => 'KilimanjaroRoast',
            'first_name'      => 'Peter',
            'last_name'       => 'Massawe',
            'total_purchases' => 310000.0,
            'payable_balance' => 90000.0,
        ]);

        $supplierEntry = ContactWorkspaceService::normalizeDirectoryEntry($supplierRow, 'supplier');
        $this->assertSame('supplier-9', $supplierEntry['uid']);
        $this->assertSame('Supplier', $supplierEntry['type_label']);
        $this->assertSame('amber', $supplierEntry['type_tone']);
        $this->assertSame('Peter Massawe', $supplierEntry['subtitle']);
        $this->assertSame('Purchased', $supplierEntry['volume_label']);
        $this->assertSame(310000.0, $supplierEntry['volume_amount']);
        $this->assertSame('Payable', $supplierEntry['balance_label']);
        $this->assertSame(90000.0, $supplierEntry['balance_amount']);
        $this->assertSame('suppliers/view/9', $supplierEntry['view_url']);
        $this->assertSame('suppliers/print/9', $supplierEntry['print_url']);
    }
}
