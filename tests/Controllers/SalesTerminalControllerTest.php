<?php

namespace Tests\Controllers;

use App\Controllers\SalesTerminal;
use App\Libraries\Tax_lib;
use App\Models\Item;
use App\Models\Item_taxes;
use App\Models\Sale;
use App\Models\Stock_location;
use App\Models\Tax;
use CodeIgniter\Session\Session;
use CodeIgniter\Test\CIUnitTestCase;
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
            'name'             => 'VAT:18%',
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
            'name'             => 'VAT:18%',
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
        $session->method('get')->with('active_store_id')->willReturn(2);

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

    public function testCalculateCartTotals_UsesConfiguredCurrencyPrecision(): void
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

    public function testFindCheckoutReplay_ReturnsOriginalSaleForEmployee(): void
    {
        $sale = $this->createMock(Sale::class);
        $sale->expects($this->once())->method('get_by_client_uuid')->with('retry-reference', 7)->willReturn(42);
        $controller = $this->makeController(['sale' => $sale, 'response' => service('response')]);

        $response = $this->invokePrivate($controller, 'findCheckoutReplay', ['retry-reference', 7]);
        $payload = json_decode($response->getBody(), true);

        $this->assertSame(42, $payload['sale_id']);
        $this->assertTrue($payload['duplicate']);
        $this->assertStringEndsWith('/sales/receipt/42', $payload['receipt_url']);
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
