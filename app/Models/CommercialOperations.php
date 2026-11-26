<?php

namespace App\Models;

use App\Libraries\DomainEventBus;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class CommercialOperations
{
    public const CATALOG_TYPES = [
        'product' => 'Product',
        'service' => 'Service',
    ];
    public const BILLING_CYCLES = [
        'one_time'  => 'One-Time',
        'hourly'    => 'Hourly',
        'monthly'   => 'Monthly',
        'quarterly' => 'Quarterly',
        'annual'    => 'Annual',
    ];
    public const CUSTOMER_SEGMENTS = [
        'standard'   => 'Standard / Retail',
        'wholesale'  => 'Wholesale',
        'enterprise' => 'Enterprise',
        'government' => 'Government / Public',
        'vip'        => 'VIP / Key Account',
    ];
    public const DISCOUNT_TYPES = [
        'percent' => 'Percentage (%)',
        'fixed'   => 'Fixed Amount',
    ];
    public const DISCOUNT_SCOPES = [
        'all'          => 'All Catalogue Items',
        'product'      => 'All Products',
        'service'      => 'All Services',
        'category'     => 'Specific Category',
        'catalog_item' => 'Specific Catalogue Item',
        'customer'     => 'Specific Customer',
    ];
    public const CONTRACT_TYPES = [
        'master_service' => 'Master Service Agreement (MSA)',
        'supply'         => 'Supply Agreement',
        'subscription'   => 'Subscription / Retainer',
        'sla'            => 'Service Level Agreement (SLA)',
        'framework'      => 'Framework Pricing Contract',
    ];
    public const CONTRACT_STATUSES     = ['draft', 'active', 'suspended', 'expired', 'terminated', 'renewed'];
    public const COMMISSION_PLAN_TYPES = [
        'flat_percent'   => 'Flat Percentage (%)',
        'tiered_percent' => 'Tiered Revenue Brackets (%)',
        'fixed_per_deal' => 'Fixed Amount Per Deal',
    ];
    public const COMMISSION_STATUSES = ['accrued', 'approved', 'paid', 'clawback'];
    public const TARGET_PERIOD_TYPES = [
        'monthly'   => 'Monthly',
        'quarterly' => 'Quarterly',
        'annual'    => 'Annual',
    ];
    public const ASSIGNMENT_TYPES = [
        'customer'         => 'Customer Account',
        'territory'        => 'Territory / Region',
        'department'       => 'Department',
        'catalog_category' => 'Catalogue Category',
    ];

    private BaseConnection $db;
    private DomainEventBus $eventBus;

    public function __construct(?BaseConnection $db = null, ?DomainEventBus $eventBus = null)
    {
        $this->db       = $db ?? Database::connect();
        $this->eventBus = $eventBus ?? new DomainEventBus($this->db);
    }

    public function saveCatalogItem(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_catalog_items')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $name           = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $catalogType = array_key_exists((string) ($data['catalog_type'] ?? 'product'), self::CATALOG_TYPES)
            ? (string) ($data['catalog_type'] ?? 'product')
            : 'product';
        $billingCycle = trim((string) ($data['billing_cycle'] ?? ''));
        if ($billingCycle !== '' && ! array_key_exists($billingCycle, self::BILLING_CYCLES)) {
            $billingCycle = $catalogType === 'service' ? 'monthly' : 'one_time';
        }

        $catalogItemId = (int) ($data['catalog_item_id'] ?? 0);
        $now           = date('Y-m-d H:i:s');
        $skuCode       = strtoupper(trim((string) ($data['sku_code'] ?? '')));

        if ($catalogItemId > 0) {
            $existing = $this->getCatalogItem($organizationId, $catalogItemId);
            if ($existing === null) {
                return false;
            }
            if ($skuCode === '') {
                $skuCode = (string) $existing['sku_code'];
            }
        } elseif ($skuCode === '') {
            $skuCode = $this->nextSequence(
                $organizationId,
                $catalogType === 'service' ? 'comm_service' : 'comm_product',
                $catalogType === 'service' ? 'SRV' : 'PRD',
            );
        }

        $payload = [
            'organization_id'  => $organizationId,
            'catalog_type'     => $catalogType,
            'sku_code'         => $skuCode,
            'name'             => $name,
            'category'         => trim((string) ($data['category'] ?? 'General')) ?: 'General',
            'description'      => trim((string) ($data['description'] ?? '')) ?: null,
            'unit_of_measure'  => trim((string) ($data['unit_of_measure'] ?? ($catalogType === 'service' ? 'hour' : 'unit'))) ?: 'unit',
            'billing_cycle'    => $billingCycle !== '' ? $billingCycle : ($catalogType === 'service' ? 'monthly' : 'one_time'),
            'sla_hours'        => isset($data['sla_hours']) && $data['sla_hours'] !== '' && $data['sla_hours'] !== null ? max(0, (int) $data['sla_hours']) : null,
            'cost_price'       => max(0.0, round((float) ($data['cost_price'] ?? 0), 2)),
            'base_price'       => max(0.0, round((float) ($data['base_price'] ?? 0), 2)),
            'default_tax_rate' => max(0.0, min(100.0, round((float) ($data['default_tax_rate'] ?? 0), 2))),
            'currency_code'    => strtoupper(substr(trim((string) ($data['currency_code'] ?? 'USD')), 0, 3)) ?: 'USD',
            'linked_item_id'   => ! empty($data['linked_item_id']) ? (int) $data['linked_item_id'] : null,
            'is_taxable'       => array_key_exists('is_taxable', $data) ? (! empty($data['is_taxable']) ? 1 : 0) : 1,
            'is_active'        => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'updated_at'       => $now,
        ];

        if ($catalogItemId > 0) {
            $ok = (bool) $this->db->table('commercial_catalog_items')
                ->where('organization_id', $organizationId)
                ->where('catalog_item_id', $catalogItemId)
                ->update($payload);
            if (! $ok) {
                return false;
            }
            $savedId = $catalogItemId;
        } else {
            $payload['created_by'] = ! empty($data['created_by']) ? (int) $data['created_by'] : null;
            $payload['created_at'] = $now;
            if (! $this->db->table('commercial_catalog_items')->insert($payload)) {
                return false;
            }
            $savedId = (int) $this->db->insertID();
        }

        $this->eventBus->publish($organizationId, 'CatalogItemSaved', [
            'catalog_item_id' => $savedId,
            'catalog_type'    => $catalogType,
            'sku_code'        => $skuCode,
            'base_price'      => $payload['base_price'],
        ]);

        return $savedId;
    }

    public function getCatalogItem(int $organizationId, int $catalogItemId): ?array
    {
        if (! $this->db->tableExists('commercial_catalog_items')) {
            return null;
        }

        $row = $this->db->table('commercial_catalog_items')
            ->where('organization_id', $organizationId)
            ->where('catalog_item_id', $catalogItemId)
            ->get(1)
            ->getRowArray();

        return $row !== null ? $this->enrichCatalogRow($row) : null;
    }

    public function getCatalogItems(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_catalog_items')) {
            return [];
        }

        $builder = $this->db->table('commercial_catalog_items')
            ->select('commercial_catalog_items.*')
            ->where('commercial_catalog_items.organization_id', $organizationId);

        if ($this->db->tableExists('items')) {
            $builder->select('items.name AS linked_item_name, items.item_number AS linked_item_number')
                ->join('items', 'items.item_id = commercial_catalog_items.linked_item_id', 'left');
        }

        if (! empty($filters['catalog_type'])) {
            $builder->where('commercial_catalog_items.catalog_type', (string) $filters['catalog_type']);
        }
        if (! empty($filters['category'])) {
            $builder->where('commercial_catalog_items.category', (string) $filters['category']);
        }
        if (! empty($filters['active_only'])) {
            $builder->where('commercial_catalog_items.is_active', 1);
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('commercial_catalog_items.sku_code', $term)
                ->orLike('commercial_catalog_items.name', $term)
                ->orLike('commercial_catalog_items.category', $term)
                ->groupEnd();
        }

        $rows = $builder->orderBy('commercial_catalog_items.catalog_item_id', 'DESC')->get()->getResultArray();

        return array_map(fn (array $row): array => $this->enrichCatalogRow($row), $rows);
    }

    public function savePriceList(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_price_lists')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $name           = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $priceListId = (int) ($data['price_list_id'] ?? 0);
        $code        = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($priceListId === 0 && $code === '') {
            $code = $this->nextSequence($organizationId, 'comm_price_list', 'PL');
        }

        $segment = array_key_exists((string) ($data['customer_segment'] ?? 'standard'), self::CUSTOMER_SEGMENTS)
            ? (string) ($data['customer_segment'] ?? 'standard')
            : 'standard';
        $isDefault = ! empty($data['is_default']) ? 1 : 0;
        $now       = date('Y-m-d H:i:s');

        if ($isDefault === 1) {
            $this->db->table('commercial_price_lists')
                ->where('organization_id', $organizationId)
                ->update(['is_default' => 0]);
        }

        $payload = [
            'organization_id'  => $organizationId,
            'name'             => $name,
            'customer_segment' => $segment,
            'currency_code'    => strtoupper(substr(trim((string) ($data['currency_code'] ?? 'USD')), 0, 3)) ?: 'USD',
            'effective_from'   => ! empty($data['effective_from']) ? (string) $data['effective_from'] : null,
            'effective_to'     => ! empty($data['effective_to']) ? (string) $data['effective_to'] : null,
            'is_default'       => $isDefault,
            'is_active'        => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'updated_at'       => $now,
        ];
        if ($code !== '') {
            $payload['code'] = $code;
        }

        if ($priceListId > 0) {
            $ok = (bool) $this->db->table('commercial_price_lists')
                ->where('organization_id', $organizationId)
                ->where('price_list_id', $priceListId)
                ->update($payload);
            if (! $ok) {
                return false;
            }
            $savedId = $priceListId;
        } else {
            $payload['created_at'] = $now;
            if (! $this->db->table('commercial_price_lists')->insert($payload)) {
                return false;
            }
            $savedId = (int) $this->db->insertID();
        }

        $this->eventBus->publish($organizationId, 'PriceListSaved', [
            'price_list_id' => $savedId,
            'code'          => $code,
            'name'          => $name,
        ]);

        return $savedId;
    }

    public function setPriceListItem(
        int $organizationId,
        int $priceListId,
        int $catalogItemId,
        float $unitPrice,
        float $minQuantity = 1.0,
        float $maxDiscountPercent = 100.0,
    ): false|int {
        if (! $this->db->tableExists('commercial_price_list_items')) {
            return false;
        }

        $priceList = $this->db->table('commercial_price_lists')
            ->where('organization_id', $organizationId)
            ->where('price_list_id', $priceListId)
            ->get(1)
            ->getRowArray();
        $catalogItem = $this->getCatalogItem($organizationId, $catalogItemId);

        if ($priceList === null || $catalogItem === null || $unitPrice < 0.0) {
            return false;
        }

        $minQty  = max(0.001, round($minQuantity, 3));
        $maxDisc = max(0.0, min(100.0, round($maxDiscountPercent, 2)));
        $price   = round($unitPrice, 2);

        $existing = $this->db->table('commercial_price_list_items')
            ->where('organization_id', $organizationId)
            ->where('price_list_id', $priceListId)
            ->where('catalog_item_id', $catalogItemId)
            ->where('min_quantity', $minQty)
            ->get(1)
            ->getRowArray();

        if ($existing !== null) {
            $this->db->table('commercial_price_list_items')
                ->where('price_list_item_id', (int) $existing['price_list_item_id'])
                ->update([
                    'unit_price'           => $price,
                    'max_discount_percent' => $maxDisc,
                ]);

            return (int) $existing['price_list_item_id'];
        }

        $inserted = $this->db->table('commercial_price_list_items')->insert([
            'organization_id'      => $organizationId,
            'price_list_id'        => $priceListId,
            'catalog_item_id'      => $catalogItemId,
            'min_quantity'         => $minQty,
            'unit_price'           => $price,
            'max_discount_percent' => $maxDisc,
            'created_at'           => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function getPriceLists(int $organizationId): array
    {
        if (! $this->db->tableExists('commercial_price_lists')) {
            return [];
        }

        $lists = $this->db->table('commercial_price_lists')
            ->where('organization_id', $organizationId)
            ->orderBy('is_default', 'DESC')
            ->orderBy('price_list_id', 'DESC')
            ->get()
            ->getResultArray();

        if ($lists === []) {
            return [];
        }

        $itemsByList = [];
        if ($this->db->tableExists('commercial_price_list_items')) {
            $rows = $this->db->table('commercial_price_list_items')
                ->select('commercial_price_list_items.*, commercial_catalog_items.sku_code, commercial_catalog_items.name AS item_name, commercial_catalog_items.catalog_type, commercial_catalog_items.base_price')
                ->join('commercial_catalog_items', 'commercial_catalog_items.catalog_item_id = commercial_price_list_items.catalog_item_id', 'inner')
                ->where('commercial_price_list_items.organization_id', $organizationId)
                ->orderBy('commercial_catalog_items.name', 'ASC')
                ->orderBy('commercial_price_list_items.min_quantity', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $itemsByList[(int) $row['price_list_id']][] = $row;
            }
        }

        foreach ($lists as &$list) {
            $list['items'] = $itemsByList[(int) $list['price_list_id']] ?? [];
        }
        unset($list);

        return $lists;
    }

    public function saveDiscountRule(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_discount_rules')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $name           = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $ruleId = (int) ($data['discount_rule_id'] ?? 0);
        $code   = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($ruleId === 0 && $code === '') {
            $code = $this->nextSequence($organizationId, 'comm_discount', 'DSC');
        }

        $discountType = array_key_exists((string) ($data['discount_type'] ?? 'percent'), self::DISCOUNT_TYPES)
            ? (string) ($data['discount_type'] ?? 'percent')
            : 'percent';
        $appliesTo = array_key_exists((string) ($data['applies_to'] ?? 'all'), self::DISCOUNT_SCOPES)
            ? (string) ($data['applies_to'] ?? 'all')
            : 'all';
        $discountValue = max(0.0, round((float) ($data['discount_value'] ?? 0), 2));
        if ($discountType === 'percent') {
            $discountValue = min(100.0, $discountValue);
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'organization_id'        => $organizationId,
            'name'                   => $name,
            'discount_type'          => $discountType,
            'discount_value'         => $discountValue,
            'applies_to'             => $appliesTo,
            'target_category'        => trim((string) ($data['target_category'] ?? '')) ?: null,
            'target_catalog_item_id' => ! empty($data['target_catalog_item_id']) ? (int) $data['target_catalog_item_id'] : null,
            'target_customer_id'     => ! empty($data['target_customer_id']) ? (int) $data['target_customer_id'] : null,
            'min_quantity'           => max(0.001, round((float) ($data['min_quantity'] ?? 1), 3)),
            'min_order_amount'       => max(0.0, round((float) ($data['min_order_amount'] ?? 0), 2)),
            'max_discount_amount'    => isset($data['max_discount_amount']) && $data['max_discount_amount'] !== '' && $data['max_discount_amount'] !== null
                ? max(0.0, round((float) $data['max_discount_amount'], 2))
                : null,
            'requires_approval_above_percent' => isset($data['requires_approval_above_percent']) && $data['requires_approval_above_percent'] !== '' && $data['requires_approval_above_percent'] !== null
                ? max(0.0, min(100.0, round((float) $data['requires_approval_above_percent'], 2)))
                : null,
            'valid_from' => ! empty($data['valid_from']) ? (string) $data['valid_from'] : null,
            'valid_to'   => ! empty($data['valid_to']) ? (string) $data['valid_to'] : null,
            'max_uses'   => isset($data['max_uses']) && $data['max_uses'] !== '' && $data['max_uses'] !== null
                ? max(1, (int) $data['max_uses'])
                : null,
            'is_stackable' => ! empty($data['is_stackable']) ? 1 : 0,
            'is_active'    => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'updated_at'   => $now,
        ];
        if ($code !== '') {
            $payload['code'] = $code;
        }

        if ($ruleId > 0) {
            $ok = (bool) $this->db->table('commercial_discount_rules')
                ->where('organization_id', $organizationId)
                ->where('discount_rule_id', $ruleId)
                ->update($payload);
            if (! $ok) {
                return false;
            }
            $savedId = $ruleId;
        } else {
            $payload['used_count'] = 0;
            $payload['created_by'] = ! empty($data['created_by']) ? (int) $data['created_by'] : null;
            $payload['created_at'] = $now;
            if (! $this->db->table('commercial_discount_rules')->insert($payload)) {
                return false;
            }
            $savedId = (int) $this->db->insertID();
        }

        $this->eventBus->publish($organizationId, 'DiscountRuleSaved', [
            'discount_rule_id' => $savedId,
            'code'             => $code,
            'discount_type'    => $discountType,
            'discount_value'   => $discountValue,
        ]);

        return $savedId;
    }

    public function getDiscountRules(int $organizationId, bool $activeOnly = false): array
    {
        if (! $this->db->tableExists('commercial_discount_rules')) {
            return [];
        }

        $builder = $this->db->table('commercial_discount_rules')
            ->select('commercial_discount_rules.*, commercial_catalog_items.name AS target_item_name, cust.first_name AS target_customer_first, cust.last_name AS target_customer_last, customers.company_name AS target_customer_company')
            ->join('commercial_catalog_items', 'commercial_catalog_items.catalog_item_id = commercial_discount_rules.target_catalog_item_id', 'left')
            ->join('people AS cust', 'cust.person_id = commercial_discount_rules.target_customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_discount_rules.target_customer_id', 'left')
            ->where('commercial_discount_rules.organization_id', $organizationId);

        if ($activeOnly) {
            $builder->where('commercial_discount_rules.is_active', 1);
        }

        return $builder->orderBy('commercial_discount_rules.discount_rule_id', 'DESC')->get()->getResultArray();
    }

    public function evaluateDiscountRule(int $organizationId, string $code, array $context): array
    {
        if (! $this->db->tableExists('commercial_discount_rules')) {
            return ['eligible' => false, 'reason' => 'Discount rules are not configured.', 'rule' => null, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }

        $normalizedCode = strtoupper(trim($code));
        $rule           = $this->db->table('commercial_discount_rules')
            ->where('organization_id', $organizationId)
            ->where('code', $normalizedCode)
            ->get(1)
            ->getRowArray();

        if ($rule === null) {
            return ['eligible' => false, 'reason' => 'Discount code not found.', 'rule' => null, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }

        $asOfDate    = ! empty($context['as_of_date']) ? (string) $context['as_of_date'] : date('Y-m-d');
        $quantity    = max(0.0, (float) ($context['quantity'] ?? 1.0));
        $orderAmount = max(0.0, (float) ($context['order_amount'] ?? 0.0));
        $customerId  = ! empty($context['customer_id']) ? (int) $context['customer_id'] : null;
        $catalogItem = is_array($context['catalog_item'] ?? null)
            ? $context['catalog_item']
            : (! empty($context['catalog_item_id']) ? $this->getCatalogItem($organizationId, (int) $context['catalog_item_id']) : null);

        if ((int) $rule['is_active'] !== 1) {
            return ['eligible' => false, 'reason' => 'Discount rule is inactive.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if (! empty($rule['valid_from']) && $asOfDate < (string) $rule['valid_from']) {
            return ['eligible' => false, 'reason' => 'Discount rule is not yet active.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if (! empty($rule['valid_to']) && $asOfDate > (string) $rule['valid_to']) {
            return ['eligible' => false, 'reason' => 'Discount rule has expired.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($rule['max_uses'] !== null && (int) $rule['used_count'] >= (int) $rule['max_uses']) {
            return ['eligible' => false, 'reason' => 'Discount rule usage limit has been reached.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($quantity < (float) $rule['min_quantity']) {
            return ['eligible' => false, 'reason' => 'Minimum quantity requirement not met.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($orderAmount < (float) $rule['min_order_amount']) {
            return ['eligible' => false, 'reason' => 'Minimum order value requirement not met.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }

        $appliesTo = (string) $rule['applies_to'];
        if ($appliesTo === 'product' && ($catalogItem === null || $catalogItem['catalog_type'] !== 'product')) {
            return ['eligible' => false, 'reason' => 'Discount applies to products only.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($appliesTo === 'service' && ($catalogItem === null || $catalogItem['catalog_type'] !== 'service')) {
            return ['eligible' => false, 'reason' => 'Discount applies to services only.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($appliesTo === 'category' && ($catalogItem === null || strcasecmp((string) $catalogItem['category'], (string) $rule['target_category']) !== 0)) {
            return ['eligible' => false, 'reason' => 'Discount applies to category ' . $rule['target_category'] . ' only.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($appliesTo === 'catalog_item' && ($catalogItem === null || (int) $catalogItem['catalog_item_id'] !== (int) $rule['target_catalog_item_id'])) {
            return ['eligible' => false, 'reason' => 'Discount does not apply to this catalogue item.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }
        if ($appliesTo === 'customer' && ($customerId === null || $customerId !== (int) $rule['target_customer_id'])) {
            return ['eligible' => false, 'reason' => 'Discount is restricted to a specific customer.', 'rule' => $rule, 'discount_amount' => 0.0, 'effective_percent' => 0.0, 'requires_approval' => false];
        }

        $discountAmount = $rule['discount_type'] === 'fixed'
            ? min($orderAmount, round((float) $rule['discount_value'], 2))
            : round($orderAmount * ((float) $rule['discount_value'] / 100), 2);

        if ($rule['max_discount_amount'] !== null && (float) $rule['max_discount_amount'] > 0.0) {
            $discountAmount = min($discountAmount, round((float) $rule['max_discount_amount'], 2));
        }

        $effectivePercent = $orderAmount > 0.0 ? round(($discountAmount / $orderAmount) * 100, 2) : 0.0;
        $requiresApproval = $rule['requires_approval_above_percent'] !== null
            && $effectivePercent > (float) $rule['requires_approval_above_percent'];

        return [
            'eligible'          => true,
            'reason'            => null,
            'rule'              => $rule,
            'discount_amount'   => $discountAmount,
            'effective_percent' => $effectivePercent,
            'requires_approval' => $requiresApproval,
        ];
    }

    public function redeemDiscountRule(int $organizationId, int $ruleId): bool
    {
        if (! $this->db->tableExists('commercial_discount_rules')) {
            return false;
        }

        $rule = $this->db->table('commercial_discount_rules')
            ->where('organization_id', $organizationId)
            ->where('discount_rule_id', $ruleId)
            ->where('is_active', 1)
            ->get(1)
            ->getRowArray();

        if ($rule === null) {
            return false;
        }
        if ($rule['max_uses'] !== null && (int) $rule['used_count'] >= (int) $rule['max_uses']) {
            return false;
        }

        return (bool) $this->db->table('commercial_discount_rules')
            ->where('discount_rule_id', $ruleId)
            ->update([
                'used_count' => (int) $rule['used_count'] + 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    public function resolveEffectivePrice(
        int $organizationId,
        int $catalogItemId,
        float $quantity = 1.0,
        ?int $customerId = null,
        ?int $priceListId = null,
        ?string $discountCode = null,
        ?string $asOfDate = null,
    ): array {
        $item = $this->getCatalogItem($organizationId, $catalogItemId);
        if ($item === null) {
            return ['success' => false, 'message' => 'Catalogue item not found.'];
        }

        $qty           = max(0.001, $quantity);
        $effectiveDate = $asOfDate ?: date('Y-m-d');
        $unitPrice     = (float) $item['base_price'];
        $pricingSource = 'base_price';
        $currency      = (string) ($item['currency_code'] ?? 'USD');

        $activeContract        = null;
        $contractDiscountPct   = 0.0;
        $resolvedPriceListId   = $priceListId !== null && $priceListId > 0 ? $priceListId : null;
        $resolvedPriceListName = null;
        $appliedTierMinQty     = null;
        $maxDiscountPercent    = 100.0;

        if ($customerId !== null && $customerId > 0 && $this->db->tableExists('commercial_contracts')) {
            $activeContract = $this->findActiveCustomerContract($organizationId, $customerId, $effectiveDate);
            if ($activeContract !== null) {
                $contractDiscountPct = max(0.0, min(100.0, (float) $activeContract['contract_discount_percent']));
                if ($resolvedPriceListId === null && ! empty($activeContract['price_list_id'])) {
                    $resolvedPriceListId = (int) $activeContract['price_list_id'];
                    $pricingSource       = 'contract_price_list';
                }
            }
        }

        if ($resolvedPriceListId === null && $this->db->tableExists('commercial_price_lists')) {
            $defaultList = $this->findActivePriceList($organizationId, null, $effectiveDate);
            if ($defaultList !== null) {
                $resolvedPriceListId = (int) $defaultList['price_list_id'];
            }
        }

        if ($resolvedPriceListId !== null && $this->db->tableExists('commercial_price_lists')) {
            $priceList = $this->findActivePriceList($organizationId, $resolvedPriceListId, $effectiveDate);
            if ($priceList !== null) {
                $resolvedPriceListName = (string) $priceList['name'];
                $currency              = (string) ($priceList['currency_code'] ?? $currency);

                $tier = $this->db->table('commercial_price_list_items')
                    ->where('organization_id', $organizationId)
                    ->where('price_list_id', $resolvedPriceListId)
                    ->where('catalog_item_id', $catalogItemId)
                    ->where('min_quantity <=', $qty)
                    ->orderBy('min_quantity', 'DESC')
                    ->get(1)
                    ->getRowArray();

                if ($tier !== null) {
                    $unitPrice          = (float) $tier['unit_price'];
                    $appliedTierMinQty  = (float) $tier['min_quantity'];
                    $maxDiscountPercent = (float) $tier['max_discount_percent'];
                    if ($pricingSource !== 'contract_price_list') {
                        $pricingSource = 'price_list';
                    }
                } else {
                    $resolvedPriceListId   = null;
                    $resolvedPriceListName = null;
                    $pricingSource         = 'base_price';
                }
            } else {
                $resolvedPriceListId = null;
                $pricingSource       = 'base_price';
            }
        }

        $grossSubtotal          = round($unitPrice * $qty, 2);
        $contractDiscountAmount = $contractDiscountPct > 0.0
            ? round($grossSubtotal * ($contractDiscountPct / 100), 2)
            : 0.0;

        $appliedDiscounts = [];
        $appliedRuleId    = null;
        $appliedRuleCode  = null;
        $discountMessage  = null;
        $requiresApproval = false;
        $totalDiscount    = 0.0;

        $ruleEvaluation = null;
        if ($discountCode !== null && trim($discountCode) !== '') {
            $ruleEvaluation = $this->evaluateDiscountRule($organizationId, $discountCode, [
                'catalog_item' => $item,
                'customer_id'  => $customerId,
                'quantity'     => $qty,
                'order_amount' => $grossSubtotal,
                'as_of_date'   => $effectiveDate,
            ]);
            if (! $ruleEvaluation['eligible']) {
                $discountMessage = (string) $ruleEvaluation['reason'];
            }
        }

        if ($ruleEvaluation !== null && $ruleEvaluation['eligible']) {
            $rule        = $ruleEvaluation['rule'];
            $isStackable = (int) ($rule['is_stackable'] ?? 0) === 1;

            if ($contractDiscountAmount > 0.0 && $isStackable) {
                $postContractAmount = max(0.0, round($grossSubtotal - $contractDiscountAmount, 2));
                $stackedEval        = $this->evaluateDiscountRule($organizationId, (string) $rule['code'], [
                    'catalog_item' => $item,
                    'customer_id'  => $customerId,
                    'quantity'     => $qty,
                    'order_amount' => $postContractAmount,
                    'as_of_date'   => $effectiveDate,
                ]);
                $ruleAmount = $stackedEval['eligible'] ? (float) $stackedEval['discount_amount'] : 0.0;

                $appliedDiscounts[] = ['source' => 'contract', 'label' => $activeContract['contract_number'], 'amount' => $contractDiscountAmount];
                if ($ruleAmount > 0.0) {
                    $appliedDiscounts[] = ['source' => 'discount_rule', 'label' => $rule['code'], 'amount' => $ruleAmount];
                    $appliedRuleId      = (int) $rule['discount_rule_id'];
                    $appliedRuleCode    = (string) $rule['code'];
                }
                $totalDiscount    = round($contractDiscountAmount + $ruleAmount, 2);
                $requiresApproval = (bool) ($stackedEval['requires_approval'] ?? false);
            } elseif ($contractDiscountAmount > (float) $ruleEvaluation['discount_amount']) {
                $appliedDiscounts[] = ['source' => 'contract', 'label' => $activeContract['contract_number'], 'amount' => $contractDiscountAmount];
                $totalDiscount      = $contractDiscountAmount;
                $discountMessage    = 'Contract discount applied (higher than non-stackable promo code).';
            } else {
                $ruleAmount         = (float) $ruleEvaluation['discount_amount'];
                $appliedDiscounts[] = ['source' => 'discount_rule', 'label' => $rule['code'], 'amount' => $ruleAmount];
                $appliedRuleId      = (int) $rule['discount_rule_id'];
                $appliedRuleCode    = (string) $rule['code'];
                $totalDiscount      = $ruleAmount;
                $requiresApproval   = (bool) $ruleEvaluation['requires_approval'];
            }
        } elseif ($contractDiscountAmount > 0.0 && $activeContract !== null) {
            $appliedDiscounts[] = ['source' => 'contract', 'label' => $activeContract['contract_number'], 'amount' => $contractDiscountAmount];
            $totalDiscount      = $contractDiscountAmount;
        }

        $totalDiscount            = min($grossSubtotal, round($totalDiscount, 2));
        $effectiveDiscountPercent = $grossSubtotal > 0.0 ? round(($totalDiscount / $grossSubtotal) * 100, 2) : 0.0;
        if ($effectiveDiscountPercent > $maxDiscountPercent) {
            $requiresApproval = true;
        }

        $netSubtotal = max(0.0, round($grossSubtotal - $totalDiscount, 2));
        $taxRate     = (int) $item['is_taxable'] === 1 ? (float) $item['default_tax_rate'] : 0.0;
        $taxAmount   = round($netSubtotal * ($taxRate / 100), 2);
        $totalAmount = round($netSubtotal + $taxAmount, 2);

        return [
            'success'                    => true,
            'catalog_item_id'            => $catalogItemId,
            'sku_code'                   => $item['sku_code'],
            'name'                       => $item['name'],
            'catalog_type'               => $item['catalog_type'],
            'quantity'                   => $qty,
            'base_unit_price'            => (float) $item['base_price'],
            'effective_unit_price'       => $unitPrice,
            'pricing_source'             => $pricingSource,
            'price_list_id'              => $resolvedPriceListId,
            'price_list_name'            => $resolvedPriceListName,
            'applied_tier_min_qty'       => $appliedTierMinQty,
            'contract_id'                => $activeContract !== null ? (int) $activeContract['contract_id'] : null,
            'contract_number'            => $activeContract['contract_number'] ?? null,
            'contract_discount_percent'  => $contractDiscountPct,
            'gross_subtotal'             => $grossSubtotal,
            'discount_rule_id'           => $appliedRuleId,
            'discount_code'              => $appliedRuleCode,
            'discount_message'           => $discountMessage,
            'applied_discounts'          => $appliedDiscounts,
            'discount_total'             => $totalDiscount,
            'effective_discount_percent' => $effectiveDiscountPercent,
            'max_discount_percent'       => $maxDiscountPercent,
            'requires_discount_approval' => $requiresApproval,
            'net_subtotal'               => $netSubtotal,
            'tax_rate'                   => $taxRate,
            'tax_amount'                 => $taxAmount,
            'total_amount'               => $totalAmount,
            'currency_code'              => $currency,
        ];
    }

    public function createContract(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_contracts')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $customerId     = (int) ($data['customer_id'] ?? 0);
        $title          = trim((string) ($data['title'] ?? ''));
        if ($customerId <= 0 || $title === '') {
            return false;
        }

        $contractType = array_key_exists((string) ($data['contract_type'] ?? 'master_service'), self::CONTRACT_TYPES)
            ? (string) ($data['contract_type'] ?? 'master_service')
            : 'master_service';
        $billingCycle = array_key_exists((string) ($data['billing_cycle'] ?? 'monthly'), self::BILLING_CYCLES)
            ? (string) ($data['billing_cycle'] ?? 'monthly')
            : 'monthly';
        $status = in_array((string) ($data['status'] ?? 'active'), self::CONTRACT_STATUSES, true)
            ? (string) ($data['status'] ?? 'active')
            : 'active';
        $contractNumber = trim((string) ($data['contract_number'] ?? ''))
            ?: $this->nextSequence($organizationId, 'comm_contract', 'CTR');
        $startDate = ! empty($data['start_date']) ? (string) $data['start_date'] : date('Y-m-d');
        $endDate   = ! empty($data['end_date']) ? (string) $data['end_date'] : null;
        $now       = date('Y-m-d H:i:s');
        $ownerId   = ! empty($data['owner_id']) ? (int) $data['owner_id'] : (! empty($data['created_by']) ? (int) $data['created_by'] : null);

        $inserted = $this->db->table('commercial_contracts')->insert([
            'organization_id'           => $organizationId,
            'contract_number'           => $contractNumber,
            'customer_id'               => $customerId,
            'title'                     => $title,
            'contract_type'             => $contractType,
            'price_list_id'             => ! empty($data['price_list_id']) ? (int) $data['price_list_id'] : null,
            'contract_discount_percent' => max(0.0, min(100.0, round((float) ($data['contract_discount_percent'] ?? 0), 2))),
            'contract_value'            => max(0.0, round((float) ($data['contract_value'] ?? 0), 2)),
            'billing_cycle'             => $billingCycle,
            'currency_code'             => strtoupper(substr(trim((string) ($data['currency_code'] ?? 'USD')), 0, 3)) ?: 'USD',
            'start_date'                => $startDate,
            'end_date'                  => $endDate,
            'auto_renew'                => ! empty($data['auto_renew']) ? 1 : 0,
            'renewal_notice_days'       => max(0, (int) ($data['renewal_notice_days'] ?? 30)),
            'status'                    => $status,
            'owner_id'                  => $ownerId,
            'linked_document_id'        => ! empty($data['linked_document_id']) ? (int) $data['linked_document_id'] : null,
            'terms_summary'             => trim((string) ($data['terms_summary'] ?? '')) ?: null,
            'signed_at'                 => $status === 'active' ? ($data['signed_at'] ?? $now) : ($data['signed_at'] ?? null),
            'created_by'                => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'created_at'                => $now,
            'updated_at'                => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $contractId = (int) $this->db->insertID();
        $this->eventBus->publish($organizationId, 'CustomerContractCreated', [
            'contract_id'     => $contractId,
            'contract_number' => $contractNumber,
            'customer_id'     => $customerId,
            'status'          => $status,
        ]);

        if ($ownerId !== null) {
            $this->notifyPerson($ownerId, 'Customer Contract Created', "Contract {$contractNumber} ({$title}) has been registered.", 'info', 'commercial_ops/section/contracts');
        }

        return $contractId;
    }

    public function updateContractStatus(int $organizationId, int $contractId, string $status): bool
    {
        if (! $this->db->tableExists('commercial_contracts') || ! in_array($status, self::CONTRACT_STATUSES, true)) {
            return false;
        }

        $contract = $this->db->table('commercial_contracts')
            ->where('organization_id', $organizationId)
            ->where('contract_id', $contractId)
            ->get(1)
            ->getRowArray();

        if ($contract === null) {
            return false;
        }

        $now    = date('Y-m-d H:i:s');
        $update = ['status' => $status, 'updated_at' => $now];
        if ($status === 'active' && empty($contract['signed_at'])) {
            $update['signed_at'] = $now;
        }

        $ok = (bool) $this->db->table('commercial_contracts')
            ->where('contract_id', $contractId)
            ->update($update);

        if ($ok) {
            $this->eventBus->publish($organizationId, 'CustomerContractStatusUpdated', [
                'contract_id' => $contractId,
                'status'      => $status,
            ]);
        }

        return $ok;
    }

    public function renewContract(
        int $organizationId,
        int $contractId,
        string $newEndDate,
        ?float $newValue = null,
        ?float $newDiscountPercent = null,
        ?int $actorId = null,
    ): array {
        if (! $this->db->tableExists('commercial_contracts')) {
            return ['success' => false, 'message' => 'Contracts table is not installed.'];
        }

        $existing = $this->db->table('commercial_contracts')
            ->where('organization_id', $organizationId)
            ->where('contract_id', $contractId)
            ->get(1)
            ->getRowArray();

        if ($existing === null) {
            return ['success' => false, 'message' => 'Contract not found.'];
        }

        $newStartDate = ! empty($existing['end_date'])
            ? date('Y-m-d', strtotime((string) $existing['end_date'] . ' +1 day'))
            : date('Y-m-d');

        if ($newEndDate === '' || $newEndDate <= $newStartDate) {
            return ['success' => false, 'message' => 'Renewal end date must be after the new term start date (' . $newStartDate . ').'];
        }

        $renewedId = $this->createContract([
            'organization_id'           => $organizationId,
            'customer_id'               => (int) $existing['customer_id'],
            'title'                     => (string) $existing['title'],
            'contract_type'             => (string) $existing['contract_type'],
            'price_list_id'             => ! empty($existing['price_list_id']) ? (int) $existing['price_list_id'] : null,
            'contract_discount_percent' => $newDiscountPercent ?? (float) $existing['contract_discount_percent'],
            'contract_value'            => $newValue ?? (float) $existing['contract_value'],
            'billing_cycle'             => (string) $existing['billing_cycle'],
            'currency_code'             => (string) $existing['currency_code'],
            'start_date'                => $newStartDate,
            'end_date'                  => $newEndDate,
            'auto_renew'                => (int) $existing['auto_renew'],
            'renewal_notice_days'       => (int) $existing['renewal_notice_days'],
            'status'                    => 'active',
            'owner_id'                  => ! empty($existing['owner_id']) ? (int) $existing['owner_id'] : $actorId,
            'linked_document_id'        => ! empty($existing['linked_document_id']) ? (int) $existing['linked_document_id'] : null,
            'terms_summary'             => trim((string) ($existing['terms_summary'] ?? '')) . ' [Renewed from ' . $existing['contract_number'] . ']',
            'created_by'                => $actorId,
        ]);

        if ($renewedId === false) {
            return ['success' => false, 'message' => 'Failed to create renewed contract.'];
        }

        $this->db->table('commercial_contracts')
            ->where('contract_id', $contractId)
            ->update(['status' => 'renewed', 'updated_at' => date('Y-m-d H:i:s')]);

        $renewed = $this->db->table('commercial_contracts')
            ->where('contract_id', $renewedId)
            ->get(1)
            ->getRowArray();

        $this->eventBus->publish($organizationId, 'CustomerContractRenewed', [
            'previous_contract_id' => $contractId,
            'renewed_contract_id'  => $renewedId,
            'contract_number'      => $renewed['contract_number'] ?? '',
            'new_end_date'         => $newEndDate,
        ]);

        return [
            'success'              => true,
            'previous_contract_id' => $contractId,
            'renewed_contract_id'  => $renewedId,
            'contract_number'      => $renewed['contract_number'] ?? '',
            'start_date'           => $newStartDate,
            'end_date'             => $newEndDate,
        ];
    }

    public function getContracts(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_contracts')) {
            return [];
        }

        $builder = $this->db->table('commercial_contracts')
            ->select('commercial_contracts.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, commercial_price_lists.name AS price_list_name, owner.first_name AS owner_first_name, owner.last_name AS owner_last_name')
            ->join('people AS cust', 'cust.person_id = commercial_contracts.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_contracts.customer_id', 'left')
            ->join('commercial_price_lists', 'commercial_price_lists.price_list_id = commercial_contracts.price_list_id', 'left')
            ->join('people AS owner', 'owner.person_id = commercial_contracts.owner_id', 'left')
            ->where('commercial_contracts.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('commercial_contracts.status', (string) $filters['status']);
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('commercial_contracts.customer_id', (int) $filters['customer_id']);
        }
        if (! empty($filters['contract_type'])) {
            $builder->where('commercial_contracts.contract_type', (string) $filters['contract_type']);
        }

        $rows    = $builder->orderBy('commercial_contracts.contract_id', 'DESC')->get()->getResultArray();
        $todayTs = strtotime(date('Y-m-d'));

        foreach ($rows as &$row) {
            if (! empty($row['end_date'])) {
                $endTs                 = strtotime((string) $row['end_date']);
                $row['days_to_expiry'] = $endTs !== false && $todayTs !== false ? (int) floor(($endTs - $todayTs) / 86400) : null;
            } else {
                $row['days_to_expiry'] = null;
            }
        }
        unset($row);

        return $rows;
    }

    public function getExpiringContracts(int $organizationId, ?int $withinDays = null, ?string $asOfDate = null): array
    {
        if (! $this->db->tableExists('commercial_contracts')) {
            return [];
        }

        $rows = $this->db->table('commercial_contracts')
            ->select('commercial_contracts.*, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company')
            ->join('people AS cust', 'cust.person_id = commercial_contracts.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_contracts.customer_id', 'left')
            ->where('commercial_contracts.organization_id', $organizationId)
            ->where('commercial_contracts.status', 'active')
            ->where('commercial_contracts.end_date !=', null)
            ->orderBy('commercial_contracts.end_date', 'ASC')
            ->get()
            ->getResultArray();

        $refTs    = strtotime($asOfDate ?: date('Y-m-d'));
        $expiring = [];

        foreach ($rows as $row) {
            $endTs = strtotime((string) $row['end_date']);
            if ($endTs === false || $refTs === false) {
                continue;
            }
            $daysRemaining = (int) floor(($endTs - $refTs) / 86400);
            $threshold     = $withinDays ?? (int) ($row['renewal_notice_days'] ?? 30);

            if ($daysRemaining <= $threshold) {
                $row['days_to_expiry'] = $daysRemaining;
                $row['is_overdue']     = $daysRemaining < 0;
                $expiring[]            = $row;
            }
        }

        return $expiring;
    }

    public function assignSalesperson(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_salesperson_assignments')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $salespersonId  = (int) ($data['salesperson_id'] ?? 0);
        $assignmentType = (string) ($data['assignment_type'] ?? 'customer');
        if ($salespersonId <= 0 || ! array_key_exists($assignmentType, self::ASSIGNMENT_TYPES)) {
            return false;
        }

        $customerId      = ! empty($data['customer_id']) ? (int) $data['customer_id'] : null;
        $departmentId    = ! empty($data['department_id']) ? (int) $data['department_id'] : null;
        $territoryName   = trim((string) ($data['territory_name'] ?? '')) ?: null;
        $catalogCategory = trim((string) ($data['catalog_category'] ?? '')) ?: null;

        if ($assignmentType === 'customer' && $customerId === null) {
            return false;
        }
        if ($assignmentType === 'territory' && $territoryName === null) {
            return false;
        }
        if ($assignmentType === 'department' && $departmentId === null) {
            return false;
        }
        if ($assignmentType === 'catalog_category' && $catalogCategory === null) {
            return false;
        }

        $isPrimary = array_key_exists('is_primary', $data) ? (! empty($data['is_primary']) ? 1 : 0) : 1;
        $now       = date('Y-m-d H:i:s');

        if ($isPrimary === 1) {
            $demote = $this->db->table('commercial_salesperson_assignments')
                ->where('organization_id', $organizationId)
                ->where('assignment_type', $assignmentType)
                ->where('is_active', 1)
                ->where('is_primary', 1);

            if ($assignmentType === 'customer') {
                $demote->where('customer_id', $customerId);
            } elseif ($assignmentType === 'territory') {
                $demote->where('territory_name', $territoryName);
            } elseif ($assignmentType === 'department') {
                $demote->where('department_id', $departmentId);
            } elseif ($assignmentType === 'catalog_category') {
                $demote->where('catalog_category', $catalogCategory);
            }

            $demote->update(['is_primary' => 0, 'updated_at' => $now]);
        }

        $inserted = $this->db->table('commercial_salesperson_assignments')->insert([
            'organization_id'    => $organizationId,
            'salesperson_id'     => $salespersonId,
            'assignment_type'    => $assignmentType,
            'customer_id'        => $customerId,
            'department_id'      => $departmentId,
            'territory_name'     => $territoryName,
            'catalog_category'   => $catalogCategory,
            'commission_plan_id' => ! empty($data['commission_plan_id']) ? (int) $data['commission_plan_id'] : null,
            'is_primary'         => $isPrimary,
            'effective_from'     => ! empty($data['effective_from']) ? (string) $data['effective_from'] : date('Y-m-d'),
            'effective_to'       => ! empty($data['effective_to']) ? (string) $data['effective_to'] : null,
            'is_active'          => 1,
            'assigned_by'        => ! empty($data['assigned_by']) ? (int) $data['assigned_by'] : null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $assignmentId = (int) $this->db->insertID();
        $this->eventBus->publish($organizationId, 'SalespersonAssigned', [
            'assignment_id'   => $assignmentId,
            'salesperson_id'  => $salespersonId,
            'assignment_type' => $assignmentType,
            'customer_id'     => $customerId,
        ]);

        $this->notifyPerson(
            $salespersonId,
            'Sales Assignment Updated',
            'You have been assigned a new ' . (self::ASSIGNMENT_TYPES[$assignmentType] ?? $assignmentType) . ' portfolio.',
            'info',
            'commercial_ops/section/targets_assignments',
        );

        return $assignmentId;
    }

    public function revokeAssignment(int $organizationId, int $assignmentId): bool
    {
        if (! $this->db->tableExists('commercial_salesperson_assignments')) {
            return false;
        }

        return (bool) $this->db->table('commercial_salesperson_assignments')
            ->where('organization_id', $organizationId)
            ->where('assignment_id', $assignmentId)
            ->update([
                'is_active'    => 0,
                'effective_to' => date('Y-m-d'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
    }

    public function getAssignments(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_salesperson_assignments')) {
            return [];
        }

        $builder = $this->db->table('commercial_salesperson_assignments')
            ->select('commercial_salesperson_assignments.*, rep.first_name AS rep_first_name, rep.last_name AS rep_last_name, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company, departments.name AS department_name, commercial_commission_plans.name AS plan_name')
            ->join('people AS rep', 'rep.person_id = commercial_salesperson_assignments.salesperson_id', 'left')
            ->join('people AS cust', 'cust.person_id = commercial_salesperson_assignments.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_salesperson_assignments.customer_id', 'left')
            ->join('departments', 'departments.department_id = commercial_salesperson_assignments.department_id', 'left')
            ->join('commercial_commission_plans', 'commercial_commission_plans.plan_id = commercial_salesperson_assignments.commission_plan_id', 'left')
            ->where('commercial_salesperson_assignments.organization_id', $organizationId);

        if (! empty($filters['salesperson_id'])) {
            $builder->where('commercial_salesperson_assignments.salesperson_id', (int) $filters['salesperson_id']);
        }
        if (! empty($filters['assignment_type'])) {
            $builder->where('commercial_salesperson_assignments.assignment_type', (string) $filters['assignment_type']);
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('commercial_salesperson_assignments.customer_id', (int) $filters['customer_id']);
        }
        if (! empty($filters['active_only'])) {
            $builder->where('commercial_salesperson_assignments.is_active', 1);
        }

        return $builder->orderBy('commercial_salesperson_assignments.is_active', 'DESC')
            ->orderBy('commercial_salesperson_assignments.is_primary', 'DESC')
            ->orderBy('commercial_salesperson_assignments.assignment_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function resolveAssignedSalesperson(
        int $organizationId,
        ?int $customerId = null,
        ?string $territory = null,
        ?string $category = null,
        ?int $departmentId = null,
        ?string $asOfDate = null,
    ): ?array {
        if (! $this->db->tableExists('commercial_salesperson_assignments')) {
            return null;
        }

        $refDate = $asOfDate ?: date('Y-m-d');
        $rows    = $this->db->table('commercial_salesperson_assignments')
            ->where('organization_id', $organizationId)
            ->where('is_active', 1)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('assignment_id', 'DESC')
            ->get()
            ->getResultArray();

        $activeRows = array_values(array_filter($rows, static function (array $row) use ($refDate): bool {
            if (! empty($row['effective_from']) && $refDate < (string) $row['effective_from']) {
                return false;
            }

            return empty($row['effective_to']) || $refDate <= (string) $row['effective_to'];
        }));

        if ($customerId !== null && $customerId > 0) {
            foreach ($activeRows as $row) {
                if ($row['assignment_type'] === 'customer' && (int) $row['customer_id'] === $customerId) {
                    return $row;
                }
            }
        }
        if ($category !== null && trim($category) !== '') {
            foreach ($activeRows as $row) {
                if ($row['assignment_type'] === 'catalog_category' && strcasecmp((string) $row['catalog_category'], trim($category)) === 0) {
                    return $row;
                }
            }
        }
        if ($territory !== null && trim($territory) !== '') {
            foreach ($activeRows as $row) {
                if ($row['assignment_type'] === 'territory' && strcasecmp((string) $row['territory_name'], trim($territory)) === 0) {
                    return $row;
                }
            }
        }
        if ($departmentId !== null && $departmentId > 0) {
            foreach ($activeRows as $row) {
                if ($row['assignment_type'] === 'department' && (int) $row['department_id'] === $departmentId) {
                    return $row;
                }
            }
        }

        return null;
    }

    public function saveCommissionPlan(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_commission_plans')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $name           = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $planType = array_key_exists((string) ($data['plan_type'] ?? 'flat_percent'), self::COMMISSION_PLAN_TYPES)
            ? (string) ($data['plan_type'] ?? 'flat_percent')
            : 'flat_percent';

        $tiersJson = null;
        if ($planType === 'tiered_percent') {
            $rawTiers = $data['tiers'] ?? ($data['tiers_json'] ?? null);
            $parsed   = is_string($rawTiers) ? json_decode($rawTiers, true) : $rawTiers;
            if (is_array($parsed) && $parsed !== []) {
                $cleanTiers = [];

                foreach ($parsed as $tier) {
                    if (! is_array($tier) || ! isset($tier['rate'])) {
                        continue;
                    }
                    $upTo         = isset($tier['up_to']) && $tier['up_to'] !== '' && $tier['up_to'] !== null ? round((float) $tier['up_to'], 2) : null;
                    $cleanTiers[] = [
                        'up_to' => $upTo,
                        'rate'  => max(0.0, min(100.0, round((float) $tier['rate'], 2))),
                    ];
                }
                usort($cleanTiers, static function (array $a, array $b): int {
                    if ($a['up_to'] === null && $b['up_to'] === null) {
                        return 0;
                    }
                    if ($a['up_to'] === null) {
                        return 1;
                    }
                    if ($b['up_to'] === null) {
                        return -1;
                    }

                    return $a['up_to'] <=> $b['up_to'];
                });
                $tiersJson = json_encode($cleanTiers);
            }
        }

        $planId  = (int) ($data['plan_id'] ?? 0);
        $payload = [
            'organization_id'         => $organizationId,
            'name'                    => $name,
            'plan_type'               => $planType,
            'rate_percent'            => max(0.0, min(100.0, round((float) ($data['rate_percent'] ?? 5.0), 2))),
            'fixed_amount'            => max(0.0, round((float) ($data['fixed_amount'] ?? 0.0), 2)),
            'tiers_json'              => $tiersJson,
            'applies_to_catalog_type' => in_array((string) ($data['applies_to_catalog_type'] ?? 'all'), ['all', 'product', 'service'], true)
                ? (string) ($data['applies_to_catalog_type'] ?? 'all')
                : 'all',
            'trigger_event' => in_array((string) ($data['trigger_event'] ?? 'invoice_issued'), ['invoice_issued', 'receipt_paid', 'order_confirmed'], true)
                ? (string) ($data['trigger_event'] ?? 'invoice_issued')
                : 'invoice_issued',
            'is_active' => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
        ];

        if ($planId > 0) {
            $ok = (bool) $this->db->table('commercial_commission_plans')
                ->where('organization_id', $organizationId)
                ->where('plan_id', $planId)
                ->update($payload);

            return $ok ? $planId : false;
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        if (! $this->db->table('commercial_commission_plans')->insert($payload)) {
            return false;
        }

        return (int) $this->db->insertID();
    }

    public function getCommissionPlans(int $organizationId, bool $activeOnly = false): array
    {
        if (! $this->db->tableExists('commercial_commission_plans')) {
            return [];
        }

        $builder = $this->db->table('commercial_commission_plans')
            ->where('organization_id', $organizationId);
        if ($activeOnly) {
            $builder->where('is_active', 1);
        }

        $plans = $builder->orderBy('plan_id', 'DESC')->get()->getResultArray();

        foreach ($plans as &$plan) {
            $decoded       = ! empty($plan['tiers_json']) ? json_decode((string) $plan['tiers_json'], true) : [];
            $plan['tiers'] = is_array($decoded) ? $decoded : [];
        }
        unset($plan);

        return $plans;
    }

    public function computeCommissionAmount(array $plan, float $baseAmount): array
    {
        $amount = max(0.0, round($baseAmount, 2));
        $type   = (string) ($plan['plan_type'] ?? 'flat_percent');

        if ($type === 'fixed_per_deal') {
            $commission = $amount > 0.0 ? round((float) ($plan['fixed_amount'] ?? 0), 2) : 0.0;
            $rate       = $amount > 0.0 ? round(($commission / $amount) * 100, 2) : 0.0;

            return ['commission_amount' => $commission, 'applied_rate' => $rate];
        }

        if ($type === 'tiered_percent') {
            $tiers = $plan['tiers'] ?? (! empty($plan['tiers_json']) ? json_decode((string) $plan['tiers_json'], true) : []);
            if (is_array($tiers) && $tiers !== []) {
                $remaining  = $amount;
                $lowerBound = 0.0;
                $totalComm  = 0.0;

                foreach ($tiers as $tier) {
                    if ($remaining <= 0.0) {
                        break;
                    }
                    $rate       = max(0.0, (float) ($tier['rate'] ?? 0));
                    $upperBound = isset($tier['up_to']) && $tier['up_to'] !== null && $tier['up_to'] !== '' ? (float) $tier['up_to'] : null;

                    if ($upperBound === null) {
                        $slice = $remaining;
                    } else {
                        $bracketCapacity = max(0.0, $upperBound - $lowerBound);
                        $slice           = min($remaining, $bracketCapacity);
                        $lowerBound      = max($lowerBound, $upperBound);
                    }

                    $totalComm += $slice * ($rate / 100);
                    $remaining -= $slice;
                }

                $commission = round($totalComm, 2);
                $effRate    = $amount > 0.0 ? round(($commission / $amount) * 100, 2) : 0.0;

                return ['commission_amount' => $commission, 'applied_rate' => $effRate];
            }
        }

        $rate       = max(0.0, (float) ($plan['rate_percent'] ?? 0));
        $commission = round($amount * ($rate / 100), 2);

        return ['commission_amount' => $commission, 'applied_rate' => round($rate, 2)];
    }

    public function calculateAndAccrueCommission(
        int $organizationId,
        int $commercialDocId,
        ?int $salespersonId = null,
        ?int $planId = null,
        ?string $notes = null,
    ): array {
        if (! $this->db->tableExists('commercial_commissions') || ! $this->db->tableExists('commercial_documents')) {
            return ['success' => false, 'message' => 'Commercial commission tables are not installed.'];
        }

        $doc = $this->db->table('commercial_documents')
            ->where('organization_id', $organizationId)
            ->where('commercial_doc_id', $commercialDocId)
            ->get(1)
            ->getRowArray();

        if ($doc === null || ! in_array($doc['doc_type'], ['tax_invoice', 'sales_order'], true) || $doc['status'] === 'cancelled') {
            return ['success' => false, 'message' => 'Eligible tax invoice or sales order not found.'];
        }

        $assignment = $this->resolveAssignedSalesperson(
            $organizationId,
            (int) $doc['customer_id'],
            null,
            null,
            ! empty($doc['department_id']) ? (int) $doc['department_id'] : null,
            (string) $doc['issue_date'],
        );

        $resolvedSalespersonId = $salespersonId !== null && $salespersonId > 0
            ? $salespersonId
            : ($assignment !== null
                ? (int) $assignment['salesperson_id']
                : (! empty($doc['salesperson_id']) ? (int) $doc['salesperson_id'] : (int) ($doc['created_by'] ?? 0)));

        if ($resolvedSalespersonId <= 0) {
            return ['success' => false, 'message' => 'No salesperson could be resolved for this document.'];
        }

        $duplicate = $this->db->table('commercial_commissions')
            ->where('organization_id', $organizationId)
            ->where('commercial_doc_id', $commercialDocId)
            ->where('salesperson_id', $resolvedSalespersonId)
            ->where('status !=', 'clawback')
            ->countAllResults();

        if ($duplicate > 0) {
            return ['success' => false, 'message' => 'Commission has already been accrued for this document and salesperson.'];
        }

        $resolvedPlanId = $planId !== null && $planId > 0 ? $planId : null;
        if ($resolvedPlanId === null && $assignment !== null && (int) $assignment['salesperson_id'] === $resolvedSalespersonId && ! empty($assignment['commission_plan_id'])) {
            $resolvedPlanId = (int) $assignment['commission_plan_id'];
        }

        $plan = null;
        if ($resolvedPlanId !== null) {
            $plan = $this->db->table('commercial_commission_plans')
                ->where('organization_id', $organizationId)
                ->where('plan_id', $resolvedPlanId)
                ->get(1)
                ->getRowArray();
        }
        if ($plan === null) {
            $plan = $this->db->table('commercial_commission_plans')
                ->where('organization_id', $organizationId)
                ->where('is_active', 1)
                ->orderBy('plan_id', 'ASC')
                ->get(1)
                ->getRowArray();
        }
        if ($plan === null) {
            return ['success' => false, 'message' => 'No active commission plan configured for this organization.'];
        }

        $totalAmount   = (float) $doc['total_amount'];
        $creditApplied = (float) $doc['credit_applied'];
        $netRatio      = $totalAmount > 0.0 ? max(0.0, ($totalAmount - $creditApplied) / $totalAmount) : 1.0;
        $baseAmount    = round((float) $doc['subtotal'] * $netRatio, 2);

        $computed         = $this->computeCommissionAmount($plan, $baseAmount);
        $commissionNumber = $this->nextSequence($organizationId, 'comm_commission', 'COM');
        $periodKey        = substr((string) ($doc['issue_date'] ?: date('Y-m-d')), 0, 7);
        $now              = date('Y-m-d H:i:s');

        $inserted = $this->db->table('commercial_commissions')->insert([
            'organization_id'   => $organizationId,
            'commission_number' => $commissionNumber,
            'plan_id'           => (int) $plan['plan_id'],
            'salesperson_id'    => $resolvedSalespersonId,
            'commercial_doc_id' => $commercialDocId,
            'customer_id'       => (int) $doc['customer_id'],
            'base_amount'       => $baseAmount,
            'applied_rate'      => $computed['applied_rate'],
            'commission_amount' => $computed['commission_amount'],
            'period_key'        => $periodKey,
            'status'            => 'accrued',
            'notes'             => trim((string) ($notes ?? '')) ?: ('Accrued from ' . $doc['doc_number']),
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        if (! $inserted) {
            return ['success' => false, 'message' => 'Failed to save commission accrual.'];
        }

        $commissionId = (int) $this->db->insertID();
        $this->eventBus->publish($organizationId, 'SalesCommissionAccrued', [
            'commission_id'     => $commissionId,
            'commission_number' => $commissionNumber,
            'salesperson_id'    => $resolvedSalespersonId,
            'commercial_doc_id' => $commercialDocId,
            'commission_amount' => $computed['commission_amount'],
        ]);

        $this->notifyPerson(
            $resolvedSalespersonId,
            'Sales Commission Accrued',
            "Commission {$commissionNumber} (" . number_format($computed['commission_amount'], 2) . ") accrued for {$doc['doc_number']}.",
            'success',
            'commercial_ops/section/commissions',
        );

        return [
            'success'           => true,
            'commission_id'     => $commissionId,
            'commission_number' => $commissionNumber,
            'salesperson_id'    => $resolvedSalespersonId,
            'plan_id'           => (int) $plan['plan_id'],
            'base_amount'       => $baseAmount,
            'applied_rate'      => $computed['applied_rate'],
            'commission_amount' => $computed['commission_amount'],
            'status'            => 'accrued',
        ];
    }

    public function approveCommission(int $organizationId, int $commissionId, int $approverId): bool
    {
        if (! $this->db->tableExists('commercial_commissions')) {
            return false;
        }

        $row = $this->db->table('commercial_commissions')
            ->where('organization_id', $organizationId)
            ->where('commission_id', $commissionId)
            ->get(1)
            ->getRowArray();

        if ($row === null || $row['status'] !== 'accrued') {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $ok  = (bool) $this->db->table('commercial_commissions')
            ->where('commission_id', $commissionId)
            ->update([
                'status'      => 'approved',
                'approved_by' => $approverId,
                'approved_at' => $now,
                'updated_at'  => $now,
            ]);

        if ($ok) {
            $this->eventBus->publish($organizationId, 'SalesCommissionApproved', [
                'commission_id' => $commissionId,
                'approver_id'   => $approverId,
            ]);
        }

        return $ok;
    }

    public function markCommissionPaid(int $organizationId, int $commissionId, int $actorId): bool
    {
        if (! $this->db->tableExists('commercial_commissions')) {
            return false;
        }

        $row = $this->db->table('commercial_commissions')
            ->where('organization_id', $organizationId)
            ->where('commission_id', $commissionId)
            ->get(1)
            ->getRowArray();

        if ($row === null || $row['status'] !== 'approved') {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $ok  = (bool) $this->db->table('commercial_commissions')
            ->where('commission_id', $commissionId)
            ->update([
                'status'     => 'paid',
                'paid_at'    => $now,
                'updated_at' => $now,
            ]);

        if ($ok) {
            $this->eventBus->publish($organizationId, 'SalesCommissionPaid', [
                'commission_id'  => $commissionId,
                'salesperson_id' => (int) $row['salesperson_id'],
                'amount'         => (float) $row['commission_amount'],
                'actor_id'       => $actorId,
            ]);
            $this->notifyPerson(
                (int) $row['salesperson_id'],
                'Commission Paid',
                "Commission {$row['commission_number']} (" . number_format((float) $row['commission_amount'], 2) . ') has been marked as paid.',
                'success',
                'commercial_ops/section/commissions',
            );
        }

        return $ok;
    }

    public function clawbackCommission(int $organizationId, int $commissionId, int $actorId, string $reason): bool
    {
        if (! $this->db->tableExists('commercial_commissions')) {
            return false;
        }

        $row = $this->db->table('commercial_commissions')
            ->where('organization_id', $organizationId)
            ->where('commission_id', $commissionId)
            ->get(1)
            ->getRowArray();

        if ($row === null || $row['status'] === 'clawback') {
            return false;
        }

        $notes = trim(((string) ($row['notes'] ?? '')) . ' [Clawback: ' . (trim($reason) ?: 'Adjusted') . ']');
        $ok    = (bool) $this->db->table('commercial_commissions')
            ->where('commission_id', $commissionId)
            ->update([
                'status'     => 'clawback',
                'notes'      => substr($notes, 0, 255),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($ok) {
            $this->eventBus->publish($organizationId, 'SalesCommissionClawback', [
                'commission_id' => $commissionId,
                'actor_id'      => $actorId,
                'reason'        => $reason,
            ]);
        }

        return $ok;
    }

    public function getCommissions(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_commissions')) {
            return [];
        }

        $builder = $this->db->table('commercial_commissions')
            ->select('commercial_commissions.*, rep.first_name AS rep_first_name, rep.last_name AS rep_last_name, commercial_commission_plans.name AS plan_name, commercial_documents.doc_number, cust.first_name AS customer_first_name, cust.last_name AS customer_last_name, customers.company_name AS customer_company')
            ->join('people AS rep', 'rep.person_id = commercial_commissions.salesperson_id', 'left')
            ->join('commercial_commission_plans', 'commercial_commission_plans.plan_id = commercial_commissions.plan_id', 'left')
            ->join('commercial_documents', 'commercial_documents.commercial_doc_id = commercial_commissions.commercial_doc_id', 'left')
            ->join('people AS cust', 'cust.person_id = commercial_commissions.customer_id', 'left')
            ->join('customers', 'customers.person_id = commercial_commissions.customer_id', 'left')
            ->where('commercial_commissions.organization_id', $organizationId);

        if (! empty($filters['salesperson_id'])) {
            $builder->where('commercial_commissions.salesperson_id', (int) $filters['salesperson_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('commercial_commissions.status', (string) $filters['status']);
        }
        if (! empty($filters['period_key'])) {
            $builder->where('commercial_commissions.period_key', (string) $filters['period_key']);
        }

        return $builder->orderBy('commercial_commissions.commission_id', 'DESC')->get()->getResultArray();
    }

    public function saveSalesTarget(array $data): false|int
    {
        if (! $this->db->tableExists('commercial_sales_targets')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $salespersonId  = ! empty($data['salesperson_id']) ? (int) $data['salesperson_id'] : null;
        $departmentId   = ! empty($data['department_id']) ? (int) $data['department_id'] : null;
        $periodStart    = trim((string) ($data['period_start'] ?? ''));
        $periodEnd      = trim((string) ($data['period_end'] ?? ''));

        if (($salespersonId === null && $departmentId === null) || $periodStart === '' || $periodEnd === '' || $periodEnd < $periodStart) {
            return false;
        }

        $periodType = array_key_exists((string) ($data['period_type'] ?? 'monthly'), self::TARGET_PERIOD_TYPES)
            ? (string) ($data['period_type'] ?? 'monthly')
            : 'monthly';
        $targetId = (int) ($data['target_id'] ?? 0);
        $now      = date('Y-m-d H:i:s');

        $payload = [
            'organization_id'    => $organizationId,
            'salesperson_id'     => $salespersonId,
            'department_id'      => $departmentId,
            'period_type'        => $periodType,
            'period_start'       => $periodStart,
            'period_end'         => $periodEnd,
            'target_revenue'     => max(0.0, round((float) ($data['target_revenue'] ?? 0), 2)),
            'target_deals'       => max(0, (int) ($data['target_deals'] ?? 0)),
            'commission_plan_id' => ! empty($data['commission_plan_id']) ? (int) $data['commission_plan_id'] : null,
            'notes'              => trim((string) ($data['notes'] ?? '')) ?: null,
            'updated_at'         => $now,
        ];

        if ($targetId > 0) {
            $ok = (bool) $this->db->table('commercial_sales_targets')
                ->where('organization_id', $organizationId)
                ->where('target_id', $targetId)
                ->update($payload);
            if (! $ok) {
                return false;
            }
            $savedId = $targetId;
        } else {
            $payload['created_by'] = ! empty($data['created_by']) ? (int) $data['created_by'] : null;
            $payload['created_at'] = $now;
            if (! $this->db->table('commercial_sales_targets')->insert($payload)) {
                return false;
            }
            $savedId = (int) $this->db->insertID();
        }

        $this->eventBus->publish($organizationId, 'SalesTargetSaved', [
            'target_id'      => $savedId,
            'salesperson_id' => $salespersonId,
            'department_id'  => $departmentId,
            'target_revenue' => $payload['target_revenue'],
        ]);

        if ($salespersonId !== null) {
            $this->notifyPerson(
                $salespersonId,
                'Sales Target Assigned',
                'Your ' . $periodType . ' sales target (' . number_format($payload['target_revenue'], 2) . ") for {$periodStart} to {$periodEnd} has been set.",
                'info',
                'commercial_ops/section/targets_assignments',
            );
        }

        return $savedId;
    }

    public function getTargetsWithAttainment(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('commercial_sales_targets')) {
            return [];
        }

        $builder = $this->db->table('commercial_sales_targets')
            ->select('commercial_sales_targets.*, rep.first_name AS rep_first_name, rep.last_name AS rep_last_name, departments.name AS department_name, commercial_commission_plans.name AS plan_name')
            ->join('people AS rep', 'rep.person_id = commercial_sales_targets.salesperson_id', 'left')
            ->join('departments', 'departments.department_id = commercial_sales_targets.department_id', 'left')
            ->join('commercial_commission_plans', 'commercial_commission_plans.plan_id = commercial_sales_targets.commission_plan_id', 'left')
            ->where('commercial_sales_targets.organization_id', $organizationId);

        if (! empty($filters['salesperson_id'])) {
            $builder->where('commercial_sales_targets.salesperson_id', (int) $filters['salesperson_id']);
        }
        if (! empty($filters['department_id'])) {
            $builder->where('commercial_sales_targets.department_id', (int) $filters['department_id']);
        }
        if (! empty($filters['period_type'])) {
            $builder->where('commercial_sales_targets.period_type', (string) $filters['period_type']);
        }

        $targets     = $builder->orderBy('commercial_sales_targets.period_start', 'DESC')->orderBy('commercial_sales_targets.target_id', 'DESC')->get()->getResultArray();
        $hasCommDocs = $this->db->tableExists('commercial_documents');

        foreach ($targets as &$target) {
            $actualRevenue = 0.0;
            $actualDeals   = 0;

            if ($hasCommDocs) {
                $docBuilder = $this->db->table('commercial_documents')
                    ->select('total_amount, credit_applied')
                    ->where('organization_id', $organizationId)
                    ->where('doc_type', 'tax_invoice')
                    ->where('status !=', 'cancelled')
                    ->where('issue_date >=', (string) $target['period_start'])
                    ->where('issue_date <=', (string) $target['period_end']);

                if (! empty($target['salesperson_id'])) {
                    $docBuilder->where('salesperson_id', (int) $target['salesperson_id']);
                } elseif (! empty($target['department_id'])) {
                    $docBuilder->where('department_id', (int) $target['department_id']);
                }

                $invoices = $docBuilder->get()->getResultArray();

                foreach ($invoices as $inv) {
                    $actualRevenue += max(0.0, (float) $inv['total_amount'] - (float) $inv['credit_applied']);
                    $actualDeals++;
                }
            }

            $actualRevenue   = round($actualRevenue, 2);
            $targetRevenue   = (float) $target['target_revenue'];
            $targetDeals     = (int) $target['target_deals'];
            $revAttainment   = $targetRevenue > 0.0 ? round(($actualRevenue / $targetRevenue) * 100, 2) : 0.0;
            $dealsAttainment = $targetDeals > 0 ? round(($actualDeals / $targetDeals) * 100, 2) : 0.0;

            $target['actual_revenue']             = $actualRevenue;
            $target['actual_deals']               = $actualDeals;
            $target['remaining_revenue']          = max(0.0, round($targetRevenue - $actualRevenue, 2));
            $target['revenue_attainment_percent'] = $revAttainment;
            $target['deals_attainment_percent']   = $dealsAttainment;
            $target['attainment_status']          = $revAttainment >= 100.0
                ? 'achieved'
                : ($revAttainment >= 70.0 ? 'on_track' : ($revAttainment >= 40.0 ? 'at_risk' : 'behind'));
        }
        unset($target);

        return $targets;
    }

    public function getOperationsSummary(int $organizationId): array
    {
        $summary = [
            'active_products'       => 0,
            'active_services'       => 0,
            'price_lists'           => 0,
            'active_discounts'      => 0,
            'active_contracts'      => 0,
            'active_contract_value' => 0.0,
            'expiring_contracts'    => 0,
            'commissions_accrued'   => 0.0,
            'commissions_paid'      => 0.0,
            'active_assignments'    => 0,
            'active_targets'        => 0,
        ];

        if ($this->db->tableExists('commercial_catalog_items')) {
            $summary['active_products'] = $this->db->table('commercial_catalog_items')
                ->where('organization_id', $organizationId)
                ->where('catalog_type', 'product')
                ->where('is_active', 1)
                ->countAllResults();
            $summary['active_services'] = $this->db->table('commercial_catalog_items')
                ->where('organization_id', $organizationId)
                ->where('catalog_type', 'service')
                ->where('is_active', 1)
                ->countAllResults();
        }
        if ($this->db->tableExists('commercial_price_lists')) {
            $summary['price_lists'] = $this->db->table('commercial_price_lists')
                ->where('organization_id', $organizationId)
                ->where('is_active', 1)
                ->countAllResults();
        }
        if ($this->db->tableExists('commercial_discount_rules')) {
            $summary['active_discounts'] = $this->db->table('commercial_discount_rules')
                ->where('organization_id', $organizationId)
                ->where('is_active', 1)
                ->countAllResults();
        }
        if ($this->db->tableExists('commercial_contracts')) {
            $contractRow = $this->db->table('commercial_contracts')
                ->select('COUNT(*) AS cnt, COALESCE(SUM(contract_value), 0) AS total_val')
                ->where('organization_id', $organizationId)
                ->where('status', 'active')
                ->get()
                ->getRowArray();
            $summary['active_contracts']      = (int) ($contractRow['cnt'] ?? 0);
            $summary['active_contract_value'] = round((float) ($contractRow['total_val'] ?? 0), 2);
            $summary['expiring_contracts']    = count($this->getExpiringContracts($organizationId));
        }
        if ($this->db->tableExists('commercial_commissions')) {
            $accruedRow = $this->db->table('commercial_commissions')
                ->select('COALESCE(SUM(commission_amount), 0) AS total')
                ->where('organization_id', $organizationId)
                ->whereIn('status', ['accrued', 'approved'])
                ->get()
                ->getRowArray();
            $paidRow = $this->db->table('commercial_commissions')
                ->select('COALESCE(SUM(commission_amount), 0) AS total')
                ->where('organization_id', $organizationId)
                ->where('status', 'paid')
                ->get()
                ->getRowArray();
            $summary['commissions_accrued'] = round((float) ($accruedRow['total'] ?? 0), 2);
            $summary['commissions_paid']    = round((float) ($paidRow['total'] ?? 0), 2);
        }
        if ($this->db->tableExists('commercial_salesperson_assignments')) {
            $summary['active_assignments'] = $this->db->table('commercial_salesperson_assignments')
                ->where('organization_id', $organizationId)
                ->where('is_active', 1)
                ->countAllResults();
        }
        if ($this->db->tableExists('commercial_sales_targets')) {
            $summary['active_targets'] = $this->db->table('commercial_sales_targets')
                ->where('organization_id', $organizationId)
                ->countAllResults();
        }

        return $summary;
    }

    private function enrichCatalogRow(array $row): array
    {
        $cost                  = (float) ($row['cost_price'] ?? 0);
        $base                  = (float) ($row['base_price'] ?? 0);
        $marginAmount          = round($base - $cost, 2);
        $row['margin_amount']  = $marginAmount;
        $row['margin_percent'] = $base > 0.0 ? round(($marginAmount / $base) * 100, 2) : 0.0;

        return $row;
    }

    private function findActiveCustomerContract(int $organizationId, int $customerId, string $asOfDate): ?array
    {
        $contracts = $this->db->table('commercial_contracts')
            ->where('organization_id', $organizationId)
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->where('start_date <=', $asOfDate)
            ->orderBy('contract_id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($contracts as $contract) {
            if (empty($contract['end_date']) || $asOfDate <= (string) $contract['end_date']) {
                return $contract;
            }
        }

        return null;
    }

    private function findActivePriceList(int $organizationId, ?int $priceListId, string $asOfDate): ?array
    {
        $builder = $this->db->table('commercial_price_lists')
            ->where('organization_id', $organizationId)
            ->where('is_active', 1);

        if ($priceListId !== null) {
            $builder->where('price_list_id', $priceListId);
        } else {
            $builder->where('is_default', 1);
        }

        $lists = $builder->orderBy('price_list_id', 'DESC')->get()->getResultArray();

        foreach ($lists as $list) {
            if (! empty($list['effective_from']) && $asOfDate < (string) $list['effective_from']) {
                continue;
            }
            if (! empty($list['effective_to']) && $asOfDate > (string) $list['effective_to']) {
                continue;
            }

            return $list;
        }

        return null;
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
