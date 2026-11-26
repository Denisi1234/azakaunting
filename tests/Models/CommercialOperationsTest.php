<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\CommercialOperations;
use App\Models\CommercialSales;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class CommercialOperationsTest extends CIUnitTestCase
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
            'name'           => 'CommOps Org ' . $slug,
            'tenant_code'    => 'cops-' . $slug . '-' . bin2hex(random_bytes(3)),
            'admin_username' => 'cops_admin_' . $slug . '_' . bin2hex(random_bytes(2)),
            'admin_password' => 'pass123',
        ]);
    }

    private function createCustomer(int $orgId, int $actorId, string $companyName, string $contactName): int
    {
        $sales  = new CommercialSales(Database::connect());
        $leadId = $sales->createLead([
            'organization_id' => $orgId,
            'company_name'    => $companyName,
            'contact_name'    => $contactName,
            'created_by'      => $actorId,
        ]);

        return (int) $sales->convertLead($orgId, (int) $leadId, $actorId)['customer_id'];
    }

    public function testSaveCatalogItem_ManagesProductAndServiceCataloguesWithAutoSku(): void
    {
        $tenant = $this->provisionOrg('catalog');
        $orgId  = $tenant['organization_id'];
        $repId  = $tenant['admin_person_id'];
        $ops    = new CommercialOperations(Database::connect());

        $productId = $ops->saveCatalogItem([
            'organization_id'  => $orgId,
            'catalog_type'     => 'product',
            'name'             => 'Thermal Receipt Printer X200',
            'category'         => 'POS Hardware',
            'cost_price'       => 120.00,
            'base_price'       => 200.00,
            'default_tax_rate' => 15.0,
            'created_by'       => $repId,
        ]);
        $this->assertIsInt($productId);

        $serviceId = $ops->saveCatalogItem([
            'organization_id'  => $orgId,
            'catalog_type'     => 'service',
            'name'             => 'Managed Cloud POS Support',
            'category'         => 'Managed Services',
            'unit_of_measure'  => 'month',
            'billing_cycle'    => 'monthly',
            'sla_hours'        => 4,
            'cost_price'       => 100.00,
            'base_price'       => 400.00,
            'default_tax_rate' => 10.0,
            'created_by'       => $repId,
        ]);
        $this->assertIsInt($serviceId);

        $product = $ops->getCatalogItem($orgId, $productId);
        $this->assertStringStartsWith('PRD-' . date('Y') . '-', $product['sku_code']);
        $this->assertEquals(80.00, $product['margin_amount']);
        $this->assertEquals(40.0, $product['margin_percent']);

        $service = $ops->getCatalogItem($orgId, $serviceId);
        $this->assertStringStartsWith('SRV-' . date('Y') . '-', $service['sku_code']);
        $this->assertSame(4, (int) $service['sla_hours']);
        $this->assertEquals(75.0, $service['margin_percent']);

        $updatedId = $ops->saveCatalogItem([
            'organization_id' => $orgId,
            'catalog_item_id' => $productId,
            'catalog_type'    => 'product',
            'name'            => 'Thermal Receipt Printer X200 Pro',
            'cost_price'      => 125.00,
            'base_price'      => 250.00,
        ]);
        $this->assertSame($productId, $updatedId);
        $updated = $ops->getCatalogItem($orgId, $productId);
        $this->assertSame($product['sku_code'], $updated['sku_code']);
        $this->assertEquals(50.0, $updated['margin_percent']);

        $this->assertCount(1, $ops->getCatalogItems($orgId, ['catalog_type' => 'product']));
        $this->assertCount(1, $ops->getCatalogItems($orgId, ['catalog_type' => 'service']));
    }

    public function testResolveEffectivePrice_AppliesContractPriceListVolumeTierAndDiscountRule(): void
    {
        $tenant     = $this->provisionOrg('pricing');
        $orgId      = $tenant['organization_id'];
        $repId      = $tenant['admin_person_id'];
        $customerId = $this->createCustomer($orgId, $repId, 'Keystone Wholesale Ltd', 'Amir Saleh');
        $ops        = new CommercialOperations(Database::connect());

        $itemId = (int) $ops->saveCatalogItem([
            'organization_id'  => $orgId,
            'catalog_type'     => 'product',
            'name'             => 'Barcode Handheld Terminal',
            'category'         => 'Hardware',
            'base_price'       => 100.00,
            'default_tax_rate' => 10.0,
            'created_by'       => $repId,
        ]);

        $priceListId = (int) $ops->savePriceList([
            'organization_id'  => $orgId,
            'code'             => 'ENT-2026',
            'name'             => 'Enterprise Price List',
            'customer_segment' => 'enterprise',
        ]);
        $this->assertIsInt($ops->setPriceListItem($orgId, $priceListId, $itemId, 90.00, 1.0, 12.0));
        $this->assertIsInt($ops->setPriceListItem($orgId, $priceListId, $itemId, 80.00, 10.0, 12.0));

        $contractId = $ops->createContract([
            'organization_id'           => $orgId,
            'customer_id'               => $customerId,
            'title'                     => 'Enterprise Hardware Framework',
            'contract_type'             => 'framework',
            'price_list_id'             => $priceListId,
            'contract_discount_percent' => 5.0,
            'contract_value'            => 50000.00,
            'start_date'                => '2026-01-01',
            'end_date'                  => '2026-12-31',
            'status'                    => 'active',
            'created_by'                => $repId,
        ]);
        $this->assertIsInt($contractId);

        $bulkRuleId = (int) $ops->saveDiscountRule([
            'organization_id'                 => $orgId,
            'code'                            => 'BULK10',
            'name'                            => 'Bulk Hardware Promo',
            'discount_type'                   => 'percent',
            'discount_value'                  => 10.0,
            'applies_to'                      => 'category',
            'target_category'                 => 'Hardware',
            'min_quantity'                    => 10,
            'requires_approval_above_percent' => 8.0,
            'max_uses'                        => 2,
            'is_stackable'                    => 1,
            'created_by'                      => $repId,
        ]);

        $ops->saveDiscountRule([
            'organization_id' => $orgId,
            'code'            => 'SWONLY',
            'name'            => 'Software Only Discount',
            'discount_type'   => 'percent',
            'discount_value'  => 20.0,
            'applies_to'      => 'category',
            'target_category' => 'Software',
            'created_by'      => $repId,
        ]);

        $quote = $ops->resolveEffectivePrice($orgId, $itemId, 12.0, $customerId, null, 'BULK10', '2026-11-15');
        $this->assertTrue($quote['success']);
        $this->assertSame('contract_price_list', $quote['pricing_source']);
        $this->assertEquals(80.00, $quote['effective_unit_price']);
        $this->assertEquals(960.00, $quote['gross_subtotal']);
        $this->assertEquals(139.20, $quote['discount_total']);
        $this->assertEquals(14.50, $quote['effective_discount_percent']);
        $this->assertTrue($quote['requires_discount_approval']);
        $this->assertEquals(820.80, $quote['net_subtotal']);
        $this->assertEquals(82.08, $quote['tax_amount']);
        $this->assertEquals(902.88, $quote['total_amount']);

        $wrongScope = $ops->resolveEffectivePrice($orgId, $itemId, 12.0, $customerId, null, 'SWONLY', '2026-11-15');
        $this->assertStringContainsString('Software', (string) $wrongScope['discount_message']);
        $this->assertEquals(48.00, $wrongScope['discount_total']);

        $this->assertTrue($ops->redeemDiscountRule($orgId, $bulkRuleId));
        $this->assertTrue($ops->redeemDiscountRule($orgId, $bulkRuleId));
        $this->assertFalse($ops->redeemDiscountRule($orgId, $bulkRuleId));

        $exhausted = $ops->evaluateDiscountRule($orgId, 'BULK10', [
            'catalog_item_id' => $itemId,
            'quantity'        => 12.0,
            'order_amount'    => 960.00,
            'as_of_date'      => '2026-11-15',
        ]);
        $this->assertFalse($exhausted['eligible']);
        $this->assertStringContainsString('usage limit', strtolower((string) $exhausted['reason']));
    }

    public function testCreateAndRenewContract_TracksActiveTermAndExpiringRenewals(): void
    {
        $tenant     = $this->provisionOrg('contracts');
        $orgId      = $tenant['organization_id'];
        $repId      = $tenant['admin_person_id'];
        $customerId = $this->createCustomer($orgId, $repId, 'Atlas Retail Corp', 'Lina Haddad');
        $ops        = new CommercialOperations(Database::connect());

        $soonEnd = date('Y-m-d', strtotime('+15 days'));
        $farEnd  = date('Y-m-d', strtotime('+120 days'));

        $soonId = (int) $ops->createContract([
            'organization_id'     => $orgId,
            'customer_id'         => $customerId,
            'title'               => 'Annual Support SLA',
            'contract_type'       => 'sla',
            'contract_value'      => 24000.00,
            'start_date'          => date('Y-m-d', strtotime('-350 days')),
            'end_date'            => $soonEnd,
            'renewal_notice_days' => 30,
            'status'              => 'active',
            'created_by'          => $repId,
        ]);

        $ops->createContract([
            'organization_id'     => $orgId,
            'customer_id'         => $customerId,
            'title'               => 'Hardware Supply Agreement',
            'contract_type'       => 'supply',
            'contract_value'      => 40000.00,
            'start_date'          => date('Y-m-d', strtotime('-60 days')),
            'end_date'            => $farEnd,
            'renewal_notice_days' => 30,
            'status'              => 'active',
            'created_by'          => $repId,
        ]);

        $expiring = $ops->getExpiringContracts($orgId);
        $this->assertCount(1, $expiring);
        $this->assertSame($soonId, (int) $expiring[0]['contract_id']);

        $renewedEnd = date('Y-m-d', strtotime($soonEnd . ' +365 days'));
        $renewed    = $ops->renewContract($orgId, $soonId, $renewedEnd, 26400.00, null, $repId);
        $this->assertTrue($renewed['success']);
        $this->assertStringStartsWith('CTR-' . date('Y') . '-', $renewed['contract_number']);
        $this->assertSame(date('Y-m-d', strtotime($soonEnd . ' +1 day')), $renewed['start_date']);
        $this->assertSame($renewedEnd, $renewed['end_date']);

        $this->assertCount(0, $ops->getExpiringContracts($orgId));
        $renewedList = $ops->getContracts($orgId, ['status' => 'renewed']);
        $this->assertCount(1, $renewedList);
        $this->assertSame($soonId, (int) $renewedList[0]['contract_id']);
    }

    public function testCalculateAndAccrueCommission_ResolvesAssignedSalespersonAppliesTiersAndPaysOut(): void
    {
        $tenant     = $this->provisionOrg('commissions');
        $orgId      = $tenant['organization_id'];
        $repId      = $tenant['admin_person_id'];
        $customerId = $this->createCustomer($orgId, $repId, 'Meridian Group', 'Zaid Khalid');
        $ops        = new CommercialOperations(Database::connect());
        $sales      = new CommercialSales(Database::connect());

        $planId = (int) $ops->saveCommissionPlan([
            'organization_id' => $orgId,
            'name'            => 'Progressive Enterprise Tiers',
            'plan_type'       => 'tiered_percent',
            'tiers'           => [
                ['up_to' => 10000, 'rate' => 5],
                ['up_to' => 25000, 'rate' => 8],
                ['up_to' => null, 'rate' => 10],
            ],
        ]);
        $this->assertGreaterThan(0, $planId);

        $assignmentId = $ops->assignSalesperson([
            'organization_id'    => $orgId,
            'salesperson_id'     => $repId,
            'assignment_type'    => 'customer',
            'customer_id'        => $customerId,
            'commission_plan_id' => $planId,
            'is_primary'         => 1,
            'effective_from'     => '2026-01-01',
            'assigned_by'        => $repId,
        ]);
        $this->assertIsInt($assignmentId);

        $resolved = $ops->resolveAssignedSalesperson($orgId, $customerId, null, null, null, '2026-11-15');
        $this->assertNotNull($resolved);
        $this->assertSame($repId, (int) $resolved['salesperson_id']);
        $this->assertSame($planId, (int) $resolved['commission_plan_id']);

        $invId = (int) $sales->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'issue_date'      => '2026-11-15',
            'created_by'      => $repId,
        ], [
            ['description' => 'Enterprise POS Rollout', 'quantity' => 30, 'unit_price' => 1000.00, 'tax_rate' => 0.0],
        ]);

        $accrued = $ops->calculateAndAccrueCommission($orgId, $invId);
        $this->assertTrue($accrued['success']);
        $this->assertStringStartsWith('COM-' . date('Y') . '-', $accrued['commission_number']);
        $this->assertSame($repId, (int) $accrued['salesperson_id']);
        $this->assertSame($planId, (int) $accrued['plan_id']);
        $this->assertEquals(30000.00, $accrued['base_amount']);
        $this->assertEquals(2200.00, $accrued['commission_amount']);
        $this->assertEquals(7.33, $accrued['applied_rate']);

        $duplicate = $ops->calculateAndAccrueCommission($orgId, $invId);
        $this->assertFalse($duplicate['success']);

        $commissionId = (int) $accrued['commission_id'];
        $this->assertFalse($ops->markCommissionPaid($orgId, $commissionId, $repId));
        $this->assertTrue($ops->approveCommission($orgId, $commissionId, $repId));
        $this->assertTrue($ops->markCommissionPaid($orgId, $commissionId, $repId));

        $summary = $ops->getOperationsSummary($orgId);
        $this->assertEquals(0.00, $summary['commissions_accrued']);
        $this->assertEquals(2200.00, $summary['commissions_paid']);
    }

    public function testGetTargetsWithAttainment_ComputesLiveRevenueAndDealAttainment(): void
    {
        $tenant     = $this->provisionOrg('targets');
        $orgId      = $tenant['organization_id'];
        $repId      = $tenant['admin_person_id'];
        $customerId = $this->createCustomer($orgId, $repId, 'NorthStar Outlets', 'Dana Farouk');
        $ops        = new CommercialOperations(Database::connect());
        $sales      = new CommercialSales(Database::connect());

        $targetId = $ops->saveSalesTarget([
            'organization_id' => $orgId,
            'salesperson_id'  => $repId,
            'period_type'     => 'monthly',
            'period_start'    => '2026-11-01',
            'period_end'      => '2026-11-30',
            'target_revenue'  => 10000.00,
            'target_deals'    => 2,
            'created_by'      => $repId,
        ]);
        $this->assertIsInt($targetId);

        $inv1 = (int) $sales->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'salesperson_id'  => $repId,
            'issue_date'      => '2026-11-08',
            'created_by'      => $repId,
        ], [
            ['description' => 'Store Kiosk Bundle', 'quantity' => 1, 'unit_price' => 6000.00, 'tax_rate' => 0.0],
        ]);

        $sales->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'salesperson_id'  => $repId,
            'issue_date'      => '2026-11-18',
            'created_by'      => $repId,
        ], [
            ['description' => 'Branch Scanner Kit', 'quantity' => 1, 'unit_price' => 5000.00, 'tax_rate' => 0.0],
        ]);

        $cnId = (int) $sales->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'credit_note',
            'customer_id'     => $customerId,
            'issue_date'      => '2026-11-20',
            'created_by'      => $repId,
        ], [
            ['description' => 'Returned Accessory', 'quantity' => 1, 'unit_price' => 1000.00, 'tax_rate' => 0.0],
        ]);
        $sales->applyCreditNote($orgId, $cnId, $inv1, $repId);

        $sales->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'salesperson_id'  => $repId,
            'issue_date'      => '2026-10-15',
            'created_by'      => $repId,
        ], [
            ['description' => 'Prior Month Deal', 'quantity' => 1, 'unit_price' => 4000.00, 'tax_rate' => 0.0],
        ]);

        $targets = $ops->getTargetsWithAttainment($orgId, ['salesperson_id' => $repId]);
        $this->assertCount(1, $targets);
        $this->assertEquals(10000.00, $targets[0]['actual_revenue']);
        $this->assertSame(2, $targets[0]['actual_deals']);
        $this->assertEquals(100.0, $targets[0]['revenue_attainment_percent']);
        $this->assertEquals(100.0, $targets[0]['deals_attainment_percent']);
        $this->assertEquals(0.00, $targets[0]['remaining_revenue']);
        $this->assertSame('achieved', $targets[0]['attainment_status']);
    }
}
