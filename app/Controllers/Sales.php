<?php

namespace App\Controllers;

use App\Libraries\AccountingPostingService;
use App\Libraries\Barcode_lib;
use App\Libraries\Email_lib;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\Sale_lib;
use App\Libraries\SalesWorkspaceService;
use App\Libraries\Tax_lib;
use App\Libraries\TenantContext;
use App\Libraries\Token_lib;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Customer_rewards;
use App\Models\Dinner_table;
use App\Models\Employee;
use App\Models\Giftcard;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Item_kit;
use App\Models\PaymentReceipt;
use App\Models\RegisterShift;
use App\Models\Sale;
use App\Models\SalesPriceApproval;
use App\Models\Stock_location;
use App\Models\Tokens\Token_customer;
use App\Models\Tokens\Token_invoice_count;
use App\Models\Tokens\Token_invoice_sequence;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;
use Config\Services;
use ReflectionException;
use stdClass;

class Sales extends Secure_Controller
{
    protected $helpers = ['file'];
    private Barcode_lib $barcode_lib;
    private Email_lib $email_lib;
    private Sale_lib $sale_lib;
    private Tax_lib $tax_lib;
    private Token_lib $token_lib;
    private Currency $currency;
    private Customer $customer;
    private Customer_rewards $customer_rewards;
    private Dinner_table $dinner_table;
    protected Employee $employee;
    private Item $item;
    private Item_kit $item_kit;
    private Sale $sale;
    private SalesPriceApproval $salesPriceApproval;
    private Stock_location $stock_location;
    private array $config;

    public function __construct()
    {
        parent::__construct('sales');

        $this->session     = session();
        $this->barcode_lib = new Barcode_lib();
        $this->email_lib   = new Email_lib();
        $this->sale_lib    = new Sale_lib();
        $this->tax_lib     = new Tax_lib();
        $this->token_lib   = new Token_lib();
        $this->config      = config(OSPOS::class)->settings;

        $this->currency           = model(Currency::class);
        $this->customer           = model(Customer::class);
        $this->sale               = model(Sale::class);
        $this->salesPriceApproval = model(SalesPriceApproval::class);
        $this->item               = model(Item::class);
        $this->item_kit           = model(Item_kit::class);
        $this->stock_location     = model(Stock_location::class);
        $this->customer_rewards   = model(Customer_rewards::class);
        $this->dinner_table       = model(Dinner_table::class);
        $this->employee           = model(Employee::class);
    }

    public function getQuickPos(): ResponseInterface|string
    {
        $this->session->set('allow_temp_items', 1);

        $locationId = $this->requireSaleLocation();
        $locations = $this->stock_location->get_allowed_locations('sales');

        $locationName = $locations[$locationId] ?? '';

        $employeeId  = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $activeShift = model(RegisterShift::class)->getActive($employeeId, $locationId);

        $categories = $this->item->catalogQuery()
            ->select('category')
            ->distinct()
            ->where('deleted', 0)
            ->where('category !=', '')
            ->orderBy('category', 'ASC')
            ->get()
            ->getResultArray();

        $paymentOptions = $this->sale->get_payment_options(false);
        $defaultPayment = lang('Sales.cash');
        if (! array_key_exists($defaultPayment, $paymentOptions) && $paymentOptions !== []) {
            $defaultPayment = (string) array_key_first($paymentOptions);
        }

        $effectiveConfig = $this->global_view_data['config'] ?? $this->config;
        $currencySymbol  = trim((string) ($effectiveConfig['currency_symbol'] ?? ''));

        return view('sales/quick_pos', [
            'controller_name' => 'sales',
            'stock_location'  => $locationId,
            'location_name'   => $locationName,
            'categories'      => array_values(array_filter(array_column($categories, 'category'))),
            'payment_options' => $paymentOptions,
            'default_payment' => $defaultPayment,
            'has_open_shift'  => $activeShift !== null,
            'currency_symbol' => $currencySymbol !== '' ? $currencySymbol : 'TZS',
            'currency_side'   => ! empty($effectiveConfig['currency_side']),
            'decimals'        => (int) ($effectiveConfig['currency_decimals'] ?? 2),
        ]);
    }

    public function getQuickProducts(): ResponseInterface
    {
        $locationId = $this->requireSaleLocation();

        $query    = trim((string) $this->request->getGet('q'));
        $category = trim((string) $this->request->getGet('category'));

        $builder = $this->item->catalogQuery()
            ->select('items.item_id, items.name, items.item_number, items.category, items.unit_price, items.pic_filename, COALESCE(item_quantities.quantity, 0) AS stock_quantity')
            ->join('item_quantities', 'item_quantities.item_id = items.item_id AND item_quantities.location_id = ' . $locationId, 'left')
            ->where('items.deleted', 0)
            ->where('items.item_type !=', ITEM_TEMP);

        if ($category !== '' && $category !== 'all') {
            $builder->where('items.category', $category);
        }

        if ($query !== '') {
            $builder->groupStart()
                ->like('items.name', $query)
                ->orLike('items.item_number', $query)
                ->orLike('items.category', $query)
                ->groupEnd();
        }

        $rows = $builder->orderBy('items.name', 'ASC')->limit(200)->get()->getResultArray();

        $products = [];

        foreach ($rows as $row) {
            $picFilename = trim((string) ($row['pic_filename'] ?? ''));
            $imageUrl    = '';
            if ($picFilename !== '' && file_exists(FCPATH . 'uploads/item_pics/' . $picFilename)) {
                $imageUrl = base_url('uploads/item_pics/' . rawurlencode($picFilename));
            }

            $products[] = [
                'item_id'        => (int) $row['item_id'],
                'name'           => (string) $row['name'],
                'item_number'    => (string) ($row['item_number'] ?? ''),
                'category'       => (string) ($row['category'] ?? ''),
                'unit_price'     => (float) $row['unit_price'],
                'stock_quantity' => (float) $row['stock_quantity'],
                'image_url'      => $imageUrl,
            ];
        }

        return $this->response->setJSON([
            'success'  => true,
            'products' => $products,
        ]);
    }

    public function postQuickCheckout(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $items       = $payload['items'] ?? [];
        $paymentType = trim((string) ($payload['payment_type'] ?? lang('Sales.cash')));
        $tendered    = $payload['amount_tendered'] ?? null;

        if (! is_array($items) || $items === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Cart is empty. Click a product to add it first.',
            ]);
        }

        if ($paymentType === lang('Sales.due') || ! isset(get_payment_options()[$paymentType])
            || ($tendered !== null && $tendered !== '' && (! is_numeric($tendered) || ! is_finite((float) $tendered)))
        ) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => lang('Sales.transaction_failed')]);
        }

        $locationId = $this->requireSaleLocation();

        $employeeId  = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $activeShift = model(RegisterShift::class)->getActive($employeeId, $locationId);
        if ($activeShift === null) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => lang('Sales.shift_required'),
            ]);
        }

        $this->sale_lib->clear_all();
        $this->sale_lib->set_mode('sale');
        $this->sale_lib->set_sale_location($locationId);

        foreach ($items as $entry) {
            $itemId   = (string) ((int) ($entry['item_id'] ?? 0));
            $quantity = (float) ($entry['quantity'] ?? 0);
            if ($itemId === '0' || $quantity <= 0) {
                continue;
            }
            $discount = '0.0';
            $this->sale_lib->add_item($itemId, $locationId, (string) $quantity, $discount);
        }

        $cart = $this->sale_lib->get_cart();
        if ($cart === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'No valid items could be added to the sale.',
            ]);
        }

        $taxDetails = $this->tax_lib->get_taxes($cart);
        $totals     = $this->sale_lib->get_totals($taxDetails[0]);
        $total      = (float) $totals['total'];

        $precision = (int) ($this->config['currency_decimals'] ?? 2);
        $paymentAmount = $tendered === null || $tendered === '' ? $total : round((float) $tendered, $precision);
        $changeAmount = round($paymentAmount - $total, $precision);
        if ($changeAmount < 0 || ($changeAmount > 0 && $paymentType !== lang('Sales.cash'))) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => lang('Sales.amount_due_not_covered')]);
        }

        $payments = [
            $paymentType => [
                'payment_type'    => $paymentType,
                'payment_amount'  => $paymentAmount,
                'cash_refund'     => $changeAmount,
                'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
            ],
        ];

        $saleIdNum = $this->sale->save_value(
            NEW_ENTRY,
            COMPLETED,
            $cart,
            NEW_ENTRY,
            $employeeId,
            '',
            null,
            null,
            null,
            SALE_TYPE_POS,
            $payments,
            0,
            $taxDetails,
            requireAvailableStock: true,
        );

        if ($saleIdNum === NEW_ENTRY || $saleIdNum < 0) {
            $this->sale_lib->clear_all();

            if ($saleIdNum === INSUFFICIENT_STOCK) {
                return $this->response->setStatusCode(409)->setJSON(['success' => false, 'message' => lang('Sales.item_insufficient_of_stock')]);
            }
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => lang('Sales.transaction_failed'),
            ]);
        }

        $this->sale_lib->clear_all();

        return $this->response->setJSON([
            'success'     => true,
            'sale_id'     => $saleIdNum,
            'sale_code'   => 'POS ' . $saleIdNum,
            'total'       => $total,
            'change'      => $changeAmount,
            'receipt_url' => site_url('sales/receipt/' . $saleIdNum),
        ]);
    }

    private function canProcessReturns(): bool
    {
        return $this->employee->has_grant('sales_delete', (int) $this->session->get('person_id'));
    }

    public function getPriceApprovals(): ResponseInterface|string
    {
        $employeeId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('sales_change_price', $employeeId)) {
            return redirect()->to('no_access/sales/sales_change_price');
        }

        $locationIds = array_map('intval', array_keys($this->stock_location->get_allowed_locations('sales')));

        return view('sales/price_approvals', [
            'requests' => $this->salesPriceApproval->getPending($locationIds),
            'history'  => $this->salesPriceApproval->getRecentDecisions($locationIds),
            'success'  => $this->session->getFlashdata('success'),
            'error'    => $this->session->getFlashdata('error'),
        ]);
    }

    public function postPriceApproval(int $approvalId): ResponseInterface
    {
        $approverId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('sales_change_price', $approverId)) {
            return redirect()->to('no_access/sales/sales_change_price');
        }

        $approval  = $this->salesPriceApproval->getApproval($approvalId);
        $decision  = (string) $this->request->getPost('decision');
        $reason    = trim((string) $this->request->getPost('decision_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $locations = $this->stock_location->get_allowed_locations('sales');

        if (
            $approval === null
            || ! isset($locations[$approval['location_id']])
            || $reason === ''
            || ! in_array($decision, ['approved', 'rejected'], true)
            || ! $this->salesPriceApproval->decide($approvalId, $approverId, $decision, $reason)
        ) {
            $this->session->setFlashdata('error', lang('Sales.price_approval_failed'));

            return redirect()->to('sales/priceApprovals');
        }

        $this->session->setFlashdata('success', lang('Sales.price_approval_saved'));

        return redirect()->to('sales/priceApprovals');
    }

    /**
     * Load the sale edit modal. Used in app/Views/sales/register.php.
     *
     * @noinspection PhpUnused
     */
    public function getManage(): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }
        $data['table_headers'] = get_sales_manage_table_headers();

        $data['filters'] = [
            'only_cash'          => lang('Sales.cash_filter'),
            'only_due'           => lang('Sales.due_filter'),
            'only_check'         => lang('Sales.check_filter'),
            'only_creditcard'    => lang('Sales.credit_filter'),
            'only_debit'         => lang('Sales.debit'),
            'only_bank_transfer' => lang('Sales.bank_transfer'),
            'only_wallet'        => lang('Sales.wallet'),
            'only_invoices'      => lang('Sales.invoice_filter'),
            'selected_customer'  => lang('Sales.selected_customer'),
        ];

        if ($this->sale_lib->get_customer() !== -1) {
            $selectedFilters           = ['selected_customer'];
            $data['customer_selected'] = true;
        } else {
            $data['customer_selected'] = false;
            $selectedFilters           = [];
        }

        // Restore filters from URL query string
        $filters = restoreTableFilters($this->request);
        if (! empty($filters['selected_filters'])) {
            $selectedFilters = array_merge($selectedFilters, $filters['selected_filters']);
        }
        $data['start_date']       = $filters['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $data['end_date']         = $filters['end_date'] ?? date('Y-m-d', strtotime('+1 day'));
        $data['selected_filters'] = $selectedFilters;

        return view('sales/manage', $data);
    }

    public function getRow(int $rowId): ResponseInterface
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }

        $saleInfo = $this->sale->get_info($rowId)->getRow();
        $dataRow  = getSaleDataRow($saleInfo);

        return $this->response->setJSON($dataRow);
    }

    public function getSearch(): ResponseInterface
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }

        $search = $this->request->getGet('search', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $limit  = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort   = $this->sanitizeSortColumn(salesHeaders(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'sale_id');
        $order  = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $filters = [
            'sale_type'          => 'all',
            'location_id'        => 'all',
            'start_date'         => $this->request->getGet('start_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'end_date'           => $this->request->getGet('end_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'only_cash'          => false,
            'only_due'           => false,
            'only_check'         => false,
            'selected_customer'  => false,
            'only_creditcard'    => false,
            'only_debit'         => false,
            'only_bank_transfer' => false,
            'only_wallet'        => false,
            'only_invoices'      => $this->config['invoice_enable'] && $this->request->getGet('only_invoices', FILTER_SANITIZE_NUMBER_INT),
            'is_valid_receipt'   => $this->sale->isValidReceipt($search),
        ];

        // Check if any filter is set in the multiselect dropdown
        $requestFilters = array_fill_keys($this->request->getGet('filters', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? [], true);
        $filters        = array_merge($filters, $requestFilters);

        $sales          = $this->sale->search($search, $filters, $limit, $offset, $sort, $order);
        $totalRows      = $this->sale->get_found_rows($search, $filters);
        $payments       = $this->sale->getPaymentsSummary($search, $filters);
        $paymentSummary = getSalesManagePaymentsSummary($payments);

        $dataRows = [];

        foreach ($sales->getResult() as $sale) {
            $dataRows[] = getSaleDataRow($sale);
        }

        if ($totalRows > 0) {
            $dataRows[] = getSaleDataLastRow($sales);
        }

        return $this->response->setJSON(['total' => $totalRows, 'rows' => $dataRows, 'payment_summary' => $paymentSummary]);
    }

    /**
     * Gets search suggestions for an item or item kit. Used in app/Views/sales/register.php.
     *
     * @noinspection PhpUnused
     */
    public function getItemSearch(): ResponseInterface
    {
        $suggestions = [];
        $receipt     = $search = $this->request->getGet('term') !== ''
            ? $this->request->getGet('term')
            : null;

        if ($this->sale_lib->get_mode() === 'return' && $this->sale->isValidReceipt($receipt)) {
            // If a valid receipt or invoice was found the search term will be replaced with a receipt number (POS #)
            $suggestions[] = $receipt;
        }
        $suggestions = array_merge($suggestions, $this->item->get_search_suggestions($search, ['search_custom' => false, 'is_deleted' => false], true));
        $suggestions = array_merge($suggestions, $this->item_kit->get_search_suggestions($search));

        return $this->response->setJSON($suggestions);
    }

    public function suggest_search(): ResponseInterface
    {
        $search = $this->request->getPost('term') !== ''
            ? $this->request->getPost('term')
            : null;

        $suggestions = $this->sale->get_search_suggestions($search);

        return $this->response->setJSON($suggestions);
    }

    /**
     * Set a given customer. Used in app/Views/sales/register.php.
     *
     * @noinspection PhpUnused
     */
    public function postSelectCustomer(): ResponseInterface|string
    {
        $customer_id = (int) $this->request->getPost('customer', FILTER_SANITIZE_NUMBER_INT);
        if ($this->customer->exists($customer_id)) {
            $this->sale_lib->set_customer($customer_id);
            $discount      = $this->customer->get_info($customer_id)->discount;
            $discount_type = $this->customer->get_info($customer_id)->discount_type;

            // Apply customer default discount to items that have 0 discount
            if ($discount !== '') {
                $this->sale_lib->apply_customer_discount($discount, $discount_type);
            }
        }

        return $this->reload();
    }

    /**
     * Changes the sale mode in the register to carry out different types of sales
     *
     * @noinspection PhpUnused
     */
    public function postRecordInvoicePayment(int $saleId): ResponseInterface
    {
        if (! $this->sale->exists((int) $saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $personId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }

        $rawAmount     = (string) ($this->request->getPost('payment_amount') ?? '');
        $parsedAmount  = parse_decimals($rawAmount);
        $amount        = $parsedAmount !== false ? round((float) $parsedAmount, 2) : 0.0;
        $paymentType   = trim((string) ($this->request->getPost('payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Cash'));
        $paymentDate   = trim((string) ($this->request->getPost('payment_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d')));
        $referenceCode = trim((string) ($this->request->getPost('reference_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
            $paymentDate = date('Y-m-d');
        }

        if ($saleId < 1 || $amount <= 0 || $paymentType === '' || str_contains(strtolower($paymentType), 'due')) {
            $this->session->setFlashdata('error', 'Valid payment method and positive payment amount are required.');

            return redirect()->to('sales/invoice/' . $saleId);
        }

        $db   = Database::connect();
        $sale = $db->table('sales')->where('sale_id', $saleId)->where('sale_status', COMPLETED)->get()->getRowArray();
        if ($sale === null) {
            $this->session->setFlashdata('error', 'Completed invoice not found.');

            return redirect()->to('sales/manage');
        }

        $prefix      = $db->getPrefix();
        $taxIncluded = ! empty($this->config['tax_included']);
        $itemsRow    = $db->query("
            SELECT COALESCE(SUM(
                CASE WHEN si.discount_type = 0
                    THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                    ELSE si.quantity_purchased * (si.item_unit_price - si.discount)
                END
            ), 0) AS subtotal
            FROM {$prefix}sales_items si
            WHERE si.sale_id = ?
        ", [$saleId])->getRowArray();

        $taxTotal = 0.0;
        if (! $taxIncluded) {
            $taxRow   = $db->table('sales_taxes')->selectSum('sale_tax_amount', 'total_tax')->where('sale_id', $saleId)->get()->getRowArray();
            $taxTotal = (float) ($taxRow['total_tax'] ?? 0);
        }

        $paidRow = $db->query("
            SELECT COALESCE(SUM(sp.payment_amount - COALESCE(sp.cash_refund, 0)), 0) AS paid_amount
            FROM {$prefix}sales_payments sp
            WHERE sp.sale_id = ?
              AND COALESCE(sp.cash_adjustment, 0) = 0
              AND LOWER(TRIM(sp.payment_type)) NOT LIKE '%due%'
        ", [$saleId])->getRowArray();

        $invoiceTotal = round((float) ($itemsRow['subtotal'] ?? 0) + $taxTotal, 2);
        $paidAmount   = round((float) ($paidRow['paid_amount'] ?? 0), 2);
        $balanceDue   = max(0.0, round($invoiceTotal - $paidAmount, 2));

        if ($balanceDue <= 0.01) {
            $this->session->setFlashdata('error', 'This invoice is already fully paid.');

            return redirect()->to('sales/invoice/' . $saleId);
        }

        if ($amount > $balanceDue + 0.01) {
            $this->session->setFlashdata('error', 'Payment amount cannot exceed the balance due (' . to_currency($balanceDue) . ').');

            return redirect()->to('sales/invoice/' . $saleId);
        }

        $employeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $posting    = new AccountingPostingService($db);
        $posting->postCompletedSale($saleId, $employeeId);

        $db->table('sales_payments')->insert([
            'sale_id'         => $saleId,
            'payment_type'    => mb_substr($paymentType, 0, 40),
            'payment_amount'  => $amount,
            'cash_refund'     => 0,
            'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
            'employee_id'     => $employeeId,
            'payment_time'    => $paymentDate . ' ' . date('H:i:s'),
            'reference_code'  => mb_substr($referenceCode, 0, 40),
        ]);
        $paymentId = (int) $db->insertID();

        $posting->postInvoicePayment($saleId, $paymentId, $amount, $paymentType, $employeeId, $paymentDate);

        if ($db->tableExists('payment_receipts') && ! empty($sale['customer_id'])) {
            $invoiceRef = (string) ($sale['invoice_number'] ?: ('SALE-' . $saleId));
            $now        = date('Y-m-d H:i:s');
            $db->table('payment_receipts')->insert([
                'receipt_number'        => model(PaymentReceipt::class)->generate_unique_receipt_number(),
                'customer_id'           => (int) $sale['customer_id'],
                'payment_date'          => $paymentDate,
                'invoice_reference'     => $invoiceRef,
                'payment_amount'        => $amount,
                'payment_method'        => mb_substr($paymentType, 0, 40),
                'transaction_reference' => $referenceCode === '' ? null : mb_substr($referenceCode, 0, 40),
                'received_by'           => $employeeId,
                'deposit_account'       => '',
                'description'           => 'Invoice payment for ' . $invoiceRef,
                'status'                => 'confirmed',
                'created_at'            => $now,
                'updated_at'            => $now,
                'created_by'            => $employeeId,
                'updated_by'            => $employeeId,
                'deleted'               => 0,
            ]);
        }

        $remainingBalance = max(0.0, round($balanceDue - $amount, 2));
        $this->session->setFlashdata(
            'success',
            sprintf(
                'Payment of %s (%s) recorded. Remaining balance: %s.',
                to_currency($amount),
                $paymentType,
                to_currency($remainingBalance),
            ),
        );

        return redirect()->to('sales/invoice/' . $saleId);
    }

    public function getReturnSale(int $saleId): ResponseInterface
    {
        if (! $this->canProcessReturns()) {
            return redirect()->to('no_access/index/sales/sales_delete');
        }

        if (! $this->sale->exists((int) $saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return redirect()->to('sales_terminal?refund_receipt=' . $saleId);
    }

    public function getMode(string $mode = 'sale'): ResponseInterface|string
    {
        if ($mode === 'return') {
            return redirect()->to($this->canProcessReturns()
                ? 'sales_terminal?screen=orders'
                : 'no_access/index/sales/sales_delete');
        }

        $saleTypeMap = [
            'sale'            => SALE_TYPE_POS,
            'sale_invoice'    => SALE_TYPE_INVOICE,
            'sale_quote'      => SALE_TYPE_QUOTE,
            'sale_work_order' => SALE_TYPE_WORK_ORDER,
            'return'          => SALE_TYPE_RETURN,
        ];

        if (isset($saleTypeMap[$mode])) {
            $this->sale_lib->set_mode($mode);
            $this->sale_lib->set_sale_type($saleTypeMap[$mode]);
        }

        $this->session->set('allow_temp_items', 1);

        return $this->reload();
    }

    public function postChangeMode(): ResponseInterface|string
    {
        $mode = $this->request->getPost('mode', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if (! in_array($mode, ['sale', 'sale_quote', 'sale_work_order', 'sale_invoice', 'return'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => lang('Sales.transaction_failed')]);
        }
        if ($mode === 'return' && ! $this->canProcessReturns()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }
        $this->sale_lib->set_mode($mode);

        if ($mode === 'sale') {
            $this->sale_lib->set_sale_type(SALE_TYPE_POS);
        } elseif ($mode === 'sale_quote') {
            $this->sale_lib->set_sale_type(SALE_TYPE_QUOTE);
        } elseif ($mode === 'sale_work_order') {
            $this->sale_lib->set_sale_type(SALE_TYPE_WORK_ORDER);
        } elseif ($mode === 'sale_invoice') {
            $this->sale_lib->set_sale_type(SALE_TYPE_INVOICE);
        } else {
            $this->sale_lib->set_sale_type(SALE_TYPE_RETURN);
        }

        if ($this->config['dinner_table_enable']) {
            $occupied_dinner_table = $this->request->getPost('dinner_table', FILTER_SANITIZE_NUMBER_INT);
            $released_dinner_table = $this->sale_lib->get_dinner_table();
            $occupied              = $this->dinner_table->is_occupied($released_dinner_table);

            if ($occupied && ($occupied_dinner_table !== $released_dinner_table)) {
                $this->dinner_table->swap_tables($released_dinner_table, $occupied_dinner_table);
            }

            $this->sale_lib->set_dinner_table($occupied_dinner_table);
        }

        $stock_location = $this->request->getPost('stock_location', FILTER_SANITIZE_NUMBER_INT);

        if (! $stock_location || $stock_location === $this->sale_lib->get_sale_location()) {
            // TODO: The code below was removed in 2017 by @steveireland. We either need to reinstate some of it or remove this entire if block but we can't leave an empty if block
            //            $dinner_table = $this->request->getPost('dinner_table');
            //            $this->sale_lib->set_dinner_table($dinner_table);
        } elseif ($this->stock_location->is_allowed_location($stock_location, 'sales')) {
            $this->sale_lib->set_sale_location($stock_location);
        }

        $this->sale_lib->empty_payments();

        return $this->reload();
    }

    public function change_register_mode(int $sale_type): ResponseInterface|string
    {
        $mode = match ($sale_type) {
            SALE_TYPE_QUOTE      => 'sale_quote',
            SALE_TYPE_WORK_ORDER => 'sale_work_order',
            SALE_TYPE_INVOICE    => 'sale_invoice',
            SALE_TYPE_RETURN     => 'return',
            default              => 'sale', // SALE_TYPE_POS
        };

        $this->sale_lib->set_mode($mode);

        return $this->reload();
    }

    /**
     * Sets the sales comment. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postSetComment(): ResponseInterface
    {
        $this->sale_lib->set_comment($this->request->getPost('comment', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Sets the quotation details. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postSetQuoteDetails(): ResponseInterface
    {
        $expiryDate    = $this->request->getPost('quote_expiry_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $reference     = $this->request->getPost('quote_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $salespersonId = $this->request->getPost('salesperson_id', FILTER_SANITIZE_NUMBER_INT);
        $currencyId    = $this->request->getPost('currency_id', FILTER_SANITIZE_NUMBER_INT);

        $this->sale_lib->set_quote_expiry_date($expiryDate !== '' ? $expiryDate : null);
        $this->sale_lib->set_quote_reference($reference !== '' ? $reference : null);
        $this->sale_lib->set_salesperson_id($salespersonId !== '' ? (int) $salespersonId : null);
        $this->sale_lib->set_currency_id($currencyId !== '' ? (int) $currencyId : null);
        $this->sale_lib->set_quote_payment_details($this->request->getPost('quote_payment_details', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $this->sale_lib->set_quote_terms_and_conditions($this->request->getPost('quote_terms_and_conditions', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Sets the invoice number. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     *
     * @noinspection PhpUnused
     */
    public function postSetInvoiceNumber(): ResponseInterface|string
    {
        $this->sale_lib->set_invoice_number($this->request->getPost('sales_invoice_number', FILTER_SANITIZE_NUMBER_INT));

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * @return ResponseInterface
     */
    public function postSetPaymentType(): ResponseInterface|string    // TODO: This function does not appear to be called anywhere in the code.
    {
        $this->sale_lib->set_payment_type($this->request->getPost('selected_payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        return $this->reload();
    }

    /**
     * Sets PrintAfterSale flag. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface|string
     *
     * @noinspection PhpUnused
     */
    public function postSetPrintAfterSale(): ResponseInterface
    {
        $this->sale_lib->set_print_after_sale($this->request->getPost('sales_print_after_sale') !== 'false');

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Sets the flag to include prices in the work order. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postSetPriceWorkOrders(): ResponseInterface
    {
        $price_work_orders = parse_decimals($this->request->getPost('price_work_orders'));
        $this->sale_lib->set_price_work_orders($price_work_orders);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Sets the flag to email receipt to the customer. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postSetEmailReceipt(): ResponseInterface
    {
        $this->sale_lib->set_email_receipt($this->request->getPost('email_receipt', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Add a payment to the sale. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postAddPayment(): ResponseInterface|string
    {
        $data        = [];
        $giftcard    = model(Giftcard::class);
        $paymentType = $this->request->getPost('payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (! is_string($paymentType) || $paymentType === '') {
            $data['error'] = lang('Sales.must_enter_numeric');

            return $this->reload($data);
        }

        if (
            $paymentType !== lang('Sales.giftcard')
            && $paymentType !== lang('Sales.rewards')
            && (str_contains($paymentType, lang('Sales.giftcard')) || str_contains($paymentType, lang('Sales.rewards')))
        ) {
            $data['error'] = lang('Sales.must_enter_numeric');

            return $this->reload($data);
        }

        $isReturnMode = $this->sale_lib->get_mode() === 'return'
            || (float) $this->sale_lib->get_total() < 0;
        $amountTenderedRule = $isReturnMode ? 'trim|required|decimal_locale' : 'trim|required|decimal_locale|nonNegativeDecimal';

        if ($paymentType === lang('Sales.giftcard')) {
            $rules    = ['amount_tendered' => 'trim|required|integer'];
            $messages = ['amount_tendered' => lang('Sales.must_enter_numeric_giftcard')];
        } elseif (in_array($paymentType, get_reference_code_payment_types(), true)) {
            $min   = (int) ($this->config['payment_reference_code_min'] ?? 3);
            $max   = (int) ($this->config['payment_reference_code_max'] ?? 20);
            $rules = [
                'amount_tendered' => $amountTenderedRule,
                'reference_code'  => "trim|required|alpha_numeric|min_length[{$min}]|max_length[{$max}]",
            ];
            $messages = [
                'amount_tendered' => [
                    'required'           => lang('Sales.must_enter_numeric'),
                    'decimal_locale'     => lang('Sales.must_enter_numeric'),
                    'nonNegativeDecimal' => lang('Sales.negative_amount_tendered'),
                ],
                'reference_code' => [
                    'required'      => lang('Sales.must_enter_reference_code'),
                    'alpha_numeric' => lang('Sales.reference_code_invalid_characters'),
                    'min_length'    => lang('Sales.reference_code_length_error'),
                    'max_length'    => lang('Sales.reference_code_length_error'),
                ],
            ];
        } else {
            $rules    = ['amount_tendered' => $amountTenderedRule];
            $messages = [
                'amount_tendered' => [
                    'required'           => lang('Sales.must_enter_numeric'),
                    'decimal_locale'     => lang('Sales.must_enter_numeric'),
                    'nonNegativeDecimal' => lang('Sales.negative_amount_tendered'),
                ],
            ];
        }

        if (! $this->validate($rules, $messages)) {
            $errors        = $this->validator->getErrors();
            $data['error'] = $errors ? reset($errors) : lang('Sales.must_enter_numeric');
        } else {
            if ($paymentType === lang('Sales.giftcard')) {
                // For giftcard payments, the register input amount_tendered becomes the giftcard number
                $amountTendered = parse_decimals($this->request->getPost('amount_tendered'));
                $giftcardNumber = $amountTendered;

                $payments                    = $this->sale_lib->getPayments();
                $paymentType                 = $paymentType . ':' . $giftcardNumber;
                $currentPaymentsWithGiftcard = isset($payments[$paymentType]) ? $payments[$paymentType]['payment_amount'] : 0;
                $currentGiftcardValue        = $giftcard->get_giftcard_value($giftcardNumber);
                $currentGiftcardCustomer     = $giftcard->get_giftcard_customer($giftcardNumber);
                $customerId                  = $this->sale_lib->get_customer();

                if (isset($currentGiftcardCustomer) && $currentGiftcardCustomer !== $customerId && $currentGiftcardCustomer !== null) {
                    $data['error'] = lang('Giftcards.cannot_use', [$giftcardNumber]);
                } elseif (($currentGiftcardValue - $currentPaymentsWithGiftcard) <= 0 && $this->sale_lib->get_mode() === 'sale') {
                    $data['error'] = lang('Giftcards.remaining_balance', [$giftcardNumber, $currentGiftcardValue]);
                } else {
                    $newGiftcardValue = $giftcard->get_giftcard_value($giftcardNumber) - $this->sale_lib->get_amount_due();
                    $newGiftcardValue = max($newGiftcardValue, 0);
                    $this->sale_lib->set_giftcard_remainder($newGiftcardValue);
                    $newGiftcardValue = to_currency($newGiftcardValue);
                    $data['warning']  = lang('Giftcards.remaining_balance', [$giftcardNumber, $newGiftcardValue]);
                    $amountTendered   = min($this->sale_lib->get_amount_due(), $giftcard->get_giftcard_value($giftcardNumber));

                    $this->sale_lib->addPayment($paymentType, $amountTendered);
                }
            } elseif ($paymentType === lang('Sales.rewards')) {
                $customerId = $this->sale_lib->get_customer();
                $packageId  = $this->customer->get_info($customerId)->package_id;
                if (! empty($packageId)) {
                    $points = $this->customer->get_info($customerId)->points;
                    $points = ($points === null ? 0 : $points);

                    $payments                   = $this->sale_lib->getPayments();
                    $currentPaymentsWithRewards = isset($payments[$paymentType]) ? $payments[$paymentType]['payment_amount'] : 0;
                    $curRewardsValue            = $points;

                    if (($curRewardsValue - $currentPaymentsWithRewards) <= 0) {
                        $data['error'] = lang('Sales.rewards_remaining_balance') . to_currency($curRewardsValue);
                    } else {
                        $newRewardValue = $points - $this->sale_lib->get_amount_due();
                        $newRewardValue = max($newRewardValue, 0);
                        $this->sale_lib->set_rewards_remainder($newRewardValue);
                        $newRewardValue  = str_replace('$', '\$', to_currency($newRewardValue));
                        $data['warning'] = lang('Sales.rewards_remaining_balance') . $newRewardValue;
                        $amountTendered  = min($this->sale_lib->get_amount_due(), $points);

                        $this->sale_lib->addPayment($paymentType, $amountTendered);
                    }
                }
            } elseif ($paymentType === lang('Sales.cash')) {
                $amountDue      = $this->sale_lib->get_total();
                $salesTotal     = $this->sale_lib->get_total(false);
                $amountTendered = parse_decimals($this->request->getPost('amount_tendered'));
                $this->sale_lib->addPayment($paymentType, $amountTendered);
                $cashAdjustmentAmount = $amountDue - $salesTotal;
                if ($cashAdjustmentAmount !== 0) {
                    $this->session->set('cash_mode', CASH_MODE_TRUE);
                    $this->sale_lib->addPayment(lang('Sales.cash_adjustment'), $cashAdjustmentAmount, null, CASH_ADJUSTMENT_TRUE);
                }
            } else {
                $amountTendered = parse_decimals($this->request->getPost('amount_tendered'));
                $referenceCode  = $this->request->getPost('reference_code');
                $this->sale_lib->addPayment($paymentType, $amountTendered, $referenceCode);
            }
        }

        if (
            empty($data['error'])
            && (string) $this->request->getPost('complete_after_payment') === '1'
            && $this->sale_lib->get_amount_due() <= 0.005
        ) {
            return $this->postComplete();
        }

        return $this->reload($data);
    }

    /**
     * Multiple Payments. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     *
     * @noinspection PhpUnused
     */
    public function getDeletePayment(string $payment_id): ResponseInterface|string
    {
        helper('url');

        $this->sale_lib->delete_payment(base64url_decode($payment_id));

        return $this->reload();
    }

    /**
     * Add an item to the sale. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     *
     * @noinspection PhpUnused
     */
    public function postAdd(): ResponseInterface|string
    {
        $data = [];

        $discount      = $this->config['default_sales_discount'];
        $discount_type = $this->config['default_sales_discount_type'];

        // Check if any discount is assigned to the selected customer
        $customer_id = $this->sale_lib->get_customer();
        if ($customer_id !== NEW_ENTRY) {
            // Load the customer discount if any
            $customer_discount      = $this->customer->get_info($customer_id)->discount;
            $customer_discount_type = $this->customer->get_info($customer_id)->discount_type;
            if ($customer_discount !== '') {
                $discount      = $customer_discount;
                $discount_type = $customer_discount_type;
            }
        }

        $item_id_or_number_or_item_kit_or_receipt = $this->request->getPost('item', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $this->token_lib->parse_barcode($quantity, $price, $item_id_or_number_or_item_kit_or_receipt);
        if (
            is_string($item_id_or_number_or_item_kit_or_receipt)
            && preg_match('/^2[0-9](\d{5})(\d{5})\d$/', $item_id_or_number_or_item_kit_or_receipt, $weightMatch)
            && ! $this->item->item_number_exists($item_id_or_number_or_item_kit_or_receipt)
        ) {
            $pluCode     = ltrim($weightMatch[1], '0') ?: $weightMatch[1];
            $weightGrams = (int) $weightMatch[2];
            if ($weightGrams > 0 && ($this->item->item_number_exists($weightMatch[1]) || $this->item->item_number_exists($pluCode))) {
                $item_id_or_number_or_item_kit_or_receipt = $this->item->item_number_exists($weightMatch[1]) ? $weightMatch[1] : $pluCode;
                $quantity                                 = round($weightGrams / 1000, 3);
            }
        }
        $mode          = $this->sale_lib->get_mode();
        $quantity      = ($mode === 'return') ? -$quantity : $quantity;
        $item_location = $this->sale_lib->get_sale_location() ?? 1;

        if ($mode === 'return' && $this->sale->isValidReceipt($item_id_or_number_or_item_kit_or_receipt)) {
            [, $receiptId] = explode(' ', trim($item_id_or_number_or_item_kit_or_receipt), 2);

            return $this->getReturnSale((int) $receiptId);
        } elseif ($this->item_kit->is_valid_item_kit($item_id_or_number_or_item_kit_or_receipt)) {
            // Add kit item to order if one is assigned
            $pieces = explode(' ', $item_id_or_number_or_item_kit_or_receipt);

            $item_kit_id      = (count($pieces) > 1) ? $pieces[1] : $item_id_or_number_or_item_kit_or_receipt;
            $item_kit_info    = $this->item_kit->get_info($item_kit_id);
            $kit_item_id      = $item_kit_info->kit_item_id;
            $kit_price_option = $item_kit_info->price_option;
            $kit_print_option = $item_kit_info->print_option; // 0-all, 1-priced, 2-kit-only

            if ($discount_type === $item_kit_info->kit_discount_type) {
                if ($item_kit_info->kit_discount > $discount) {
                    $discount = $item_kit_info->kit_discount;
                }
            } else {
                $discount      = $item_kit_info->kit_discount;
                $discount_type = $item_kit_info->kit_discount_type;
            }

            $print_option = PRINT_ALL; // Always include in list of items on invoice // TODO: This variable is never used in the code

            if (! empty($kit_item_id)) {
                if (! $this->sale_lib->add_item($kit_item_id, $item_location, $quantity, $discount, $discount_type, PRICE_MODE_KIT, $kit_price_option, $kit_print_option, $price)) {
                    $data['error'] = lang('Sales.unable_to_add_item');
                } else {
                    $data['warning'] = $this->sale_lib->out_of_stock($item_kit_id, $item_location);
                }
            }

            // Add item kit items to order
            $stock_warning = null;
            if (! $this->sale_lib->add_item_kit($item_id_or_number_or_item_kit_or_receipt, $item_location, $discount, $discount_type, $kit_price_option, $kit_print_option, $stock_warning)) {
                $data['error'] = lang('Sales.unable_to_add_item');
            } elseif ($stock_warning !== null) {
                $data['warning'] = $stock_warning;
            }
        } else {
            if ($item_id_or_number_or_item_kit_or_receipt === '' || ! $this->sale_lib->add_item($item_id_or_number_or_item_kit_or_receipt, $item_location, $quantity, $discount, $discount_type, PRICE_MODE_STANDARD, null, null, $price)) {
                $data['error'] = lang('Sales.unable_to_add_item');
            } else {
                $data['warning'] = $this->sale_lib->out_of_stock($item_id_or_number_or_item_kit_or_receipt, $item_location);
            }
        }

        return $this->reload($data);
    }

    /**
     * Edit an item in the sale. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postEditItem(string $line): ResponseInterface|string
    {
        $data = [];

        $rules = [
            'price'    => 'trim|required|decimal_locale|nonNegativeDecimal',
            'quantity' => 'trim|required|decimal_locale',
            'discount' => 'trim|permit_empty|decimal_locale|nonNegativeDecimal',
        ];

        $messages = [
            'price' => [
                'nonNegativeDecimal' => lang('Sales.negative_price_invalid'),
            ],
            'discount' => [
                'nonNegativeDecimal' => lang('Sales.negative_discount_invalid'),
            ],
        ];

        if ($this->validate($rules, $messages)) {
            $description  = $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $serialNumber = $this->request->getPost('serialnumber', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $price        = parse_decimals($this->request->getPost('price'));
            $price        = $price !== false ? number_format((float) $price, totals_decimals(), '.', '') : $price;
            $quantity     = parse_decimals($this->request->getPost('quantity'));
            $discountType = (int) $this->request->getPost('discount_type', FILTER_SANITIZE_NUMBER_INT);
            if (! in_array($discountType, [PERCENT, FIXED], true)) {
                $data['error'] = lang('Sales.error_editing_item');

                return $this->reload($data);
            }
            $discount = $discountType
                ? parse_quantity($this->request->getPost('discount'))
                : parse_decimals($this->request->getPost('discount'));
            $discount = $discount ?: 0;
            $taxRate  = $this->request->getPost('tax_rate');
            $taxRate  = ($taxRate !== null && $taxRate !== '') ? parse_decimals($taxRate) : null;

            // Return mode legitimately uses negative quantities for refunds
            if ($this->sale_lib->get_mode() !== 'return' && $quantity < 0) {
                $data['error'] = lang('Sales.negative_quantity_invalid');

                return $this->reload($data);
            }

            // Business logic: discount bounds depend on discount_type and item values
            if ($discountType === PERCENT && $discount > 100) {
                $data['error'] = lang('Sales.discount_percent_exceeds_100');

                return $this->reload($data);
            }

            $precision = totals_decimals();
            if ($discountType === FIXED && bccomp((string) $discount, bcmul((string) abs($quantity), (string) $price, $precision), $precision) > 0) {
                $data['error'] = lang('Sales.discount_exceeds_item_total');

                return $this->reload($data);
            }

            $itemLocation       = $this->request->getPost('location', FILTER_SANITIZE_NUMBER_INT);
            $discountedTotalRaw = $this->request->getPost('discounted_total');
            $discountedTotal    = $discountedTotalRaw !== null && $discountedTotalRaw !== ''
                ? parse_decimals($discountedTotalRaw)
                : null;
            if ($discountedTotal === false || ($discountedTotal !== null && $discountedTotal < 0)) {
                $data['error'] = lang('Sales.negative_price_invalid');

                return $this->reload($data);
            }

            $cart                = $this->sale_lib->get_cart();
            $cartItem            = $cart[$line] ?? null;
            $currentPrice        = $cartItem['price'] ?? null;
            $currentTotal        = $cartItem['discounted_total'] ?? null;
            $currentDiscount     = (float) ($cartItem['discount'] ?? 0);
            $currentDiscountType = (int) ($cartItem['discount_type'] ?? PERCENT);
            $employeeId          = (int) $this->employee->get_logged_in_employee_info()->person_id;
            $canChangePrice      = $this->employee->has_grant('sales_change_price', $employeeId);
            $priceChanged        = $currentPrice !== null && bccomp((string) $price, (string) $currentPrice, $precision) !== 0;
            $totalChanged        = $discountedTotal !== null
                && $currentTotal !== null
                && bccomp((string) $discountedTotal, (string) $currentTotal, $precision) !== 0;
            $oldDiscountRate = $currentDiscountType === PERCENT || (float) $currentPrice === 0.0
                ? (string) $currentDiscount
                : bcmul(bcdiv((string) $currentDiscount, (string) $currentPrice, $precision + 2), '100', $precision + 2);
            $requestedDiscountRate = (int) $discountType === PERCENT || (float) $price === 0.0
                ? (string) $discount
                : bcmul(bcdiv((string) $discount, (string) $price, $precision + 2), '100', $precision + 2);
            $discountIncreased = bccomp($requestedDiscountRate, $oldDiscountRate, $precision) > 0;

            if (($priceChanged || $totalChanged || $discountIncreased) && ! $canChangePrice && $cartItem !== null) {
                $oldPrice              = number_format((float) $currentPrice, $precision, '.', '');
                $requestedPrice        = number_format((float) $price, $precision, '.', '');
                $oldTotal              = $totalChanged ? number_format((float) $currentTotal, $precision, '.', '') : null;
                $requestedTotal        = $totalChanged ? number_format((float) $discountedTotal, $precision, '.', '') : null;
                $oldDiscount           = number_format($currentDiscount, $precision, '.', '');
                $requestedDiscount     = number_format((float) $discount, $precision, '.', '');
                $requestedDiscountType = (int) $discountType;
                $sessionKey            = hash('sha256', (string) session_id());

                if (! $this->salesPriceApproval->applyApprovedChange(
                    $employeeId,
                    $sessionKey,
                    (string) $line,
                    (int) $cartItem['item_id'],
                    $oldPrice,
                    $requestedPrice,
                    $oldTotal,
                    $requestedTotal,
                    $oldDiscount,
                    $requestedDiscount,
                    $currentDiscountType,
                    $requestedDiscountType,
                )) {
                    $reason = trim((string) $this->request->getPost('change_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
                    if ($reason === '') {
                        $data['error'] = lang('Sales.price_change_reason_required');

                        return $this->reload($data);
                    }

                    $approvalId = $this->salesPriceApproval->requestPriceChange([
                        'requester_id'            => $employeeId,
                        'location_id'             => $this->sale_lib->get_sale_location() ?? 1,
                        'session_key'             => $sessionKey,
                        'line_key'                => (string) $line,
                        'item_id'                 => (int) $cartItem['item_id'],
                        'item_name'               => (string) $cartItem['name'],
                        'old_price'               => $oldPrice,
                        'requested_price'         => $requestedPrice,
                        'old_total'               => $oldTotal,
                        'requested_total'         => $requestedTotal,
                        'old_discount'            => $oldDiscount,
                        'requested_discount'      => $requestedDiscount,
                        'old_discount_type'       => $currentDiscountType,
                        'requested_discount_type' => $requestedDiscountType,
                        'reason'                  => $reason,
                    ]);
                    $data['error'] = $approvalId === false
                        ? lang('Sales.price_approval_failed')
                        : lang('Sales.price_change_pending');

                    return $this->reload($data);
                }
            }

            $this->sale_lib->edit_item($line, $description, $serialNumber, $quantity, $discount, $discountType, $price, $discountedTotal, $taxRate !== null ? (string) $taxRate : null);

            $this->sale_lib->empty_payments();

            $data['warning'] = $this->sale_lib->out_of_stock($this->sale_lib->get_item_id($line), $itemLocation);
        } else {
            $errors        = $this->validator->getErrors();
            $data['error'] = $errors ? reset($errors) : lang('Sales.error_editing_item');
        }

        return $this->reload($data);
    }

    /**
     * Deletes an item specified in the parameter from the shopping cart. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     *
     * @throws ReflectionException
     * @noinspection PhpUnused
     */
    public function getDeleteItem(int $item_id): ResponseInterface|string
    {
        $this->sale_lib->delete_item($item_id);

        $this->sale_lib->empty_payments();

        return $this->reload();
    }

    /**
     * Remove the current customer from the sale. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     *
     * @noinspection PhpUnused
     */
    public function getRemoveCustomer(): ResponseInterface|string
    {
        $this->sale_lib->clear_giftcard_remainder();
        $this->sale_lib->clear_rewards_remainder();
        $this->sale_lib->delete_payment(lang('Sales.rewards'));
        $this->sale_lib->clear_invoice_number();
        $this->sale_lib->clear_quote_number();
        $this->sale_lib->remove_customer();

        return $this->reload();
    }

    /**
     * Complete and finalize a sale. Used in app/Views/sales/register.php
     *
     * @throws ReflectionException
     * @noinspection PhpUnused
     */
    public function postComplete(): ResponseInterface|string
    {
        if ($this->sale_lib->is_return_mode()) {
            if (! $this->canProcessReturns()) {
                return redirect()->to('no_access/index/sales/sales_delete');
            }

            return $this->reload(['error' => 'Scan or enter the original receipt to start a linked refund.']);
        }

        $perfStart    = microtime(true);
        $requestToken = trim((string) ($this->request->getPost('sale_request_token') ?? ''));
        $lastToken    = (string) ($this->session->get('last_completed_sale_token') ?? '');
        $lastSaleId   = (int) ($this->session->get('last_completed_sale_id') ?? 0);
        if ($requestToken !== '' && $requestToken === $lastToken && $lastSaleId > 0) {
            return $this->getReceipt($lastSaleId);
        }

        $saleId               = $this->sale_lib->get_sale_id();
        $data                 = [];
        $data['dinner_table'] = $this->sale_lib->get_dinner_table();

        $data['cart'] = $this->sale_lib->get_cart();
        if ($data['cart'] === [] && $lastSaleId > 0 && (time() - (int) ($this->session->get('last_completed_sale_at') ?? 0)) <= 60) {
            return $this->getReceipt($lastSaleId);
        }
        if ($requestToken !== '') {
            $this->session->set('last_completed_sale_token', $requestToken);
        }
        $this->response->setHeader('Server-Timing', 'pos_complete;dur=' . round((microtime(true) - $perfStart) * 1000, 1));

        $data['include_hsn']          = (bool) $this->config['include_hsn'];
        $time                         = time();
        $data['transaction_time']     = to_datetime($time);
        $data['transaction_date']     = to_date($time);
        $data['show_stock_locations'] = $this->stock_location->showLocations('sales');
        $data['comments']             = $this->sale_lib->get_comment();
        $employeeId                   = $this->employee->get_logged_in_employee_info()->person_id;
        $employeeInfo                 = $this->employee->get_info($employeeId);
        $data['employee']             = $employeeInfo->first_name . ' ' . mb_substr($employeeInfo->last_name, 0, 1);

        $data['company_info'] = implode("\n", [$this->config['address'], $this->config['phone']]);

        if ($this->config['account_number']) {
            $data['company_info'] .= "\n" . lang('Sales.account_number') . ': ' . $this->config['account_number'];
        }

        if ($this->config['tax_id'] !== '') {
            $data['company_info'] .= "\n" . lang('Sales.tax_id') . ': ' . $this->config['tax_id'];
        }

        $data['invoice_number_enabled'] = $this->sale_lib->is_invoice_mode();
        $data['cur_giftcard_value']     = $this->sale_lib->get_giftcard_remainder();
        $data['cur_rewards_value']      = $this->sale_lib->get_rewards_remainder();
        $data['print_after_sale']       = $this->session->get('sales_print_after_sale');
        $data['price_work_orders']      = $this->sale_lib->is_price_work_orders();
        $data['email_receipt']          = $this->sale_lib->is_email_receipt();
        $customerId                     = $this->sale_lib->get_customer();
        $invoiceNumber                  = $this->sale_lib->get_invoice_number();
        $data['invoice_number']         = $invoiceNumber;
        $workOrderNumber                = $this->sale_lib->get_work_order_number();
        $data['work_order_number']      = $workOrderNumber;
        $quoteNumber                    = $this->sale_lib->get_quote_number();
        $data['quote_number']           = $quoteNumber;
        $customerInfo                   = $this->_load_customer_data($customerId, $data);

        if (is_object($customerInfo)) {
            $data['customer_comments'] = $customerInfo->comments ?? '';
            $data['tax_id']            = $customerInfo->tax_id ?? '';
        }
        $taxDetails       = $this->tax_lib->get_taxes($data['cart']);    // TODO: Duplicated code
        $data['taxes']    = $taxDetails[0];
        $data['discount'] = $this->sale_lib->get_discount();
        $data['payments'] = $this->sale_lib->getPayments();

        // Returns 'subtotal', 'total', 'cash_total', 'payment_total', 'amount_due', 'cash_amount_due', 'payments_cover_total'
        $totals                       = $this->sale_lib->get_totals($taxDetails[0]);
        $data['subtotal']             = $totals['subtotal'];
        $data['total']                = $totals['total'];
        $data['payments_total']       = $totals['payment_total'];
        $data['payments_cover_total'] = $totals['payments_cover_total'];
        $data['cash_rounding']        = $this->session->get('cash_rounding');
        $data['cash_mode']            = $this->session->get('cash_mode');    // TODO: Duplicated code
        $data['prediscount_subtotal'] = $totals['prediscount_subtotal'];
        $data['cash_total']           = $totals['cash_total'];
        $data['non_cash_total']       = $totals['total'];
        $data['cash_amount_due']      = $totals['cash_amount_due'];
        $data['non_cash_amount_due']  = $totals['amount_due'];

        $hasCreditPayment = false;
        $paidTowardSale   = 0.0;

        foreach ($data['payments'] as $payment) {
            if (($payment['payment_type'] ?? '') === lang('Sales.due')) {
                $hasCreditPayment = true;

                continue;
            }

            if (($payment['cash_adjustment'] ?? CASH_ADJUSTMENT_FALSE) === CASH_ADJUSTMENT_FALSE) {
                $paidTowardSale += (float) ($payment['payment_amount'] ?? 0) - (float) ($payment['cash_refund'] ?? 0);
            }
        }

        $requestedCredit = max(0.0, (float) $totals['total'] - $paidTowardSale);
        if (($this->sale_lib->is_invoice_mode() || $hasCreditPayment) && $requestedCredit > 0) {
            $creditCustomer = $customerId > 0 ? $this->customer->getCreditInfo($customerId) : null;

            if ($creditCustomer === null) {
                $data['error'] = lang('Sales.credit_requires_customer');

                return $this->reload($data);
            }

            if ($creditCustomer->credit_limit !== null
                && (float) $creditCustomer->outstanding_balance + $requestedCredit > (float) $creditCustomer->credit_limit) {
                $data['error'] = lang('Sales.credit_limit_exceeded');

                return $this->reload($data);
            }
        }

        // Prevent negative total sales (fraud/theft vector) - returns can have negative totals for legitimate refunds
        if ($this->sale_lib->get_mode() !== 'return' && bccomp($totals['total'], '0') < 0) {
            $data['error'] = lang('Sales.negative_total_invalid');

            return $this->reload($data);
        }

        if (! $totals['payments_cover_total'] && ! $this->sale_lib->is_invoice_mode() && ! $this->sale_lib->is_quote_mode()) {
            $data['error'] = lang('Sales.amount_due_not_covered');

            return $this->reload($data);
        }

        if ($data['cash_mode']) {    // TODO: Convert this to ternary notation
            $data['amount_due'] = $totals['cash_amount_due'];
        } else {
            $data['amount_due'] = $totals['amount_due'];
        }

        $data['amount_change'] = $data['amount_due'] * -1;

        if ($data['amount_change'] > 0) {
            // Save cash refund to the cash payment transaction if found, if not then add as new Cash transaction

            if (array_key_exists(lang('Sales.cash'), $data['payments'])) {
                $data['payments'][lang('Sales.cash')]['cash_refund'] = $data['amount_change'];
            } else {
                $payment = [
                    lang('Sales.cash') => [
                        'payment_type'   => lang('Sales.cash'),
                        'payment_amount' => 0,
                        'cash_refund'    => $data['amount_change'],
                    ],
                ];

                $data['payments'] += $payment;
            }
        }

        $data['print_price_info'] = true;

        if ($this->sale_lib->is_invoice_mode()) {
            $invoiceFormat = $this->config['sales_invoice_format'];

            // Generate final invoice number (if using the invoice in sales by receipt mode then the invoice number can be manually entered or altered in some way
            if (! empty($invoiceFormat) && $invoiceNumber === null) {
                // The user can retain the default encoded format or can manually override it.  It still passes through the rendering step.
                $invoiceNumber = $this->token_lib->render($invoiceFormat);
            }

            if ($saleId === NEW_ENTRY && $this->sale->check_invoice_number_exists($invoiceNumber)) {
                $data['error'] = lang('Sales.invoice_number_duplicate', [$invoiceNumber]);

                return $this->reload($data);
            }
            $data['invoice_number'] = $invoiceNumber;
            $data['sale_status']    = COMPLETED;
            $saleType               = SALE_TYPE_INVOICE;

            $invoiceType = $this->config['invoice_type'];
            if (! Sale_lib::isValidInvoiceType($invoiceType)) {
                $invoiceType = 'invoice';
            }
            $invoiceView = $invoiceType;

            $data['sale_id_num'] = $this->sale->save_value($saleId, $data['sale_status'], $data['cart'], $customerId, $employeeId, $data['comments'], $invoiceNumber, $workOrderNumber, $quoteNumber, $saleType, $data['payments'], $data['dinner_table'], $taxDetails);
            $data['sale_id']     = 'POS ' . $data['sale_id_num'];

            // Resort and filter cart lines for printing
            $data['cart'] = $this->sale_lib->sortAndFilterCart($data['cart']);

            if ($data['sale_id_num'] === INSUFFICIENT_GIFTCARD_BALANCE) {
                $data['error_message'] = lang('Sales.insufficient_giftcard_balance');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === INSUFFICIENT_REWARD_POINTS) {
                $data['error_message'] = lang('Sales.insufficient_reward_points');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === CREDIT_LIMIT_EXCEEDED) {
                $data['error'] = lang('Sales.credit_limit_exceeded');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === NEW_ENTRY) {
                $data['error_message'] = lang('Sales.transaction_failed');

                return $this->reload($data);
            }
            $data['barcode'] = $this->barcode_lib->generate_receipt_barcode($data['sale_id']);
            $this->generate_delivery_note_number($data['sale_id_num']);
            $this->sale_lib->clear_all();

            return view('sales/' . $invoiceView, $data);
        }
        if ($this->sale_lib->is_work_order_mode()) {
            if (! ($data['price_work_orders'] === 1)) {
                $data['print_price_info'] = false;
            }

            $data['sales_work_order']        = lang('Sales.work_order');
            $data['work_order_number_label'] = lang('Sales.work_order_number');

            if ($workOrderNumber === null) {
                // Generate work order number
                $workOrderFormat = $this->config['work_order_format'];
                $workOrderNumber = $this->token_lib->render($workOrderFormat);
            }

            if ($saleId === NEW_ENTRY && $this->sale->check_work_order_number_exists($workOrderNumber)) {
                $data['error'] = lang('Sales.work_order_number_duplicate');

                return $this->reload($data);
            }
            $data['work_order_number'] = $workOrderNumber;
            $data['sale_status']       = SUSPENDED;
            $saleType                  = SALE_TYPE_WORK_ORDER;

            $data['sale_id_num'] = $this->sale->save_value($saleId, $data['sale_status'], $data['cart'], $customerId, $employeeId, $data['comments'], $invoiceNumber, $workOrderNumber, $quoteNumber, $saleType, $data['payments'], $data['dinner_table'], $taxDetails);

            if ($data['sale_id_num'] === INSUFFICIENT_GIFTCARD_BALANCE) {
                $data['error_message'] = lang('Sales.insufficient_giftcard_balance');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === INSUFFICIENT_REWARD_POINTS) {
                $data['error_message'] = lang('Sales.insufficient_reward_points');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === NEW_ENTRY) {
                $data['error_message'] = lang('Sales.transaction_failed');

                return $this->reload($data);
            }

            $this->sale_lib->set_suspended_id($data['sale_id_num']);

            $data['cart'] = $this->sale_lib->sortAndFilterCart($data['cart']);

            $data['barcode'] = null;

            $this->sale_lib->clear_all();

            return view('sales/work_order', $data);
        }
        if ($this->sale_lib->is_quote_mode()) {
            $data['sales_quote']        = lang('Sales.quote');
            $data['quote_number_label'] = lang('Sales.quote_number');

            if ($quoteNumber === null) {
                // Generate quote number
                $quoteFormat = $this->config['sales_quote_format'];
                $quoteNumber = $this->token_lib->render($quoteFormat);
            }

            if ($saleId === NEW_ENTRY && $this->sale->check_quote_number_exists($quoteNumber)) {
                $data['error'] = lang('Sales.quote_number_duplicate');

                return $this->reload($data);
            }
            $data['quote_number'] = $quoteNumber;
            $data['sale_status']  = SUSPENDED;
            $saleType             = SALE_TYPE_QUOTE;

            $quoteDetails = $this->quoteDetailsFromSession();

            $data['quote_expiry_date']          = $quoteDetails['quote_expiry_date'];
            $data['quote_reference']            = $quoteDetails['quote_reference'];
            $data['salesperson_id']             = $quoteDetails['salesperson_id'];
            $data['quote_payment_details']      = $quoteDetails['quote_payment_details'];
            $data['quote_terms_and_conditions'] = $quoteDetails['quote_terms_and_conditions'];

            $salespersonInfo     = $quoteDetails['salesperson_id'] !== null ? $this->employee->get_info($quoteDetails['salesperson_id']) : null;
            $data['salesperson'] = $salespersonInfo !== null ? trim($salespersonInfo->first_name . ' ' . $salespersonInfo->last_name) : '';
            $data['currency']    = $quoteDetails['currency_id'] !== null ? $this->currency->get_info($quoteDetails['currency_id']) : $this->currency->get_default();

            $data['sale_id_num'] = $this->sale->save_value($saleId ?? NEW_ENTRY, $data['sale_status'], $data['cart'], $customerId, $employeeId, $data['comments'], $invoiceNumber, $workOrderNumber, $quoteNumber, $saleType, $data['payments'], $data['dinner_table'], $taxDetails, $quoteDetails);

            if ($data['sale_id_num'] === INSUFFICIENT_GIFTCARD_BALANCE) {
                $data['error_message'] = lang('Sales.insufficient_giftcard_balance');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === INSUFFICIENT_REWARD_POINTS) {
                $data['error_message'] = lang('Sales.insufficient_reward_points');

                return $this->reload($data);
            }
            if ($data['sale_id_num'] === NEW_ENTRY) {
                $data['error_message'] = lang('Sales.transaction_failed');

                return $this->reload($data);
            }

            $this->sale_lib->set_suspended_id($data['sale_id_num']);

            $data['cart']    = $this->sale_lib->sortAndFilterCart($data['cart']);
            $data['barcode'] = null;

            $this->generate_delivery_note_number($data['sale_id_num']);
            $this->sale_lib->clear_all();

            return view('sales/quote', $data);
        }
        // Save the data to the sales table
        $data['sale_status'] = COMPLETED;
        if ($this->sale_lib->is_return_mode()) {
            $saleType = SALE_TYPE_RETURN;
        } else {
            $saleType = SALE_TYPE_POS;
        }

        $locationId  = $this->sale_lib->get_sale_location();
        $activeShift = $locationId === null ? null : model(RegisterShift::class)->getActive($employeeId, $locationId);

        if ($activeShift === null) {
            $data['error'] = lang('Sales.shift_required');

            return $this->reload($data);
        }

        $data['sale_id_num'] = $this->sale->save_value($saleId, $data['sale_status'], $data['cart'], $customerId, $employeeId, $data['comments'], $invoiceNumber, $workOrderNumber, $quoteNumber, $saleType, $data['payments'], $data['dinner_table'], $taxDetails);

        $data['sale_id'] = 'POS ' . $data['sale_id_num'];

        $data['cart'] = $this->sale_lib->sortAndFilterCart($data['cart']);

        if ($data['sale_id_num'] === INSUFFICIENT_GIFTCARD_BALANCE) {
            $data['error_message'] = lang('Sales.insufficient_giftcard_balance');

            return $this->reload($data);
        }
        if ($data['sale_id_num'] === INSUFFICIENT_REWARD_POINTS) {
            $data['error_message'] = lang('Sales.insufficient_reward_points');

            return $this->reload($data);
        }
        if ($data['sale_id_num'] === CREDIT_LIMIT_EXCEEDED) {
            $data['error'] = lang('Sales.credit_limit_exceeded');

            return $this->reload($data);
        }
        if ($data['sale_id_num'] === INSUFFICIENT_STOCK || $data['sale_id_num'] === INSUFFICIENT_DRAWER_CASH) {
            $data['error'] = $data['sale_id_num'] === INSUFFICIENT_STOCK
                ? lang('Sales.item_insufficient_of_stock')
                : 'The drawer has insufficient cash for this refund.';

            return $this->reload($data);
        }
        if ($data['sale_id_num'] === NEW_ENTRY) {
            $data['error_message'] = lang('Sales.transaction_failed');

            return $this->reload($data);
        }
        $data['barcode'] = $this->barcode_lib->generate_receipt_barcode($data['sale_id']);

        // Validate receipt template to prevent path traversal
        $receiptTemplate = $this->config['receipt_template'] ?? '';
        if (! Sale_lib::isValidReceiptTemplate($receiptTemplate)) {
            $receiptTemplate = 'receipt_default';
        }
        $data['receipt_template_view'] = $receiptTemplate;

        $this->sale_lib->clear_all();

        return view('sales/receipt', $data);
    }

    /**
     * Email PDF invoice to customer. Used in app/Views/sales/form.php, invoice.php, quote.php, tax_invoice.php and work_order.php
     *
     * @noinspection PhpUnused
     */
    public function getSendPdf(int $saleId, string $type = 'invoice'): ResponseInterface
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }

        $saleData = $this->_load_sale_data($saleId);

        $result  = false;
        $message = lang('Sales.invoice_no_email');

        if (! empty($saleData['customer_email'])) {
            $to      = $saleData['customer_email'];
            $number  = array_key_exists($type . '_number', $saleData) ? $saleData[$type . '_number'] : '';
            $subject = lang('Sales.' . $type) . ' ' . $number;

            $text   = $this->config['invoice_email_message'];
            $tokens = [
                new Token_invoice_sequence($number),
                new Token_invoice_count('POS ' . $saleData['sale_id']),
                new Token_customer((array) $saleData),
            ];
            $text                 = $this->token_lib->render($text, $tokens);
            $saleData['mimetype'] = $this->email_lib->getLogoMimeType();

            // Build img_tag for email views that need it (receipt_email.php)
            $saleData['img_tag'] = $this->email_lib->buildLogoImgTag();

            // Generate email attachment: invoice in PDF format
            $view = Services::renderer();
            $html = $view->setData($saleData)->render("sales/{$type}_email", $saleData);

            // Load PDF helper
            helper(['dompdf', 'file']);
            $filename = sys_get_temp_dir() . '/' . lang('Sales.' . $type) . '-' . str_replace('/', '-', $number) . '.pdf';
            if (file_put_contents($filename, create_pdf($html)) !== false) {
                $result = $this->email_lib->sendEmail($to, $subject, $text, $filename);
            }

            $message = lang($result ? 'Sales.' . $type . '_sent' : 'Sales.' . $type . '_unsent') . ' ' . $to;
        }

        return $this->response->setJSON(['success' => $result, 'message' => $message, 'id' => $saleId]);
    }

    public function getPdf(int $saleId, string $type = 'invoice'): ResponseInterface
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }

        $allowedTypes = ['quote', 'invoice', 'tax_invoice', 'work_order', 'delivery_note'];
        if (! in_array($type, $allowedTypes, true)) {
            $type = 'invoice';
        }

        $saleData = $this->_load_sale_data($saleId);
        if ($type === 'delivery_note' && empty($saleData['delivery_note_number'])) {
            $this->generate_delivery_note_number($saleId);
            $saleData = $this->_load_sale_data($saleId);
        }

        helper('dompdf');
        $doc      = EnterpriseDocumentBuilder::fromSale($type, $saleData, $this->config);
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: ($type . '-' . $saleId))) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    /**
     * Emails sales receipt to customer. Used in app/Views/sales/receipt.php
     *
     * @noinspection PhpUnused
     */
    public function getSendReceipt(int $saleId): ResponseInterface
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }

        $saleData = $this->_load_sale_data($saleId);

        $result  = false;
        $message = lang('Sales.receipt_no_email');

        if (! empty($saleData['customer_email'])) {
            $saleData['barcode'] = $this->barcode_lib->generate_receipt_barcode($saleData['sale_id']);
            $saleData['img_tag'] = $this->email_lib->buildLogoImgTag();

            $to      = $saleData['customer_email'];
            $subject = lang('Sales.receipt');

            $view = Services::renderer();
            $text = $view->setData($saleData)->render('sales/receipt_email');

            $result = $this->email_lib->sendEmail($to, $subject, $text);

            $message = lang($result ? 'Sales.receipt_sent' : 'Sales.receipt_unsent') . ' ' . $to;
        }

        return $this->response->setJSON(['success' => $result, 'message' => $message, 'id' => $saleId]);
    }

    private function _load_customer_data(int $customer_id, array &$data, bool $stats = false): array|stdClass|string|null    // TODO: Hungarian notation
    {
        $customer_info = '';

        if ($customer_id !== NEW_ENTRY) {
            $customer_info       = $this->customer->get_info($customer_id);
            $data['customer_id'] = $customer_id;

            if (! empty($customer_info->company_name)) {
                $data['customer'] = $customer_info->company_name;
            } else {
                $data['customer'] = $customer_info->first_name . ' ' . $customer_info->last_name;
            }

            $data['first_name']       = $customer_info->first_name;
            $data['last_name']        = $customer_info->last_name;
            $data['customer_email']   = $customer_info->email;
            $data['customer_address'] = $customer_info->address_1;

            if (! empty($customer_info->zip) || ! empty($customer_info->city)) {
                $data['customer_location'] = $customer_info->zip . ' ' . $customer_info->city . "\n" . $customer_info->state;
            } else {
                $data['customer_location'] = '';
            }

            $data['customer_account_number'] = $customer_info->account_number;
            $data['customer_discount']       = $customer_info->discount;
            $data['customer_discount_type']  = $customer_info->discount_type;
            $package_id                      = $this->customer->get_info($customer_id)->package_id;

            if ($package_id !== null) {
                $package_name                             = $this->customer_rewards->get_name($package_id);
                $points                                   = $this->customer->get_info($customer_id)->points;
                $data['customer_rewards']['package_id']   = $package_id;
                $data['customer_rewards']['points']       = empty($points) ? 0 : $points;
                $data['customer_rewards']['package_name'] = $package_name;
            }

            if ($stats) {
                $cust_stats             = $this->customer->get_stats($customer_id);
                $data['customer_total'] = empty($cust_stats) ? 0 : $cust_stats->total;
            }

            $data['customer_info'] = implode("\n", [
                $data['customer'],
                $data['customer_address'],
                $data['customer_location'],
            ]);

            if ($data['customer_account_number']) {
                $data['customer_info'] .= "\n" . lang('Sales.account_number') . ': ' . $data['customer_account_number'];
            }

            if ($customer_info->tax_id !== '') {
                $data['customer_info'] .= "\n" . lang('Sales.tax_id') . ': ' . $customer_info->tax_id;
            }
            $data['tax_id'] = $customer_info->tax_id;
        }

        return $customer_info;
    }

    private function requireSaleLocation(): int
    {
        $locationId = (int) $this->sale_lib->get_sale_location();
        if ($locationId > 0 && $this->stock_location->is_allowed_location($locationId, 'sales')) {
            return $locationId;
        }

        $locationId = $this->stock_location->getDefaultLocationId('sales');
        if ($locationId === null) {
            throw new RedirectException('no_access/sales/sales');
        }

        $this->sale_lib->set_sale_location($locationId);

        return $locationId;
    }

    private function _load_sale_data(int $saleId): array
    {
        $sessionData = $this->session->get();
        try {
            return $this->buildSaleDocumentData($saleId);
        } finally {
            $changed = $this->session->get();
            $this->session->remove(array_keys(array_diff_key($changed, $sessionData)));
            $this->session->set($sessionData);
        }
    }

    private function buildSaleDocumentData(int $sale_id): array    // TODO: Hungarian notation
    {
        if (! $this->sale->exists((int) $sale_id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $this->sale_lib->clear_all();
        $cash_rounding         = $this->sale_lib->reset_cash_rounding();
        $data['cash_rounding'] = $cash_rounding;

        $sale_info = $this->sale->get_info($sale_id)->getRowArray();
        $this->sale_lib->copy_entire_sale($sale_id);
        $data                          = [];
        $data['cart']                  = $this->sale_lib->get_cart();
        $data['payments']              = $this->sale_lib->getPayments();
        $data['selected_payment_type'] = $this->sale_lib->get_payment_type();

        $tax_details                  = $this->tax_lib->get_taxes($data['cart'], $sale_id);
        $data['taxes']                = $this->sale->get_sales_taxes($sale_id);
        $data['discount']             = $this->sale_lib->get_discount();
        $data['transaction_time']     = to_datetime(strtotime($sale_info['sale_time']));
        $data['transaction_date']     = to_date(strtotime($sale_info['sale_time']));
        $data['show_stock_locations'] = $this->stock_location->showLocations('sales');

        $data['include_hsn'] = (bool) $this->config['include_hsn'];

        // Returns 'subtotal', 'total', 'cash_total', 'payment_total', 'amount_due', 'cash_amount_due', 'payments_cover_total'
        $totals = $this->sale_lib->get_totals($tax_details[0]);
        $this->session->set('cash_adjustment_amount', $totals['cash_adjustment_amount']);
        $data['subtotal']             = $totals['subtotal'];
        $data['payments_total']       = $totals['payment_total'];
        $data['payments_cover_total'] = $totals['payments_cover_total'];
        $data['cash_mode']            = $this->session->get('cash_mode');    // TODO: Duplicated code.
        $data['prediscount_subtotal'] = $totals['prediscount_subtotal'];
        $data['cash_total']           = $totals['cash_total'];
        $data['non_cash_total']       = $totals['total'];
        $data['cash_amount_due']      = $totals['cash_amount_due'];
        $data['non_cash_amount_due']  = $totals['amount_due'];

        if ($data['cash_mode'] && ($data['selected_payment_type'] === lang('Sales.cash') || $data['payments_total'] > 0)) {
            $data['total']      = $totals['cash_total'];
            $data['amount_due'] = $totals['cash_amount_due'];
        } else {
            $data['total']      = $totals['total'];
            $data['amount_due'] = $totals['amount_due'];
        }

        $data['amount_change'] = $data['amount_due'] * -1;

        $employee_info    = $this->employee->get_info($this->sale_lib->get_employee());
        $data['employee'] = $employee_info->first_name . ' ' . mb_substr($employee_info->last_name, 0, 1);
        $this->_load_customer_data($this->sale_lib->get_customer(), $data);

        $data['sale_id_num']    = $sale_id;
        $data['sale_id']        = 'POS ' . $sale_id;
        $data['comments']       = $sale_info['comment'];
        $data['invoice_number'] = $sale_info['invoice_number'];
        $data['quote_number']   = $sale_info['quote_number'];
        $data['sale_status']    = $sale_info['sale_status'];

        $quoteDetails = $this->sale->get_quote_details($sale_id);

        $data['quote_expiry_date']          = $quoteDetails['quote_expiry_date'];
        $data['quote_reference']            = $quoteDetails['quote_reference'];
        $data['salesperson_id']             = $quoteDetails['salesperson_id'] !== null ? (int) $quoteDetails['salesperson_id'] : null;
        $data['quote_payment_details']      = $quoteDetails['quote_payment_details'] ?: (string) ($this->config['quote_payment_details'] ?? '');
        $data['quote_terms_and_conditions'] = $quoteDetails['quote_terms_and_conditions'] ?: (string) ($this->config['quote_terms_and_conditions'] ?? '');
        $data['currency']                   = $quoteDetails['currency_id'] !== null ? $this->currency->get_info((int) $quoteDetails['currency_id']) : $this->currency->get_default();

        $salespersonInfo     = $data['salesperson_id'] !== null ? $this->employee->get_info($data['salesperson_id']) : null;
        $data['salesperson'] = $salespersonInfo !== null ? trim($salespersonInfo->first_name . ' ' . $salespersonInfo->last_name) : '';

        $data['company_info'] = implode("\n", [$this->config['address'], $this->config['phone']]);    // TODO: Duplicated code.

        if ($this->config['account_number']) {
            $data['company_info'] .= "\n" . lang('Sales.account_number') . ': ' . $this->config['account_number'];
        }
        if ($this->config['tax_id'] !== '') {
            $data['company_info'] .= "\n" . lang('Sales.tax_id') . ': ' . $this->config['tax_id'];
        }

        $data['barcode']           = $this->barcode_lib->generate_receipt_barcode($data['sale_id']);
        $data['print_after_sale']  = false;
        $data['price_work_orders'] = false;

        if ($this->sale_lib->get_mode() === 'sale_invoice') {    // TODO: Duplicated code.
            $data['mode_label']        = lang('Sales.invoice');
            $data['customer_required'] = lang('Sales.customer_required');
        } elseif ($this->sale_lib->get_mode() === 'sale_quote') {
            $data['mode_label']        = lang('Sales.quote');
            $data['customer_required'] = lang('Sales.customer_required');
        } elseif ($this->sale_lib->get_mode() === 'sale_work_order') {
            $data['mode_label']        = lang('Sales.work_order');
            $data['customer_required'] = lang('Sales.customer_required');
        } elseif ($this->sale_lib->get_mode() === 'return') {
            $data['mode_label']        = lang('Sales.return');
            $data['customer_required'] = lang('Sales.customer_optional');
        } else {
            $data['mode_label']        = lang('Sales.receipt');
            $data['customer_required'] = lang('Sales.customer_optional');
        }

        $invoice_type = $this->config['invoice_type'];
        if (! Sale_lib::isValidInvoiceType($invoice_type)) {
            $invoice_type = 'invoice';
        }
        $data['invoice_view'] = $invoice_type;

        // Validate receipt template to prevent path traversal
        $receipt_template = $this->config['receipt_template'] ?? '';
        if (! Sale_lib::isValidReceiptTemplate($receipt_template)) {
            $receipt_template = 'receipt_default';
        }
        $data['receipt_template_view'] = $receipt_template;

        return $data;
    }

    /**
     * Builds the quotation detail payload from the register session.
     */
    private function quoteDetailsFromSession(): array
    {
        return [
            'quote_expiry_date'          => $this->sale_lib->get_quote_expiry_date(),
            'quote_reference'            => $this->sale_lib->get_quote_reference(),
            'salesperson_id'             => $this->sale_lib->get_salesperson_id(),
            'currency_id'                => $this->sale_lib->get_currency_id(),
            'quote_payment_details'      => $this->sale_lib->get_quote_payment_details(),
            'quote_terms_and_conditions' => $this->sale_lib->get_quote_terms_and_conditions(),
        ];
    }

    /**
     * @return void
     */
    private function reload(array $data = []): ResponseInterface|string
    {
        $sale_id = $this->session->get('sale_id');    // TODO: This variable is never used

        if ($sale_id === '') {
            $sale_id = NEW_ENTRY;
            $this->session->set('sale_id', NEW_ENTRY);
        }
        $cash_rounding = $this->sale_lib->reset_cash_rounding();

        // cash_rounding indicates only that the site is configured for cash rounding
        $data['cash_rounding'] = $cash_rounding;

        $data['cart']  = $this->sale_lib->get_cart();
        $customer_info = $this->_load_customer_data($this->sale_lib->get_customer(), $data, true);

        $data['modes']                  = $this->sale_lib->get_register_mode_options();
        $data['mode']                   = $this->sale_lib->get_mode();
        $data['selected_table']         = $this->sale_lib->get_dinner_table();
        $data['empty_tables']           = $this->sale_lib->get_empty_tables($data['selected_table']);
        $data['stock_locations']        = $this->stock_location->get_allowed_locations('sales');
        $data['stock_location']         = $this->sale_lib->get_sale_location();
        $data['tax_exclusive_subtotal'] = $this->sale_lib->get_subtotal(true, true);
        $tax_details                    = $this->tax_lib->get_taxes($data['cart']);    // TODO: Duplicated code.
        $data['taxes']                  = $tax_details[0];
        $data['discount']               = $this->sale_lib->get_discount();
        $data['payments']               = $this->sale_lib->getPayments();

        // Returns 'subtotal', 'total', 'cash_total', 'payment_total', 'amount_due', 'cash_amount_due', 'payments_cover_total'
        $totals = $this->sale_lib->get_totals($tax_details[0]);

        $data['item_count']           = $totals['item_count'];
        $data['total_units']          = $totals['total_units'];
        $data['subtotal']             = $totals['subtotal'];
        $data['total']                = $totals['total'];
        $data['payments_total']       = $totals['payment_total'];
        $data['payments_cover_total'] = $totals['payments_cover_total'];

        // cash_mode indicates whether this sale is going to be processed using cash_rounding
        $cash_mode                    = $this->session->get('cash_mode');
        $data['cash_mode']            = $cash_mode;
        $data['prediscount_subtotal'] = $totals['prediscount_subtotal'];    // TODO: Duplicated code.
        $data['cash_total']           = $totals['cash_total'];
        $data['non_cash_total']       = $totals['total'];
        $data['cash_amount_due']      = $totals['cash_amount_due'];
        $data['non_cash_amount_due']  = $totals['amount_due'];

        $data['selected_payment_type'] = $this->sale_lib->get_payment_type();

        if ($data['cash_mode'] && ($data['selected_payment_type'] === lang('Sales.cash') || $data['payments_total'] > 0)) {
            $data['total']      = $totals['cash_total'];
            $data['amount_due'] = $totals['cash_amount_due'];
        } else {
            $data['total']      = $totals['total'];
            $data['amount_due'] = $totals['amount_due'];
        }

        $data['amount_change'] = $data['amount_due'] * -1;

        $data['comment']       = $this->sale_lib->get_comment();
        $data['email_receipt'] = $this->sale_lib->is_email_receipt();

        if ($customer_info && $this->config['customer_reward_enable']) {
            $data['payment_options'] = $this->sale->get_payment_options(true, true);
        } else {
            $data['payment_options'] = $this->sale->get_payment_options();
        }

        $data['reference_code_payment_types'] = get_reference_code_payment_types();

        $data['itemsModuleAllowed'] = $this->employee->has_grant('items', $this->employee->get_logged_in_employee_info()->person_id);
        $data['changePrice']        = $this->employee->has_grant('sales_change_price', $this->employee->get_logged_in_employee_info()->person_id);

        $temp_invoice_number = $this->sale_lib->get_invoice_number();
        $invoice_format      = $this->config['sales_invoice_format'];

        if ($temp_invoice_number === null || $temp_invoice_number === '') {
            $temp_invoice_number = $this->token_lib->render($invoice_format, [], false);
        }

        $data['invoice_number'] = $temp_invoice_number;

        $data['print_after_sale']  = $this->sale_lib->is_print_after_sale();
        $data['price_work_orders'] = $this->sale_lib->is_price_work_orders();

        $data['pos_mode'] = $data['mode'] === 'sale' || $data['mode'] === 'return';

        $data['quote_number']      = $this->sale_lib->get_quote_number();
        $data['work_order_number'] = $this->sale_lib->get_work_order_number();
        $data['keyboardShortcuts'] = $this->sale_lib->getKeyShortcuts();

        $data['quote_expiry_date']          = $this->sale_lib->get_quote_expiry_date();
        $data['quote_reference']            = $this->sale_lib->get_quote_reference();
        $data['salesperson_id']             = $this->sale_lib->get_salesperson_id();
        $data['currency_id']                = $this->sale_lib->get_currency_id();
        $data['quote_payment_details']      = $this->sale_lib->get_quote_payment_details();
        $data['quote_terms_and_conditions'] = $this->sale_lib->get_quote_terms_and_conditions();
        $data['currencies']                 = $this->currency->get_all()->getResultArray();
        $data['employees']                  = $this->employee->get_all()->getResultArray();

        // TODO: the if/else set below should be converted to a switch
        if ($this->sale_lib->get_mode() === 'sale_invoice') {    // TODO: Duplicated code.
            $data['mode_label']        = lang('Sales.invoice');
            $data['customer_required'] = lang('Sales.customer_required');
        } elseif ($this->sale_lib->get_mode() === 'sale_quote') {
            $data['mode_label']        = lang('Sales.quote');
            $data['customer_required'] = lang('Sales.customer_required');
        } elseif ($this->sale_lib->get_mode() === 'sale_work_order') {
            $data['mode_label']        = lang('Sales.work_order');
            $data['customer_required'] = lang('Sales.customer_required');
        } elseif ($this->sale_lib->get_mode() === 'return') {
            $data['mode_label']        = lang('Sales.return');
            $data['customer_required'] = lang('Sales.customer_optional');
        } else {
            $data['mode_label']        = lang('Sales.receipt');
            $data['customer_required'] = lang('Sales.customer_optional');
        }

        if ($data['mode'] === 'return') {
            return view('sales/return_register', $data);
        }

        return view('sales/register', $data);
    }

    /**
     * Load the sales receipt for a sale. Used in app/Views/sales/form.php
     *
     * @return string
     *
     * @noinspection PhpUnused
     */
    public function getReceipt(int $saleId): ResponseInterface|string
    {
        $personId = (int) $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)
            && ! $this->sale->canPrintOwnReceipt($saleId, $personId, array_keys($this->stock_location->get_allowed_locations('sales')))
        ) {
            return redirect()->to('no_access/index/sales/reports_sales');
        }

        $this->response->setHeader('Cache-Control', 'no-store, private');
        $data = $this->_load_sale_data($saleId);
        return view('sales/receipt', $data);
    }

    /**
     * Loads the sales invoice for a sale. Used in app/Views/sales/form.php
     *
     * @return string
     *
     * @noinspection PhpUnused
     */
    public function getInvoice(int $saleId): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }

        $data = $this->_load_sale_data($saleId);
        if (empty($data['invoice_number'])) {
            $invoiceFormat   = $this->config['sales_invoice_format'] ?: 'INV-%Y-{ISEQ:5}';
            $generatedNumber = $this->token_lib->render($invoiceFormat);
            if (empty($generatedNumber) || $this->sale->check_invoice_number_exists($generatedNumber, (string) $saleId)) {
                $generatedNumber = 'INV-' . date('Y') . '-' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT);
            }
            $this->sale->update($saleId, ['invoice_number' => $generatedNumber]);
            $data['invoice_number'] = $generatedNumber;
        }
        return view('sales/' . $data['invoice_view'], $data);
    }

    public function getQuote(int $saleId): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }

        $data = $this->_load_sale_data($saleId);
        if (empty($data['quote_number'])) {
            $data['quote_number'] = 'QTN-' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT);
        }
        return view('sales/quote', $data);
    }

    /**
     * Loads / generates the delivery note for an existing sale. Used after an invoice or quote is created.
     *
     * @return string
     *
     * @noinspection PhpUnused
     */
    public function getDeliveryNote(int $saleId): ResponseInterface|string
    {
        if (! $this->sale->exists((int) $saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }

        $data = $this->_load_sale_data($saleId);
        if (empty($data['delivery_note_number'])) {
            $deliveryNoteFormat = $this->config['sales_delivery_note_format'] ?: 'DN-%Y-{DSEQ:5}';
            $generatedNumber    = $this->token_lib->render($deliveryNoteFormat);
            if (empty($generatedNumber) || $this->sale->check_delivery_note_number_exists($generatedNumber, (string) $saleId)) {
                $generatedNumber = 'DN-' . date('Y') . '-' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT);
            }
            $this->sale->update($saleId, ['delivery_note_number' => $generatedNumber]);
            $data['delivery_note_number'] = $generatedNumber;
        }
        return view('sales/delivery_note', $data);
    }

    /**
     * Auto-generates a delivery note number for a completed invoice or quote sale.
     */
    private function generate_delivery_note_number(int $saleId): void
    {
        $saleInfo = $this->sale->get_info($saleId)->getRowArray();
        if (! empty($saleInfo['delivery_note_number'])) {
            return;
        }

        $deliveryNoteFormat = $this->config['sales_delivery_note_format'] ?: 'DN-%Y-{DSEQ:5}';
        $generatedNumber    = $this->token_lib->render($deliveryNoteFormat);
        if (empty($generatedNumber) || $this->sale->check_delivery_note_number_exists($generatedNumber, (string) $saleId)) {
            $generatedNumber = 'DN-' . date('Y') . '-' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT);
        }
        $this->sale->update($saleId, ['delivery_note_number' => $generatedNumber]);
    }

    /**
     * Edits an existing sale or work order. Used in app/Views/sales/form.php
     *
     * @return string
     *
     * @throws ReflectionException
     */
    public function getEdit(int $saleId): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return redirect()->to('no_access/sales/reports_sales');
        }

        $data = [];

        $saleInfo                       = $this->sale->get_info($saleId)->getRowArray();
        $data['selected_customer_id']   = $saleInfo['customer_id'];
        $data['selected_customer_name'] = $saleInfo['customer_name'];
        $employeeInfo                   = $this->employee->get_info($saleInfo['employee_id']);
        $data['selected_employee_id']   = $saleInfo['employee_id'];
        $data['selected_employee_name'] = $employeeInfo->first_name . ' ' . $employeeInfo->last_name;
        $data['sale_info']              = $saleInfo;
        $balanceDue                     = round($saleInfo['amount_due'] - $saleInfo['amount_tendered'] + $saleInfo['cash_refund'], totals_decimals(), PHP_ROUND_HALF_UP);

        if (! $this->sale_lib->reset_cash_rounding() && $balanceDue < 0) {
            $balanceDue = 0;
        }

        $data['payments'] = [];

        foreach ($this->sale->get_sale_payments($saleId)->getResult() as $payment) {
            foreach (get_object_vars($payment) as $property => $value) {
                $payment->{$property} = $value;
            }
            $data['payments'][] = $payment;
        }

        $data['payment_type_new']   = PAYMENT_TYPE_UNASSIGNED;
        $data['payment_amount_new'] = $balanceDue;

        $data['balance_due'] = $balanceDue !== 0;

        // Don't allow gift card to be a payment option in a sale transaction edit because it's a complex change
        $paymentOptions = $this->sale->get_payment_options(false);

        if ($this->sale_lib->reset_cash_rounding()) {
            $paymentOptions[lang('Sales.cash_adjustment')] = lang('Sales.cash_adjustment');
        }

        $data['payment_options']              = $paymentOptions;
        $data['reference_code_payment_types'] = get_reference_code_payment_types();

        // Set up a slightly modified list of payment types for new payment entry
        $paymentOptions['--'] = lang('Common.none_selected_text');

        $data['new_payment_options'] = $paymentOptions;

        return view('sales/form', $data);
    }

    /**
     * @throws ReflectionException
     */
    public function postDelete(int $sale_id = NEW_ENTRY, bool $update_inventory = true): ResponseInterface
    {
        $employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        $has_grant   = $this->employee->has_grant('sales_delete', $employee_id);

        if (! $has_grant) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }
        $sale_ids = $sale_id === NEW_ENTRY ? $this->request->getPost('ids', FILTER_SANITIZE_NUMBER_INT) : [$sale_id];

        if ($this->sale->delete_list($sale_ids, $employee_id, $update_inventory)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Sales.successfully_deleted') . ' ' . count($sale_ids) . ' ' . lang('Sales.one_or_multiple'),
                'ids'     => $sale_ids,
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Sales.unsuccessfully_deleted')]);
    }

    public function restore(int $sale_id = NEW_ENTRY, bool $update_inventory = true): ResponseInterface
    {
        $employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        $has_grant   = $this->employee->has_grant('sales_delete', $employee_id);

        if (! $has_grant) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }
        $sale_ids = $sale_id === NEW_ENTRY ? $this->request->getPost('ids', FILTER_SANITIZE_NUMBER_INT) : [$sale_id];

        if ($this->sale->restore_list($sale_ids, $employee_id, $update_inventory)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Sales.successfully_restored') . ' ' . count($sale_ids) . ' ' . lang('Sales.one_or_multiple'),
                'ids'     => $sale_ids,
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Sales.unsuccessfully_restored')]);
    }

    /**
     * This saves the sale from the update sale view (sales/form).
     * It only updates the sales table and payments.
     *
     * @throws ReflectionException
     */
    public function postSave(int $saleId = NEW_ENTRY): ResponseInterface
    {
        if (! $this->sale->exists($saleId)) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => lang('Common.record_not_found')]);
        }

        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }

        $newdate       = $this->request->getPost('date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $employeeId    = $this->employee->get_logged_in_employee_info()->person_id;
        $inventory     = model(Inventory::class);
        $dateFormatter = date_create_from_format($this->config['dateformat'] . ' ' . $this->config['timeformat'], (string) $newdate);
        if ($dateFormatter === false) {
            $existingSale = $this->sale->get_info($saleId)->getRowArray();
            $saleTime     = ! empty($existingSale['sale_time']) ? (string) $existingSale['sale_time'] : date('Y-m-d H:i:s');
        } else {
            $saleTime = $dateFormatter->format('Y-m-d H:i:s');
        }

        $saleData = [
            'sale_time'      => $saleTime,
            'customer_id'    => $this->request->getPost('customer_id') !== '' ? $this->request->getPost('customer_id', FILTER_SANITIZE_NUMBER_INT) : null,
            'employee_id'    => $this->request->getPost('employee_id') !== '' ? $this->request->getPost('employee_id', FILTER_SANITIZE_NUMBER_INT) : null,
            'comment'        => $this->request->getPost('comment', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'invoice_number' => $this->request->getPost('invoice_number') !== '' ? $this->request->getPost('invoice_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS) : null,
        ];

        // Validate reference_code for the new payment if applicable
        $paymentTypeNewCheck   = $this->request->getPost('payment_type_new', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $paymentAmountNewCheck = $this->request->getPost('payment_amount_new');
        if ($paymentTypeNewCheck !== PAYMENT_TYPE_UNASSIGNED && ! empty($paymentAmountNewCheck)
            && in_array($paymentTypeNewCheck, get_reference_code_payment_types(), true)) {
            $min   = (int) ($this->config['payment_reference_code_min'] ?? 3);
            $max   = (int) ($this->config['payment_reference_code_max'] ?? 40);
            $rules = [
                'reference_code_new' => "trim|required|alpha_numeric|min_length[{$min}]|max_length[{$max}]",
            ];
            $messages = [
                'reference_code_new' => [
                    'required'      => lang('Sales.must_enter_reference_code'),
                    'alpha_numeric' => lang('Sales.reference_code_invalid_characters'),
                    'min_length'    => lang('Sales.reference_code_length_error'),
                    'max_length'    => lang('Sales.reference_code_length_error'),
                ],
            ];
            if (! $this->validate($rules, $messages)) {
                $errors = $this->validator->getErrors();

                return $this->response->setJSON(['success' => false, 'message' => reset($errors), 'id' => $saleId]);
            }
        }

        // In order to maintain tradition the only element that can change on prior payments is the payment type
        $amountTendered   = 0;
        $numberOfPayments = $this->request->getPost('number_of_payments', FILTER_SANITIZE_NUMBER_INT);

        for ($i = 0; $i < $numberOfPayments; $i++) {
            $paymentId     = $this->request->getPost("payment_id_{$i}", FILTER_SANITIZE_NUMBER_INT);
            $paymentType   = $this->request->getPost("payment_type_{$i}", FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $paymentAmount = parse_decimals($this->request->getPost("payment_amount_{$i}"));
            $refundType    = $this->request->getPost("refund_type_{$i}", FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $cashRefund    = parse_decimals($this->request->getPost("refund_amount_{$i}"));
            $referenceCode = $this->request->getPost("reference_code_{$i}", FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: null;

            $cashAdjustment = $paymentType === lang('Sales.cash_adjustment') ? CASH_ADJUSTMENT_TRUE : CASH_ADJUSTMENT_FALSE;

            if (! $cashAdjustment) {
                $amountTendered += $paymentAmount - $cashRefund;
            }

            // Non-cash positive refund amounts
            if (empty(strstr($refundType, lang('Sales.cash'))) && $cashRefund > 0) {    // TODO: This if and the one below can be combined.
                // Change it to be a new negative payment (a "non-cash refund")
                $paymentType = $refundType;
                $paymentAmount -= $cashRefund;
                $cashRefund = 0.00;
            }

            $saleData['payments'][] = [
                'payment_id'      => $paymentId,
                'payment_type'    => $paymentType,
                'payment_amount'  => $paymentAmount,
                'cash_refund'     => $cashRefund,
                'cash_adjustment' => $cashAdjustment,
                'employee_id'     => $employeeId,
                'reference_code'  => $referenceCode,
            ];
        }

        $paymentId        = NEW_ENTRY;
        $paymentAmountNew = $this->request->getPost('payment_amount_new');
        $paymentType      = $this->request->getPost('payment_type_new', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $referenceCodeNew = $this->request->getPost('reference_code_new', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '';

        if ($paymentType !== PAYMENT_TYPE_UNASSIGNED && $paymentAmountNew !== null && trim((string) $paymentAmountNew) !== '') {
            $paymentAmount = parse_decimals((string) $paymentAmountNew);
            if ($paymentAmount !== false && (float) $paymentAmount > 0) {
                $paymentAmount = (float) $paymentAmount;
                $cashRefund    = 0;
                if ($paymentType === lang('Sales.cash_adjustment')) {
                    $cashAdjustment = CASH_ADJUSTMENT_TRUE;
                } else {
                    $cashAdjustment = CASH_ADJUSTMENT_FALSE;
                    $amountTendered += $paymentAmount;
                    $saleInfo = $this->sale->get_info($saleId)->getRowArray();

                    if ($amountTendered > (float) $saleInfo['amount_due']) {
                        $cashRefund = $amountTendered - (float) $saleInfo['amount_due'];
                    }
                }

                $saleData['payments'][] = [
                    'payment_id'      => $paymentId,
                    'payment_type'    => $paymentType,
                    'payment_amount'  => $paymentAmount,
                    'cash_refund'     => $cashRefund,
                    'cash_adjustment' => $cashAdjustment,
                    'employee_id'     => $employeeId,
                    'reference_code'  => $referenceCodeNew,
                ];
            }
        }

        $inventory->update('POS ' . $saleId, ['trans_date' => $saleTime]);    // TODO: Reflection Exception
        if ($this->sale->update($saleId, $saleData)) {
            return $this->response->setJSON(['success' => true, 'message' => lang('Sales.successfully_updated'), 'id' => $saleId]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Sales.unsuccessfully_updated'), 'id' => $saleId]);
    }

    /**
     * This is used to cancel a suspended pos sale, quote.
     * Completed sales (POS Sales or Invoiced Sales) can not be removed from the system
     * Work orders can be canceled but are not physically removed from the sales history.
     * Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     *
     * @throws ReflectionException
     * @noinspection PhpUnused
     */
    public function postCancel(): ResponseInterface|string
    {
        $sale_id = $this->sale_lib->get_sale_id();
        if ($sale_id !== NEW_ENTRY && $sale_id !== '') {
            $sale_type = $this->sale_lib->getSaleType();

            if ($this->config['dinner_table_enable']) {
                $dinner_table = $this->sale_lib->get_dinner_table();
                $this->dinner_table->release($dinner_table);
            }

            if ($sale_type === SALE_TYPE_WORK_ORDER) {
                $this->sale->update_sale_status($sale_id, CANCELED);
            } else {
                $this->sale->delete($sale_id);
                $this->session->set('sale_id', NEW_ENTRY);
            }
        } else {
            $this->sale_lib->remove_temp_items();
        }

        $this->sale_lib->clear_all();

        return $this->reload();
    }

    /**
     * Discards the suspended sale. Used in app/Views/sales/quote.php
     *
     * @return ResponseInterface
     *
     * @noinspection PhpUnused
     */
    public function getDiscardSuspendedSale(): ResponseInterface|string
    {
        $suspended_id = $this->sale_lib->get_suspended_id();
        $this->sale_lib->clear_all();
        $this->sale->delete_suspended_sale($suspended_id);

        return $this->reload();
    }

    /**
     * Suspend the current sale.
     * If the current sale is already suspended then update the existing suspended sale otherwise create
     * it as a new suspended sale. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postSuspend(): ResponseInterface|string
    {
        $sale_id           = $this->sale_lib->get_sale_id();
        $dinner_table      = $this->sale_lib->get_dinner_table();
        $cart              = $this->sale_lib->get_cart();
        $payments          = $this->sale_lib->getPayments();
        $employee_id       = $this->employee->get_logged_in_employee_info()->person_id;
        $customer_id       = $this->sale_lib->get_customer();
        $invoice_number    = $this->sale_lib->get_invoice_number();
        $work_order_number = $this->sale_lib->get_work_order_number();
        $quote_number      = $this->sale_lib->get_quote_number();
        $sale_type         = $this->sale_lib->getSaleType();

        if ($sale_type === '') {
            $sale_type = SALE_TYPE_POS;
        }

        $comment     = $this->sale_lib->get_comment();
        $sale_status = SUSPENDED;

        $data        = [];
        $sales_taxes = [[], []];

        $quoteDetails = $sale_type === SALE_TYPE_QUOTE ? $this->quoteDetailsFromSession() : [];

        $saleIdNum = $this->sale->save_value($sale_id, $sale_status, $cart, $customer_id, $employee_id, $comment, $invoice_number, $work_order_number, $quote_number, $sale_type, $payments, $dinner_table, $sales_taxes, $quoteDetails);

        if ($saleIdNum === INSUFFICIENT_GIFTCARD_BALANCE) {
            $data['error'] = lang('Sales.insufficient_giftcard_balance');
        } elseif ($saleIdNum === INSUFFICIENT_REWARD_POINTS) {
            $data['error'] = lang('Sales.insufficient_reward_points');
        } elseif ($saleIdNum === NEW_ENTRY) {
            $data['error'] = lang('Sales.unsuccessfully_suspended_sale');
            $this->sale_lib->clear_all();
        } else {
            $data['success'] = lang('Sales.successfully_suspended_sale');
            $this->sale_lib->clear_all();
        }

        return $this->reload($data);
    }

    /**
     * List suspended sales
     */
    public function getSuspended(): string
    {
        $data                    = [];
        $customer_id             = $this->sale_lib->get_customer();
        $data['suspended_sales'] = $this->sale->get_all_suspended($customer_id);

        return view('sales/suspended', $data);
    }

    /**
     * Unsuspended sales are now left in the tables and are only removed
     * when they are intentionally cancelled. Used in app/Views/sales/suspended.php.
     *
     * @return ResponseInterface
     *
     * @noinspection PhpUnused
     */
    public function postUnsuspend(): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (! $this->employee->has_grant('reports_sales', $personId)) {
            return $this->response->setStatusCode(403)
                ->setJSON(['success' => false, 'message' => lang('Sales.not_authorized')]);
        }

        $saleId = $this->request->getPost('suspended_sale_id', FILTER_SANITIZE_NUMBER_INT);

        if ($saleId > 0 && $this->sale->getSaleStatus($saleId) === SUSPENDED) {
            $this->sale_lib->clear_all();
            $this->sale_lib->copy_entire_sale($saleId);
        }

        // Set current register mode to reflect that of unsuspended order type
        $this->change_register_mode($this->sale_lib->getSaleType());

        return $this->reload();
    }

    /**
     * Show Keyboard shortcut modal. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function getSalesKeyboardHelp(): string
    {
        return view('sales/help', [
            'keyboardShortcuts' => $this->sale_lib->getKeyShortcuts(),
        ]);
    }

    /**
     * Check the validity of an invoice number. Used in app/Views/sales/form.php.
     *
     * @noinspection PhpUnused
     */
    public function postCheckInvoiceNumber(): ResponseInterface
    {
        $sale_id        = $this->request->getPost('sale_id', FILTER_SANITIZE_NUMBER_INT);
        $invoice_number = $this->request->getPost('invoice_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $exists         = ! empty($invoice_number) && $this->sale->check_invoice_number_exists($invoice_number, $sale_id);

        return $this->response->setJSON(! $exists ? 'true' : 'false');
    }

    public function get_filtered(array $cart): array
    {
        $filtered_cart = [];

        foreach ($cart as $id => $item) {
            if ($item['print_option'] === PRINT_ALL) { // Always include
                $filtered_cart[$id] = $item;
            } elseif ($item['print_option'] === PRINT_PRICED && $item['price'] !== 0) {  // Include only if the price is not zero
                $filtered_cart[$id] = $item;
            }
            // print_option 2 is never included
        }

        return $filtered_cart;
    }

    /**
     * Update the item number in the register. Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postChangeItemNumber(): ResponseInterface
    {
        $item_id     = $this->request->getPost('item_id', FILTER_SANITIZE_NUMBER_INT);
        $item_number = $this->request->getPost('item_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $this->item->update_item_number($item_id, $item_number);
        $cart = $this->sale_lib->get_cart();
        $x    = $this->search_cart_for_item_id($item_id, $cart);
        if ($x !== null) {
            $cart[$x]['item_number'] = $item_number;
        }
        $this->sale_lib->set_cart($cart);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Change a given item name. Used in app/Views/sales/register.php.
     *
     * @noinspection PhpUnused
     */
    public function postChangeItemName(): ResponseInterface
    {
        $item_id = $this->request->getPost('item_id', FILTER_SANITIZE_NUMBER_INT);
        $name    = $this->request->getPost('item_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $this->item->update_item_name($item_id, $name);

        $cart = $this->sale_lib->get_cart();
        $x    = $this->search_cart_for_item_id($item_id, $cart);

        if ($x !== null) {
            $cart[$x]['name'] = $name;
        }

        $this->sale_lib->set_cart($cart);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Update the given item description.  Used in app/Views/sales/register.php
     *
     * @noinspection PhpUnused
     */
    public function postChangeItemDescription(): ResponseInterface
    {
        $item_id     = $this->request->getPost('item_id', FILTER_SANITIZE_NUMBER_INT);
        $description = $this->request->getPost('item_description', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $this->item->update_item_description($item_id, $description);

        $cart = $this->sale_lib->get_cart();
        $x    = $this->search_cart_for_item_id($item_id, $cart);

        if ($x !== null) {
            $cart[$x]['description'] = $description;
        }

        $this->sale_lib->set_cart($cart);

        return $this->response->setJSON(['success' => true]);
    }

    public function search_cart_for_item_id(int $search_item_id, array $shopping_cart): int|string|null
    {
        foreach ($shopping_cart as $key => $val) {
            if ($val['item_id'] === $search_item_id) {
                return $key;
            }
        }

        return null;
    }

    public function getOrders(): ResponseInterface|string
    {
        $orgId     = TenantContext::getOrganizationId();
        $service   = new SalesWorkspaceService();
        $view      = (string) ($this->request->getGet('view') ?: 'quotations');
        $status    = (string) ($this->request->getGet('status') ?: '');
        $search    = trim((string) ($this->request->getGet('q') ?: ''));
        $periodKey = (string) ($this->request->getGet('period') ?: 'last_7');
        $page      = max(1, (int) ($this->request->getGet('page') ?: 1));
        $perPage   = 25;
        $offset    = ($page - 1) * $perPage;

        $allowedViews = ['quotations', 'orders', 'to_invoice', 'invoices'];
        if (! in_array($view, $allowedViews, true)) {
            $view = 'quotations';
        }

        $kpi  = $service->getKpiSummary($orgId, $periodKey);
        $list = $service->listOrders($orgId, [
            'view'   => $view,
            'status' => $status,
            'search' => $search,
        ], $perPage, $offset);

        $viewTitles = [
            'quotations' => 'Quotations',
            'orders'     => 'Sales Orders',
            'to_invoice' => 'Orders to Invoice',
            'invoices'   => 'Invoices',
        ];

        return view('sales/orders', [
            'activeView'     => $view,
            'viewTitle'      => $viewTitles[$view],
            'activeStatus'   => $status,
            'searchQuery'    => $search,
            'periodKey'      => $periodKey,
            'kpi'            => $kpi,
            'orders'         => $list['rows'],
            'totalOrders'    => $list['total'],
            'sumTotal'       => $list['sum_total'],
            'sumDue'         => $list['sum_due'],
            'page'           => $page,
            'perPage'        => $perPage,
            'currencySymbol' => (string) ($this->config['currency_symbol'] ?? ''),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getOrder(string $id = 'new'): ResponseInterface|string
    {
        $orgId   = TenantContext::getOrganizationId();
        $service = new SalesWorkspaceService();
        $isNew   = $id === 'new' || ! ctype_digit($id);
        $detail  = null;

        if (! $isNew) {
            $detail = $service->getOrderDetail((int) $id, $orgId);
            if ($detail === null) {
                $this->session->setFlashdata('error', 'Sales order not found.');

                return redirect()->to('sales/orders');
            }
        }

        $defaultMode = (string) ($this->request->getGet('mode') ?: 'quotation');

        return view('sales/order_form', [
            'isNew'          => $isNew,
            'defaultMode'    => $defaultMode,
            'detail'         => $detail,
            'customers'      => $service->listCustomers($orgId, 150),
            'catalogItems'   => $service->searchCatalogItems($orgId, '', 50),
            'currencySymbol' => (string) ($this->config['currency_symbol'] ?? ''),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveOrder(): ResponseInterface
    {
        $orgId      = TenantContext::getOrganizationId();
        $employeeId = (int) ($this->session->get('person_id') ?? 1);
        $saleId     = (int) ($this->request->getPost('sale_id') ?: 0);
        $customerId = (int) ($this->request->getPost('customer_id') ?: 0);
        $orderDate  = trim((string) ($this->request->getPost('order_date') ?: date('Y-m-d')));
        $invoiceNo  = trim((string) ($this->request->getPost('invoice_number') ?: ''));
        $comment    = trim((string) ($this->request->getPost('comment') ?: ''));
        $intent     = (string) ($this->request->getPost('intent') ?: 'draft');
        $saleStatus = $intent === 'confirm' ? SalesWorkspaceService::STATUS_COMPLETED : SalesWorkspaceService::STATUS_SUSPENDED;
        $saleType   = $intent === 'confirm' ? SALE_TYPE_INVOICE : SALE_TYPE_QUOTE;

        $itemIds   = (array) $this->request->getPost('line_item_id');
        $qtys      = (array) $this->request->getPost('line_qty');
        $prices    = (array) $this->request->getPost('line_price');
        $discounts = (array) $this->request->getPost('line_discount');
        $descs     = (array) $this->request->getPost('line_description');

        $cleanLines = [];

        foreach ($itemIds as $idx => $rawItemId) {
            $itemId = (int) $rawItemId;
            $qty    = (float) ($qtys[$idx] ?? 0);
            $price  = (float) ($prices[$idx] ?? 0);

            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            $cleanLines[] = [
                'item_id'     => $itemId,
                'quantity'    => $qty,
                'unit_price'  => max(0.0, $price),
                'discount'    => max(0.0, min(100.0, (float) ($discounts[$idx] ?? 0))),
                'description' => trim((string) ($descs[$idx] ?? '')),
            ];
        }

        if ($saleId <= 0 && $cleanLines === []) {
            $this->session->setFlashdata('error', 'Add at least one product line before saving.');

            return redirect()->back()->withInput();
        }

        if ($saleId > 0 && ! $this->sale->exists($saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($customerId > 0 && ! $this->customer->exists($customerId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $productIds = array_unique(array_column($cleanLines, 'item_id'));
        if ($productIds !== [] && $this->item->catalogQuery()->whereIn('item_id', $productIds)
            ->where('deleted', 0)->countAllResults() !== count($productIds)
        ) {
            throw PageNotFoundException::forPageNotFound();
        }

        $locationId = $cleanLines !== [] ? $this->stock_location->getDefaultLocationId('sales') : null;
        if ($cleanLines !== [] && $locationId === null) {
            $this->session->setFlashdata('error', 'A sales stock location must be assigned to your account before saving product lines.');

            return redirect()->back()->withInput();
        }

        $db       = Database::connect();
        $hasOrg   = $db->fieldExists('organization_id', 'sales');
        $saleTime = preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate) ? ($orderDate . ' ' . date('H:i:s')) : date('Y-m-d H:i:s');

        $db->transStart();

        if ($saleId > 0) {
            $updateData = [
                'customer_id'    => $customerId > 0 ? $customerId : null,
                'invoice_number' => $invoiceNo !== '' ? $invoiceNo : null,
                'comment'        => $comment,
            ];
            $builder = $db->table('sales')->where('sale_id', $saleId);
            if ($hasOrg) {
                $builder->where('organization_id', $orgId);
            }
            $builder->update($updateData);

            if ($cleanLines !== []) {
                $db->table('sales_items')->where('sale_id', $saleId)->delete();
                $this->insertOrderLines($db, $saleId, $cleanLines, $locationId);
            }
        } else {
            $insertData = [
                'sale_time'      => $saleTime,
                'customer_id'    => $customerId > 0 ? $customerId : null,
                'employee_id'    => $employeeId,
                'comment'        => $comment,
                'invoice_number' => $invoiceNo !== '' ? $invoiceNo : null,
                'sale_status'    => $saleStatus,
                'sale_type'      => $saleType,
            ];
            if ($hasOrg) {
                $insertData['organization_id'] = $orgId;
            }
            $db->table('sales')->insert($insertData);
            $saleId = (int) $db->insertID();
            $this->insertOrderLines($db, $saleId, $cleanLines, $locationId);
        }

        $db->transComplete();

        if (! $db->transStatus() || $saleId <= 0) {
            $this->session->setFlashdata('error', 'Unable to save sales order. Please verify the entered values.');

            return redirect()->back()->withInput();
        }

        $this->session->setFlashdata('success', $intent === 'confirm' ? 'Sales order confirmed.' : 'Quotation saved.');

        return redirect()->to('sales/order/' . $saleId);
    }

    public function postConfirmOrder(int $saleId): ResponseInterface
    {
        if (! $this->sale->exists((int) $saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $orgId   = TenantContext::getOrganizationId();
        $db      = Database::connect();
        $builder = $db->table('sales')->where('sale_id', $saleId);

        if ($db->fieldExists('organization_id', 'sales')) {
            $builder->where('organization_id', $orgId);
        }

        $builder->update([
            'sale_status' => SalesWorkspaceService::STATUS_COMPLETED,
            'sale_type'   => SALE_TYPE_INVOICE,
        ]);

        $this->session->setFlashdata('success', 'Quotation confirmed as Sales Order.');

        return redirect()->to('sales/order/' . $saleId);
    }

    public function postCancelOrder(int $saleId): ResponseInterface
    {
        if (! $this->sale->exists((int) $saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $orgId   = TenantContext::getOrganizationId();
        $db      = Database::connect();
        $builder = $db->table('sales')->where('sale_id', $saleId);

        if ($db->fieldExists('organization_id', 'sales')) {
            $builder->where('organization_id', $orgId);
        }

        $builder->update(['sale_status' => SalesWorkspaceService::STATUS_CANCELED]);
        $this->session->setFlashdata('success', 'Order cancelled.');

        return redirect()->to('sales/order/' . $saleId);
    }

    /**
     * @param list<array{item_id: int, quantity: float, unit_price: float, discount: float, description: string}> $lines
     * @param mixed                                                                                               $db
     */
    private function insertOrderLines($db, int $saleId, array $lines, int $locationId): void
    {
        foreach ($lines as $idx => $line) {
            $itemRow   = $db->table('items')->select('cost_price')->where('item_id', $line['item_id'])->get()->getRowArray();
            $costPrice = (float) ($itemRow['cost_price'] ?? 0.0);

            $db->table('sales_items')->insert([
                'sale_id'            => $saleId,
                'item_id'            => $line['item_id'],
                'description'        => $line['description'],
                'line'               => $idx + 1,
                'quantity_purchased' => $line['quantity'],
                'item_cost_price'    => $costPrice,
                'item_unit_price'    => $line['unit_price'],
                'discount'           => $line['discount'],
                'discount_type'      => 0,
                'item_location'      => $locationId,
                'print_option'       => 0,
            ]);
        }
    }
}
