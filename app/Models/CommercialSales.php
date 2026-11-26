<?php

namespace App\Models;

use App\Libraries\DomainEventBus;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class CommercialSales
{
    public const LEAD_STATUSES = ['new', 'contacted', 'qualified', 'converted', 'disqualified'];
    public const LEAD_SOURCES  = [
        'inbound'  => 'Inbound / Web',
        'referral' => 'Referral',
        'outbound' => 'Outbound Sales',
        'walk_in'  => 'Walk-in / Counter',
        'partner'  => 'Channel Partner',
        'campaign' => 'Marketing Campaign',
    ];
    public const OPPORTUNITY_STAGES = [
        'qualification' => ['label' => 'Qualification', 'probability' => 20],
        'discovery'     => ['label' => 'Needs Analysis', 'probability' => 40],
        'proposal'      => ['label' => 'Proposal / Quote', 'probability' => 60],
        'negotiation'   => ['label' => 'Negotiation', 'probability' => 80],
        'won'           => ['label' => 'Closed Won', 'probability' => 100],
        'lost'          => ['label' => 'Closed Lost', 'probability' => 0],
    ];
    public const DOC_TYPES = [
        'quotation'        => ['label' => 'Customer Quotation', 'prefix' => 'QTN', 'default_status' => 'draft'],
        'sales_order'      => ['label' => 'Sales Order', 'prefix' => 'SO', 'default_status' => 'confirmed'],
        'proforma_invoice' => ['label' => 'Proforma Invoice', 'prefix' => 'PF', 'default_status' => 'issued'],
        'tax_invoice'      => ['label' => 'Tax Invoice', 'prefix' => 'INV', 'default_status' => 'issued'],
        'delivery_note'    => ['label' => 'Delivery Note', 'prefix' => 'DN', 'default_status' => 'dispatched'],
        'credit_note'      => ['label' => 'Credit Note', 'prefix' => 'CN', 'default_status' => 'issued'],
        'sales_return'     => ['label' => 'Sales Return', 'prefix' => 'RET', 'default_status' => 'approved'],
    ];
    public const ALLOWED_CONVERSIONS = [
        'quotation'        => ['sales_order', 'proforma_invoice', 'tax_invoice'],
        'sales_order'      => ['proforma_invoice', 'tax_invoice', 'delivery_note'],
        'proforma_invoice' => ['tax_invoice'],
        'tax_invoice'      => ['delivery_note', 'credit_note', 'sales_return'],
        'delivery_note'    => ['tax_invoice', 'sales_return'],
        'sales_return'     => ['credit_note'],
    ];
    public const PAYMENT_METHODS = [
        'bank_transfer' => 'Bank Transfer',
        'cash'          => 'Cash',
        'card'          => 'Credit / Debit Card',
        'cheque'        => 'Cheque',
        'mobile_money'  => 'Mobile Money',
    ];

    private BaseConnection $db;
    private DomainEventBus $eventBus;

    public function __construct(?BaseConnection $db = null, ?DomainEventBus $eventBus = null)
    {
        $this->db       = $db ?? Database::connect();
        $this->eventBus = $eventBus ?? new DomainEventBus($this->db);
    }

    public function createLead(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_leads')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $contactName    = trim((string) ($data['contact_name'] ?? ''));
        if ($contactName === '') {
            return false;
        }

        $status     = in_array((string) ($data['status'] ?? 'new'), self::LEAD_STATUSES, true) ? (string) ($data['status'] ?? 'new') : 'new';
        $source     = array_key_exists((string) ($data['source'] ?? 'inbound'), self::LEAD_SOURCES) ? (string) ($data['source'] ?? 'inbound') : 'inbound';
        $leadNumber = $this->nextSequence($organizationId, 'comm_lead', 'LD');
        $now        = date('Y-m-d H:i:s');

        $inserted = $this->db->table('commercial_leads')->insert([
            'organization_id'   => $organizationId,
            'lead_number'       => $leadNumber,
            'company_name'      => trim((string) ($data['company_name'] ?? '')) ?: null,
            'contact_name'      => $contactName,
            'email'             => trim((string) ($data['email'] ?? '')) ?: null,
            'phone'             => trim((string) ($data['phone'] ?? '')) ?: null,
            'source'            => $source,
            'estimated_value'   => max(0.0, (float) ($data['estimated_value'] ?? 0)),
            'status'            => $status,
            'owner_id'          => ! empty($data['owner_id']) ? (int) $data['owner_id'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            'notes'             => trim((string) ($data['notes'] ?? '')) ?: null,
            'next_follow_up_at' => ! empty($data['next_follow_up_at']) ? $this->normalizeDateTime((string) $data['next_follow_up_at']) : null,
            'created_by'        => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $leadId = (int) $this->db->insertID();
        $this->eventBus->publish($organizationId, 'SalesLeadCreated', [
            'lead_id'     => $leadId,
            'lead_number' => $leadNumber,
            'contact'     => $contactName,
        ]);

        return $leadId;
    }

    public function updateLeadStatus(int $organizationId, int $leadId, string $status, ?string $notes = null): bool
    {
        if (! $this->db->tableExists('commercial_leads') || ! in_array($status, self::LEAD_STATUSES, true)) {
            return false;
        }

        $lead = $this->db->table('commercial_leads')
            ->where('organization_id', $organizationId)
            ->where('lead_id', $leadId)
            ->get(1)
            ->getRowArray();

        if ($lead === null) {
            return false;
        }

        $update = ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($notes !== null && trim($notes) !== '') {
            $update['notes'] = trim($notes);
        }

        return (bool) $this->db->table('commercial_leads')->where('lead_id', $leadId)->update($update);
    }

    public function convertLead(int $organizationId, int $leadId, int $actorId, array $opportunityOverrides = []): array
    {
        $lead = $this->db->table('commercial_leads')
            ->where('organization_id', $organizationId)
            ->where('lead_id', $leadId)
            ->get(1)
            ->getRowArray();

        if ($lead === null) {
            return ['success' => false, 'message' => 'Sales lead not found.'];
        }
        if ($lead['status'] === 'converted' && ! empty($lead['converted_opportunity_id'])) {
            return ['success' => false, 'message' => 'Lead has already been converted.'];
        }

        $customerId = ! empty($lead['customer_id']) ? (int) $lead['customer_id'] : 0;
        if ($customerId <= 0) {
            $customerId = $this->createCustomerFromLead($organizationId, $lead, $actorId);
        }

        $oppTitle = trim((string) ($opportunityOverrides['title'] ?? ''))
            ?: (($lead['company_name'] ?: $lead['contact_name']) . ' — Commercial Opportunity');
        $oppId = $this->createOpportunity([
            'organization_id'     => $organizationId,
            'lead_id'             => $leadId,
            'customer_id'         => $customerId,
            'title'               => $oppTitle,
            'stage'               => (string) ($opportunityOverrides['stage'] ?? 'qualification'),
            'probability'         => $opportunityOverrides['probability'] ?? null,
            'expected_value'      => isset($opportunityOverrides['expected_value']) ? (float) $opportunityOverrides['expected_value'] : (float) $lead['estimated_value'],
            'expected_close_date' => $opportunityOverrides['expected_close_date'] ?? date('Y-m-d', strtotime('+30 days')),
            'owner_id'            => ! empty($lead['owner_id']) ? (int) $lead['owner_id'] : $actorId,
            'notes'               => $lead['notes'],
            'created_by'          => $actorId,
        ]);

        if ($oppId === false) {
            return ['success' => false, 'message' => 'Failed to create opportunity from lead.'];
        }

        $this->db->table('commercial_leads')
            ->where('lead_id', $leadId)
            ->update([
                'status'                   => 'converted',
                'customer_id'              => $customerId,
                'converted_opportunity_id' => $oppId,
                'updated_at'               => date('Y-m-d H:i:s'),
            ]);

        $this->eventBus->publish($organizationId, 'SalesLeadConverted', [
            'lead_id'        => $leadId,
            'customer_id'    => $customerId,
            'opportunity_id' => $oppId,
        ]);

        return [
            'success'        => true,
            'lead_id'        => $leadId,
            'customer_id'    => $customerId,
            'opportunity_id' => $oppId,
        ];
    }

    public function getLeads(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_leads')) {
            return [];
        }

        $builder = $this->db->table('commercial_leads')
            ->select('commercial_leads.*, owner.first_name AS owner_first_name, owner.last_name AS owner_last_name')
            ->join('people AS owner', 'owner.person_id = commercial_leads.owner_id', 'left')
            ->where('commercial_leads.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('commercial_leads.status', (string) $filters['status']);
        }
        if (! empty($filters['source'])) {
            $builder->where('commercial_leads.source', (string) $filters['source']);
        }

        return $builder->orderBy('commercial_leads.lead_id', 'DESC')->get()->getResultArray();
    }

    public function createOpportunity(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_opportunities')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $title          = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return false;
        }

        $stage = array_key_exists((string) ($data['stage'] ?? 'qualification'), self::OPPORTUNITY_STAGES)
            ? (string) ($data['stage'] ?? 'qualification')
            : 'qualification';
        $defaultProb = self::OPPORTUNITY_STAGES[$stage]['probability'];
        $probability = isset($data['probability']) && $data['probability'] !== '' && $data['probability'] !== null
            ? max(0, min(100, (int) $data['probability']))
            : $defaultProb;

        $expectedValue = max(0.0, (float) ($data['expected_value'] ?? 0));
        $weightedValue = round($expectedValue * ($probability / 100), 2);
        $oppNumber     = $this->nextSequence($organizationId, 'comm_opp', 'OPP');
        $now           = date('Y-m-d H:i:s');

        $inserted = $this->db->table('commercial_opportunities')->insert([
            'organization_id'     => $organizationId,
            'opportunity_number'  => $oppNumber,
            'lead_id'             => ! empty($data['lead_id']) ? (int) $data['lead_id'] : null,
            'customer_id'         => ! empty($data['customer_id']) ? (int) $data['customer_id'] : null,
            'title'               => $title,
            'stage'               => $stage,
            'probability'         => $probability,
            'expected_value'      => $expectedValue,
            'weighted_value'      => $weightedValue,
            'expected_close_date' => ! empty($data['expected_close_date']) ? (string) $data['expected_close_date'] : null,
            'owner_id'            => ! empty($data['owner_id']) ? (int) $data['owner_id'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            'notes'               => trim((string) ($data['notes'] ?? '')) ?: null,
            'closed_at'           => in_array($stage, ['won', 'lost'], true) ? $now : null,
            'created_by'          => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $oppId = (int) $this->db->insertID();
        $this->eventBus->publish($organizationId, 'OpportunityCreated', [
            'opportunity_id'     => $oppId,
            'opportunity_number' => $oppNumber,
            'expected_value'     => $expectedValue,
            'weighted_value'     => $weightedValue,
        ]);

        return $oppId;
    }

    public function updateOpportunityStage(
        int $organizationId,
        int $opportunityId,
        string $stage,
        ?int $probability = null,
        ?string $lostReason = null,
    ): bool {
        if (! $this->db->tableExists('commercial_opportunities') || ! array_key_exists($stage, self::OPPORTUNITY_STAGES)) {
            return false;
        }

        $opp = $this->db->table('commercial_opportunities')
            ->where('organization_id', $organizationId)
            ->where('opportunity_id', $opportunityId)
            ->get(1)
            ->getRowArray();

        if ($opp === null) {
            return false;
        }

        $prob          = $probability !== null ? max(0, min(100, $probability)) : self::OPPORTUNITY_STAGES[$stage]['probability'];
        $expectedValue = (float) $opp['expected_value'];
        $now           = date('Y-m-d H:i:s');

        $update = [
            'stage'          => $stage,
            'probability'    => $prob,
            'weighted_value' => round($expectedValue * ($prob / 100), 2),
            'updated_at'     => $now,
        ];
        if (in_array($stage, ['won', 'lost'], true)) {
            $update['closed_at'] = $now;
        }
        if ($stage === 'lost' && $lostReason !== null && trim($lostReason) !== '') {
            $update['lost_reason'] = trim($lostReason);
        }

        return (bool) $this->db->table('commercial_opportunities')->where('opportunity_id', $opportunityId)->update($update);
    }

    public function getOpportunities(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_opportunities')) {
            return [];
        }

        $builder = $this->db->table('commercial_opportunities')
            ->select('commercial_opportunities.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, owner.first_name AS owner_first_name, owner.last_name AS owner_last_name')
            ->join('people AS cust', 'cust.person_id = commercial_opportunities.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_opportunities.customer_id', 'left')
            ->join('people AS owner', 'owner.person_id = commercial_opportunities.owner_id', 'left')
            ->where('commercial_opportunities.organization_id', $organizationId);

        if (! empty($filters['stage'])) {
            $builder->where('commercial_opportunities.stage', (string) $filters['stage']);
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('commercial_opportunities.customer_id', (int) $filters['customer_id']);
        }

        return $builder->orderBy('commercial_opportunities.opportunity_id', 'DESC')->get()->getResultArray();
    }

    public function createDocument(array $data, array $items): false|int
    {
        if (! $this->db->tableExists('commercial_documents') || ! $this->db->tableExists('commercial_document_items')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $docType        = (string) ($data['doc_type'] ?? '');
        $customerId     = (int) ($data['customer_id'] ?? 0);
        if (! array_key_exists($docType, self::DOC_TYPES) || $customerId <= 0 || $items === []) {
            return false;
        }

        $totals = $this->calculateItems($items);
        if ($totals['lines'] === []) {
            return false;
        }

        $typeMeta   = self::DOC_TYPES[$docType];
        $docNumber  = trim((string) ($data['doc_number'] ?? '')) ?: $this->nextSequence($organizationId, 'comm_' . $docType, $typeMeta['prefix']);
        $issueDate  = ! empty($data['issue_date']) ? (string) $data['issue_date'] : date('Y-m-d');
        $dueDate    = ! empty($data['due_date']) ? (string) $data['due_date'] : ($docType === 'tax_invoice' ? date('Y-m-d', strtotime($issueDate . ' +30 days')) : null);
        $validUntil = ! empty($data['valid_until']) ? (string) $data['valid_until'] : (in_array($docType, ['quotation', 'proforma_invoice'], true) ? date('Y-m-d', strtotime($issueDate . ' +14 days')) : null);
        $status     = trim((string) ($data['status'] ?? $typeMeta['default_status'])) ?: $typeMeta['default_status'];
        $now        = date('Y-m-d H:i:s');

        $balanceDue = $docType === 'tax_invoice' ? $totals['total_amount'] : 0.0;

        $this->db->transBegin();
        $this->db->table('commercial_documents')->insert([
            'organization_id'      => $organizationId,
            'doc_type'             => $docType,
            'doc_number'           => $docNumber,
            'customer_id'          => $customerId,
            'opportunity_id'       => ! empty($data['opportunity_id']) ? (int) $data['opportunity_id'] : null,
            'source_document_id'   => ! empty($data['source_document_id']) ? (int) $data['source_document_id'] : null,
            'salesperson_id'       => ! empty($data['salesperson_id']) ? (int) $data['salesperson_id'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            'department_id'        => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'issue_date'           => $issueDate,
            'due_date'             => $dueDate,
            'valid_until'          => $validUntil,
            'currency_code'        => strtoupper(substr(trim((string) ($data['currency_code'] ?? 'USD')), 0, 3)) ?: 'USD',
            'tax_registration_no'  => trim((string) ($data['tax_registration_no'] ?? '')) ?: null,
            'subtotal'             => $totals['subtotal'],
            'discount_total'       => $totals['discount_total'],
            'tax_total'            => $totals['tax_total'],
            'total_amount'         => $totals['total_amount'],
            'amount_paid'          => 0.00,
            'credit_applied'       => 0.00,
            'balance_due'          => $balanceDue,
            'status'               => $status,
            'delivery_address'     => trim((string) ($data['delivery_address'] ?? '')) ?: null,
            'transport_details'    => trim((string) ($data['transport_details'] ?? '')) ?: null,
            'return_reason'        => trim((string) ($data['return_reason'] ?? '')) ?: null,
            'restock_items'        => ! empty($data['restock_items']) ? 1 : 0,
            'terms_and_conditions' => trim((string) ($data['terms_and_conditions'] ?? '')) ?: null,
            'notes'                => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_by'           => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $docId = (int) $this->db->insertID();

        foreach ($totals['lines'] as $line) {
            $line['organization_id']   = $organizationId;
            $line['commercial_doc_id'] = $docId;
            $this->db->table('commercial_document_items')->insert($line);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }
        $this->db->transCommit();

        if (! empty($data['opportunity_id']) && $docType === 'quotation') {
            $this->updateOpportunityStage($organizationId, (int) $data['opportunity_id'], 'proposal');
        } elseif (! empty($data['opportunity_id']) && in_array($docType, ['sales_order', 'tax_invoice'], true)) {
            $this->updateOpportunityStage($organizationId, (int) $data['opportunity_id'], 'won');
        }

        $this->eventBus->publish($organizationId, 'CommercialDocumentCreated', [
            'commercial_doc_id' => $docId,
            'doc_type'          => $docType,
            'doc_number'        => $docNumber,
            'customer_id'       => $customerId,
            'total_amount'      => $totals['total_amount'],
        ]);

        return $docId;
    }

    public function convertDocument(
        int $organizationId,
        int $sourceDocId,
        string $targetType,
        int $actorId,
        array $overrides = [],
        ?array $customItems = null,
    ): array {
        $source = $this->getDocumentDetails($organizationId, $sourceDocId);
        if ($source === null) {
            return ['success' => false, 'message' => 'Source document not found.'];
        }

        $sourceType     = (string) $source['doc_type'];
        $allowedTargets = self::ALLOWED_CONVERSIONS[$sourceType] ?? [];
        if (! in_array($targetType, $allowedTargets, true)) {
            return ['success' => false, 'message' => "Cannot convert {$sourceType} directly to {$targetType}."];
        }

        $items      = $customItems !== null && $customItems !== [] ? $customItems : $source['items'];
        $newDocData = array_merge([
            'organization_id'      => $organizationId,
            'doc_type'             => $targetType,
            'customer_id'          => (int) $source['customer_id'],
            'opportunity_id'       => ! empty($source['opportunity_id']) ? (int) $source['opportunity_id'] : null,
            'source_document_id'   => $sourceDocId,
            'salesperson_id'       => ! empty($source['salesperson_id']) ? (int) $source['salesperson_id'] : $actorId,
            'department_id'        => ! empty($source['department_id']) ? (int) $source['department_id'] : null,
            'currency_code'        => (string) ($source['currency_code'] ?? 'USD'),
            'tax_registration_no'  => $source['tax_registration_no'] ?? null,
            'delivery_address'     => $source['delivery_address'] ?? null,
            'terms_and_conditions' => $source['terms_and_conditions'] ?? null,
            'notes'                => 'Converted from ' . $source['doc_number'],
            'created_by'           => $actorId,
        ], $overrides);

        $newDocId = $this->createDocument($newDocData, $items);
        if ($newDocId === false) {
            return ['success' => false, 'message' => 'Failed to create converted document.'];
        }

        if ($sourceType === 'quotation' && in_array($targetType, ['sales_order', 'proforma_invoice', 'tax_invoice'], true)) {
            $this->db->table('commercial_documents')
                ->where('commercial_doc_id', $sourceDocId)
                ->update(['status' => 'accepted', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        $newDoc = $this->getDocumentDetails($organizationId, $newDocId);

        return [
            'success'           => true,
            'commercial_doc_id' => $newDocId,
            'doc_type'          => $targetType,
            'doc_number'        => $newDoc['doc_number'] ?? '',
            'total_amount'      => (float) ($newDoc['total_amount'] ?? 0),
        ];
    }

    public function confirmDelivery(
        int $organizationId,
        int $deliveryDocId,
        int $actorId,
        string $receivedByName,
        ?string $notes = null,
    ): bool {
        $doc = $this->getDocumentDetails($organizationId, $deliveryDocId);
        if ($doc === null || $doc['doc_type'] !== 'delivery_note') {
            return false;
        }

        $now     = date('Y-m-d H:i:s');
        $updated = (bool) $this->db->table('commercial_documents')
            ->where('commercial_doc_id', $deliveryDocId)
            ->update([
                'status'           => 'delivered',
                'received_by_name' => trim($receivedByName) ?: 'Customer',
                'delivered_at'     => $now,
                'notes'            => $notes !== null && trim($notes) !== '' ? trim($notes) : $doc['notes'],
                'updated_at'       => $now,
            ]);

        if (! $updated) {
            return false;
        }

        foreach ($doc['items'] as $item) {
            $this->db->table('commercial_document_items')
                ->where('doc_item_id', (int) $item['doc_item_id'])
                ->update(['delivered_quantity' => (float) $item['quantity']]);
        }

        if (! empty($doc['source_document_id'])) {
            $source = $this->getDocumentDetails($organizationId, (int) $doc['source_document_id']);
            if ($source !== null && $source['doc_type'] === 'sales_order') {
                foreach ($source['items'] as $srcLine) {
                    foreach ($doc['items'] as $delLine) {
                        if ((int) $srcLine['line_no'] === (int) $delLine['line_no']) {
                            $newDelQty = min((float) $srcLine['quantity'], (float) $srcLine['delivered_quantity'] + (float) $delLine['quantity']);
                            $this->db->table('commercial_document_items')
                                ->where('doc_item_id', (int) $srcLine['doc_item_id'])
                                ->update(['delivered_quantity' => $newDelQty]);
                        }
                    }
                }
                $this->db->table('commercial_documents')
                    ->where('commercial_doc_id', (int) $source['commercial_doc_id'])
                    ->update(['status' => 'delivered', 'updated_at' => $now]);
            }
        }

        $this->eventBus->publish($organizationId, 'DeliveryNoteConfirmed', [
            'commercial_doc_id' => $deliveryDocId,
            'doc_number'        => $doc['doc_number'],
            'received_by_name'  => $receivedByName,
            'actor_id'          => $actorId,
        ]);

        return true;
    }

    public function recordReceipt(array $data): array
    {
        if (! $this->db->tableExists('commercial_receipts')) {
            return ['success' => false, 'message' => 'Commercial receipts table is not installed.'];
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $customerId     = (int) ($data['customer_id'] ?? 0);
        $invoiceDocId   = ! empty($data['invoice_doc_id']) ? (int) $data['invoice_doc_id'] : null;
        $amount         = round((float) ($data['amount'] ?? 0), 2);
        $method         = array_key_exists((string) ($data['payment_method'] ?? 'bank_transfer'), self::PAYMENT_METHODS)
            ? (string) ($data['payment_method'] ?? 'bank_transfer')
            : 'bank_transfer';

        if ($amount <= 0.0) {
            return ['success' => false, 'message' => 'Receipt amount must be greater than zero.'];
        }

        $invoice = null;
        if ($invoiceDocId !== null) {
            $invoice = $this->db->table('commercial_documents')
                ->where('organization_id', $organizationId)
                ->where('commercial_doc_id', $invoiceDocId)
                ->where('doc_type', 'tax_invoice')
                ->get(1)
                ->getRowArray();

            if ($invoice === null) {
                return ['success' => false, 'message' => 'Tax invoice not found.'];
            }
            if ($customerId <= 0) {
                $customerId = (int) $invoice['customer_id'];
            }
        }

        if ($customerId <= 0) {
            return ['success' => false, 'message' => 'Customer is required.'];
        }

        $receiptNumber = $this->nextSequence($organizationId, 'comm_receipt', 'RCP');
        $paymentDate   = ! empty($data['payment_date']) ? (string) $data['payment_date'] : date('Y-m-d');
        $now           = date('Y-m-d H:i:s');

        $this->db->transBegin();
        $this->db->table('commercial_receipts')->insert([
            'organization_id' => $organizationId,
            'receipt_number'  => $receiptNumber,
            'customer_id'     => $customerId,
            'invoice_doc_id'  => $invoiceDocId,
            'payment_date'    => $paymentDate,
            'amount'          => $amount,
            'payment_method'  => $method,
            'reference_no'    => trim((string) ($data['reference_no'] ?? '')) ?: null,
            'deposit_account' => trim((string) ($data['deposit_account'] ?? '')) ?: null,
            'received_by'     => ! empty($data['received_by']) ? (int) $data['received_by'] : null,
            'status'          => 'posted',
            'notes'           => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_at'      => $now,
        ]);
        $receiptId = (int) $this->db->insertID();

        $invoiceStatus = null;
        $newBalance    = null;
        if ($invoice !== null) {
            $newPaid       = round((float) $invoice['amount_paid'] + $amount, 2);
            $creditApplied = (float) $invoice['credit_applied'];
            $totalAmount   = (float) $invoice['total_amount'];
            $newBalance    = max(0.0, round($totalAmount - $newPaid - $creditApplied, 2));
            $invoiceStatus = $newBalance <= 0.009 ? 'paid' : 'partially_paid';

            $this->db->table('commercial_documents')
                ->where('commercial_doc_id', $invoiceDocId)
                ->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'status'      => $invoiceStatus,
                    'updated_at'  => $now,
                ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Failed to save customer receipt.'];
        }
        $this->db->transCommit();

        $this->eventBus->publish($organizationId, 'CustomerReceiptRecorded', [
            'commercial_receipt_id' => $receiptId,
            'receipt_number'        => $receiptNumber,
            'customer_id'           => $customerId,
            'invoice_doc_id'        => $invoiceDocId,
            'amount'                => $amount,
        ]);

        return [
            'success'        => true,
            'receipt_id'     => $receiptId,
            'receipt_number' => $receiptNumber,
            'invoice_status' => $invoiceStatus,
            'balance_due'    => $newBalance,
        ];
    }

    public function createSalesReturn(
        int $organizationId,
        int $sourceDocId,
        int $actorId,
        array $returnItems,
        string $reason,
        bool $restock = true,
        bool $autoCreateCreditNote = true,
    ): array {
        $source = $this->getDocumentDetails($organizationId, $sourceDocId);
        if ($source === null || ! in_array($source['doc_type'], ['tax_invoice', 'delivery_note'], true)) {
            return ['success' => false, 'message' => 'Sales returns must reference a tax invoice or delivery note.'];
        }

        $validatedItems = [];

        foreach ($returnItems as $retLine) {
            $qty = max(0.0, (float) ($retLine['quantity'] ?? 0));
            if ($qty <= 0.0) {
                continue;
            }
            $validatedItems[] = [
                'item_id'          => $retLine['item_id'] ?? null,
                'description'      => (string) ($retLine['description'] ?? 'Returned item'),
                'quantity'         => $qty,
                'unit_price'       => max(0.0, (float) ($retLine['unit_price'] ?? 0)),
                'discount_percent' => max(0.0, (float) ($retLine['discount_percent'] ?? 0)),
                'tax_rate'         => max(0.0, (float) ($retLine['tax_rate'] ?? 0)),
            ];
        }

        if ($validatedItems === []) {
            return ['success' => false, 'message' => 'At least one returned line item with positive quantity is required.'];
        }

        $returnDocId = $this->createDocument([
            'organization_id'    => $organizationId,
            'doc_type'           => 'sales_return',
            'customer_id'        => (int) $source['customer_id'],
            'opportunity_id'     => ! empty($source['opportunity_id']) ? (int) $source['opportunity_id'] : null,
            'source_document_id' => $sourceDocId,
            'currency_code'      => (string) ($source['currency_code'] ?? 'USD'),
            'return_reason'      => trim($reason) ?: 'Customer return',
            'restock_items'      => $restock ? 1 : 0,
            'status'             => 'approved',
            'notes'              => 'Return against ' . $source['doc_number'] . ': ' . trim($reason),
            'created_by'         => $actorId,
        ], $validatedItems);

        if ($returnDocId === false) {
            return ['success' => false, 'message' => 'Could not create sales return.'];
        }

        $creditNoteId  = null;
        $creditApplied = false;
        if ($autoCreateCreditNote) {
            $cn = $this->convertDocument($organizationId, $returnDocId, 'credit_note', $actorId, [
                'return_reason' => trim($reason) ?: 'Credit for sales return',
                'notes'         => 'Auto-issued credit note for sales return',
            ]);
            if ($cn['success']) {
                $creditNoteId = (int) $cn['commercial_doc_id'];
                if ($source['doc_type'] === 'tax_invoice') {
                    $applied       = $this->applyCreditNote($organizationId, $creditNoteId, $sourceDocId, $actorId);
                    $creditApplied = $applied['success'];
                }
            }
        }

        return [
            'success'        => true,
            'return_doc_id'  => $returnDocId,
            'credit_note_id' => $creditNoteId,
            'credit_applied' => $creditApplied,
        ];
    }

    public function applyCreditNote(int $organizationId, int $creditNoteId, int $invoiceDocId, int $actorId): array
    {
        $cn = $this->db->table('commercial_documents')
            ->where('organization_id', $organizationId)
            ->where('commercial_doc_id', $creditNoteId)
            ->where('doc_type', 'credit_note')
            ->get(1)
            ->getRowArray();

        $inv = $this->db->table('commercial_documents')
            ->where('organization_id', $organizationId)
            ->where('commercial_doc_id', $invoiceDocId)
            ->where('doc_type', 'tax_invoice')
            ->get(1)
            ->getRowArray();

        if ($cn === null || $inv === null) {
            return ['success' => false, 'message' => 'Credit note or tax invoice not found.'];
        }
        if ((int) $cn['customer_id'] !== (int) $inv['customer_id']) {
            return ['success' => false, 'message' => 'Credit note and tax invoice must belong to the same customer.'];
        }
        if (in_array($cn['status'], ['applied', 'cancelled'], true)) {
            return ['success' => false, 'message' => 'Credit note has already been applied or cancelled.'];
        }

        $creditAmount     = min((float) $cn['total_amount'], (float) $inv['balance_due']);
        $now              = date('Y-m-d H:i:s');
        $newCreditApplied = round((float) $inv['credit_applied'] + $creditAmount, 2);
        $newBalance       = max(0.0, round((float) $inv['total_amount'] - (float) $inv['amount_paid'] - $newCreditApplied, 2));
        $newInvStatus     = $newBalance <= 0.009 ? 'paid' : (((float) $inv['amount_paid'] + $newCreditApplied) > 0 ? 'partially_paid' : (string) $inv['status']);

        $this->db->transBegin();
        $this->db->table('commercial_documents')
            ->where('commercial_doc_id', $invoiceDocId)
            ->update([
                'credit_applied' => $newCreditApplied,
                'balance_due'    => $newBalance,
                'status'         => $newInvStatus,
                'updated_at'     => $now,
            ]);
        $this->db->table('commercial_documents')
            ->where('commercial_doc_id', $creditNoteId)
            ->update([
                'status'         => 'applied',
                'credit_applied' => $creditAmount,
                'updated_at'     => $now,
            ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Failed to apply credit note.'];
        }
        $this->db->transCommit();

        $this->eventBus->publish($organizationId, 'CreditNoteApplied', [
            'credit_note_id' => $creditNoteId,
            'invoice_doc_id' => $invoiceDocId,
            'credit_amount'  => $creditAmount,
            'actor_id'       => $actorId,
        ]);

        return [
            'success'        => true,
            'applied_amount' => $creditAmount,
            'invoice_status' => $newInvStatus,
            'balance_due'    => $newBalance,
        ];
    }

    public function getCustomerStatement(int $organizationId, int $customerId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $to   = $toDate !== null && trim($toDate) !== '' ? trim($toDate) : date('Y-m-d');
        $from = $fromDate !== null && trim($fromDate) !== '' ? trim($fromDate) : date('Y-m-01');

        $customer = $this->db->table('people')
            ->select('people.person_id, people.first_name, people.last_name, people.email, people.phone_number, people.address_1, customers.company_name, customers.account_number, customers.credit_limit')
            ->join('customers', 'customers.person_id = people.person_id', 'left')
            ->where('people.person_id', $customerId)
            ->get(1)
            ->getRowArray();

        $invoices = $this->db->table('commercial_documents')
            ->where('organization_id', $organizationId)
            ->where('customer_id', $customerId)
            ->where('doc_type', 'tax_invoice')
            ->where('status !=', 'cancelled')
            ->where('issue_date <=', $to)
            ->orderBy('issue_date', 'ASC')
            ->orderBy('commercial_doc_id', 'ASC')
            ->get()
            ->getResultArray();

        $creditNotes = $this->db->table('commercial_documents')
            ->where('organization_id', $organizationId)
            ->where('customer_id', $customerId)
            ->where('doc_type', 'credit_note')
            ->where('status !=', 'cancelled')
            ->where('issue_date <=', $to)
            ->orderBy('issue_date', 'ASC')
            ->orderBy('commercial_doc_id', 'ASC')
            ->get()
            ->getResultArray();

        $receipts = $this->db->table('commercial_receipts')
            ->where('organization_id', $organizationId)
            ->where('customer_id', $customerId)
            ->where('status', 'posted')
            ->where('payment_date <=', $to)
            ->orderBy('payment_date', 'ASC')
            ->orderBy('commercial_receipt_id', 'ASC')
            ->get()
            ->getResultArray();

        $openingBalance = 0.0;
        $entries        = [];
        $totalInvoiced  = 0.0;
        $totalReceipts  = 0.0;
        $totalCredits   = 0.0;

        foreach ($invoices as $inv) {
            $amt = (float) $inv['total_amount'];
            if ($inv['issue_date'] < $from) {
                $openingBalance += $amt;
            } else {
                $totalInvoiced += $amt;
                $entries[] = [
                    'date'        => $inv['issue_date'],
                    'type'        => 'Tax Invoice',
                    'reference'   => $inv['doc_number'],
                    'description' => 'Tax Invoice ' . $inv['doc_number'] . ($inv['due_date'] ? (' (Due ' . $inv['due_date'] . ')') : ''),
                    'debit'       => $amt,
                    'credit'      => 0.0,
                    'sort_order'  => 1,
                ];
            }
        }

        foreach ($receipts as $rcp) {
            $amt = (float) $rcp['amount'];
            if ($rcp['payment_date'] < $from) {
                $openingBalance -= $amt;
            } else {
                $totalReceipts += $amt;
                $entries[] = [
                    'date'        => $rcp['payment_date'],
                    'type'        => 'Payment Receipt',
                    'reference'   => $rcp['receipt_number'],
                    'description' => 'Payment via ' . (self::PAYMENT_METHODS[$rcp['payment_method']] ?? $rcp['payment_method']) . ($rcp['reference_no'] ? (' #' . $rcp['reference_no']) : ''),
                    'debit'       => 0.0,
                    'credit'      => $amt,
                    'sort_order'  => 2,
                ];
            }
        }

        foreach ($creditNotes as $cn) {
            $amt = (float) $cn['total_amount'];
            if ($cn['issue_date'] < $from) {
                $openingBalance -= $amt;
            } else {
                $totalCredits += $amt;
                $entries[] = [
                    'date'        => $cn['issue_date'],
                    'type'        => 'Credit Note',
                    'reference'   => $cn['doc_number'],
                    'description' => 'Credit Note ' . $cn['doc_number'] . ($cn['return_reason'] ? (' — ' . $cn['return_reason']) : ''),
                    'debit'       => 0.0,
                    'credit'      => $amt,
                    'sort_order'  => 3,
                ];
            }
        }

        usort($entries, static function (array $a, array $b): int {
            $cmp = strcmp($a['date'], $b['date']);

            return $cmp !== 0 ? $cmp : ($a['sort_order'] <=> $b['sort_order']);
        });

        $openingBalance = round($openingBalance, 2);
        $running        = $openingBalance;

        foreach ($entries as &$entry) {
            $running                  = round($running + $entry['debit'] - $entry['credit'], 2);
            $entry['running_balance'] = $running;
        }
        unset($entry);

        $aging = [
            'current'      => 0.0,
            'days_1_30'    => 0.0,
            'days_31_60'   => 0.0,
            'days_61_90'   => 0.0,
            'days_90_plus' => 0.0,
        ];
        $asOfTs = strtotime($to);

        foreach ($invoices as $inv) {
            $bal = (float) $inv['balance_due'];
            if ($bal <= 0.009) {
                continue;
            }
            $dueTs       = strtotime((string) ($inv['due_date'] ?: $inv['issue_date']));
            $daysPastDue = (int) floor(($asOfTs - $dueTs) / 86400);
            if ($daysPastDue <= 0) {
                $aging['current'] = round($aging['current'] + $bal, 2);
            } elseif ($daysPastDue <= 30) {
                $aging['days_1_30'] = round($aging['days_1_30'] + $bal, 2);
            } elseif ($daysPastDue <= 60) {
                $aging['days_31_60'] = round($aging['days_31_60'] + $bal, 2);
            } elseif ($daysPastDue <= 90) {
                $aging['days_61_90'] = round($aging['days_61_90'] + $bal, 2);
            } else {
                $aging['days_90_plus'] = round($aging['days_90_plus'] + $bal, 2);
            }
        }

        return [
            'customer'        => $customer,
            'from_date'       => $from,
            'to_date'         => $to,
            'opening_balance' => $openingBalance,
            'total_invoiced'  => round($totalInvoiced, 2),
            'total_receipts'  => round($totalReceipts, 2),
            'total_credits'   => round($totalCredits, 2),
            'closing_balance' => round($running, 2),
            'entries'         => $entries,
            'aging'           => $aging,
        ];
    }

    public function getDocuments(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_documents')) {
            return [];
        }

        $builder = $this->db->table('commercial_documents')
            ->select('commercial_documents.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, src.doc_number AS source_doc_number')
            ->join('people AS cust', 'cust.person_id = commercial_documents.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_documents.customer_id', 'left')
            ->join('commercial_documents AS src', 'src.commercial_doc_id = commercial_documents.source_document_id', 'left')
            ->where('commercial_documents.organization_id', $organizationId);

        if (! empty($filters['doc_type'])) {
            $docType = $filters['doc_type'];
            if (is_array($docType)) {
                $builder->whereIn('commercial_documents.doc_type', $docType);
            } else {
                $builder->where('commercial_documents.doc_type', (string) $docType);
            }
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('commercial_documents.customer_id', (int) $filters['customer_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('commercial_documents.status', (string) $filters['status']);
        }

        return $builder->orderBy('commercial_documents.commercial_doc_id', 'DESC')->get()->getResultArray();
    }

    public function getReceiptDetails(int $organizationId, int $receiptId): ?array
    {
        if (! $this->db->tableExists('commercial_receipts')) {
            return null;
        }

        return $this->db->table('commercial_receipts')
            ->select('commercial_receipts.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, inv.doc_number AS invoice_number, rec.first_name AS receiver_first_name, rec.last_name AS receiver_last_name')
            ->join('people AS cust', 'cust.person_id = commercial_receipts.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_receipts.customer_id', 'left')
            ->join('commercial_documents AS inv', 'inv.commercial_doc_id = commercial_receipts.invoice_doc_id', 'left')
            ->join('people AS rec', 'rec.person_id = commercial_receipts.received_by', 'left')
            ->where('commercial_receipts.organization_id', $organizationId)
            ->where('commercial_receipts.commercial_receipt_id', $receiptId)
            ->get(1)
            ->getRowArray();
    }

    public function getDocumentDetails(int $organizationId, int $docId): ?array
    {
        if (! $this->db->tableExists('commercial_documents')) {
            return null;
        }

        $doc = $this->db->table('commercial_documents')
            ->select('commercial_documents.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, cust.email AS customer_email, cust.phone_number AS customer_phone, customers.company_name AS customer_company, src.doc_number AS source_doc_number')
            ->join('people AS cust', 'cust.person_id = commercial_documents.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_documents.customer_id', 'left')
            ->join('commercial_documents AS src', 'src.commercial_doc_id = commercial_documents.source_document_id', 'left')
            ->where('commercial_documents.organization_id', $organizationId)
            ->where('commercial_documents.commercial_doc_id', $docId)
            ->get(1)
            ->getRowArray();

        if ($doc === null) {
            return null;
        }

        $doc['items'] = $this->db->table('commercial_document_items')
            ->where('organization_id', $organizationId)
            ->where('commercial_doc_id', $docId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $doc['child_documents'] = $this->db->table('commercial_documents')
            ->select('commercial_doc_id, doc_type, doc_number, status, total_amount, issue_date')
            ->where('organization_id', $organizationId)
            ->where('source_document_id', $docId)
            ->orderBy('commercial_doc_id', 'ASC')
            ->get()
            ->getResultArray();

        $doc['receipts'] = $this->db->tableExists('commercial_receipts')
            ? $this->db->table('commercial_receipts')
                ->where('organization_id', $organizationId)
                ->where('invoice_doc_id', $docId)
                ->orderBy('commercial_receipt_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $doc;
    }

    public function getReceipts(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_receipts')) {
            return [];
        }

        $builder = $this->db->table('commercial_receipts')
            ->select('commercial_receipts.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, inv.doc_number AS invoice_number')
            ->join('people AS cust', 'cust.person_id = commercial_receipts.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_receipts.customer_id', 'left')
            ->join('commercial_documents AS inv', 'inv.commercial_doc_id = commercial_receipts.invoice_doc_id', 'left')
            ->where('commercial_receipts.organization_id', $organizationId);

        if (! empty($filters['customer_id'])) {
            $builder->where('commercial_receipts.customer_id', (int) $filters['customer_id']);
        }

        return $builder->orderBy('commercial_receipts.commercial_receipt_id', 'DESC')->get()->getResultArray();
    }

    public function getPipelineSummary(int $organizationId): array
    {
        $summary = [
            'leads_open'         => 0,
            'opportunities_open' => 0,
            'weighted_pipeline'  => 0.0,
            'quotations'         => 0,
            'sales_orders'       => 0,
            'proforma_invoices'  => 0,
            'tax_invoices'       => 0,
            'delivery_notes'     => 0,
            'credit_notes'       => 0,
            'sales_returns'      => 0,
            'total_invoiced'     => 0.0,
            'total_receivables'  => 0.0,
            'total_receipts'     => 0.0,
        ];

        if ($this->db->tableExists('commercial_leads')) {
            $summary['leads_open'] = $this->db->table('commercial_leads')
                ->where('organization_id', $organizationId)
                ->whereNotIn('status', ['converted', 'disqualified'])
                ->countAllResults();
        }

        if ($this->db->tableExists('commercial_opportunities')) {
            $opps = $this->db->table('commercial_opportunities')
                ->select('stage, weighted_value')
                ->where('organization_id', $organizationId)
                ->get()
                ->getResultArray();

            foreach ($opps as $opp) {
                if (! in_array($opp['stage'], ['won', 'lost'], true)) {
                    $summary['opportunities_open']++;
                    $summary['weighted_pipeline'] = round($summary['weighted_pipeline'] + (float) $opp['weighted_value'], 2);
                }
            }
        }

        if ($this->db->tableExists('commercial_documents')) {
            $docs = $this->db->table('commercial_documents')
                ->select('doc_type, status, total_amount, balance_due')
                ->where('organization_id', $organizationId)
                ->where('status !=', 'cancelled')
                ->get()
                ->getResultArray();
            $keyMap = [
                'quotation'        => 'quotations',
                'sales_order'      => 'sales_orders',
                'proforma_invoice' => 'proforma_invoices',
                'tax_invoice'      => 'tax_invoices',
                'delivery_note'    => 'delivery_notes',
                'credit_note'      => 'credit_notes',
                'sales_return'     => 'sales_returns',
            ];

            foreach ($docs as $d) {
                $k = $keyMap[$d['doc_type']] ?? null;
                if ($k !== null) {
                    $summary[$k]++;
                }
                if ($d['doc_type'] === 'tax_invoice') {
                    $summary['total_invoiced']    = round($summary['total_invoiced'] + (float) $d['total_amount'], 2);
                    $summary['total_receivables'] = round($summary['total_receivables'] + (float) $d['balance_due'], 2);
                }
            }
        }

        if ($this->db->tableExists('commercial_receipts')) {
            $row = $this->db->table('commercial_receipts')
                ->selectSum('amount')
                ->where('organization_id', $organizationId)
                ->where('status', 'posted')
                ->get()
                ->getRowArray();
            $summary['total_receipts'] = round((float) ($row['amount'] ?? 0), 2);
        }

        return $summary;
    }

    private function calculateItems(array $rawItems): array
    {
        $lines         = [];
        $subtotal      = 0.0;
        $discountTotal = 0.0;
        $taxTotal      = 0.0;
        $lineNo        = 1;

        foreach ($rawItems as $raw) {
            $description = trim((string) ($raw['description'] ?? ''));
            $qty         = max(0.0, (float) ($raw['quantity'] ?? 0));
            $unitPrice   = max(0.0, (float) ($raw['unit_price'] ?? 0));
            if ($description === '' || $qty <= 0.0) {
                continue;
            }

            $discountPct = max(0.0, min(100.0, (float) ($raw['discount_percent'] ?? 0)));
            $taxRate     = max(0.0, min(100.0, (float) ($raw['tax_rate'] ?? 0)));

            $gross       = round($qty * $unitPrice, 2);
            $discAmt     = round($gross * ($discountPct / 100), 2);
            $netSubtotal = round($gross - $discAmt, 2);
            $taxAmt      = round($netSubtotal * ($taxRate / 100), 2);
            $lineTotal   = round($netSubtotal + $taxAmt, 2);

            $subtotal += $netSubtotal;
            $discountTotal += $discAmt;
            $taxTotal += $taxAmt;

            $lines[] = [
                'line_no'            => $lineNo++,
                'item_id'            => ! empty($raw['item_id']) ? (int) $raw['item_id'] : null,
                'description'        => $description,
                'quantity'           => $qty,
                'delivered_quantity' => 0.0,
                'returned_quantity'  => 0.0,
                'unit_price'         => $unitPrice,
                'discount_percent'   => $discountPct,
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

    private function createCustomerFromLead(int $organizationId, array $lead, int $actorId): int
    {
        $parts     = preg_split('/\s+/', trim((string) $lead['contact_name']), 2) ?: ['Customer'];
        $firstName = $parts[0] ?: 'Customer';
        $lastName  = $parts[1] ?? ($lead['company_name'] ?: 'Account');

        $personRow = [
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'email'        => (string) ($lead['email'] ?? ''),
            'phone_number' => (string) ($lead['phone'] ?? ''),
        ];
        if ($this->db->fieldExists('organization_id', 'people')) {
            $personRow['organization_id'] = $organizationId;
        }
        $this->db->table('people')->insert($personRow);
        $personId = (int) $this->db->insertID();

        $custRow = [
            'person_id'    => $personId,
            'company_name' => $lead['company_name'] ?: ($firstName . ' ' . $lastName),
            'taxable'      => 1,
            'deleted'      => 0,
            'date'         => date('Y-m-d H:i:s'),
            'employee_id'  => $actorId > 0 ? $actorId : 1,
        ];
        if ($this->db->fieldExists('organization_id', 'customers')) {
            $custRow['organization_id'] = $organizationId;
        }
        $this->db->table('customers')->insert($custRow);

        return $personId;
    }

    private function nextSequence(int $organizationId, string $sequenceType, string $prefix): string
    {
        $year = date('Y');
        if ($this->db->tableExists('document_sequences')) {
            return (new DocumentSequence($this->db))->nextNumber($sequenceType, $organizationId, $year, $prefix . '-' . $year . '-', 4);
        }

        return $prefix . '-' . $year . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function normalizeDateTime(string $raw): string
    {
        $clean = str_replace('T', ' ', trim($raw));
        if (strlen($clean) === 10) {
            return $clean . ' 09:00:00';
        }
        if (strlen($clean) === 16) {
            return $clean . ':00';
        }
        $ts = strtotime($clean);

        return $ts !== false ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
    }
}
