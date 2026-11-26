<?php

namespace App\Models;

use App\Libraries\DomainEventBus;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class ServiceBusiness
{
    public const REQUEST_STATUSES = ['new', 'scoped', 'quoted', 'ordered', 'in_delivery', 'completed', 'billed', 'cancelled'];
    public const PRIORITIES       = [
        'low'    => 'Low',
        'normal' => 'Normal',
        'high'   => 'High',
        'urgent' => 'Urgent',
    ];
    public const BILLING_MODELS = [
        'fixed_fee'          => 'Fixed Project / Service Fee',
        'time_and_materials' => 'Time & Materials (Hourly / Usage)',
        'milestone'          => 'Milestone Billing',
        'retainer'           => 'Recurring Retainer / SLA',
    ];
    public const ORDER_STATUSES = ['scheduled', 'in_progress', 'delivered', 'certified', 'billed', 'closed', 'cancelled'];

    private BaseConnection $db;
    private DomainEventBus $eventBus;
    private CommercialSales $sales;

    public function __construct(?BaseConnection $db = null, ?DomainEventBus $eventBus = null)
    {
        $this->db       = $db ?? Database::connect();
        $this->eventBus = $eventBus ?? new DomainEventBus($this->db);
        $this->sales    = new CommercialSales($this->db, $this->eventBus);
    }

    public function createServiceRequest(array $data): false|int
    {
        if (! $this->db->tableExists('service_requests')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $customerId     = (int) ($data['customer_id'] ?? 0);
        $title          = trim((string) ($data['title'] ?? ''));

        if ($customerId <= 0 && ! empty($data['lead_id'])) {
            $converted  = $this->sales->convertLead($organizationId, (int) $data['lead_id'], (int) ($data['created_by'] ?? 0));
            $customerId = (int) ($converted['customer_id'] ?? 0);
        }

        if ($customerId <= 0 || $title === '') {
            return false;
        }

        $priority = array_key_exists((string) ($data['priority'] ?? 'normal'), self::PRIORITIES)
            ? (string) ($data['priority'] ?? 'normal')
            : 'normal';
        $requestNumber = $this->nextSequence($organizationId, 'service_request', 'SRQ');
        $requestedDate = ! empty($data['requested_date']) ? (string) $data['requested_date'] : date('Y-m-d');
        $now           = date('Y-m-d H:i:s');
        $assignedTo    = ! empty($data['assigned_to']) ? (int) $data['assigned_to'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null);

        $inserted = $this->db->table('service_requests')->insert([
            'organization_id'        => $organizationId,
            'request_number'         => $requestNumber,
            'customer_id'            => $customerId,
            'lead_id'                => ! empty($data['lead_id']) ? (int) $data['lead_id'] : null,
            'catalog_item_id'        => ! empty($data['catalog_item_id']) ? (int) $data['catalog_item_id'] : null,
            'service_ticket_id'      => ! empty($data['service_ticket_id']) ? (int) $data['service_ticket_id'] : null,
            'title'                  => $title,
            'service_category'       => trim((string) ($data['service_category'] ?? 'General Services')) ?: 'General Services',
            'scope_description'      => trim((string) ($data['scope_description'] ?? '')) ?: null,
            'site_location'          => trim((string) ($data['site_location'] ?? '')) ?: null,
            'priority'               => $priority,
            'requested_date'         => $requestedDate,
            'target_completion_date' => ! empty($data['target_completion_date']) ? (string) $data['target_completion_date'] : null,
            'estimated_budget'       => max(0.0, round((float) ($data['estimated_budget'] ?? 0), 2)),
            'assigned_to'            => $assignedTo,
            'status'                 => 'new',
            'created_by'             => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $requestId = (int) $this->db->insertID();
        $this->eventBus->publish($organizationId, 'ServiceRequestCreated', [
            'service_request_id' => $requestId,
            'request_number'     => $requestNumber,
            'customer_id'        => $customerId,
        ]);

        if ($assignedTo !== null) {
            $this->notifyPerson($assignedTo, 'New Service Request', "Service request {$requestNumber} ({$title}) has been assigned.", 'info', 'service_business/section/requests');
        }

        return $requestId;
    }

    public function getServiceRequests(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('service_requests')) {
            return [];
        }

        $builder = $this->db->table('service_requests')
            ->select('service_requests.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, owner.first_name AS owner_first_name, owner.last_name AS owner_last_name, qtn.doc_number AS quotation_number, svc.order_number AS service_order_number')
            ->join('people AS cust', 'cust.person_id = service_requests.customer_id', 'left')
            ->join('customers', 'customers.person_id = service_requests.customer_id', 'left')
            ->join('people AS owner', 'owner.person_id = service_requests.assigned_to', 'left')
            ->join('commercial_documents AS qtn', 'qtn.commercial_doc_id = service_requests.quotation_doc_id', 'left')
            ->join('service_orders AS svc', 'svc.service_order_id = service_requests.service_order_id', 'left')
            ->where('service_requests.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('service_requests.status', (string) $filters['status']);
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('service_requests.customer_id', (int) $filters['customer_id']);
        }

        return $builder->orderBy('service_requests.service_request_id', 'DESC')->get()->getResultArray();
    }

    public function getServiceRequestDetails(int $organizationId, int $requestId): ?array
    {
        if (! $this->db->tableExists('service_requests')) {
            return null;
        }

        return $this->db->table('service_requests')
            ->select('service_requests.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, cust.email AS customer_email, cust.phone_number AS customer_phone, customers.company_name AS customer_company')
            ->join('people AS cust', 'cust.person_id = service_requests.customer_id', 'left')
            ->join('customers', 'customers.person_id = service_requests.customer_id', 'left')
            ->where('service_requests.organization_id', $organizationId)
            ->where('service_requests.service_request_id', $requestId)
            ->get(1)
            ->getRowArray();
    }

    public function createServiceQuotation(
        int $organizationId,
        int $requestId,
        int $actorId,
        array $items,
        array $overrides = [],
    ): array {
        $request = $this->getServiceRequestDetails($organizationId, $requestId);
        if ($request === null) {
            return ['success' => false, 'message' => 'Service request not found.'];
        }
        if ($items === []) {
            return ['success' => false, 'message' => 'At least one service line item is required for a service quotation.'];
        }

        $quoteId = $this->sales->createDocument(array_merge([
            'organization_id'      => $organizationId,
            'doc_type'             => 'quotation',
            'customer_id'          => (int) $request['customer_id'],
            'salesperson_id'       => ! empty($request['assigned_to']) ? (int) $request['assigned_to'] : $actorId,
            'issue_date'           => date('Y-m-d'),
            'valid_until'          => date('Y-m-d', strtotime('+14 days')),
            'delivery_address'     => $request['site_location'] ?? null,
            'notes'                => 'Service Quotation for ' . $request['request_number'] . ': ' . $request['title'],
            'terms_and_conditions' => 'Service execution commences upon written acceptance / Service Order confirmation.',
            'created_by'           => $actorId,
        ], $overrides), $items);

        if ($quoteId === false) {
            return ['success' => false, 'message' => 'Could not create service quotation.'];
        }

        $this->db->table('service_requests')
            ->where('service_request_id', $requestId)
            ->update([
                'quotation_doc_id' => $quoteId,
                'status'           => 'quoted',
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

        $quote = $this->sales->getDocumentDetails($organizationId, $quoteId);

        $this->eventBus->publish($organizationId, 'ServiceQuotationIssued', [
            'service_request_id' => $requestId,
            'quotation_doc_id'   => $quoteId,
            'doc_number'         => $quote['doc_number'] ?? '',
            'total_amount'       => (float) ($quote['total_amount'] ?? 0),
        ]);

        return [
            'success'          => true,
            'quotation_doc_id' => $quoteId,
            'doc_number'       => $quote['doc_number'] ?? '',
            'total_amount'     => (float) ($quote['total_amount'] ?? 0),
        ];
    }

    public function convertQuotationToServiceOrder(
        int $organizationId,
        int $requestId,
        int $actorId,
        array $overrides = [],
    ): array {
        $request = $this->getServiceRequestDetails($organizationId, $requestId);
        if ($request === null || empty($request['quotation_doc_id'])) {
            return ['success' => false, 'message' => 'Service request with an issued quotation is required.'];
        }
        if (! empty($request['service_order_id'])) {
            return ['success' => false, 'message' => 'Service order has already been created for this request.'];
        }

        $quoteId = (int) $request['quotation_doc_id'];
        $quote   = $this->sales->getDocumentDetails($organizationId, $quoteId);
        if ($quote === null || empty($quote['items'])) {
            return ['success' => false, 'message' => 'Linked service quotation not found.'];
        }

        $soResult = $this->sales->convertDocument($organizationId, $quoteId, 'sales_order', $actorId, [
            'notes' => 'Commercial Sales Order for Service Request ' . $request['request_number'],
        ]);
        $salesOrderDocId = $soResult['success'] ? (int) $soResult['commercial_doc_id'] : null;

        $serviceOrderId = $this->createServiceOrder(array_merge([
            'organization_id'    => $organizationId,
            'service_request_id' => $requestId,
            'customer_id'        => (int) $request['customer_id'],
            'quotation_doc_id'   => $quoteId,
            'sales_order_doc_id' => $salesOrderDocId,
            'title'              => (string) $request['title'],
            'scope_summary'      => $request['scope_description'] ?? null,
            'site_location'      => $request['site_location'] ?? null,
            'scheduled_start'    => date('Y-m-d'),
            'scheduled_end'      => $request['target_completion_date'] ?: date('Y-m-d', strtotime('+14 days')),
            'lead_technician_id' => ! empty($request['assigned_to']) ? (int) $request['assigned_to'] : $actorId,
            'currency_code'      => (string) ($quote['currency_code'] ?? 'USD'),
            'created_by'         => $actorId,
        ], $overrides), $quote['items']);

        if ($serviceOrderId === false) {
            return ['success' => false, 'message' => 'Failed to create service order.'];
        }

        $this->db->table('service_requests')
            ->where('service_request_id', $requestId)
            ->update([
                'service_order_id' => $serviceOrderId,
                'status'           => 'ordered',
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

        $order = $this->getServiceOrderDetails($organizationId, $serviceOrderId);

        return [
            'success'            => true,
            'service_order_id'   => $serviceOrderId,
            'order_number'       => $order['order_number'] ?? '',
            'sales_order_doc_id' => $salesOrderDocId,
            'total_amount'       => (float) ($order['total_amount'] ?? 0),
        ];
    }

    public function createServiceOrder(array $data, array $items): false|int
    {
        if (! $this->db->tableExists('service_orders') || ! $this->db->tableExists('service_order_items')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $customerId     = (int) ($data['customer_id'] ?? 0);
        $title          = trim((string) ($data['title'] ?? ''));
        if ($customerId <= 0 || $title === '' || $items === []) {
            return false;
        }

        $calc = $this->calculateServiceLines($items);
        if ($calc['lines'] === []) {
            return false;
        }

        $billingModel = array_key_exists((string) ($data['billing_model'] ?? 'fixed_fee'), self::BILLING_MODELS)
            ? (string) ($data['billing_model'] ?? 'fixed_fee')
            : 'fixed_fee';
        $orderNumber = trim((string) ($data['order_number'] ?? ''))
            ?: $this->nextSequence($organizationId, 'service_order', 'SVC');
        $now        = date('Y-m-d H:i:s');
        $leadTechId = ! empty($data['lead_technician_id']) ? (int) $data['lead_technician_id'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null);

        $this->db->transBegin();
        $this->db->table('service_orders')->insert([
            'organization_id'    => $organizationId,
            'order_number'       => $orderNumber,
            'service_request_id' => ! empty($data['service_request_id']) ? (int) $data['service_request_id'] : null,
            'customer_id'        => $customerId,
            'quotation_doc_id'   => ! empty($data['quotation_doc_id']) ? (int) $data['quotation_doc_id'] : null,
            'sales_order_doc_id' => ! empty($data['sales_order_doc_id']) ? (int) $data['sales_order_doc_id'] : null,
            'contract_id'        => ! empty($data['contract_id']) ? (int) $data['contract_id'] : null,
            'title'              => $title,
            'scope_summary'      => trim((string) ($data['scope_summary'] ?? '')) ?: null,
            'site_location'      => trim((string) ($data['site_location'] ?? '')) ?: null,
            'scheduled_start'    => ! empty($data['scheduled_start']) ? (string) $data['scheduled_start'] : date('Y-m-d'),
            'scheduled_end'      => ! empty($data['scheduled_end']) ? (string) $data['scheduled_end'] : null,
            'lead_technician_id' => $leadTechId,
            'department_id'      => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'billing_model'      => $billingModel,
            'currency_code'      => strtoupper(substr(trim((string) ($data['currency_code'] ?? 'USD')), 0, 3)) ?: 'USD',
            'subtotal'           => $calc['subtotal'],
            'discount_total'     => $calc['discount_total'],
            'tax_total'          => $calc['tax_total'],
            'total_amount'       => $calc['total_amount'],
            'billed_amount'      => 0.00,
            'status'             => 'scheduled',
            'notes'              => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_by'         => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
        $orderId = (int) $this->db->insertID();

        foreach ($calc['lines'] as $line) {
            $line['organization_id']  = $organizationId;
            $line['service_order_id'] = $orderId;
            $this->db->table('service_order_items')->insert($line);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }
        $this->db->transCommit();

        $this->eventBus->publish($organizationId, 'ServiceOrderCreated', [
            'service_order_id' => $orderId,
            'order_number'     => $orderNumber,
            'customer_id'      => $customerId,
            'total_amount'     => $calc['total_amount'],
        ]);

        if ($leadTechId !== null) {
            $this->notifyPerson($leadTechId, 'Service Order Scheduled', "Service order {$orderNumber} ({$title}) is scheduled for delivery.", 'info', 'service_business/section/orders');
        }

        return $orderId;
    }

    public function getServiceOrders(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('service_orders')) {
            return [];
        }

        $builder = $this->db->table('service_orders')
            ->select('service_orders.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, tech.first_name AS tech_first_name, tech.last_name AS tech_last_name, inv.doc_number AS invoice_number, inv.balance_due AS invoice_balance_due, inv.status AS invoice_status')
            ->join('people AS cust', 'cust.person_id = service_orders.customer_id', 'left')
            ->join('customers', 'customers.person_id = service_orders.customer_id', 'left')
            ->join('people AS tech', 'tech.person_id = service_orders.lead_technician_id', 'left')
            ->join('commercial_documents AS inv', 'inv.commercial_doc_id = service_orders.invoice_doc_id', 'left')
            ->where('service_orders.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('service_orders.status', (string) $filters['status']);
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('service_orders.customer_id', (int) $filters['customer_id']);
        }

        return $builder->orderBy('service_orders.service_order_id', 'DESC')->get()->getResultArray();
    }

    public function getServiceOrderDetails(int $organizationId, int $orderId): ?array
    {
        if (! $this->db->tableExists('service_orders')) {
            return null;
        }

        $order = $this->db->table('service_orders')
            ->select('service_orders.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, cust.email AS customer_email, cust.phone_number AS customer_phone, customers.company_name AS customer_company, tech.first_name AS tech_first_name, tech.last_name AS tech_last_name, qtn.doc_number AS quotation_number, so.doc_number AS sales_order_number, inv.doc_number AS invoice_number, inv.balance_due AS invoice_balance_due')
            ->join('people AS cust', 'cust.person_id = service_orders.customer_id', 'left')
            ->join('customers', 'customers.person_id = service_orders.customer_id', 'left')
            ->join('people AS tech', 'tech.person_id = service_orders.lead_technician_id', 'left')
            ->join('commercial_documents AS qtn', 'qtn.commercial_doc_id = service_orders.quotation_doc_id', 'left')
            ->join('commercial_documents AS so', 'so.commercial_doc_id = service_orders.sales_order_doc_id', 'left')
            ->join('commercial_documents AS inv', 'inv.commercial_doc_id = service_orders.invoice_doc_id', 'left')
            ->where('service_orders.organization_id', $organizationId)
            ->where('service_orders.service_order_id', $orderId)
            ->get(1)
            ->getRowArray();

        if ($order === null) {
            return null;
        }

        $order['items'] = $this->db->table('service_order_items')
            ->where('organization_id', $organizationId)
            ->where('service_order_id', $orderId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $order['deliveries']   = $this->getDeliveryRecords($organizationId, ['service_order_id' => $orderId]);
        $order['certificates'] = $this->getCompletionCertificates($organizationId, ['service_order_id' => $orderId]);

        return $order;
    }

    public function logServiceDelivery(array $data): false|int
    {
        if (! $this->db->tableExists('service_delivery_records')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $orderId        = (int) ($data['service_order_id'] ?? 0);
        $workSummary    = trim((string) ($data['work_summary'] ?? ''));
        if ($orderId <= 0 || $workSummary === '') {
            return false;
        }

        $order = $this->db->table('service_orders')
            ->where('organization_id', $organizationId)
            ->where('service_order_id', $orderId)
            ->get(1)
            ->getRowArray();

        if ($order === null || $order['status'] === 'cancelled') {
            return false;
        }

        $deliverables = $data['deliverables'] ?? [];
        if (is_string($deliverables)) {
            $deliverables = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $deliverables) ?: [])));
        }

        $progress         = max(0, min(100, (int) ($data['progress_percent'] ?? 0)));
        $hoursWorked      = max(0.0, round((float) ($data['hours_worked'] ?? 0), 2));
        $customerSignedBy = trim((string) ($data['customer_signed_by'] ?? '')) ?: null;
        $recordNumber     = $this->nextSequence($organizationId, 'service_delivery', 'SDR');
        $now              = date('Y-m-d H:i:s');

        $inserted = $this->db->table('service_delivery_records')->insert([
            'organization_id'    => $organizationId,
            'record_number'      => $recordNumber,
            'service_order_id'   => $orderId,
            'customer_id'        => (int) $order['customer_id'],
            'performed_by'       => ! empty($data['performed_by']) ? (int) $data['performed_by'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            'service_date'       => ! empty($data['service_date']) ? (string) $data['service_date'] : date('Y-m-d'),
            'hours_worked'       => $hoursWorked,
            'progress_percent'   => $progress,
            'work_summary'       => $workSummary,
            'deliverables_json'  => $deliverables !== [] ? json_encode($deliverables) : null,
            'materials_used'     => trim((string) ($data['materials_used'] ?? '')) ?: null,
            'site_contact_name'  => trim((string) ($data['site_contact_name'] ?? '')) ?: null,
            'customer_signed_by' => $customerSignedBy,
            'customer_signed_at' => $customerSignedBy !== null ? $now : null,
            'status'             => $customerSignedBy !== null ? 'accepted' : 'logged',
            'created_by'         => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $recordId    = (int) $this->db->insertID();
        $orderUpdate = ['updated_at' => $now];
        if (empty($order['actual_start'])) {
            $orderUpdate['actual_start'] = $now;
        }
        if ($progress >= 100 && in_array($order['status'], ['scheduled', 'in_progress'], true)) {
            $orderUpdate['status']     = 'delivered';
            $orderUpdate['actual_end'] = $now;
        } elseif ($order['status'] === 'scheduled') {
            $orderUpdate['status'] = 'in_progress';
        }

        $this->db->table('service_orders')->where('service_order_id', $orderId)->update($orderUpdate);

        if ($progress >= 100) {
            $items = $this->db->table('service_order_items')
                ->where('organization_id', $organizationId)
                ->where('service_order_id', $orderId)
                ->get()
                ->getResultArray();

            foreach ($items as $item) {
                $this->db->table('service_order_items')
                    ->where('service_order_item_id', (int) $item['service_order_item_id'])
                    ->update(['delivered_quantity' => (float) $item['quantity']]);
            }
        }

        if (! empty($order['service_request_id'])) {
            $this->db->table('service_requests')
                ->where('service_request_id', (int) $order['service_request_id'])
                ->update(['status' => 'in_delivery', 'updated_at' => $now]);
        }

        $this->eventBus->publish($organizationId, 'ServiceDeliveryLogged', [
            'delivery_record_id' => $recordId,
            'record_number'      => $recordNumber,
            'service_order_id'   => $orderId,
            'progress_percent'   => $progress,
        ]);

        return $recordId;
    }

    public function acceptServiceDelivery(int $organizationId, int $deliveryRecordId, string $customerSignedBy): bool
    {
        if (! $this->db->tableExists('service_delivery_records') || trim($customerSignedBy) === '') {
            return false;
        }

        return (bool) $this->db->table('service_delivery_records')
            ->where('organization_id', $organizationId)
            ->where('delivery_record_id', $deliveryRecordId)
            ->update([
                'customer_signed_by' => trim($customerSignedBy),
                'customer_signed_at' => date('Y-m-d H:i:s'),
                'status'             => 'accepted',
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);
    }

    public function getDeliveryRecords(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('service_delivery_records')) {
            return [];
        }

        $builder = $this->db->table('service_delivery_records')
            ->select('service_delivery_records.*, svc.order_number, svc.title AS order_title, svc.site_location, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, tech.first_name AS tech_first_name, tech.last_name AS tech_last_name')
            ->join('service_orders AS svc', 'svc.service_order_id = service_delivery_records.service_order_id', 'left')
            ->join('people AS cust', 'cust.person_id = service_delivery_records.customer_id', 'left')
            ->join('customers', 'customers.person_id = service_delivery_records.customer_id', 'left')
            ->join('people AS tech', 'tech.person_id = service_delivery_records.performed_by', 'left')
            ->where('service_delivery_records.organization_id', $organizationId);

        if (! empty($filters['service_order_id'])) {
            $builder->where('service_delivery_records.service_order_id', (int) $filters['service_order_id']);
        }
        if (! empty($filters['delivery_record_id'])) {
            $builder->where('service_delivery_records.delivery_record_id', (int) $filters['delivery_record_id']);
        }

        $rows = $builder->orderBy('service_delivery_records.delivery_record_id', 'DESC')->get()->getResultArray();

        foreach ($rows as &$row) {
            $decoded             = ! empty($row['deliverables_json']) ? json_decode((string) $row['deliverables_json'], true) : [];
            $row['deliverables'] = is_array($decoded) ? $decoded : [];
        }
        unset($row);

        return $rows;
    }

    public function issueCompletionCertificate(array $data): array
    {
        if (! $this->db->tableExists('service_completion_certificates')) {
            return ['success' => false, 'message' => 'Completion certificates table is not installed.'];
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $orderId        = (int) ($data['service_order_id'] ?? 0);
        $scopeSummary   = trim((string) ($data['scope_delivered_summary'] ?? ''));

        $order = $this->getServiceOrderDetails($organizationId, $orderId);
        if ($order === null) {
            return ['success' => false, 'message' => 'Service order not found.'];
        }
        if ($scopeSummary === '') {
            $scopeSummary = (string) ($order['scope_summary'] ?: ('Full completion of ' . $order['title']));
        }

        $completionDate = ! empty($data['completion_date']) ? (string) $data['completion_date'] : date('Y-m-d');
        $warrantyDays   = max(0, (int) ($data['warranty_period_days'] ?? 90));
        $warrantyExpiry = $warrantyDays > 0 ? date('Y-m-d', strtotime($completionDate . ' +' . $warrantyDays . ' days')) : null;
        $certNumber     = $this->nextSequence($organizationId, 'service_cert', 'SCC');
        $custSigName    = trim((string) ($data['customer_signatory_name'] ?? '')) ?: null;
        $custSigTitle   = trim((string) ($data['customer_signatory_title'] ?? '')) ?: null;
        $qualityRating  = isset($data['quality_rating']) && $data['quality_rating'] !== '' && $data['quality_rating'] !== null
            ? max(1, min(5, (int) $data['quality_rating']))
            : null;
        $now        = date('Y-m-d H:i:s');
        $certStatus = $custSigName !== null ? 'customer_accepted' : 'issued';

        $inserted = $this->db->table('service_completion_certificates')->insert([
            'organization_id'          => $organizationId,
            'certificate_number'       => $certNumber,
            'service_order_id'         => $orderId,
            'customer_id'              => (int) $order['customer_id'],
            'completion_date'          => $completionDate,
            'scope_delivered_summary'  => $scopeSummary,
            'deliverables_verified'    => trim((string) ($data['deliverables_verified'] ?? '')) ?: null,
            'quality_rating'           => $qualityRating,
            'warranty_period_days'     => $warrantyDays,
            'warranty_expiry_date'     => $warrantyExpiry,
            'certified_by'             => ! empty($data['certified_by']) ? (int) $data['certified_by'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            'customer_signatory_name'  => $custSigName,
            'customer_signatory_title' => $custSigTitle,
            'customer_signed_at'       => $custSigName !== null ? $now : null,
            'status'                   => $certStatus,
            'remarks'                  => trim((string) ($data['remarks'] ?? '')) ?: null,
            'created_by'               => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'               => $now,
            'updated_at'               => $now,
        ]);

        if (! $inserted) {
            return ['success' => false, 'message' => 'Failed to issue service completion certificate.'];
        }

        $certId = (int) $this->db->insertID();

        $this->db->table('service_orders')
            ->where('service_order_id', $orderId)
            ->update([
                'status'     => 'certified',
                'actual_end' => $order['actual_end'] ?: $now,
                'updated_at' => $now,
            ]);

        foreach ($order['items'] ?? [] as $item) {
            $this->db->table('service_order_items')
                ->where('service_order_item_id', (int) $item['service_order_item_id'])
                ->update(['delivered_quantity' => (float) $item['quantity']]);
        }

        if (! empty($order['service_request_id'])) {
            $this->db->table('service_requests')
                ->where('service_request_id', (int) $order['service_request_id'])
                ->update(['status' => 'completed', 'updated_at' => $now]);
        }

        $this->eventBus->publish($organizationId, 'ServiceCompletionCertified', [
            'certificate_id'     => $certId,
            'certificate_number' => $certNumber,
            'service_order_id'   => $orderId,
            'customer_id'        => (int) $order['customer_id'],
        ]);

        return [
            'success'              => true,
            'certificate_id'       => $certId,
            'certificate_number'   => $certNumber,
            'warranty_expiry_date' => $warrantyExpiry,
            'status'               => $certStatus,
        ];
    }

    public function acceptCompletionCertificate(
        int $organizationId,
        int $certificateId,
        string $signatoryName,
        ?string $signatoryTitle = null,
        ?int $qualityRating = null,
    ): bool {
        if (! $this->db->tableExists('service_completion_certificates') || trim($signatoryName) === '') {
            return false;
        }

        $update = [
            'customer_signatory_name'  => trim($signatoryName),
            'customer_signatory_title' => $signatoryTitle !== null && trim($signatoryTitle) !== '' ? trim($signatoryTitle) : null,
            'customer_signed_at'       => date('Y-m-d H:i:s'),
            'status'                   => 'customer_accepted',
            'updated_at'               => date('Y-m-d H:i:s'),
        ];
        if ($qualityRating !== null) {
            $update['quality_rating'] = max(1, min(5, $qualityRating));
        }

        return (bool) $this->db->table('service_completion_certificates')
            ->where('organization_id', $organizationId)
            ->where('certificate_id', $certificateId)
            ->update($update);
    }

    public function getCompletionCertificates(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('service_completion_certificates')) {
            return [];
        }

        $builder = $this->db->table('service_completion_certificates')
            ->select('service_completion_certificates.*, svc.order_number, svc.title AS order_title, svc.site_location, svc.total_amount AS order_total, svc.currency_code, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, cust.email AS customer_email, customers.company_name AS customer_company, cert.first_name AS certifier_first_name, cert.last_name AS certifier_last_name')
            ->join('service_orders AS svc', 'svc.service_order_id = service_completion_certificates.service_order_id', 'left')
            ->join('people AS cust', 'cust.person_id = service_completion_certificates.customer_id', 'left')
            ->join('customers', 'customers.person_id = service_completion_certificates.customer_id', 'left')
            ->join('people AS cert', 'cert.person_id = service_completion_certificates.certified_by', 'left')
            ->where('service_completion_certificates.organization_id', $organizationId);

        if (! empty($filters['service_order_id'])) {
            $builder->where('service_completion_certificates.service_order_id', (int) $filters['service_order_id']);
        }
        if (! empty($filters['certificate_id'])) {
            $builder->where('service_completion_certificates.certificate_id', (int) $filters['certificate_id']);
        }

        return $builder->orderBy('service_completion_certificates.certificate_id', 'DESC')->get()->getResultArray();
    }

    public function getCertificateDetails(int $organizationId, int $certificateId): ?array
    {
        $rows = $this->getCompletionCertificates($organizationId, ['certificate_id' => $certificateId]);
        if ($rows === []) {
            return null;
        }
        $cert          = $rows[0];
        $cert['items'] = $this->db->table('service_order_items')
            ->where('organization_id', $organizationId)
            ->where('service_order_id', (int) $cert['service_order_id'])
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        return $cert;
    }

    public function billServiceOrder(
        int $organizationId,
        int $serviceOrderId,
        int $actorId,
        array $overrides = [],
    ): array {
        $order = $this->getServiceOrderDetails($organizationId, $serviceOrderId);
        if ($order === null) {
            return ['success' => false, 'message' => 'Service order not found.'];
        }
        if (! empty($order['invoice_doc_id'])) {
            return ['success' => false, 'message' => 'Service order has already been billed (' . ($order['invoice_number'] ?? ('#' . $order['invoice_doc_id'])) . ').'];
        }

        $items = [];

        foreach ($order['items'] ?? [] as $line) {
            $items[] = [
                'description'      => (string) $line['description'],
                'quantity'         => (float) $line['quantity'],
                'unit_price'       => (float) $line['unit_price'],
                'discount_percent' => (float) $line['discount_percent'],
                'tax_rate'         => (float) $line['tax_rate'],
            ];
        }

        $certRef   = ! empty($order['certificates'][0]['certificate_number']) ? (' | Completion Cert: ' . $order['certificates'][0]['certificate_number']) : '';
        $invoiceId = $this->sales->createDocument(array_merge([
            'organization_id'    => $organizationId,
            'doc_type'           => 'tax_invoice',
            'customer_id'        => (int) $order['customer_id'],
            'source_document_id' => ! empty($order['sales_order_doc_id']) ? (int) $order['sales_order_doc_id'] : (! empty($order['quotation_doc_id']) ? (int) $order['quotation_doc_id'] : null),
            'salesperson_id'     => ! empty($order['lead_technician_id']) ? (int) $order['lead_technician_id'] : $actorId,
            'department_id'      => ! empty($order['department_id']) ? (int) $order['department_id'] : null,
            'issue_date'         => date('Y-m-d'),
            'due_date'           => date('Y-m-d', strtotime('+30 days')),
            'currency_code'      => (string) ($order['currency_code'] ?? 'USD'),
            'delivery_address'   => $order['site_location'] ?? null,
            'notes'              => 'Customer Billing for Service Order ' . $order['order_number'] . $certRef,
            'created_by'         => $actorId,
        ], $overrides), $items);

        if ($invoiceId === false) {
            return ['success' => false, 'message' => 'Failed to generate customer tax invoice.'];
        }

        $invoice = $this->sales->getDocumentDetails($organizationId, $invoiceId);
        $now     = date('Y-m-d H:i:s');

        $this->db->table('service_orders')
            ->where('service_order_id', $serviceOrderId)
            ->update([
                'invoice_doc_id' => $invoiceId,
                'billed_amount'  => (float) ($invoice['total_amount'] ?? 0),
                'status'         => 'billed',
                'updated_at'     => $now,
            ]);

        if (! empty($order['service_request_id'])) {
            $this->db->table('service_requests')
                ->where('service_request_id', (int) $order['service_request_id'])
                ->update(['status' => 'billed', 'updated_at' => $now]);
        }

        $posting = $this->postDocumentToFinancialLedger($organizationId, $invoiceId, $actorId);

        $this->eventBus->publish($organizationId, 'ServiceOrderBilled', [
            'service_order_id' => $serviceOrderId,
            'invoice_doc_id'   => $invoiceId,
            'invoice_number'   => $invoice['doc_number'] ?? '',
            'total_amount'     => (float) ($invoice['total_amount'] ?? 0),
            'journal_entry_id' => $posting['journal_entry_id'] ?? null,
        ]);

        return [
            'success'          => true,
            'invoice_doc_id'   => $invoiceId,
            'invoice_number'   => $invoice['doc_number'] ?? '',
            'total_amount'     => (float) ($invoice['total_amount'] ?? 0),
            'journal_entry_id' => $posting['journal_entry_id'] ?? null,
            'posting_id'       => $posting['posting_id'] ?? null,
        ];
    }

    public function recordCustomerPaymentAndPost(
        int $organizationId,
        int $invoiceDocId,
        float $amount,
        string $paymentMethod,
        int $actorId,
        array $extra = [],
    ): array {
        $receiptRes = $this->sales->recordReceipt(array_merge([
            'organization_id' => $organizationId,
            'invoice_doc_id'  => $invoiceDocId,
            'amount'          => $amount,
            'payment_method'  => $paymentMethod,
            'payment_date'    => date('Y-m-d'),
            'received_by'     => $actorId,
        ], $extra));

        if (! $receiptRes['success']) {
            return $receiptRes;
        }

        $posting = $this->postReceiptToFinancialLedger($organizationId, (int) $receiptRes['receipt_id'], $actorId);

        if (($receiptRes['invoice_status'] ?? '') === 'paid' && $this->db->tableExists('service_orders')) {
            $this->db->table('service_orders')
                ->where('organization_id', $organizationId)
                ->where('invoice_doc_id', $invoiceDocId)
                ->update(['status' => 'closed', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        $receiptRes['journal_entry_id'] = $posting['journal_entry_id'] ?? null;
        $receiptRes['posting_id']       = $posting['posting_id'] ?? null;

        return $receiptRes;
    }

    public function postDocumentToFinancialLedger(int $organizationId, int $commercialDocId, int $actorId): array
    {
        if (! $this->db->tableExists('commercial_financial_postings')) {
            return ['success' => false, 'message' => 'Financial postings table not installed.'];
        }

        $existing = $this->db->table('commercial_financial_postings')
            ->where('organization_id', $organizationId)
            ->where('source_type', 'tax_invoice')
            ->where('source_id', $commercialDocId)
            ->get(1)
            ->getRowArray();

        if ($existing !== null) {
            return [
                'success'          => true,
                'already_posted'   => true,
                'posting_id'       => (int) $existing['posting_id'],
                'journal_entry_id' => $existing['journal_entry_id'] !== null ? (int) $existing['journal_entry_id'] : null,
            ];
        }

        $doc = $this->sales->getDocumentDetails($organizationId, $commercialDocId);
        if ($doc === null || $doc['doc_type'] !== 'tax_invoice') {
            return ['success' => false, 'message' => 'Tax invoice not found for financial posting.'];
        }

        $grossAmount    = round((float) $doc['total_amount'], 2);
        $netRevenue     = round((float) $doc['subtotal'], 2);
        $taxAmount      = round((float) $doc['tax_total'], 2);
        $journalEntryId = null;

        if ($grossAmount > 0.0 && $this->db->tableExists('chart_of_accounts') && $this->db->tableExists('journal_entries')) {
            $arId  = $this->ensureLedgerAccount('1200', 'Accounts Receivable', 'asset', 'debit');
            $revId = $this->ensureLedgerAccount('4000', 'Commercial & Service Revenue', 'revenue', 'credit');
            $taxId = $this->ensureLedgerAccount('2100', 'VAT / Sales Tax Payable', 'liability', 'credit');

            if ($arId > 0 && $revId > 0) {
                $lines = [
                    ['account_id' => $arId, 'debit' => $grossAmount, 'credit' => 0.0, 'memo' => 'AR Invoice ' . $doc['doc_number']],
                    ['account_id' => $revId, 'debit' => 0.0, 'credit' => $netRevenue, 'memo' => 'Revenue ' . $doc['doc_number']],
                ];
                if ($taxAmount > 0.0 && $taxId > 0) {
                    $lines[] = ['account_id' => $taxId, 'debit' => 0.0, 'credit' => $taxAmount, 'memo' => 'Output Tax ' . $doc['doc_number']];
                }
                $jeId = (new AccountingModel($this->db))->createJournalEntry(
                    (string) ($doc['issue_date'] ?: date('Y-m-d')),
                    'Commercial Tax Invoice ' . $doc['doc_number'],
                    $lines,
                    $actorId,
                    (string) $doc['doc_number'],
                    (string) ($doc['currency_code'] ?? 'USD'),
                );
                if ($jeId > 0) {
                    $journalEntryId = $jeId;
                }
            }
        }

        $this->db->table('commercial_financial_postings')->insert([
            'organization_id'     => $organizationId,
            'source_type'         => 'tax_invoice',
            'source_id'           => $commercialDocId,
            'reference_number'    => (string) $doc['doc_number'],
            'journal_entry_id'    => $journalEntryId,
            'posting_date'        => (string) ($doc['issue_date'] ?: date('Y-m-d')),
            'debit_account_code'  => '1200',
            'credit_account_code' => '4000',
            'gross_amount'        => $grossAmount,
            'net_revenue'         => $netRevenue,
            'tax_amount'          => $taxAmount,
            'cash_collected'      => 0.00,
            'currency_code'       => (string) ($doc['currency_code'] ?? 'USD'),
            'status'              => 'posted',
            'created_by'          => $actorId > 0 ? $actorId : null,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        return [
            'success'          => true,
            'already_posted'   => false,
            'posting_id'       => (int) $this->db->insertID(),
            'journal_entry_id' => $journalEntryId,
        ];
    }

    public function postReceiptToFinancialLedger(int $organizationId, int $receiptId, int $actorId): array
    {
        if (! $this->db->tableExists('commercial_financial_postings')) {
            return ['success' => false, 'message' => 'Financial postings table not installed.'];
        }

        $existing = $this->db->table('commercial_financial_postings')
            ->where('organization_id', $organizationId)
            ->where('source_type', 'receipt')
            ->where('source_id', $receiptId)
            ->get(1)
            ->getRowArray();

        if ($existing !== null) {
            return [
                'success'          => true,
                'already_posted'   => true,
                'posting_id'       => (int) $existing['posting_id'],
                'journal_entry_id' => $existing['journal_entry_id'] !== null ? (int) $existing['journal_entry_id'] : null,
            ];
        }

        $receipt = $this->sales->getReceiptDetails($organizationId, $receiptId);
        if ($receipt === null) {
            return ['success' => false, 'message' => 'Commercial receipt not found.'];
        }

        $amount         = round((float) $receipt['amount'], 2);
        $journalEntryId = null;

        if ($amount > 0.0 && $this->db->tableExists('chart_of_accounts') && $this->db->tableExists('journal_entries')) {
            $cashId = $this->ensureLedgerAccount('1010', 'Cash & Bank Operating', 'asset', 'debit');
            $arId   = $this->ensureLedgerAccount('1200', 'Accounts Receivable', 'asset', 'debit');

            if ($cashId > 0 && $arId > 0) {
                $jeId = (new AccountingModel($this->db))->createJournalEntry(
                    (string) ($receipt['payment_date'] ?: date('Y-m-d')),
                    'Customer Payment Receipt ' . $receipt['receipt_number'],
                    [
                        ['account_id' => $cashId, 'debit' => $amount, 'credit' => 0.0, 'memo' => 'Cash/Bank Receipt ' . $receipt['receipt_number']],
                        ['account_id' => $arId, 'debit' => 0.0, 'credit' => $amount, 'memo' => 'AR Settlement ' . ($receipt['invoice_number'] ?? $receipt['receipt_number'])],
                    ],
                    $actorId,
                    (string) $receipt['receipt_number'],
                );
                if ($jeId > 0) {
                    $journalEntryId = $jeId;
                }
            }
        }

        $this->db->table('commercial_financial_postings')->insert([
            'organization_id'     => $organizationId,
            'source_type'         => 'receipt',
            'source_id'           => $receiptId,
            'reference_number'    => (string) $receipt['receipt_number'],
            'journal_entry_id'    => $journalEntryId,
            'posting_date'        => (string) ($receipt['payment_date'] ?: date('Y-m-d')),
            'debit_account_code'  => '1010',
            'credit_account_code' => '1200',
            'gross_amount'        => $amount,
            'net_revenue'         => 0.00,
            'tax_amount'          => 0.00,
            'cash_collected'      => $amount,
            'currency_code'       => 'USD',
            'status'              => 'posted',
            'created_by'          => $actorId > 0 ? $actorId : null,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        return [
            'success'          => true,
            'already_posted'   => false,
            'posting_id'       => (int) $this->db->insertID(),
            'journal_entry_id' => $journalEntryId,
        ];
    }

    public function getCommercialFinancialReport(int $organizationId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $from = $fromDate ?: date('Y-m-01');
        $to   = $toDate ?: date('Y-m-d');

        $funnel = [
            'leads_captured'       => 0,
            'leads_converted'      => 0,
            'quotations_issued'    => 0,
            'sales_orders'         => 0,
            'service_requests'     => 0,
            'service_orders'       => 0,
            'deliveries_completed' => 0,
            'certificates_issued'  => 0,
            'tax_invoices_issued'  => 0,
            'receipts_posted'      => 0,
        ];

        $financial = [
            'gross_invoiced'          => 0.0,
            'net_revenue'             => 0.0,
            'tax_payable'             => 0.0,
            'credit_notes_applied'    => 0.0,
            'cash_collected'          => 0.0,
            'accounts_receivable_due' => 0.0,
            'service_billed_total'    => 0.0,
            'collection_rate_percent' => 0.0,
            'gl_postings_count'       => 0,
        ];

        if ($this->db->tableExists('commercial_leads')) {
            $funnel['leads_captured'] = $this->db->table('commercial_leads')
                ->where('organization_id', $organizationId)
                ->countAllResults();
            $funnel['leads_converted'] = $this->db->table('commercial_leads')
                ->where('organization_id', $organizationId)
                ->where('status', 'converted')
                ->countAllResults();
        }

        if ($this->db->tableExists('commercial_documents')) {
            $funnel['quotations_issued'] = $this->db->table('commercial_documents')
                ->where('organization_id', $organizationId)
                ->where('doc_type', 'quotation')
                ->where('issue_date >=', $from)
                ->where('issue_date <=', $to)
                ->countAllResults();
            $funnel['sales_orders'] = $this->db->table('commercial_documents')
                ->where('organization_id', $organizationId)
                ->where('doc_type', 'sales_order')
                ->where('issue_date >=', $from)
                ->where('issue_date <=', $to)
                ->countAllResults();
            $funnel['deliveries_completed'] = $this->db->table('commercial_documents')
                ->where('organization_id', $organizationId)
                ->where('doc_type', 'delivery_note')
                ->where('issue_date >=', $from)
                ->where('issue_date <=', $to)
                ->countAllResults();

            $invRow = $this->db->table('commercial_documents')
                ->select('COUNT(*) AS cnt, COALESCE(SUM(subtotal), 0) AS net_rev, COALESCE(SUM(tax_total), 0) AS tax_tot, COALESCE(SUM(total_amount), 0) AS gross_tot, COALESCE(SUM(credit_applied), 0) AS credits, COALESCE(SUM(balance_due), 0) AS ar_due')
                ->where('organization_id', $organizationId)
                ->where('doc_type', 'tax_invoice')
                ->where('status !=', 'cancelled')
                ->where('issue_date >=', $from)
                ->where('issue_date <=', $to)
                ->get()
                ->getRowArray();

            $funnel['tax_invoices_issued']        = (int) ($invRow['cnt'] ?? 0);
            $financial['net_revenue']             = round((float) ($invRow['net_rev'] ?? 0), 2);
            $financial['tax_payable']             = round((float) ($invRow['tax_tot'] ?? 0), 2);
            $financial['gross_invoiced']          = round((float) ($invRow['gross_tot'] ?? 0), 2);
            $financial['credit_notes_applied']    = round((float) ($invRow['credits'] ?? 0), 2);
            $financial['accounts_receivable_due'] = round((float) ($invRow['ar_due'] ?? 0), 2);
        }

        if ($this->db->tableExists('commercial_receipts')) {
            $rcpRow = $this->db->table('commercial_receipts')
                ->select('COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS collected')
                ->where('organization_id', $organizationId)
                ->where('status', 'posted')
                ->where('payment_date >=', $from)
                ->where('payment_date <=', $to)
                ->get()
                ->getRowArray();
            $funnel['receipts_posted']   = (int) ($rcpRow['cnt'] ?? 0);
            $financial['cash_collected'] = round((float) ($rcpRow['collected'] ?? 0), 2);
        }

        if ($this->db->tableExists('service_requests')) {
            $funnel['service_requests'] = $this->db->table('service_requests')
                ->where('organization_id', $organizationId)
                ->where('requested_date >=', $from)
                ->where('requested_date <=', $to)
                ->countAllResults();
        }
        if ($this->db->tableExists('service_orders')) {
            $svcRow = $this->db->table('service_orders')
                ->select('COUNT(*) AS cnt, COALESCE(SUM(billed_amount), 0) AS billed')
                ->where('organization_id', $organizationId)
                ->where('status !=', 'cancelled')
                ->get()
                ->getRowArray();
            $funnel['service_orders']          = (int) ($svcRow['cnt'] ?? 0);
            $financial['service_billed_total'] = round((float) ($svcRow['billed'] ?? 0), 2);
        }
        if ($this->db->tableExists('service_delivery_records')) {
            $funnel['deliveries_completed'] += $this->db->table('service_delivery_records')
                ->where('organization_id', $organizationId)
                ->where('service_date >=', $from)
                ->where('service_date <=', $to)
                ->countAllResults();
        }
        if ($this->db->tableExists('service_completion_certificates')) {
            $funnel['certificates_issued'] = $this->db->table('service_completion_certificates')
                ->where('organization_id', $organizationId)
                ->where('completion_date >=', $from)
                ->where('completion_date <=', $to)
                ->countAllResults();
        }

        $netCollectible                       = max(0.0, $financial['gross_invoiced'] - $financial['credit_notes_applied']);
        $financial['collection_rate_percent'] = $netCollectible > 0.0
            ? round(min(100.0, ($financial['cash_collected'] / $netCollectible) * 100), 2)
            : 0.0;

        $postings = [];
        if ($this->db->tableExists('commercial_financial_postings')) {
            $postings = $this->db->table('commercial_financial_postings')
                ->where('organization_id', $organizationId)
                ->where('posting_date >=', $from)
                ->where('posting_date <=', $to)
                ->orderBy('posting_id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
            $financial['gl_postings_count'] = count($postings);
        }

        return [
            'from_date' => $from,
            'to_date'   => $to,
            'funnel'    => $funnel,
            'financial' => $financial,
            'postings'  => $postings,
        ];
    }

    public function getServiceSummary(int $organizationId): array
    {
        $summary = [
            'open_requests'       => 0,
            'active_orders'       => 0,
            'delivery_records'    => 0,
            'certificates_issued' => 0,
            'total_order_value'   => 0.0,
            'total_billed_value'  => 0.0,
        ];

        if ($this->db->tableExists('service_requests')) {
            $summary['open_requests'] = $this->db->table('service_requests')
                ->where('organization_id', $organizationId)
                ->whereNotIn('status', ['billed', 'cancelled'])
                ->countAllResults();
        }
        if ($this->db->tableExists('service_orders')) {
            $row = $this->db->table('service_orders')
                ->select('COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS ord_tot, COALESCE(SUM(billed_amount), 0) AS bill_tot')
                ->where('organization_id', $organizationId)
                ->where('status !=', 'cancelled')
                ->get()
                ->getRowArray();
            $summary['active_orders']      = (int) ($row['cnt'] ?? 0);
            $summary['total_order_value']  = round((float) ($row['ord_tot'] ?? 0), 2);
            $summary['total_billed_value'] = round((float) ($row['bill_tot'] ?? 0), 2);
        }
        if ($this->db->tableExists('service_delivery_records')) {
            $summary['delivery_records'] = $this->db->table('service_delivery_records')
                ->where('organization_id', $organizationId)
                ->countAllResults();
        }
        if ($this->db->tableExists('service_completion_certificates')) {
            $summary['certificates_issued'] = $this->db->table('service_completion_certificates')
                ->where('organization_id', $organizationId)
                ->countAllResults();
        }

        return $summary;
    }

    private function calculateServiceLines(array $rawItems): array
    {
        $lines         = [];
        $subtotal      = 0.0;
        $discountTotal = 0.0;
        $taxTotal      = 0.0;
        $lineNo        = 1;

        foreach ($rawItems as $raw) {
            $description = trim((string) ($raw['description'] ?? ($raw['name'] ?? '')));
            $qty         = max(0.0, (float) ($raw['quantity'] ?? 0));
            $unitPrice   = max(0.0, (float) ($raw['unit_price'] ?? 0));
            if ($description === '' || $qty <= 0.0) {
                continue;
            }

            $discPct     = max(0.0, min(100.0, (float) ($raw['discount_percent'] ?? 0)));
            $taxRate     = max(0.0, min(100.0, (float) ($raw['tax_rate'] ?? 0)));
            $gross       = round($qty * $unitPrice, 2);
            $discAmt     = round($gross * ($discPct / 100), 2);
            $netSubtotal = round($gross - $discAmt, 2);
            $taxAmt      = round($netSubtotal * ($taxRate / 100), 2);
            $lineTotal   = round($netSubtotal + $taxAmt, 2);

            $subtotal += $netSubtotal;
            $discountTotal += $discAmt;
            $taxTotal += $taxAmt;

            $lines[] = [
                'line_no'            => $lineNo++,
                'catalog_item_id'    => ! empty($raw['catalog_item_id']) ? (int) $raw['catalog_item_id'] : null,
                'description'        => $description,
                'unit_of_measure'    => trim((string) ($raw['unit_of_measure'] ?? 'hour')) ?: 'hour',
                'quantity'           => $qty,
                'delivered_quantity' => 0.0,
                'unit_price'         => $unitPrice,
                'discount_percent'   => $discPct,
                'tax_rate'           => $taxRate,
                'line_subtotal'      => $netSubtotal,
                'line_tax'           => $taxAmt,
                'line_total'         => $lineTotal,
            ];
        }

        return [
            'lines'          => $lines,
            'subtotal'       => round($subtotal, 2),
            'discount_total' => round($discountTotal, 2),
            'tax_total'      => round($taxTotal, 2),
            'total_amount'   => round($subtotal + $taxTotal, 2),
        ];
    }

    private function ensureLedgerAccount(string $code, string $name, string $type, string $normalBalance): int
    {
        $row = $this->db->table('chart_of_accounts')
            ->where('account_code', $code)
            ->where('deleted', 0)
            ->get(1)
            ->getRowArray();

        if ($row !== null) {
            return (int) $row['account_id'];
        }

        return (new AccountingModel($this->db))->saveAccount([
            'account_code'   => $code,
            'account_name'   => $name,
            'account_type'   => $type,
            'normal_balance' => $normalBalance,
            'currency_code'  => 'USD',
        ]);
    }

    private function nextSequence(int $organizationId, string $sequenceType, string $prefix): string
    {
        $year = date('Y');
        if ($this->db->tableExists('document_sequences')) {
            return (new DocumentSequence($this->db))->nextNumber($sequenceType, $organizationId, $year, $prefix . '-' . $year . '-', 4);
        }

        return $prefix . '-' . $year . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function notifyPerson(int $personId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if ($personId <= 0 || ! $this->db->tableExists('notifications') || ! $this->db->tableExists('people')) {
            return;
        }
        if ($this->db->table('people')->where('person_id', $personId)->countAllResults() === 0) {
            return;
        }

        (new Notification($this->db))->create($personId, $title, $message, $type, $link);
    }
}
