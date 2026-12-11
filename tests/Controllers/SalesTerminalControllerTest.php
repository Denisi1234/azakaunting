<?php

namespace Tests\Controllers;

use App\Controllers\SalesTerminal;
use App\Libraries\Tax_lib;
use App\Libraries\TenantContext;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Item_taxes;
use App\Models\Sale;
use App\Models\Stock_location;
use App\Models\Tax;
use CodeIgniter\Config\Factories;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Session\Session;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\OSPOS;
use ReflectionClass;

/**
 * @internal
 */
final class SalesTerminalControllerTest extends CIUnitTestCase
{
    public function testCalculateCartTotalsAddsExcludedTaxToSubtotal(): void
    {
        $taxLib = $this->createMock(Tax_lib::class);
        $taxLib->expects($this->once())
            ->method('get_taxes')
            ->with(
                $this->isArray(),
                NEW_ENTRY,
                NEW_ENTRY,
            )
            ->willReturn([
                [
                    'X18-VAT18' => [
                        'tax_type'        => Tax_lib::TAX_TYPE_EXCLUDED,
                        'sale_tax_amount' => 108000.0,
                    ],
                ],
                [],
            ]);

        $controller = $this->makeController(['taxLib' => $taxLib]);
        $result     = $this->invokePrivate($controller, 'calculateCartTotals', [[
            1 => ['item_id' => 10, 'discounted_total' => 600000.0],
        ]]);

        $this->assertSame(600000.0, $result['subtotal']);
        $this->assertSame(108000.0, $result['tax_total']);
        $this->assertSame(708000.0, $result['total']);
    }

    public function testCalculateCartTotalsExtractsIncludedTaxWithoutIncreasingTotal(): void
    {
        $taxLib = $this->createMock(Tax_lib::class);
        $taxLib->expects($this->once())
            ->method('get_taxes')
            ->with(
                $this->isArray(),
                NEW_ENTRY,
                NEW_ENTRY,
            )
            ->willReturn([
                [
                    'X18-VAT18' => [
                        'tax_type'        => Tax_lib::TAX_TYPE_INCLUDED,
                        'sale_tax_amount' => 91525.42,
                    ],
                ],
                [],
            ]);

        $controller = $this->makeController(['taxLib' => $taxLib]);
        $result     = $this->invokePrivate($controller, 'calculateCartTotals', [[
            1 => ['item_id' => 10, 'discounted_total' => 600000.0],
        ]]);

        $this->assertSame(508474.58, $result['subtotal']);
        $this->assertSame(91525.42, $result['tax_total']);
        $this->assertSame(600000.0, $result['total']);
    }

    public function testResolveTaxesForRowsDefaultsTo18PercentVatWhenItemHasNoExplicitTax(): void
    {
        $itemTaxes = $this->createMock(Item_taxes::class);
        $itemTaxes->method('getInfoMultiple')->with([42])->willReturn([]);

        $excludedController = $this->makeController([
            'itemTaxes' => $itemTaxes,
            'config'    => [
                'use_destination_based_tax' => '0',
                'tax_included'              => '0',
            ],
        ]);
        $excludedTaxes = $this->invokePrivate($excludedController, 'resolveTaxesForRows', [[
            ['item_id' => 42],
        ]]);

        $this->assertSame([[
            'name'             => 'VAT',
            'percent'          => 18.0,
            'tax_type'         => Tax_lib::TAX_TYPE_EXCLUDED,
            'cascade_sequence' => 0,
        ]], $excludedTaxes[42]);

        $includedController = $this->makeController([
            'itemTaxes' => $itemTaxes,
            'config'    => [
                'use_destination_based_tax' => '0',
                'tax_included'              => '1',
            ],
        ]);
        $includedTaxes = $this->invokePrivate($includedController, 'resolveTaxesForRows', [[
            ['item_id' => 42],
        ]]);

        $this->assertSame([[
            'name'             => 'VAT',
            'percent'          => 18.0,
            'tax_type'         => Tax_lib::TAX_TYPE_INCLUDED,
            'cascade_sequence' => 0,
        ]], $includedTaxes[42]);
    }

    public function testResolveTaxesForRowsUsesExplicitItemTaxInsteadOfDefault(): void
    {
        $itemTaxes = $this->createMock(Item_taxes::class);
        $itemTaxes->method('getInfoMultiple')->with([15])->willReturn([
            15 => [
                ['name' => 'Service Levy', 'percent' => '10.000'],
            ],
        ]);

        $controller = $this->makeController([
            'itemTaxes' => $itemTaxes,
            'config'    => [
                'use_destination_based_tax' => '0',
                'tax_included'              => '0',
            ],
        ]);
        $taxes = $this->invokePrivate($controller, 'resolveTaxesForRows', [[
            ['item_id' => 15],
        ]]);

        $this->assertSame([[
            'name'             => 'Service Levy',
            'percent'          => 10.0,
            'tax_type'         => Tax_lib::TAX_TYPE_EXCLUDED,
            'cascade_sequence' => 0,
        ]], $taxes[15]);
    }

    public function testResolveLocationIdUsesPreferredAllowedLocationAndRejectsUnauthorized(): void
    {
        $stockLocation = $this->createMock(Stock_location::class);
        $stockLocation->method('get_allowed_locations')->with('sales')->willReturn([
            2 => 'Branch A',
            5 => 'Branch B',
        ]);

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnMap([['sales_location', 2]]);

        $controller = $this->makeController([
            'stockLocation' => $stockLocation,
            'session'       => $session,
        ]);

        $this->assertSame(5, $this->invokePrivate($controller, 'resolveLocationId', [5]));
        $this->assertSame(2, $this->invokePrivate($controller, 'resolveLocationId', [999]));
        $this->assertSame(2, $this->invokePrivate($controller, 'resolveLocationId', [null]));
    }

    public function testBuildOsposCartFromBasketAppliesLineDiscountPercentage(): void
    {
        $stockLocation = $this->createMock(Stock_location::class);
        $stockLocation->method('get_allowed_locations')->with('sales')->willReturn([1 => 'Main Store']);

        $itemModel = $this->createMock(Item::class);
        $itemModel->method('get_info')->with(10)->willReturn((object) [
            'item_id'               => 10,
            'name'                  => 'Office Chair',
            'item_number'           => 'CH-10',
            'description'           => '',
            'allow_alt_description' => 0,
            'is_serialized'         => 0,
            'cost_price'            => 40.0,
            'stock_type'            => '0',
            'item_type'             => ITEM,
            'tax_category_id'       => 0,
        ]);

        $controller = $this->makeController([
            'stockLocation' => $stockLocation,
            'item'          => $itemModel,
        ]);

        $cart = $this->invokePrivate($controller, 'buildOsposCartFromBasket', [
            [
                [
                    'item_id'        => 10,
                    'unit_price'     => 100.0,
                    'quantity'       => 2.0,
                    'discount'       => 25.0,
                    'stock_quantity' => 5.0,
                ],
            ],
            1,
        ]);

        $this->assertCount(1, $cart);
        $this->assertSame(25.0, $cart[1]['discount']);
        $this->assertSame(200.0, $cart[1]['total']);
        $this->assertSame(150.0, $cart[1]['discounted_total']);
    }

    public function testBuildOsposCartFromBasketSupportsNegativeReturnQuantities(): void
    {
        $stockLocation = $this->createMock(Stock_location::class);
        $stockLocation->method('get_allowed_locations')->with('sales')->willReturn([1 => 'Main Store']);

        $itemModel = $this->createMock(Item::class);
        $itemModel->method('get_info')->with(10)->willReturn((object) [
            'item_id'               => 10,
            'name'                  => 'Office Chair',
            'item_number'           => 'CH-10',
            'description'           => '',
            'allow_alt_description' => 0,
            'is_serialized'         => 0,
            'cost_price'            => 40.0,
            'stock_type'            => '0',
            'item_type'             => ITEM,
            'tax_category_id'       => 0,
        ]);

        $controller = $this->makeController([
            'stockLocation' => $stockLocation,
            'item'          => $itemModel,
        ]);

        $cart = $this->invokePrivate($controller, 'buildOsposCartFromBasket', [
            [
                [
                    'item_id'        => 10,
                    'unit_price'     => 100.0,
                    'quantity'       => -2.0,
                    'discount'       => 0.0,
                    'stock_quantity' => 5.0,
                ],
            ],
            1,
        ]);

        $this->assertCount(1, $cart);
        $this->assertSame(-2.0, $cart[1]['quantity']);
        $this->assertSame(-200.0, $cart[1]['discounted_total']);
    }

    public function testCalculateCartTotalsUsesConfiguredCurrencyPrecision(): void
    {
        $taxLib = $this->createMock(Tax_lib::class);
        $taxLib->method('get_taxes')->willReturn([[], [], []]);
        $cart = [1 => ['item_id' => 10, 'discounted_total' => 12.3456]];

        foreach ([0 => 12.0, 2 => 12.35, 3 => 12.346] as $decimals => $expected) {
            $controller = $this->makeController([
                'taxLib' => $taxLib,
                'config' => ['currency_decimals' => $decimals],
            ]);
            $totals = $this->invokePrivate($controller, 'calculateCartTotals', [$cart]);

            $this->assertSame($expected, $totals['total']);
        }
    }

    public function testFindCheckoutReplayReturnsOriginalSaleForEmployee(): void
    {
        $sale = $this->createMock(Sale::class);
        $sale->expects($this->once())->method('get_by_client_uuid')->with('retry-reference', 7)->willReturn(42);
        $controller = $this->makeController(['sale' => $sale, 'response' => service('response')]);

        $response = $this->invokePrivate($controller, 'findCheckoutReplay', ['retry-reference', 7]);
        $payload  = json_decode($response->getBody(), true);

        $this->assertSame(42, $payload['sale_id']);
        $this->assertTrue($payload['duplicate']);
        $this->assertStringEndsWith('/sales/receipt/42', $payload['receipt_url']);
    }

    public function testPostCheckout_RejectsRefundForCashier(): void
    {
        $controller = $this->makeCheckoutController(['item_id' => 42, 'quantity' => -1]);

        $this->assertSame(403, $controller->postCheckout()->getStatusCode());
    }

    public function testPostCheckout_RejectsCashierDiscountAtCheckout(): void
    {
        $product = [
            'item_id' => 42, 'item_number' => 'SKU42', 'name' => 'Test product',
            'unit_price' => 5000, 'quantity' => 3, 'stock_type' => '0', 'item_type' => ITEM,
        ];
        $result = $this->createMock(ResultInterface::class);
        $result->method('getRowArray')->willReturn($product);
        $items = $this->createMock(Item::class);
        $items->method('get_all')->willReturn($result);
        $controller = $this->makeCheckoutController(['item_id' => 42, 'quantity' => 1, 'discount' => 100], ['item' => $items]);

        $this->assertSame(403, $controller->postCheckout()->getStatusCode());
    }

    public function testParseCheckoutPayments_RequiresConfiguredMethodAndPaymentReference(): void
    {
        $config = new OSPOS();
        $config->settings = ['country_codes' => 'TZ', 'payment_options_order' => 'cashdebitcredit', 'custom_payment_methods' => '["Mobile Money"]'];
        Factories::injectMock('config', OSPOS::class, $config);
        helper('locale');
        $controller = $this->makeController(['config' => ['currency_decimals' => 2]]);

        foreach ([lang('Sales.due'), 'Unconfigured tender', 'Mobile Money', lang('Sales.bank_transfer')] as $type) {
            $this->assertNull($this->invokePrivate($controller, 'parseCheckoutPayments', [[[
                'payment_type' => $type, 'payment_amount' => 1000,
            ]], false, 1000.0]));
        }

        $this->assertNull($this->invokePrivate($controller, 'parseCheckoutPayments', [[[
            'payment_type' => lang('Sales.cash'), 'payment_amount' => -1000,
        ]], false, 1000.0]));
        $payments = $this->invokePrivate($controller, 'parseCheckoutPayments', [[
            ['payment_type' => 'Mobile Money', 'payment_amount' => 800, 'reference_code' => 'ABC-456'],
            ['payment_type' => lang('Sales.cash'), 'payment_amount' => 200],
        ], false, 1000.0]);
        $this->assertSame('ABC-456', $payments[0]['reference_code']);
        $this->assertSame(200.0, $payments[1]['payment_amount']);
    }

    public function testTerminalPaymentOptionsAcceptsIsolatedTenantEffectiveSettingsWithoutPaymentOrder(): void
    {
        $db               = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:'], false);
        $config           = new OSPOS();
        $config->settings = TenantContext::getEffectiveSettings([], 99, $db);
        Factories::injectMock('config', OSPOS::class, $config);
        helper('locale');

        try {
            $controller = $this->makeController();
            $options    = $this->invokePrivate($controller, 'terminalPaymentOptions');

            $this->assertArrayHasKey(lang('Sales.cash'), $options);
            $this->assertArrayNotHasKey(lang('Sales.due'), $options);
        } finally {
            Factories::reset('config');
            $db->close();
        }
    }

    private function makeCheckoutController(array $line, array $overrides = []): SalesTerminal
    {
        $employee = $this->createMock(Employee::class);
        $employee->method('get_logged_in_employee_info')->willReturn((object) ['person_id' => 7]);
        $request = $this->createMock(IncomingRequest::class);
        $request->method('getJSON')->willReturn(['location_id' => 2, 'items' => [$line]]);
        $locations = $this->createMock(Stock_location::class);
        $locations->method('get_allowed_locations')->with('sales')->willReturn([2 => 'Main Store']);

        return $this->makeController($overrides + [
            'employee' => $employee,
            'request' => $request,
            'response' => service('response'),
            'stockLocation' => $locations,
        ]);
    }

    private function makeController(array $overrides = []): SalesTerminal
    {
        $reflection = new ReflectionClass(SalesTerminal::class);
        /** @var SalesTerminal $controller */
        $controller = $reflection->newInstanceWithoutConstructor();

        $defaults = [
            'taxLib'        => $this->createMock(Tax_lib::class),
            'itemTaxes'     => $this->createMock(Item_taxes::class),
            'tax'           => $this->createMock(Tax::class),
            'stockLocation' => $this->createMock(Stock_location::class),
            'session'       => $this->createMock(Session::class),
            'config'        => [
                'use_destination_based_tax' => '0',
                'tax_included'              => '0',
            ],
        ];

        $properties = array_merge($defaults, $overrides);

        foreach ($properties as $name => $value) {
            $prop = $reflection->getProperty($name);
            $prop->setValue($controller, $value);
        }

        return $controller;
    }

    private function invokePrivate(object $target, string $method, array $args = []): mixed
    {
        $reflectionMethod = (new ReflectionClass($target))->getMethod($method);

        return $reflectionMethod->invokeArgs($target, $args);
    }
}
