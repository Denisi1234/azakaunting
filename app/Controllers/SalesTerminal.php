<?php

namespace App\Controllers;

use App\Libraries\SalesWorkspaceService;
use App\Libraries\Tax_lib;
use App\Libraries\TenantContext;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Item_taxes;
use App\Models\RegisterShift;
use App\Models\Sale;
use App\Models\Stock_location;
use App\Models\Tax;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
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

    public function getDashboard(): ResponseInterface|string
    {
        $locations       = $this->stockLocation->get_allowed_locations('sales');
        $employeeInfo    = $this->employee->get_logged_in_employee_info();
        $employeeId      = (int) ($employeeInfo->person_id ?? 0);
        $employeeName    = trim(((string) ($employeeInfo->first_name ?? '')) . ' ' . ((string) ($employeeInfo->last_name ?? '')));
        $employeeName    = $employeeName !== '' ? $employeeName : (string) ($employeeInfo->username ?? 'Cashier');
        $effectiveConfig = $this->global_view_data['config'] ?? $this->config;
        $currencySymbol  = trim((string) ($effectiveConfig['currency_symbol'] ?? ''));
        $shiftModel      = model(RegisterShift::class);
        $activeLocId     = $this->resolveLocationId();
        $shopCards       = [];

        foreach ($locations as $locId => $locName) {
            $locIdInt    = (int) $locId;
            $activeShift = $shiftModel->getActive($employeeId, $locIdInt);
            $history     = $shiftModel->getHistory(null, [$locIdInt], 1);
            $lastShift   = $history[0] ?? null;
            $todayStats  = $this->loadShopSalesMetrics($locIdInt);

            $shopCards[] = [
                'location_id'   => $locIdInt,
                'location_name' => (string) $locName,
                'is_active'     => $locIdInt === $activeLocId,
                'has_shift'     => $activeShift !== null,
                'opening_cash'  => $activeShift !== null ? (float) ($activeShift['opening_cash'] ?? 0) : (float) ($lastShift->closing_cash ?? 0),
                'expected_cash' => $activeShift !== null ? (float) $shiftModel->getExpectedCash((int) $activeShift['register_shift_id']) : 0.0,
                'opened_at'     => $activeShift !== null ? (string) ($activeShift['opened_at'] ?? '') : (string) ($lastShift->closed_at ?? $lastShift->opened_at ?? ''),
                'cashier_name'  => $activeShift !== null
                    ? $employeeName
                    : trim(((string) ($lastShift->first_name ?? '')) . ' ' . ((string) ($lastShift->last_name ?? ''))),
                'today_orders' => $todayStats['order_count'],
                'today_total'  => $todayStats['revenue'],
                'spark_series' => $todayStats['series'],
            ];
        }

        return view('sales_terminal/dashboard', [
            'controller_name' => 'sales_terminal',
            'employee_name'   => $employeeName,
            'shop_cards'      => $shopCards,
            'recent_orders'   => $this->loadRecentPosOrders($activeLocId, 8),
            'currency_symbol' => $currencySymbol !== '' ? $currencySymbol : 'TZS',
            'currency_side'   => ! empty($effectiveConfig['currency_side']),
            'decimals'        => $this->getCurrencyDecimals(),
        ]);
    }

    public function getIndex(): ResponseInterface|string
    {
        $locationId   = $this->resolveLocationId();
        $locations    = $this->stockLocation->get_allowed_locations('sales');
        $locationName = $locations[$locationId] ?? '';
        $employeeInfo = $this->employee->get_logged_in_employee_info();
        $employeeId   = (int) ($employeeInfo->person_id ?? 0);
        $employeeName = trim(((string) ($employeeInfo->first_name ?? '')) . ' ' . ((string) ($employeeInfo->last_name ?? '')));
        if ($employeeName === '') {
            $employeeName = (string) ($employeeInfo->username ?? 'Cashier');
        }
        $employeeInitials = strtoupper(mb_substr($employeeName, 0, 1));
        $shiftModel       = model(RegisterShift::class);
        $activeShift      = $shiftModel->getActive($employeeId, $locationId);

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
            'controller_name'       => 'sales_terminal',
            'dark_terminal'         => in_array($effectiveConfig['theme'] ?? '', ['cyborg', 'darkly', 'slate', 'superhero'], true),
            'employee_id'           => $employeeId,
            'employee_name'         => $employeeName,
            'employee_initials'     => $employeeInitials,
            'stock_location'        => $locationId,
            'location_name'         => $locationName,
            'categories'            => $categories,
            'initial_products'      => $initialProducts,
            'payment_options'       => $paymentOptions,
            'default_payment'       => $defaultPayment,
            'cash_payment'          => $cashPayment,
            'has_open_shift'        => $activeShift !== null,
            'active_shift_id'       => $activeShift !== null ? (int) $activeShift['register_shift_id'] : 0,
            'active_shift_opening'  => $activeShift !== null ? (float) ($activeShift['opening_cash'] ?? 0) : 0.0,
            'active_shift_expected' => $activeShift !== null ? (float) $shiftModel->getExpectedCash((int) $activeShift['register_shift_id']) : 0.0,
            'active_shift_opened'   => $activeShift !== null ? (string) ($activeShift['opened_at'] ?? '') : '',
            'can_change_price'      => $this->employee->has_grant('sales_change_price', $employeeId),
            'customers'             => $this->loadTerminalCustomers(),
            'recent_orders'         => $this->loadRecentPosOrders($locationId, 30),
            'company_name'          => (string) ($effectiveConfig['company'] ?? 'Aza Store'),
            'company_address'       => (string) ($effectiveConfig['address'] ?? ''),
            'company_phone'         => (string) ($effectiveConfig['phone'] ?? ''),
            'tax_id'                => (string) ($effectiveConfig['tax_id'] ?? ''),
            'currency_symbol'       => $currencySymbol !== '' ? $currencySymbol : 'TZS',
            'currency_side'         => ! empty($effectiveConfig['currency_side']),
            'decimals'              => $this->getCurrencyDecimals(),
            'tax_included'          => ! empty($effectiveConfig['tax_included']),
            'tax_decimals'          => (int) ($effectiveConfig['tax_decimals'] ?? 2),
            'default_tax_rate'      => empty($effectiveConfig['use_destination_based_tax']) ? 18.0 : 0.0,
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
                    $line['unit_price'] = round($price, $this->getCurrencyDecimals());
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

    private function findCheckoutReplay(string $clientUuid, int $employeeId): ?ResponseInterface
    {
        $saleId = $this->sale->get_by_client_uuid($clientUuid, $employeeId);
        if ($saleId === null) {
            return null;
        }

        return $this->response->setJSON([
            'success'     => true,
            'duplicate'   => true,
            'sale_id'     => $saleId,
            'sale_code'   => 'POS ' . $saleId,
            'receipt_url' => site_url('sales/receipt/' . $saleId),
        ]);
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

        $employeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;

        if ($clientEmployeeId > 0 && $clientEmployeeId !== $employeeId) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'This offline sale belongs to a different employee. Sign in as that employee to sync it.',
            ]);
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

        if ($clientUuid !== '') {
            $duplicate = $this->findCheckoutReplay($clientUuid, $employeeId);
            if ($duplicate !== null) {
                return $duplicate;
            }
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
            if ($shift->active_key === null) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success' => false,
                    'message' => 'The original register shift is closed. Ask a supervisor to reconcile this sale.',
                ]);
            }
        }

        $basket          = $this->getSessionBasket();
        $hasNegativeLine = false;
        if (isset($payload['items']) && is_array($payload['items']) && $payload['items'] !== []) {
            $basket = [];

            foreach ($payload['items'] as $entry) {
                $itemId = (int) ($entry['item_id'] ?? 0);
                $qty    = round((float) ($entry['quantity'] ?? 0), 3);
                if ($itemId <= 0 || $qty === 0.0) {
                    continue;
                }
                if ($qty < 0) {
                    $hasNegativeLine = true;
                }
                $product = $this->findByItemId($itemId, $locationId);
                if ($product === null) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success' => false,
                        'message' => lang('Sales.unable_to_add_item'),
                    ]);
                }
                $isStocked = (string) ($product['stock_type'] ?? '0') === '0';
                $available = (float) ($product['stock_quantity'] ?? 0);
                if ($qty > 0 && $isStocked && $qty > $available) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success' => false,
                        'message' => "Only {$available} in stock for {$product['name']}.",
                    ]);
                }
                $unitPrice = (float) $product['unit_price'];
                if (isset($entry['unit_price']) && $entry['unit_price'] !== '') {
                    $empId = (int) $this->employee->get_logged_in_employee_info()->person_id;
                    if ($this->employee->has_grant('sales_change_price', $empId)) {
                        $unitPrice = round((float) $entry['unit_price'], $this->getCurrencyDecimals());
                    }
                }
                $discount = max(0.0, min(100.0, round((float) ($entry['discount'] ?? 0), 2)));
                $basket[] = [
                    'item_id'        => (int) $product['item_id'],
                    'item_number'    => (string) $product['item_number'],
                    'name'           => (string) $product['name'],
                    'unit_price'     => $unitPrice,
                    'discount'       => $discount,
                    'quantity'       => $qty,
                    'stock_quantity' => $available,
                    'stock_type'     => (string) ($product['stock_type'] ?? '0'),
                    'location_id'    => $locationId,
                ];
            }
        } else {
            foreach ($basket as $line) {
                if ((float) ($line['quantity'] ?? 0) < 0) {
                    $hasNegativeLine = true;
                    break;
                }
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

        $currencyDecimals = $this->getCurrencyDecimals();
        if (array_key_exists('offline_total', $payload)) {
            $offlineTotal = $payload['offline_total'];
            if (! is_numeric($offlineTotal) || ! is_finite((float) $offlineTotal)
                                            || round((float) $offlineTotal, $currencyDecimals) !== round($total, $currencyDecimals)) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success' => false,
                    'message' => 'The total changed since this offline sale. Review the original receipt and current prices before recording it.',
                ]);
            }
        }

        $rawPayments    = is_array($payload['payments'] ?? null) ? $payload['payments'] : [];
        $parsedPayments = [];

        foreach ($rawPayments as $idx => $pEntry) {
            if (! is_array($pEntry)) {
                continue;
            }
            $pType = trim((string) ($pEntry['payment_type'] ?? ''));
            $pAmt  = round((float) ($pEntry['payment_amount'] ?? 0), $currencyDecimals);
            if ($pType === '' || $pAmt === 0.0) {
                continue;
            }
            $parsedPayments[] = [
                'key'             => $pType . '__' . $idx,
                'payment_type'    => $pType,
                'payment_amount'  => $pAmt,
                'cash_refund'     => 0.0,
                'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
                'reference_code'  => mb_substr(trim((string) ($pEntry['reference_code'] ?? '')), 0, 64),
            ];
        }

        if ($parsedPayments === []) {
            $fallbackAmount   = $received === null ? $total : round($received, $currencyDecimals);
            $parsedPayments[] = [
                'key'             => $paymentType,
                'payment_type'    => $paymentType,
                'payment_amount'  => $fallbackAmount,
                'cash_refund'     => 0.0,
                'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
                'reference_code'  => '',
            ];
        }

        $amountReceived = 0.0;

        foreach ($parsedPayments as $pRow) {
            $amountReceived = round($amountReceived + $pRow['payment_amount'], $currencyDecimals);
        }

        if ($total >= 0 && $amountReceived < $total) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'    => false,
                'message'    => 'Amount received is less than the total due.',
                'subtotal'   => $subtotal,
                'tax_total'  => $taxTotal,
                'amount_due' => $total,
            ]);
        }

        if ($total < 0 && $amountReceived !== $total) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'    => false,
                'message'    => 'Refund amount must match the return total.',
                'subtotal'   => $subtotal,
                'tax_total'  => $taxTotal,
                'amount_due' => $total,
            ]);
        }

        $changeAmount = $total >= 0 ? max(0.0, round($amountReceived - $total, $currencyDecimals)) : 0.0;
        if ($changeAmount > 0.0) {
            $remainingChange = $changeAmount;
            $cashLabel       = lang('Sales.cash');

            foreach ($parsedPayments as &$payment) {
                if (strcasecmp($payment['payment_type'], $cashLabel) !== 0 || $payment['payment_amount'] <= 0.0) {
                    continue;
                }

                $payment['cash_refund'] = min($remainingChange, $payment['payment_amount']);
                $remainingChange        = round($remainingChange - $payment['cash_refund'], $currencyDecimals);
            }
            unset($payment);

            if ($remainingChange > 0.0) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => 'Change cannot exceed the cash tendered.',
                ]);
            }
        }

        $payments       = [];
        $paymentSummary = [];

        foreach ($parsedPayments as $pRow) {
            $payments[$pRow['key']] = [
                'payment_type'    => $pRow['payment_type'],
                'payment_amount'  => $pRow['payment_amount'],
                'cash_refund'     => $pRow['cash_refund'],
                'cash_adjustment' => $pRow['cash_adjustment'],
                'reference_code'  => $pRow['reference_code'],
            ];
            $paymentSummary[] = $pRow['payment_type'];
        }
        $paymentLabelStr = implode(', ', array_unique($paymentSummary));

        $customerIdRaw   = (int) ($payload['customer_id'] ?? 0);
        $customerId      = $customerIdRaw > 0 ? $customerIdRaw : NEW_ENTRY;
        $comment         = mb_substr(trim(strip_tags((string) ($payload['comment'] ?? ''))), 0, 500);
        $generateInvoice = ! empty($payload['generate_invoice']);
        $isReturn        = $total < 0 || $hasNegativeLine;
        $saleId          = NEW_ENTRY;
        $saleStatus      = COMPLETED;
        $invoiceNumber   = null;
        $workOrderNumber = null;
        $quoteNumber     = null;
        $saleType        = $isReturn ? SALE_TYPE_RETURN : ($generateInvoice ? SALE_TYPE_INVOICE : SALE_TYPE_POS);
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
            $clientUuid !== '' ? $clientUuid : null,
            requireAvailableStock: true,
        );

        if ($saleIdNum === NEW_ENTRY || $saleIdNum < 0) {
            if ($clientUuid !== '') {
                $duplicate = $this->findCheckoutReplay($clientUuid, $employeeId);
                if ($duplicate !== null) {
                    return $duplicate;
                }
            }

            if ($saleIdNum === INSUFFICIENT_STOCK) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success' => false,
                    'message' => lang('Sales.item_insufficient_of_stock'),
                ]);
            }

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => lang('Sales.transaction_failed'),
            ]);
        }

        if ($requestToken !== '') {
            $this->session->set(self::SESSION_LAST_TOKEN, $requestToken);
            $this->session->set(self::SESSION_LAST_SALE, $saleIdNum);
        }

        // Clear ONLY the Sales Terminal basket; old POS session cart remains untouched
        $this->saveSessionBasket([]);

        $receiptUrl = site_url('sales/receipt/' . $saleIdNum);
        $invoiceUrl = $generateInvoice ? site_url('sales/invoice/' . $saleIdNum) : null;

        return $this->response->setJSON([
            'success'         => true,
            'sale_id'         => $saleIdNum,
            'sale_code'       => 'POS ' . $saleIdNum,
            'is_return'       => $isReturn,
            'subtotal'        => $subtotal,
            'tax_total'       => $taxTotal,
            'total'           => $total,
            'amount_received' => $amountReceived,
            'change'          => $changeAmount,
            'payment_type'    => $paymentLabelStr,
            'payments'        => array_values($parsedPayments),
            'items'           => array_map(static fn (array $l): array => [
                'name'       => $l['name'],
                'quantity'   => $l['quantity'],
                'unit_price' => $l['unit_price'],
                'discount'   => $l['discount'] ?? 0.0,
            ], $basket),
            'customer_id'   => $customerId,
            'customer_name' => trim((string) ($payload['customer_name'] ?? '')) ?: 'Walk-in Customer',
            'comment'       => $comment,
            'receipt_url'   => $receiptUrl,
            'invoice_url'   => $invoiceUrl,
            'csrf_hash'     => csrf_hash(),
            'recent_order'  => [
                'sale_id'       => $saleIdNum,
                'sale_code'     => 'POS ' . $saleIdNum,
                'sale_time'     => date('Y-m-d H:i:s'),
                'customer_name' => trim((string) ($payload['customer_name'] ?? '')) ?: 'Walk-in Customer',
                'payment_type'  => $paymentLabelStr,
                'total'         => $total,
                'receipt_url'   => $receiptUrl,
                'invoice_url'   => $invoiceUrl,
            ],
        ]);
    }

    public function postQuickCustomer(): ResponseInterface
    {
        $payload  = $this->readPayload();
        $fullName = trim(strip_tags((string) ($payload['name'] ?? '')));
        $phone    = mb_substr(trim(strip_tags((string) ($payload['phone'] ?? ''))), 0, 32);
        $email    = mb_substr(trim(strip_tags((string) ($payload['email'] ?? ''))), 0, 120);

        if ($fullName === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'Customer name is required.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $parts     = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        $firstName = mb_substr($parts[0], 0, 100);
        $lastName  = mb_substr($parts[1] ?? '', 0, 100);

        $personData = [
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'phone_number' => $phone,
            'email'        => $email,
        ];
        $customerData = [
            'consent'       => true,
            'discount'      => 0.0,
            'discount_type' => 0,
        ];

        $customerModel = model(Customer::class);
        if (! $customerModel->save_customer($personData, $customerData, NEW_ENTRY)) {
            return $this->response->setStatusCode(500)->setJSON([
                'success'   => false,
                'message'   => 'Could not save customer record.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $newId = (int) ($customerData['person_id'] ?? $personData['person_id'] ?? 0);

        return $this->response->setJSON([
            'success'  => true,
            'customer' => [
                'id'    => $newId,
                'name'  => trim($firstName . ' ' . $lastName),
                'phone' => $phone,
                'email' => $email,
            ],
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function postCashMovement(): ResponseInterface
    {
        $payload    = $this->readPayload();
        $type       = trim((string) ($payload['movement_type'] ?? 'out'));
        $amount     = round((float) ($payload['amount'] ?? 0), 2);
        $reason     = mb_substr(trim(strip_tags((string) ($payload['reason'] ?? ''))), 0, 255);
        $employeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $locationId = $this->resolveLocationId();
        $shiftModel = model(RegisterShift::class);
        $shift      = $shiftModel->getActive($employeeId, $locationId);

        if ($shift === null) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'   => false,
                'message'   => lang('Sales.shift_required'),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($amount <= 0 || $reason === '' || ! in_array($type, ['in', 'out'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => lang('Sales.shift_movement_invalid'),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $shiftId = (int) $shift['register_shift_id'];
        if (! $shiftModel->addMovement($shiftId, $employeeId, $type, $amount, $reason)) {
            return $this->response->setStatusCode(500)->setJSON([
                'success'   => false,
                'message'   => lang('Sales.shift_movement_invalid'),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'success'       => true,
            'message'       => lang('Sales.shift_movement_saved'),
            'expected_cash' => (float) $shiftModel->getExpectedCash($shiftId),
            'csrf_hash'     => csrf_hash(),
        ]);
    }

    public function getOrderItems(int $saleId): ResponseInterface
    {
        if ($saleId <= 0) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Order not found.']);
        }

        $db     = Database::connect();
        $prefix = $db->getPrefix();
        $orgId  = TenantContext::getOrganizationId();
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $binds  = [$saleId];
        $where  = 'WHERE s.sale_id = ?';

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        $saleRow = $db->query(
            "SELECT s.sale_id, s.customer_id,
                    TRIM(CONCAT(COALESCE(p.first_name, ''), ' ', COALESCE(p.last_name, ''))) AS customer_name
             FROM {$prefix}sales s
             LEFT JOIN {$prefix}people p ON p.person_id = s.customer_id
             {$where}
             LIMIT 1",
            $binds,
        )->getRowArray();

        if ($saleRow === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Order not found.']);
        }

        $rows  = $this->sale->get_sale_items_ordered($saleId)->getResultArray();
        $items = [];

        foreach ($rows as $r) {
            $items[] = [
                'item_id'    => (int) ($r['item_id'] ?? 0),
                'name'       => (string) ($r['name'] ?? ''),
                'unit_price' => round((float) ($r['item_unit_price'] ?? 0), 2),
                'quantity'   => round((float) ($r['quantity_purchased'] ?? 0), 3),
                'discount'   => round((float) ($r['discount'] ?? 0), 2),
                'stock_type' => (string) ($r['stock_type'] ?? '0'),
            ];
        }

        return $this->response->setJSON([
            'success'       => true,
            'sale_id'       => $saleId,
            'customer_id'   => (int) ($saleRow['customer_id'] ?? 0),
            'customer_name' => trim((string) ($saleRow['customer_name'] ?? '')),
            'items'         => $items,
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
            'subtotal'    => round($grossTotal - $includedTaxTotal, $this->getCurrencyDecimals()),
            'tax_total'   => round($excludedTaxTotal + $includedTaxTotal, $this->getCurrencyDecimals()),
            'total'       => round($grossTotal + $excludedTaxTotal, $this->getCurrencyDecimals()),
        ];
    }

    private function getCurrencyDecimals(): int
    {
        $effectiveConfig = $this->global_view_data['config'] ?? $this->config;

        return (int) ($effectiveConfig['currency_decimals'] ?? 2);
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
                            'name'             => 'VAT',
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
        $row = $this->item->get_all($locationId, 1, itemId: $itemId)->getRowArray()
            ?? $this->item->get_all(NEW_ENTRY, 1, itemId: $itemId)->getRowArray();
        if ($row === null || (int) ($row['item_type'] ?? 0) === ITEM_TEMP) {
            return null;
        }

        $row['stock_quantity'] = $row['quantity'] ?? 0;
        $taxesByItem           = $this->resolveTaxesForRows([$row]);

        return $this->formatCatalogRow($row, $taxesByItem[$itemId] ?? []);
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
            $discount  = max(0.0, min(100.0, (float) ($entry['discount'] ?? 0.0)));
            $grossLine = round($qty * $price, $this->getCurrencyDecimals());
            $lineTotal = $discount > 0 ? round($grossLine * (1 - ($discount / 100)), $this->getCurrencyDecimals()) : $grossLine;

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
                'discount'              => $discount,
                'discount_type'         => 0,
                'in_stock'              => (float) ($entry['stock_quantity'] ?? 0),
                'price'                 => $price,
                'cost_price'            => (float) ($itemInfo->cost_price ?? 0),
                'total'                 => $grossLine,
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

    private function loadTerminalCustomers(): array
    {
        try {
            return (new SalesWorkspaceService())->listCustomers(TenantContext::getOrganizationId(), 150);
        } catch (Throwable) {
            return [];
        }
    }

    private function loadRecentPosOrders(int $locationId, int $limit = 30): array
    {
        try {
            $db     = Database::connect();
            $prefix = $db->getPrefix();
            $orgId  = TenantContext::getOrganizationId();
            $hasOrg = $db->fieldExists('organization_id', 'sales');
            $where  = 'WHERE s.sale_status = ?';
            $binds  = [COMPLETED];

            if ($hasOrg) {
                $where .= ' AND s.organization_id = ?';
                $binds[] = $orgId;
            }

            $rows = $db->query(
                "SELECT s.sale_id, s.sale_time, s.invoice_number,
                        TRIM(CONCAT(COALESCE(p.first_name, ''), ' ', COALESCE(p.last_name, ''))) AS customer_name,
                        COALESCE(SUM(sp.payment_amount - sp.cash_refund), 0) AS paid_total,
                        COALESCE(GROUP_CONCAT(DISTINCT sp.payment_type SEPARATOR ', '), '') AS payment_types
                 FROM {$prefix}sales s
                 LEFT JOIN {$prefix}people p ON p.person_id = s.customer_id
                 LEFT JOIN {$prefix}sales_payments sp ON sp.sale_id = s.sale_id
                 {$where}
                 AND EXISTS (
                     SELECT 1 FROM {$prefix}sales_items si
                     WHERE si.sale_id = s.sale_id AND si.item_location = ?
                 )
                 GROUP BY s.sale_id, s.sale_time, s.invoice_number, p.first_name, p.last_name
                 ORDER BY s.sale_time DESC, s.sale_id DESC
                 LIMIT ?",
                array_merge($binds, [$locationId, max(1, min(60, $limit))]),
            )->getResultArray();

            $orders = [];

            foreach ($rows as $row) {
                $saleId   = (int) $row['sale_id'];
                $custName = trim((string) ($row['customer_name'] ?? ''));
                $orders[] = [
                    'sale_id'       => $saleId,
                    'sale_code'     => 'POS ' . $saleId,
                    'sale_time'     => (string) ($row['sale_time'] ?? ''),
                    'customer_name' => $custName !== '' ? $custName : 'Walk-in Customer',
                    'payment_type'  => (string) ($row['payment_types'] ?? lang('Sales.cash')),
                    'total'         => round((float) ($row['paid_total'] ?? 0), 2),
                    'receipt_url'   => site_url('sales/receipt/' . $saleId),
                    'invoice_url'   => ! empty($row['invoice_number']) ? site_url('sales/invoice/' . $saleId) : null,
                ];
            }

            return $orders;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{order_count: int, revenue: float, series: list<float>}
     */
    private function loadShopSalesMetrics(int $locationId): array
    {
        $defaultSeries = [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];

        try {
            $db        = Database::connect();
            $prefix    = $db->getPrefix();
            $orgId     = TenantContext::getOrganizationId();
            $hasOrg    = $db->fieldExists('organization_id', 'sales');
            $orgSql    = $hasOrg ? ' AND s.organization_id = ?' : '';
            $startDate = date('Y-m-d 00:00:00', strtotime('-6 days'));
            $binds     = $hasOrg ? [$locationId, COMPLETED, $startDate, $orgId] : [$locationId, COMPLETED, $startDate];

            $rows = $db->query(
                "SELECT DATE(s.sale_time) AS sale_day,
                        COUNT(DISTINCT s.sale_id) AS order_count,
                        COALESCE(SUM(sp.net_paid), 0) AS total_revenue
                 FROM {$prefix}sales s
                 INNER JOIN (
                     SELECT DISTINCT sale_id FROM {$prefix}sales_items WHERE item_location = ?
                 ) loc ON loc.sale_id = s.sale_id
                 LEFT JOIN (
                     SELECT sale_id, SUM(payment_amount - cash_refund) AS net_paid
                     FROM {$prefix}sales_payments
                     GROUP BY sale_id
                 ) sp ON sp.sale_id = s.sale_id
                 WHERE s.sale_status = ? AND s.sale_time >= ?"
                . $orgSql . '
                 GROUP BY DATE(s.sale_time)
                 ORDER BY sale_day ASC',
                $binds,
            )->getResultArray();

            $byDay = [];
            $today = date('Y-m-d');

            for ($i = 6; $i >= 0; $i--) {
                $byDay[date('Y-m-d', strtotime("-{$i} days"))] = ['orders' => 0, 'revenue' => 0.0];
            }

            foreach ($rows as $r) {
                $day = (string) ($r['sale_day'] ?? '');
                if (isset($byDay[$day])) {
                    $byDay[$day] = [
                        'orders'  => (int) ($r['order_count'] ?? 0),
                        'revenue' => round((float) ($r['total_revenue'] ?? 0), 2),
                    ];
                }
            }

            return [
                'order_count' => $byDay[$today]['orders'] ?? 0,
                'revenue'     => $byDay[$today]['revenue'] ?? 0.0,
                'series'      => array_values(array_column($byDay, 'revenue')),
            ];
        } catch (Throwable) {
            return [
                'order_count' => 0,
                'revenue'     => 0.0,
                'series'      => $defaultSeries,
            ];
        }
    }
}
