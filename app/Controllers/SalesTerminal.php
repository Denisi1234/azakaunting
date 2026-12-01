<?php

namespace App\Controllers;

use App\Libraries\Tax_lib;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Item_taxes;
use App\Models\RegisterShift;
use App\Models\Sale;
use App\Models\Stock_location;
use App\Models\Tax;
use CodeIgniter\HTTP\ResponseInterface;
use Config\OSPOS;
use Throwable;

class SalesTerminal extends Secure_Controller
{
    private const SESSION_BASKET     = 'sales_terminal_basket';
    private const SESSION_HELD       = 'sales_terminal_held';
    private const SESSION_LAST_TOKEN = 'sales_terminal_last_token';
    private const SESSION_LAST_SALE  = 'sales_terminal_last_sale_id';

    private Tax_lib $taxLib;
    private Item $item;
    private Item_taxes $itemTaxes;
    private Sale $sale;
    private Stock_location $stockLocation;
    private Tax $tax;
    protected Employee $employee;
    private array $config;

    public function __construct()
    {
        parent::__construct('sales');

        $this->taxLib        = new Tax_lib();
        $this->item          = model(Item::class);
        $this->itemTaxes     = model(Item_taxes::class);
        $this->sale          = model(Sale::class);
        $this->stockLocation = model(Stock_location::class);
        $this->tax           = model(Tax::class);
        $this->employee      = model(Employee::class);
        $this->config        = config(OSPOS::class)->settings;
    }

    public function getIndex(): ResponseInterface|string
    {
        $locationId   = $this->resolveLocationId();
        $locations    = $this->stockLocation->get_allowed_locations('sales');
        $locationName = $locations[$locationId] ?? '';
        $employeeId   = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $activeShift  = model(RegisterShift::class)->getActive($employeeId, $locationId);

        $paymentOptions = $this->sale->get_payment_options(false);
        $defaultPayment = lang('Sales.cash');
        if (! array_key_exists($defaultPayment, $paymentOptions) && $paymentOptions !== []) {
            $defaultPayment = (string) array_key_first($paymentOptions);
        }

        $initialProducts = $this->loadStoreProducts($locationId);
        $categories      = [];

        foreach ($initialProducts as $prod) {
            if ($prod['category'] !== '' && ! in_array($prod['category'], $categories, true)) {
                $categories[] = $prod['category'];
            }
        }
        sort($categories);

        $cashPayment     = array_key_exists(lang('Sales.cash'), $paymentOptions) ? lang('Sales.cash') : '';
        $effectiveConfig = $this->global_view_data['config'] ?? $this->config;
        $currencySymbol  = trim((string) ($effectiveConfig['currency_symbol'] ?? ''));

        return view('sales_terminal/index', [
            'controller_name'  => 'sales_terminal',
            'employee_id'      => $employeeId,
            'stock_location'   => $locationId,
            'location_name'    => $locationName,
            'categories'       => $categories,
            'initial_products' => $initialProducts,
            'payment_options'  => $paymentOptions,
            'default_payment'  => $defaultPayment,
            'cash_payment'     => $cashPayment,
            'has_open_shift'   => $activeShift !== null,
            'active_shift_id'  => $activeShift !== null ? (int) $activeShift['register_shift_id'] : 0,
            'can_change_price' => $this->employee->has_grant('sales_change_price', $employeeId),
            'currency_symbol'  => $currencySymbol !== '' ? $currencySymbol : 'TZS',
            'currency_side'    => ! empty($effectiveConfig['currency_side']),
            'decimals'         => (int) ($effectiveConfig['currency_decimals'] ?? 2),
            'tax_included'     => ! empty($effectiveConfig['tax_included']),
            'tax_decimals'     => (int) ($effectiveConfig['tax_decimals'] ?? 2),
            'default_tax_rate' => empty($effectiveConfig['use_destination_based_tax']) ? 18.0 : 0.0,
        ]);
    }

    public function getLookup(): ResponseInterface
    {
        $query      = trim((string) $this->request->getGet('q'));
        $locationId = $this->resolveLocationId();

        if ($query === '') {
            return $this->response->setJSON(['success' => true, 'items' => []]);
        }

        $items = $this->searchCatalog($query, $locationId, 15);

        return $this->response->setJSON([
            'success' => true,
            'items'   => $items,
        ]);
    }

    public function getQuickItems(): ResponseInterface
    {
        $locationId = $this->resolveLocationId();
        $category   = trim((string) $this->request->getGet('category'));
        $query      = trim((string) $this->request->getGet('q'));

        $items = $this->loadStoreProducts($locationId, $category, $query);

        return $this->response->setJSON([
            'success' => true,
            'items'   => $items,
        ]);
    }

    private function loadStoreProducts(int $locationId, string $category = '', string $query = ''): array
    {
        $rows = $this->item->get_all($locationId, 300, 0)->getResultArray();
        if ($rows === []) {
            $rows = $this->item->get_all(NEW_ENTRY, 300, 0)->getResultArray();
        }

        $qLower      = mb_strtolower($query);
        $taxesByItem = $this->resolveTaxesForRows($rows);
        $result      = [];

        foreach ($rows as $row) {
            if ((int) ($row['item_type'] ?? 0) === ITEM_TEMP) {
                continue;
            }
            $rowCat = (string) ($row['category'] ?? '');
            if ($category !== '' && $category !== 'all' && $rowCat !== $category) {
                continue;
            }
            if ($qLower !== '') {
                $name   = mb_strtolower((string) ($row['name'] ?? ''));
                $number = mb_strtolower((string) ($row['item_number'] ?? ''));
                $cat    = mb_strtolower($rowCat);
                if (! str_contains($name, $qLower) && ! str_contains($number, $qLower) && ! str_contains($cat, $qLower)) {
                    continue;
                }
            }
            $itemId                = (int) ($row['item_id'] ?? 0);
            $row['stock_quantity'] = $row['quantity'] ?? 0;
            $result[]              = $this->formatCatalogRow($row, $taxesByItem[$itemId] ?? []);
        }

        return $result;
    }

    public function getBasket(): ResponseInterface
    {
        return $this->response->setJSON($this->buildBasketPayload());
    }

    public function getCsrfToken(): ResponseInterface
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setJSON([
                'csrf_name' => csrf_token(),
                'csrf_hash' => csrf_hash(),
            ]);
    }

    public function postAdd(): ResponseInterface
    {
        $payload    = $this->readPayload();
        $code       = trim((string) ($payload['code'] ?? ''));
        $itemId     = (int) ($payload['item_id'] ?? 0);
        $quantity   = max(1.0, (float) ($payload['quantity'] ?? 1));
        $locationId = $this->resolveLocationId();

        $product = null;
        if ($itemId > 0) {
            $product = $this->findByItemId($itemId, $locationId);
        } elseif ($code !== '') {
            $product = $this->findExactByBarcodeOrSku($code, $locationId);
            if ($product === null) {
                $matches = $this->searchCatalog($code, $locationId, 2);
                if (count($matches) === 1) {
                    $product = $matches[0];
                }
            }
        }

        if ($product === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => $code !== '' ? "Unknown barcode or product: {$code}" : 'Product not found.',
            ]);
        }

        $isStocked = (string) ($product['stock_type'] ?? '0') === '0';
        $available = (float) ($product['stock_quantity'] ?? 0);
        if ($isStocked && $available <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => "Out of stock: {$product['name']}.",
            ]);
        }

        $basket = $this->getSessionBasket();
        $found  = false;

        foreach ($basket as &$line) {
            if ((int) $line['item_id'] === (int) $product['item_id']) {
                $newQty = round((float) $line['quantity'] + $quantity, 3);
                if ($isStocked && $newQty > $available) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success' => false,
                        'message' => "Only {$available} in stock for {$product['name']}.",
                    ]);
                }
                $line['quantity']       = $newQty;
                $line['stock_quantity'] = $available;
                $found                  = true;
                break;
            }
        }
        unset($line);

        if (! $found) {
            if ($isStocked && $quantity > $available) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => "Only {$available} in stock for {$product['name']}.",
                ]);
            }
            $basket[] = [
                'line_key'       => uniqid('st_', true),
                'item_id'        => (int) $product['item_id'],
                'item_number'    => (string) $product['item_number'],
                'name'           => (string) $product['name'],
                'unit_price'     => (float) $product['unit_price'],
                'quantity'       => round($quantity, 3),
                'stock_quantity' => $available,
                'stock_type'     => (string) ($product['stock_type'] ?? '0'),
                'location_id'    => $locationId,
                'taxes'          => $product['taxes'] ?? [],
            ];
        }

        $this->saveSessionBasket($basket);

        return $this->response->setJSON(array_merge(
            ['added_item' => $product['name']],
            $this->buildBasketPayload(),
        ));
    }

    public function postUpdateItem(): ResponseInterface
    {
        $payload  = $this->readPayload();
        $itemId   = (int) ($payload['item_id'] ?? 0);
        $quantity = isset($payload['quantity']) ? (float) $payload['quantity'] : null;
        $price    = isset($payload['unit_price']) && $payload['unit_price'] !== '' ? (float) $payload['unit_price'] : null;

        $employeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        if ($price !== null && ! $this->employee->has_grant('sales_change_price', $employeeId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Manager permission required to change item price.',
            ]);
        }

        $basket  = $this->getSessionBasket();
        $updated = [];

        foreach ($basket as $line) {
            if ((int) $line['item_id'] === $itemId) {
                if ($quantity !== null) {
                    if ($quantity <= 0) {
                        continue;
                    }
                    $isStocked = (string) ($line['stock_type'] ?? '0') === '0';
                    $available = (float) ($line['stock_quantity'] ?? 0);
                    if ($isStocked && $quantity > $available) {
                        return $this->response->setStatusCode(422)->setJSON([
                            'success' => false,
                            'message' => "Only {$available} in stock for {$line['name']}.",
                        ]);
                    }
                    $line['quantity'] = round($quantity, 3);
                }
                if ($price !== null && $price >= 0) {
                    $line['unit_price'] = round($price, 2);
                }
            }
            $updated[] = $line;
        }

        $this->saveSessionBasket($updated);

        return $this->response->setJSON($this->buildBasketPayload());
    }

    public function postRemoveItem(): ResponseInterface
    {
        $payload = $this->readPayload();
        $itemId  = (int) ($payload['item_id'] ?? 0);

        $basket = array_values(array_filter(
            $this->getSessionBasket(),
            static fn (array $line): bool => (int) $line['item_id'] !== $itemId,
        ));

        $this->saveSessionBasket($basket);

        return $this->response->setJSON($this->buildBasketPayload());
    }

    public function postClear(): ResponseInterface
    {
        $this->saveSessionBasket([]);

        return $this->response->setJSON($this->buildBasketPayload());
    }

    public function postHold(): ResponseInterface
    {
        $basket = $this->getSessionBasket();
        if ($basket === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Cannot hold an empty basket.',
            ]);
        }

        $payload = $this->readPayload();
        $label   = trim((string) ($payload['label'] ?? ''));
        if ($label === '') {
            $label = 'Held ' . date('H:i:s');
        }

        $held   = $this->getHeldSales();
        $heldId = uniqid('hold_', true);
        $totals = $this->computeBasketTotals($basket);

        $held[] = [
            'id'         => $heldId,
            'label'      => $label,
            'created_at' => date('Y-m-d H:i:s'),
            'item_count' => $totals['item_count'],
            'total'      => $totals['total'],
            'basket'     => $basket,
        ];

        $this->session->set(self::SESSION_HELD, $held);
        $this->saveSessionBasket([]);

        return $this->response->setJSON(array_merge(
            ['message' => "Sale held ({$label})."],
            $this->buildBasketPayload(),
        ));
    }

    public function postResume(): ResponseInterface
    {
        $payload = $this->readPayload();
        $heldId  = trim((string) ($payload['held_id'] ?? ''));
        $held    = $this->getHeldSales();

        $target    = null;
        $remaining = [];

        foreach ($held as $entry) {
            if ($entry['id'] === $heldId && $target === null) {
                $target = $entry;

                continue;
            }
            $remaining[] = $entry;
        }

        if ($target === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Held sale not found.',
            ]);
        }

        $this->session->set(self::SESSION_HELD, $remaining);
        $this->saveSessionBasket($target['basket']);

        return $this->response->setJSON(array_merge(
            ['message' => "Resumed {$target['label']}."],
            $this->buildBasketPayload(),
        ));
    }

    public function postCheckout(): ResponseInterface
    {
        $payload          = $this->readPayload();
        $requestToken     = trim((string) ($payload['request_token'] ?? ''));
        $clientUuid       = trim((string) ($payload['client_uuid'] ?? ''));
        $clientEmployeeId = (int) ($payload['employee_id'] ?? 0);
        $locationHint     = (int) ($payload['location_id'] ?? 0);
        $paymentType      = trim((string) ($payload['payment_type'] ?? lang('Sales.cash')));
        $received         = isset($payload['amount_received']) && $payload['amount_received'] !== ''
            ? (float) $payload['amount_received']
            : null;

        if ($clientUuid !== '' && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $clientUuid) !== 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Invalid client sale reference.',
            ]);
        }

        if ($clientUuid !== '') {
            $existingSaleId = $this->sale->get_by_client_uuid($clientUuid);
            if ($existingSaleId !== null) {
                return $this->response->setJSON([
                    'success'     => true,
                    'duplicate'   => true,
                    'sale_id'     => $existingSaleId,
                    'sale_code'   => 'POS ' . $existingSaleId,
                    'receipt_url' => site_url('sales/receipt/' . $existingSaleId),
                ]);
            }
        }

        // Idempotency guard against duplicate sales from repeat taps
        $lastToken  = (string) ($this->session->get(self::SESSION_LAST_TOKEN) ?? '');
        $lastSaleId = (int) ($this->session->get(self::SESSION_LAST_SALE) ?? 0);
        if ($requestToken !== '' && $requestToken === $lastToken && $lastSaleId > 0) {
            return $this->response->setJSON([
                'success'     => true,
                'duplicate'   => true,
                'sale_id'     => $lastSaleId,
                'sale_code'   => 'POS ' . $lastSaleId,
                'receipt_url' => site_url('sales/receipt/' . $lastSaleId),
            ]);
        }

        $employeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;

        if ($clientEmployeeId > 0 && $clientEmployeeId !== $employeeId) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'This offline sale belongs to a different employee. Sign in as that employee to sync it.',
            ]);
        }

        $locationId = $this->resolveLocationId($locationHint > 0 ? $locationHint : null);

        $registerShiftId = (int) ($payload['register_shift_id'] ?? 0);
        if ($registerShiftId > 0) {
            $shift = model(RegisterShift::class)->getShift($registerShiftId);
            if ($shift === null || (int) $shift->employee_id !== $employeeId || (int) $shift->location_id !== $locationId) {
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'The register shift for this offline sale is no longer valid.',
                ]);
            }
        }

        $basket = $this->getSessionBasket();
        if (isset($payload['items']) && is_array($payload['items']) && $payload['items'] !== []) {
            $basket = [];

            foreach ($payload['items'] as $entry) {
                $itemId = (int) ($entry['item_id'] ?? 0);
                $qty    = round((float) ($entry['quantity'] ?? 0), 3);
                if ($itemId <= 0 || $qty <= 0) {
                    continue;
                }
                $product = $this->findByItemId($itemId, $locationId);
                if ($product === null) {
                    continue;
                }
                $isStocked = (string) ($product['stock_type'] ?? '0') === '0';
                $available = (float) ($product['stock_quantity'] ?? 0);
                if ($isStocked && $qty > $available) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success' => false,
                        'message' => "Only {$available} in stock for {$product['name']}.",
                    ]);
                }
                $unitPrice = (float) $product['unit_price'];
                if (isset($entry['unit_price']) && $entry['unit_price'] !== '') {
                    $empId = (int) $this->employee->get_logged_in_employee_info()->person_id;
                    if ($this->employee->has_grant('sales_change_price', $empId)) {
                        $unitPrice = round((float) $entry['unit_price'], 2);
                    }
                }
                $basket[] = [
                    'item_id'        => (int) $product['item_id'],
                    'item_number'    => (string) $product['item_number'],
                    'name'           => (string) $product['name'],
                    'unit_price'     => $unitPrice,
                    'quantity'       => $qty,
                    'stock_quantity' => $available,
                    'stock_type'     => (string) ($product['stock_type'] ?? '0'),
                    'location_id'    => $locationId,
                ];
            }
        }
        if ($basket === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Basket is empty.',
            ]);
        }

        if ($registerShiftId <= 0) {
            $activeShift = model(RegisterShift::class)->getActive($employeeId, $locationId);
            if ($activeShift === null) {
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => lang('Sales.shift_required'),
                ]);
            }

            $registerShiftId = (int) $activeShift['register_shift_id'];
        }

        // Build OSPOS cart array locally without touching Sale_lib's session cart
        $cart = $this->buildOsposCartFromBasket($basket, $locationId);
        if ($cart === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'No valid items in basket.',
            ]);
        }

        $calculated = $this->calculateCartTotals($cart);
        $taxDetails = $calculated['tax_details'];
        $subtotal   = $calculated['subtotal'];
        $taxTotal   = $calculated['tax_total'];
        $total      = $calculated['total'];

        $amountReceived = $received === null ? $total : round($received, 2);
        if ($amountReceived + 0.001 < $total) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'    => false,
                'message'    => 'Amount received is less than the total due.',
                'subtotal'   => $subtotal,
                'tax_total'  => $taxTotal,
                'amount_due' => $total,
            ]);
        }

        $changeAmount = max(0.0, round($amountReceived - $total, 2));

        $payments = [
            $paymentType => [
                'payment_type'    => $paymentType,
                'payment_amount'  => $amountReceived,
                'cash_refund'     => $changeAmount,
                'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
            ],
        ];

        $saleId          = NEW_ENTRY;
        $saleStatus      = COMPLETED;
        $customerId      = NEW_ENTRY;
        $comment         = '';
        $invoiceNumber   = null;
        $workOrderNumber = null;
        $quoteNumber     = null;
        $saleType        = SALE_TYPE_POS;
        $dinnerTable     = null;

        $saleIdNum = $this->sale->save_value(
            $saleId,
            $saleStatus,
            $cart,
            $customerId,
            $employeeId,
            $comment,
            $invoiceNumber,
            $workOrderNumber,
            $quoteNumber,
            $saleType,
            $payments,
            $dinnerTable,
            $taxDetails,
            [],
            $registerShiftId,
        );

        if ($saleIdNum === NEW_ENTRY || $saleIdNum < 0) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => lang('Sales.transaction_failed'),
            ]);
        }

        if ($clientUuid !== '') {
            try {
                $this->sale->set_client_uuid($saleIdNum, $clientUuid);
            } catch (Throwable $exception) {
                $existingSaleId = $this->sale->get_by_client_uuid($clientUuid);
                if ($existingSaleId !== null && $existingSaleId !== $saleIdNum) {
                    log_message('error', 'Client sale reference collision for {clientUuid}: existing sale {existingSaleId}, new sale {saleIdNum}.', [
                        'clientUuid'     => $clientUuid,
                        'existingSaleId' => $existingSaleId,
                        'saleIdNum'      => $saleIdNum,
                    ]);
                }
            }
        }

        if ($requestToken !== '') {
            $this->session->set(self::SESSION_LAST_TOKEN, $requestToken);
            $this->session->set(self::SESSION_LAST_SALE, $saleIdNum);
        }

        // Clear ONLY the Sales Terminal basket; old POS session cart remains untouched
        $this->saveSessionBasket([]);

        return $this->response->setJSON([
            'success'         => true,
            'sale_id'         => $saleIdNum,
            'sale_code'       => 'POS ' . $saleIdNum,
            'subtotal'        => round($subtotal, 2),
            'tax_total'       => round($taxTotal, 2),
            'total'           => $total,
            'amount_received' => $amountReceived,
            'change'          => $changeAmount,
            'payment_type'    => $paymentType,
            'receipt_url'     => site_url('sales/receipt/' . $saleIdNum),
        ]);
    }

    private function resolveLocationId(?int $preferredLocationId = null): int
    {
        $locations = $this->stockLocation->get_allowed_locations('sales');
        if ($preferredLocationId !== null && $preferredLocationId > 0 && isset($locations[$preferredLocationId])) {
            return $preferredLocationId;
        }

        $activeId = (int) ($this->session->get('active_store_id') ?? 0);
        if ($activeId > 0 && isset($locations[$activeId])) {
            return $activeId;
        }

        return $locations !== [] ? (int) array_key_first($locations) : 1;
    }

    private function readPayload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }

    private function getSessionBasket(): array
    {
        $basket = $this->session->get(self::SESSION_BASKET);

        return is_array($basket) ? $basket : [];
    }

    private function saveSessionBasket(array $basket): void
    {
        $this->session->set(self::SESSION_BASKET, array_values($basket));
    }

    private function getHeldSales(): array
    {
        $held = $this->session->get(self::SESSION_HELD);

        return is_array($held) ? $held : [];
    }

    private function buildBasketPayload(): array
    {
        $basket = $this->getSessionBasket();
        $totals = $this->computeBasketTotals($basket);
        $held   = array_map(static fn (array $h): array => [
            'id'         => $h['id'],
            'label'      => $h['label'],
            'created_at' => $h['created_at'],
            'item_count' => $h['item_count'],
            'total'      => $h['total'],
        ], $this->getHeldSales());

        return [
            'success'    => true,
            'basket'     => $basket,
            'item_count' => $totals['item_count'],
            'subtotal'   => $totals['subtotal'],
            'tax_total'  => $totals['tax_total'],
            'total'      => $totals['total'],
            'held_sales' => $held,
        ];
    }

    private function computeBasketTotals(array $basket, ?int $locationId = null): array
    {
        $itemCount = 0.0;

        foreach ($basket as $line) {
            $itemCount += (float) ($line['quantity'] ?? 0);
        }

        if ($basket === []) {
            return [
                'item_count' => 0.0,
                'subtotal'   => 0.0,
                'tax_total'  => 0.0,
                'total'      => 0.0,
            ];
        }

        $resolvedLocationId = $locationId ?? $this->resolveLocationId();
        $cart               = $this->buildOsposCartFromBasket($basket, $resolvedLocationId);
        $calculated         = $this->calculateCartTotals($cart);

        return [
            'item_count' => round($itemCount, 3),
            'subtotal'   => $calculated['subtotal'],
            'tax_total'  => $calculated['tax_total'],
            'total'      => $calculated['total'],
        ];
    }

    private function calculateCartTotals(array $cart): array
    {
        $taxDetails = $this->taxLib->get_taxes($cart, NEW_ENTRY, NEW_ENTRY);
        $grossTotal = 0.0;

        foreach ($cart as $line) {
            $grossTotal += (float) ($line['discounted_total'] ?? 0);
        }

        $excludedTaxTotal = 0.0;
        $includedTaxTotal = 0.0;

        foreach ($taxDetails[0] ?? [] as $taxGroup) {
            $taxAmount = (float) ($taxGroup['sale_tax_amount'] ?? 0);
            if ((string) ($taxGroup['tax_type'] ?? '') === Tax_lib::TAX_TYPE_INCLUDED) {
                $includedTaxTotal += $taxAmount;
            } else {
                $excludedTaxTotal += $taxAmount;
            }
        }

        return [
            'tax_details' => $taxDetails,
            'subtotal'    => round($grossTotal - $includedTaxTotal, 2),
            'tax_total'   => round($excludedTaxTotal + $includedTaxTotal, 2),
            'total'       => round($grossTotal + $excludedTaxTotal, 2),
        ];
    }

    private function resolveTaxesForRows(array $rows): array
    {
        $itemIds = [];

        foreach ($rows as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);
            if ($itemId > 0) {
                $itemIds[] = $itemId;
            }
        }

        $itemIds = array_values(array_unique($itemIds));
        if ($itemIds === []) {
            return [];
        }

        $resolved = [];

        if (empty($this->config['use_destination_based_tax'])) {
            $taxesByItem = $this->itemTaxes->getInfoMultiple($itemIds);
            $taxType     = ! empty($this->config['tax_included']) ? Tax_lib::TAX_TYPE_INCLUDED : Tax_lib::TAX_TYPE_EXCLUDED;

            foreach ($itemIds as $itemId) {
                if (empty($taxesByItem[$itemId])) {
                    $resolved[$itemId] = [
                        [
                            'name'             => 'VAT:18%',
                            'percent'          => 18.0,
                            'tax_type'         => $taxType,
                            'cascade_sequence' => 0,
                        ],
                    ];

                    continue;
                }

                $resolved[$itemId] = array_map(
                    static fn (array $taxRow): array => [
                        'name'             => (string) ($taxRow['name'] ?? 'Tax'),
                        'percent'          => (float) ($taxRow['percent'] ?? 0),
                        'tax_type'         => $taxType,
                        'cascade_sequence' => 0,
                    ],
                    $taxesByItem[$itemId],
                );
            }

            return $resolved;
        }

        $taxCodeId = (int) ($this->config['default_tax_code'] ?? NEW_ENTRY);
        if ($taxCodeId === NEW_ENTRY || $taxCodeId === 0) {
            foreach ($itemIds as $itemId) {
                $resolved[$itemId] = [];
            }

            return $resolved;
        }

        $defaultTaxCategory = (int) ($this->config['default_tax_category'] ?? 0);
        $taxDefinitions     = [];

        foreach ($rows as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }

            $taxCategoryId = ! empty($row['tax_category_id']) ? (int) $row['tax_category_id'] : $defaultTaxCategory;
            if (! array_key_exists($taxCategoryId, $taxDefinitions)) {
                $taxDefinitions[$taxCategoryId] = $this->tax->get_taxes($taxCodeId, $taxCategoryId);
            }

            $resolved[$itemId] = array_map(
                static fn (array $taxRow): array => [
                    'name'             => (string) ($taxRow['tax_group'] ?? 'Tax'),
                    'percent'          => (float) ($taxRow['tax_rate'] ?? 0),
                    'tax_type'         => (string) ($taxRow['tax_type'] ?? Tax_lib::TAX_TYPE_EXCLUDED),
                    'cascade_sequence' => (int) ($taxRow['cascade_sequence'] ?? 0),
                ],
                $taxDefinitions[$taxCategoryId],
            );
        }

        return $resolved;
    }

    private function findExactByBarcodeOrSku(string $code, int $locationId): ?array
    {
        $products = $this->loadStoreProducts($locationId);

        foreach ($products as $product) {
            if ($product['item_number'] !== '' && $product['item_number'] === $code) {
                return $product;
            }
        }

        if (ctype_digit($code) && ! str_starts_with($code, '0')) {
            return $this->findByItemId((int) $code, $locationId);
        }

        return null;
    }

    private function findByItemId(int $itemId, int $locationId): ?array
    {
        $products = $this->loadStoreProducts($locationId);

        foreach ($products as $product) {
            if ($product['item_id'] === $itemId) {
                return $product;
            }
        }

        $info = $this->item->get_info($itemId);
        if (empty($info->item_id)) {
            return null;
        }

        $row = [
            'item_id'         => $info->item_id,
            'name'            => $info->name ?? '',
            'item_number'     => $info->item_number ?? '',
            'category'        => $info->category ?? '',
            'unit_price'      => $info->unit_price ?? 0,
            'pic_filename'    => $info->pic_filename ?? '',
            'stock_quantity'  => $info->quantity ?? 0,
            'tax_category_id' => $info->tax_category_id ?? 0,
        ];
        $taxesByItem = $this->resolveTaxesForRows([$row]);

        return $this->formatCatalogRow($row, $taxesByItem[(int) $info->item_id] ?? []);
    }

    private function searchCatalog(string $query, int $locationId, int $limit = 15): array
    {
        return array_slice($this->loadStoreProducts($locationId, '', $query), 0, $limit);
    }

    private function formatCatalogRow(array $row, array $taxes = []): array
    {
        $picFilename = trim((string) ($row['pic_filename'] ?? ''));
        $imageUrl    = '';
        if ($picFilename !== '' && file_exists(FCPATH . 'uploads/item_pics/' . $picFilename)) {
            $imageUrl = base_url('uploads/item_pics/' . rawurlencode($picFilename));
        }

        return [
            'item_id'        => (int) $row['item_id'],
            'name'           => (string) $row['name'],
            'item_number'    => (string) ($row['item_number'] ?? ''),
            'category'       => (string) ($row['category'] ?? ''),
            'unit_price'     => (float) $row['unit_price'],
            'stock_quantity' => (float) $row['stock_quantity'],
            'stock_type'     => (string) ($row['stock_type'] ?? '0'),
            'image_url'      => $imageUrl,
            'taxes'          => $taxes,
        ];
    }

    private function buildOsposCartFromBasket(array $basket, int $locationId): array
    {
        $locations = $this->stockLocation->get_allowed_locations('sales');
        $stockName = (string) ($locations[$locationId] ?? '');
        $cart      = [];
        $line      = 1;

        foreach ($basket as $entry) {
            $itemInfo = $this->item->get_info((int) $entry['item_id']);
            if (empty($itemInfo->item_id)) {
                continue;
            }
            $qty       = (float) $entry['quantity'];
            $price     = (float) $entry['unit_price'];
            $lineTotal = round($qty * $price, 2);

            $cart[$line] = [
                'item_id'               => (int) $itemInfo->item_id,
                'item_location'         => $locationId,
                'stock_name'            => $stockName,
                'line'                  => $line,
                'name'                  => (string) $itemInfo->name,
                'item_number'           => (string) ($itemInfo->item_number ?? ''),
                'description'           => (string) ($itemInfo->description ?? ''),
                'serialnumber'          => '',
                'allow_alt_description' => (int) ($itemInfo->allow_alt_description ?? 0),
                'is_serialized'         => (int) ($itemInfo->is_serialized ?? 0),
                'quantity'              => $qty,
                'discount'              => 0.0,
                'discount_type'         => 0,
                'in_stock'              => (float) ($entry['stock_quantity'] ?? 0),
                'price'                 => $price,
                'cost_price'            => (float) ($itemInfo->cost_price ?? 0),
                'total'                 => $lineTotal,
                'discounted_total'      => $lineTotal,
                'print_option'          => PRINT_YES,
                'stock_type'            => (string) ($itemInfo->stock_type ?? '0'),
                'item_type'             => (int) ($itemInfo->item_type ?? ITEM),
                'tax_category_id'       => (int) ($itemInfo->tax_category_id ?? 0),
                'attribute_values'      => '',
                'attribute_dtvalues'    => '',
            ];
            $line++;
        }

        return $cart;
    }
}
