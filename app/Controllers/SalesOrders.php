<?php

namespace App\Controllers;

use App\Libraries\SalesWorkspaceService;
use App\Libraries\TenantContext;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Sale;
use App\Models\Stock_location;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;

class SalesOrders extends Secure_Controller
{
    private Stock_location $stockLocation;
    private array $config;

    public function __construct()
    {
        parent::__construct('sales', 'reports_sales');

        $this->session       = session();
        $this->config        = config(OSPOS::class)->settings;
        $this->stockLocation = model(Stock_location::class);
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

        if ($saleId > 0 && ! model(Sale::class)->exists($saleId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($customerId > 0 && ! model(Customer::class)->exists($customerId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $productIds = array_unique(array_column($cleanLines, 'item_id'));
        if ($productIds !== [] && model(Item::class)->catalogQuery()->whereIn('item_id', $productIds)
            ->where('deleted', 0)->countAllResults() !== count($productIds)
        ) {
            throw PageNotFoundException::forPageNotFound();
        }

        $locationId = $cleanLines !== [] ? $this->stockLocation->getDefaultLocationId('sales') : null;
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
        if (! model(Sale::class)->exists((int) $saleId)) {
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
        if (! model(Sale::class)->exists((int) $saleId)) {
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
     */
    private function insertOrderLines(BaseConnection $db, int $saleId, array $lines, int $locationId): void
    {
        $lineNum = 1;

        foreach ($lines as $line) {
            $db->table('sales_items')->insert([
                'sale_id'            => $saleId,
                'item_id'            => $line['item_id'],
                'description'        => $line['description'],
                'line'               => $lineNum++,
                'quantity_purchased' => $line['quantity'],
                'item_cost_price'    => 0,
                'item_unit_price'    => $line['unit_price'],
                'discount'           => $line['discount'],
                'discount_type'      => 0,
                'item_location'      => $locationId,
                'print_option'       => 0,
            ]);
        }
    }
}
