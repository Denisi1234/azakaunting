<?php

namespace App\Models;

use App\Libraries\TenantContext;
use CodeIgniter\Database\ResultInterface;
use Config\OSPOS;
use DateTimeImmutable;
use stdClass;

/**
 * Customer class
 */
class Customer extends Person
{
    protected $table            = 'customers';
    protected $primaryKey       = 'person_id';
    protected $useAutoIncrement = false;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'account_number',
        'taxable',
        'tax_id',
        'sales_tax_code_id',
        'deleted',
        'discount',
        'discount_type',
        'credit_limit',
        'credit_terms_days',
        'company_name',
        'package_id',
        'points',
        'date',
        'employee_id',
        'consent',
    ];

    /**
     * Determines if a given person_id is a customer
     */
    public function exists(int $person_id): bool
    {
        $builder = $this->db->table('customers');
        $builder->join('people', 'people.person_id = customers.person_id');
        $this->applyTenantScope($builder, 'customers');
        $builder->where('customers.person_id', $person_id);

        return $builder->get()->getNumRows() === 1;
    }

    /**
     * Checks if account number exists
     */
    public function check_account_number_exists(string $account_number, string $person_id = ''): bool
    {
        $builder = $this->db->table('customers');
        $builder->where('account_number', $account_number);

        if (! empty($person_id)) {
            $builder->where('person_id !=', $person_id);
        }

        return $builder->get()->getNumRows() === 1;    // TODO: ===
    }

    /**
     * Gets total of rows
     */
    public function get_total_rows(): int
    {
        $builder = $this->db->table('customers');
        $builder->where('deleted', 0);
        $this->applyTenantScope($builder, 'customers');

        return $builder->countAllResults();
    }

    /**
     * Returns all the customers
     */
    public function get_all(int $limit = 0, int $offset = 0): ResultInterface
    {
        $builder = $this->db->table('customers');
        $builder->join('people', 'customers.person_id = people.person_id');
        $builder->where('deleted', 0);
        $this->applyTenantScope($builder, 'customers');
        $builder->orderBy('last_name', 'asc');

        if ($limit > 0) {
            $builder->limit($limit, $offset);
        }

        return $builder->get();
    }

    /**
     * Gets information about a particular customer
     */
    public function get_info(?int $person_id): object
    {
        $builder = $this->db->table('customers');
        $builder->join('people', 'people.person_id = customers.person_id');
        $builder->where('customers.person_id', $person_id);
        $query = $builder->get();

        return $query->getNumRows() === 1
            ? $query->getRow()
            : $this->getEmptyObject('customers');
    }

    /**
     * Initializes an empty object based on database definitions
     */
    private function getEmptyObject(string $table_name): object
    {
        // Return an empty base parent object, as $item_id is NOT an item
        $empty_obj = parent::get_info(NEW_ENTRY);

        // Iterate through field definitions to determine how the fields should be initialized
        foreach ($this->db->getFieldData($table_name) as $field) {
            $field_name = $field->name;

            if (in_array($field->type, ['int', 'tinyint', 'decimal'], true)) {
                $empty_obj->{$field_name} = ($field->primary_key === 1) ? NEW_ENTRY : 0;
            } else {
                $empty_obj->{$field_name} = null;
            }
        }

        if ($table_name === 'customers') {
            $empty_obj->credit_limit      = null;
            $empty_obj->credit_terms_days = 30;
        }

        return $empty_obj;
    }

    /**
     * Gets stats about a particular customer
     */
    public function get_stats(int $customer_id): ?stdClass
    {
        $db_prefix         = $this->db->getPrefix();
        $totals_decimals   = totals_decimals();
        $quantity_decimals = quantity_decimals();

        // Temp Table
        $builder = $this->db->table('sales');
        $builder->select('sales.sale_id AS sale_id, AVG(`' . $db_prefix . 'sales_items`.`discount`) AS avg_discount, SUM(`' . $db_prefix . 'sales_items`.`quantity_purchased`) AS quantity');
        $builder->join('sales_items', 'sales_items.sale_id = sales.sale_id');
        $builder->where('sales.customer_id', $customer_id);
        $builder->groupBy('sale_id');
        $selectQuery = $builder->getCompiledSelect();

        $sql = 'CREATE TEMPORARY TABLE IF NOT EXISTS ' . $this->db->prefixTable('sales_items_temp');
        $sql .= ' (INDEX(sale_id)) ENGINE=MEMORY (' . $selectQuery . ')';
        $this->db->query($sql);

        // Get data
        $builder = $this->db->table('sales');
        $builder->select([
            'SUM(sales_payments.payment_amount - sales_payments.cash_refund) AS total',
            'MIN(sales_payments.payment_amount - sales_payments.cash_refund) AS min',
            'MAX(sales_payments.payment_amount - sales_payments.cash_refund) AS max',
            'AVG(sales_payments.payment_amount - sales_payments.cash_refund) AS average',
            "ROUND(AVG(sales_items_temp.avg_discount), {$totals_decimals}) AS avg_discount",
            "ROUND(SUM(sales_items_temp.quantity), {$quantity_decimals}) AS quantity",
        ]);
        $builder->join('sales_payments AS sales_payments', 'sales.sale_id = sales_payments.sale_id');
        $builder->join('sales_items_temp AS sales_items_temp', 'sales.sale_id = sales_items_temp.sale_id');
        $builder->where('sales.customer_id', $customer_id);
        $builder->where('sales.sale_status', COMPLETED);
        $builder->groupBy('sales.customer_id');

        $stat = $builder->get()->getRow();

        // Drop Temp Table
        $sql = 'DROP TEMPORARY TABLE IF EXISTS ' . $this->db->prefixTable('sales_items_temp');
        $this->db->query($sql);

        return $stat;
    }

    public function getOutstandingBalance(int $customerId): float
    {
        $sales = $this->getOutstandingSales($customerId);

        return round(array_sum(array_column($sales, 'balance')), totals_decimals(), PHP_ROUND_HALF_UP);
    }

    public function getOutstandingSales(int $customerId): array
    {
        if (! $this->exists($customerId)) {
            return [];
        }

        $settings  = config(OSPOS::class)->settings;
        $decimals  = totals_decimals();
        $itemPrice = 'CASE WHEN sales_items.discount_type = ' . PERCENT
            . " THEN sales_items.quantity_purchased * sales_items.item_unit_price - ROUND(sales_items.quantity_purchased * sales_items.item_unit_price * sales_items.discount / 100, {$decimals}) "
            . 'ELSE sales_items.quantity_purchased * (sales_items.item_unit_price - sales_items.discount) END';
        $taxTotal = $settings['tax_included'] ? '0' : 'COALESCE(taxes.total_tax, 0)';

        $salesTable = $this->db->prefixTable('sales');
        $builder    = $this->db->table('sales');
        $builder->select($salesTable . '.sale_id, ' . $salesTable . '.sale_time, ' . $salesTable . '.invoice_number, '
            . 'GREATEST(0, ROUND(items.total_items, ' . $decimals . ') + ' . $taxTotal
            . ' + COALESCE(payments.cash_adjustment, 0) - COALESCE(payments.collected, 0)) AS balance', false);
        $builder->join('(' . $this->db->table('sales_items AS sales_items')
            ->select('sale_id, SUM(' . $itemPrice . ') AS total_items', false)
            ->groupBy('sale_id')
            ->getCompiledSelect() . ') AS items', 'items.sale_id = ' . $salesTable . '.sale_id');
        $builder->join('(' . $this->db->table('sales_items_taxes')
            ->select('sale_id, SUM(item_tax_amount) AS total_tax')
            ->groupBy('sale_id')
            ->getCompiledSelect() . ') AS taxes', 'taxes.sale_id = ' . $salesTable . '.sale_id', 'left');
        $duePaymentType = $this->db->escape(lang('Sales.due'));
        $builder->join('(' . $this->db->table('sales_payments AS sales_payments')
            ->select('sale_id, SUM(CASE WHEN cash_adjustment = 1 THEN payment_amount ELSE 0 END) AS cash_adjustment, SUM(CASE WHEN cash_adjustment = 0 AND payment_type != ' . $duePaymentType . ' THEN payment_amount - cash_refund ELSE 0 END) AS collected', false)
            ->groupBy('sale_id')
            ->getCompiledSelect() . ') AS payments', 'payments.sale_id = ' . $salesTable . '.sale_id', 'left');
        $builder->where($salesTable . '.customer_id', $customerId);
        if ($this->hasTenantColumn('sales')) {
            $builder->where($salesTable . '.organization_id', TenantContext::getOrganizationId());
        }
        $builder->where($salesTable . '.sale_status', COMPLETED);
        $builder->whereIn($salesTable . '.sale_type', [SALE_TYPE_POS, SALE_TYPE_INVOICE]);
        $builder->having('balance >', 0);
        $builder->orderBy($salesTable . '.sale_time', 'asc');

        $termsDays = (int) ($this->get_info($customerId)->credit_terms_days ?? 30);
        $rows      = $builder->get()->getResultArray();

        foreach ($rows as &$row) {
            $dueDate             = (new DateTimeImmutable($row['sale_time']))->modify('+' . $termsDays . ' days');
            $row['due_date']     = $dueDate->format('Y-m-d');
            $row['days_overdue'] = max(0, (int) $dueDate->diff(new DateTimeImmutable('today'))->format('%r%a'));
            $row['balance']      = round((float) $row['balance'], $decimals, PHP_ROUND_HALF_UP);
        }
        unset($row);

        return $rows;
    }

    public function getCreditInfo(int $customerId): ?object
    {
        $customer = $this->get_info($customerId);

        if (empty($customer->person_id)) {
            return null;
        }

        $customer->outstanding_sales   = $this->getOutstandingSales($customerId);
        $customer->outstanding_balance = round(array_sum(array_column($customer->outstanding_sales, 'balance')), totals_decimals(), PHP_ROUND_HALF_UP);

        return $customer;
    }

    /**
     * Gets information about multiple customers
     */
    public function get_multiple_info(array $person_ids): ResultInterface
    {
        $builder = $this->db->table('customers');
        $builder->join('people', 'people.person_id = customers.person_id');
        $builder->whereIn('customers.person_id', $person_ids);
        $builder->orderBy('last_name', 'asc');

        return $builder->get();
    }

    /**
     * Checks if customer email exists
     */
    public function check_email_exists(string $email, string $customer_id = ''): bool
    {
        // If the email is empty return like it is not existing
        if (empty($email)) {
            return false;
        }

        $builder = $this->db->table('customers');
        $builder->join('people', 'people.person_id = customers.person_id');
        $builder->where('people.email', $email);
        $builder->where('customers.deleted', 0);

        if (! empty($customer_id)) {
            $builder->where('customers.person_id !=', $customer_id);
        }

        return $builder->get()->getNumRows() === 1;    // TODO: ===
    }

    /**
     * Inserts or updates a customer
     */
    public function save_customer(array &$person_data, array &$customer_data, int $customer_id = NEW_ENTRY): bool
    {
        $success = false;
        $this->db->transStart();

        if (parent::save_value($person_data, $customer_id)) {
            $builder = $this->db->table('customers');
            if ($customer_id === NEW_ENTRY || ! $customer_id || ! $this->exists($customer_id)) {
                $customer_data['person_id'] = $person_data['person_id'];
                $customer_data              = $this->withTenantOrganization($customer_data);
                $success                    = $builder->insert($customer_data);
            } else {
                $builder->where('person_id', $customer_id);
                $success = $builder->update($customer_data);
            }
        }

        $this->db->transComplete();

        $success &= $this->db->transStatus();

        return $success;
    }

    /**
     * Updates reward points value
     */
    public function update_reward_points_value(int $customer_id, int $value): void
    {
        $builder = $this->db->table('customers');
        $builder->where('person_id', $customer_id);
        $builder->update(['points' => $value]);
    }

    /**
     * Atomically adjusts a customer's reward points by a signed delta, failing if a
     * negative delta would take the balance below zero
     */
    public function adjustRewardPoints(int $customerId, float $delta): bool
    {
        $builder = $this->db->table('customers');
        $builder->where('person_id', $customerId);

        if ($delta < 0) {
            $builder->where('points >=', abs($delta));
        }

        $operator = $delta >= 0 ? '+' : '-';
        $builder->set('points', 'points ' . $operator . ' ' . $this->db->escape(abs($delta)), false);

        return $builder->update() && $this->db->affectedRows() > 0;
    }

    public function delete($customer_id = null, bool $purge = false): bool
    {
        $result = true;
        $config = config(OSPOS::class)->settings;

        // If privacy enforcement is selected scramble customer data
        if ($config['enforce_privacy']) {
            $builder = $this->db->table('people');
            $builder->where('person_id', $customer_id);
            $result &= $builder->update([
                'first_name'   => $customer_id,
                'last_name'    => $customer_id,
                'phone_number' => '',
                'email'        => '',
                'gender'       => null,
                'address_1'    => '',
                'address_2'    => '',
                'city'         => '',
                'state'        => '',
                'zip'          => '',
                'country'      => '',
                'comments'     => '',
            ]);

            $builder = $this->db->table('customers');
            $builder->where('person_id', $customer_id);
            $result &= $builder->update([
                'consent'           => 0,
                'company_name'      => null,
                'account_number'    => null,
                'tax_id'            => '',
                'taxable'           => 0,
                'discount'          => 0.00,
                'discount_type'     => 0,
                'package_id'        => null,
                'points'            => null,
                'sales_tax_code_id' => null,
                'deleted'           => 1,
            ]);
        } else {
            $builder = $this->db->table('customers');
            $builder->where('person_id', $customer_id);

            $result &= $builder->update(['deleted' => 1]);
        }

        return $result;
    }

    /**
     * Deletes a list of customers
     */
    public function delete_list(array $person_ids): bool
    {
        $builder = $this->db->table('customers');
        $builder->whereIn('person_id', $person_ids);

        return $builder->update(['deleted' => 1]);
    }

    /**
     * Get search suggestions to find customers
     */
    public function get_search_suggestions(string $search, int $limit = 25, bool $unique = true): array
    {
        $suggestions = [];

        $builder = $this->db->table('customers');
        $builder->join('people', 'customers.person_id = people.person_id');
        $this->applyTenantScope($builder, 'customers');
        $builder->groupStart();
        $builder->like('first_name', $search);
        $builder->orLike('last_name', $search);
        $builder->orLike('CONCAT(first_name, " ", last_name)', $search);

        if ($unique) {
            $builder->orLike('email', $search);
            $builder->orLike('phone_number', $search);
            $builder->orLike('company_name', $search);
        }
        $builder->groupEnd();
        $builder->where('deleted', 0);
        $builder->orderBy('last_name', 'asc');

        foreach ($builder->get()->getResult() as $row) {
            $suggestions[] = [
                'value' => $row->person_id,
                'label' => $row->first_name . ' ' . $row->last_name . (! empty($row->company_name) ? ' [' . $row->company_name . ']' : '') . (! empty($row->phone_number) ? ' [' . $row->phone_number . ']' : ''),
            ];
        }

        if (! $unique) {
            $builder = $this->db->table('customers');
            $builder->join('people', 'customers.person_id = people.person_id');
            $builder->where('deleted', 0);
            $builder->like('email', $search);
            $builder->orderBy('email', 'asc');

            foreach ($builder->get()->getResult() as $row) {
                $suggestions[] = ['value' => $row->person_id, 'label' => $row->email];
            }

            $builder = $this->db->table('customers');
            $builder->join('people', 'customers.person_id = people.person_id');
            $builder->where('deleted', 0);
            $builder->like('phone_number', $search);
            $builder->orderBy('phone_number', 'asc');

            foreach ($builder->get()->getResult() as $row) {
                $suggestions[] = ['value' => $row->person_id, 'label' => $row->phone_number];
            }

            $builder = $this->db->table('customers');
            $builder->join('people', 'customers.person_id = people.person_id');
            $builder->where('deleted', 0);
            $builder->like('account_number', $search);
            $builder->orderBy('account_number', 'asc');

            foreach ($builder->get()->getResult() as $row) {
                $suggestions[] = ['value' => $row->person_id, 'label' => $row->account_number];
            }

            $builder = $this->db->table('customers');
            $builder->join('people', 'customers.person_id = people.person_id');
            $builder->where('deleted', 0);
            $builder->like('company_name', $search);
            $builder->orderBy('company_name', 'asc');

            foreach ($builder->get()->getResult() as $row) {
                $suggestions[] = ['value' => $row->person_id, 'label' => $row->company_name];
            }
        }

        // Only return $limit suggestions
        if (count($suggestions) > $limit) {
            $suggestions = array_slice($suggestions, 0, $limit);
        }

        return $suggestions;
    }

    /**
     * Gets rows
     */
    public function get_found_rows(string $search): int
    {
        return $this->search($search, 0, 0, 'last_name', 'asc', true);
    }

    /**
     * Performs a search on customers
     */
    public function search(string $search, ?int $rows = 0, ?int $limit_from = 0, ?string $sort = 'last_name', ?string $order = 'asc', ?bool $count_only = false)
    {
        // Set default values
        if ($rows === null) {
            $rows = 0;
        }
        if ($limit_from === null) {
            $limit_from = 0;
        }
        if ($sort === null) {
            $sort = 'last_name';
        }
        if ($order === null) {
            $order = 'asc';
        }
        if ($count_only === null) {
            $count_only = false;
        }

        $builder = $this->db->table('customers AS customers');

        // get_found_rows case
        if ($count_only) {
            $builder->select('COUNT(customers.person_id) as count');
        }

        $builder->join('people', 'customers.person_id = people.person_id');
        $this->applyTenantScope($builder, 'customers');
        $builder->groupStart();
        $builder->like('first_name', $search);
        $builder->orLike('last_name', $search);
        $builder->orLike('email', $search);
        $builder->orLike('phone_number', $search);
        $builder->orLike('account_number', $search);
        $builder->orLike('company_name', $search);
        $builder->orLike('CONCAT(first_name, " ", last_name)', $search);    // TODO: Duplicated code.
        $builder->groupEnd();
        $builder->where('deleted', 0);

        // get_found_rows case
        if ($count_only) {
            return $builder->get()->getRow()->count;
        }

        $builder->orderBy($sort, $order);

        if ($rows > 0) {
            $builder->limit($rows, $limit_from);
        }

        return $builder->get();
    }
}
