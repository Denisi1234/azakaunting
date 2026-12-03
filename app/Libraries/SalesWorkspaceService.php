<?php

declare(strict_types=1);

namespace App\Libraries;

use Config\Database;

final class SalesWorkspaceService
{
    public const STATUS_COMPLETED = 0;
    public const STATUS_SUSPENDED = 1;
    public const STATUS_CANCELED  = 2;

    /**
     * @return array{
     *     to_confirm: int,
     *     to_deliver: int,
     *     to_invoice: int,
     *     period_orders: int,
     *     period_revenue: float,
     *     period_label: string
     * }
     */
    public function getKpiSummary(int $orgId, string $periodKey = 'last_7'): array
    {
        $db         = Database::connect();
        $prefix     = $db->getPrefix();
        $hasOrg     = $db->fieldExists('organization_id', 'sales');
        $hasDeleted = $db->fieldExists('deleted', 'sales');
        $delSql     = $hasDeleted ? ' AND s.deleted = 0' : '';
        $orgSql     = $hasOrg ? ' AND s.organization_id = ?' : '';
        $orgArg     = $hasOrg ? [$orgId] : [];

        // 1. Quotations / Suspended waiting confirmation
        $toConfirm = (int) ($db->query(
            "SELECT COUNT(*) AS cnt FROM {$prefix}sales s WHERE s.sale_status = 1{$delSql}{$orgSql}",
            $orgArg,
        )->getRowArray()['cnt'] ?? 0);

        // 2. Confirmed orders without a delivered delivery note (if delivery_notes table exists)
        if ($db->tableExists('delivery_notes') && $db->fieldExists('sales_order_id', 'delivery_notes')) {
            $toDeliver = (int) ($db->query(
                "SELECT COUNT(*) AS cnt
                 FROM {$prefix}sales s
                 LEFT JOIN {$prefix}delivery_notes dn ON dn.sales_order_id = s.sale_id AND dn.status = 'delivered'
                 WHERE s.sale_status = 0{$delSql} AND dn.delivery_note_id IS NULL{$orgSql}",
                $orgArg,
            )->getRowArray()['cnt'] ?? 0);
        } elseif ($db->tableExists('delivery_notes') && $db->fieldExists('invoice_id', 'delivery_notes')) {
            $toDeliver = (int) ($db->query(
                "SELECT COUNT(*) AS cnt
                 FROM {$prefix}sales s
                 LEFT JOIN {$prefix}delivery_notes dn ON dn.invoice_id = s.sale_id AND dn.status = 'delivered'
                 WHERE s.sale_status = 0{$delSql} AND dn.delivery_note_id IS NULL{$orgSql}",
                $orgArg,
            )->getRowArray()['cnt'] ?? 0);
        } else {
            $toDeliver = 0;
        }

        // 3. Completed sales with unpaid balance (To Invoice / Open Receivable)
        $toInvoice = (int) ($db->query(
            "SELECT COUNT(*) AS cnt FROM (
                SELECT s.sale_id,
                    COALESCE((
                        SELECT SUM(CASE WHEN si.discount_type = 0
                            THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                            ELSE si.quantity_purchased * si.item_unit_price - si.discount END)
                        FROM {$prefix}sales_items si WHERE si.sale_id = s.sale_id
                    ), 0) AS sale_total,
                    COALESCE((
                        SELECT SUM(sp.payment_amount - sp.cash_refund)
                        FROM {$prefix}sales_payments sp WHERE sp.sale_id = s.sale_id
                    ), 0) AS paid_total
                FROM {$prefix}sales s
                WHERE s.sale_status = 0{$delSql}{$orgSql}
                HAVING (sale_total - paid_total) > 0.01
            ) open_sales",
            $orgArg,
        )->getRowArray()['cnt'] ?? 0);

        // 4. Period summary (Last 7 days / Last 30 days / Month to Date)
        $period = DashboardMetricsService::resolvePeriod($periodKey);
        $pBinds = $orgArg;
        $pWhere = "WHERE s.sale_status = 0{$delSql}{$orgSql}";

        if ($period['start'] !== null && $period['end'] !== null) {
            $pWhere .= ' AND s.sale_time BETWEEN ? AND ?';
            $pBinds[] = $period['start'];
            $pBinds[] = $period['end'];
        }

        $periodRow = $db->query(
            "SELECT COUNT(DISTINCT s.sale_id) AS orders,
                    COALESCE(SUM(CASE WHEN si.discount_type = 0
                        THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                        ELSE si.quantity_purchased * si.item_unit_price - si.discount END), 0) AS revenue
             FROM {$prefix}sales s
             INNER JOIN {$prefix}sales_items si ON si.sale_id = s.sale_id
             {$pWhere}",
            $pBinds,
        )->getRowArray();

        return [
            'to_confirm'     => $toConfirm,
            'to_deliver'     => $toDeliver,
            'to_invoice'     => $toInvoice,
            'period_orders'  => (int) ($periodRow['orders'] ?? 0),
            'period_revenue' => (float) ($periodRow['revenue'] ?? 0.0),
            'period_label'   => (string) $period['label'],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int, sum_total: float, sum_due: float}
     */
    public function listOrders(int $orgId, array $filters = [], int $limit = 25, int $offset = 0): array
    {
        $db         = Database::connect();
        $prefix     = $db->getPrefix();
        $hasOrg     = $db->fieldExists('organization_id', 'sales');
        $hasDeleted = $db->fieldExists('deleted', 'sales');

        $view   = (string) ($filters['view'] ?? 'quotations');
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        $where = ['1 = 1'];
        $binds = [];

        if ($hasDeleted) {
            $where[] = 's.deleted = 0';
        }

        if ($hasOrg) {
            $where[] = 's.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($view === 'quotations' && $status === '') {
            $where[] = 's.sale_status IN (0, 1)';
        } elseif ($view === 'orders') {
            $where[] = 's.sale_status = 0';
        } elseif ($view === 'invoices') {
            $where[] = 's.sale_status = 0';
            $where[] = "(s.invoice_number IS NOT NULL AND TRIM(s.invoice_number) != '')";
        } elseif ($view === 'to_invoice') {
            $where[] = 's.sale_status = 0';
        }

        if ($status === 'to_confirm') {
            $where[] = 's.sale_status = 1';
        } elseif ($status === 'confirmed') {
            $where[] = 's.sale_status = 0';
        } elseif ($status === 'canceled') {
            $where[] = 's.sale_status = 2';
        }

        if ($search !== '') {
            $like    = '%' . $search . '%';
            $where[] = "(CAST(s.sale_id AS CHAR) LIKE ? OR COALESCE(s.invoice_number, '') LIKE ? OR CONCAT(COALESCE(cp.first_name, ''), ' ', COALESCE(cp.last_name, '')) LIKE ? OR CONCAT(COALESCE(ep.first_name, ''), ' ', COALESCE(ep.last_name, '')) LIKE ?)";
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $having   = '';

        if ($view === 'to_invoice' || $status === 'to_invoice') {
            $having = 'HAVING (sale_total - paid_total) > 0.01';
        } elseif ($status === 'paid') {
            $having = 'HAVING sale_total > 0 AND (sale_total - paid_total) <= 0.01';
        }

        $baseQuery = "
            SELECT s.sale_id,
                   s.sale_time,
                   s.sale_status,
                   s.sale_type,
                   s.invoice_number,
                   s.customer_id,
                   s.employee_id,
                   s.comment,
                   TRIM(CONCAT(COALESCE(cp.first_name, ''), ' ', COALESCE(cp.last_name, ''))) AS customer_name,
                   TRIM(CONCAT(COALESCE(ep.first_name, ''), ' ', COALESCE(ep.last_name, ''))) AS salesperson_name,
                   COALESCE((SELECT COUNT(*) FROM {$prefix}sales_items si WHERE si.sale_id = s.sale_id), 0) AS line_count,
                   COALESCE((
                       SELECT SUM(CASE WHEN si.discount_type = 0
                           THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                           ELSE si.quantity_purchased * si.item_unit_price - si.discount END)
                       FROM {$prefix}sales_items si WHERE si.sale_id = s.sale_id
                   ), 0) AS sale_total,
                   COALESCE((
                       SELECT SUM(sp.payment_amount - sp.cash_refund)
                       FROM {$prefix}sales_payments sp WHERE sp.sale_id = s.sale_id
                   ), 0) AS paid_total
            FROM {$prefix}sales s
            LEFT JOIN {$prefix}people cp ON cp.person_id = s.customer_id
            LEFT JOIN {$prefix}people ep ON ep.person_id = s.employee_id
            {$whereSql}
            {$having}
        ";

        $countRow = $db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(sale_total), 0) AS sum_total, COALESCE(SUM(GREATEST(0, sale_total - paid_total)), 0) AS sum_due FROM ({$baseQuery}) t", $binds)->getRowArray();

        $limitInt  = max(1, min(100, $limit));
        $offsetInt = max(0, $offset);
        $rawRows   = $db->query("{$baseQuery} ORDER BY s.sale_time DESC, s.sale_id DESC LIMIT {$limitInt} OFFSET {$offsetInt}", $binds)->getResultArray();

        $rows = [];

        foreach ($rawRows as $r) {
            $rows[] = self::normalizeOrderRow($r);
        }

        return [
            'rows'      => $rows,
            'total'     => (int) ($countRow['cnt'] ?? 0),
            'sum_total' => (float) ($countRow['sum_total'] ?? 0.0),
            'sum_due'   => (float) ($countRow['sum_due'] ?? 0.0),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeOrderRow(array $row): array
    {
        $saleId     = (int) ($row['sale_id'] ?? 0);
        $saleStatus = (int) ($row['sale_status'] ?? 0);
        $invoiceNo  = trim((string) ($row['invoice_number'] ?? ''));
        $total      = round((float) ($row['sale_total'] ?? 0.0), 2);
        $paid       = round((float) ($row['paid_total'] ?? 0.0), 2);
        $due        = max(0.0, round($total - $paid, 2));

        $reference = $invoiceNo !== ''
            ? $invoiceNo
            : sprintf('%s%05d', $saleStatus === self::STATUS_SUSPENDED ? 'Q' : 'S', $saleId);

        if ($saleStatus === self::STATUS_SUSPENDED) {
            $statusLabel = 'Quotation';
            $statusTone  = 'info';
            $invStatus   = 'Nothing to Invoice';
            $invTone     = 'default';
        } elseif ($saleStatus === self::STATUS_CANCELED) {
            $statusLabel = 'Cancelled';
            $statusTone  = 'danger';
            $invStatus   = 'Cancelled';
            $invTone     = 'danger';
        } else {
            $statusLabel = 'Sales Order';
            $statusTone  = 'success';

            if ($total > 0 && $due <= 0.01) {
                $invStatus = 'Fully Paid';
                $invTone   = 'success';
            } elseif ($paid > 0.01 && $due > 0.01) {
                $invStatus = 'Partially Paid';
                $invTone   = 'warning';
            } else {
                $invStatus = 'To Invoice';
                $invTone   = 'info';
            }
        }

        return [
            'sale_id'          => $saleId,
            'reference'        => $reference,
            'invoice_number'   => $invoiceNo,
            'sale_time'        => (string) ($row['sale_time'] ?? ''),
            'sale_status'      => $saleStatus,
            'customer_id'      => isset($row['customer_id']) ? (int) $row['customer_id'] : null,
            'customer_name'    => trim((string) ($row['customer_name'] ?? '')) ?: 'Walk-in Customer',
            'salesperson_name' => trim((string) ($row['salesperson_name'] ?? '')) ?: '—',
            'line_count'       => (int) ($row['line_count'] ?? 0),
            'total'            => $total,
            'paid'             => $paid,
            'amount_due'       => $due,
            'status_label'     => $statusLabel,
            'status_tone'      => $statusTone,
            'invoice_status'   => $invStatus,
            'invoice_tone'     => $invTone,
            'comment'          => (string) ($row['comment'] ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrderDetail(int $saleId, int $orgId): ?array
    {
        $db     = Database::connect();
        $prefix = $db->getPrefix();
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $binds  = [$saleId];
        $orgSql = '';

        if ($hasOrg) {
            $orgSql  = ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        $sale = $db->query(
            "SELECT s.*,
                    TRIM(CONCAT(COALESCE(cp.first_name, ''), ' ', COALESCE(cp.last_name, ''))) AS customer_name,
                    cp.email AS customer_email,
                    cp.phone_number AS customer_phone,
                    TRIM(CONCAT(COALESCE(ep.first_name, ''), ' ', COALESCE(ep.last_name, ''))) AS salesperson_name
             FROM {$prefix}sales s
             LEFT JOIN {$prefix}people cp ON cp.person_id = s.customer_id
             LEFT JOIN {$prefix}people ep ON ep.person_id = s.employee_id
             WHERE s.sale_id = ?{$orgSql}",
            $binds,
        )->getRowArray();

        if (! is_array($sale)) {
            return null;
        }

        $linesRaw = $db->query(
            "SELECT si.line, si.item_id, si.description, si.quantity_purchased, si.item_unit_price, si.discount, si.discount_type,
                    i.name AS item_name, i.item_number
             FROM {$prefix}sales_items si
             LEFT JOIN {$prefix}items i ON i.item_id = si.item_id
             WHERE si.sale_id = ?
             ORDER BY si.line ASC",
            [$saleId],
        )->getResultArray();

        $lines    = [];
        $subtotal = 0.0;

        foreach ($linesRaw as $l) {
            $qty      = (float) ($l['quantity_purchased'] ?? 0);
            $price    = (float) ($l['item_unit_price'] ?? 0);
            $disc     = (float) ($l['discount'] ?? 0);
            $discType = (int) ($l['discount_type'] ?? 0);
            $lineNet  = $discType === 0
                ? $qty * $price * (1 - $disc / 100)
                : ($qty * $price) - $disc;
            $subtotal += $lineNet;

            $lines[] = [
                'line'          => (int) ($l['line'] ?? 0),
                'item_id'       => (int) ($l['item_id'] ?? 0),
                'item_name'     => (string) ($l['item_name'] ?: ('Item #' . $l['item_id'])),
                'item_number'   => (string) ($l['item_number'] ?? ''),
                'description'   => (string) ($l['description'] ?? ''),
                'quantity'      => $qty,
                'unit_price'    => $price,
                'discount'      => $disc,
                'discount_type' => $discType,
                'subtotal'      => round($lineNet, 2),
            ];
        }

        $taxTotal = (float) ($db->query(
            "SELECT COALESCE(SUM(sale_tax_amount), 0) AS total_tax FROM {$prefix}sales_taxes WHERE sale_id = ?",
            [$saleId],
        )->getRowArray()['total_tax'] ?? 0.0);

        $payments = $db->query(
            "SELECT payment_id, payment_type, payment_amount, cash_refund, payment_time, reference_code
             FROM {$prefix}sales_payments
             WHERE sale_id = ?
             ORDER BY payment_time ASC",
            [$saleId],
        )->getResultArray();

        $paidTotal = 0.0;

        foreach ($payments as $p) {
            $paidTotal += (float) ($p['payment_amount'] ?? 0) - (float) ($p['cash_refund'] ?? 0);
        }

        $grandTotal = round($subtotal + $taxTotal, 2);
        $amountDue  = max(0.0, round($grandTotal - $paidTotal, 2));

        $deliveryCount = 0;

        if ($db->tableExists('delivery_notes')) {
            $dnCols = [];
            $dnArgs = [];
            if ($db->fieldExists('sales_order_id', 'delivery_notes')) {
                $dnCols[] = 'sales_order_id = ?';
                $dnArgs[] = $saleId;
            }
            if ($db->fieldExists('invoice_id', 'delivery_notes')) {
                $dnCols[] = 'invoice_id = ?';
                $dnArgs[] = $saleId;
            }
            if ($db->fieldExists('sale_id', 'delivery_notes')) {
                $dnCols[] = 'sale_id = ?';
                $dnArgs[] = $saleId;
            }
            if ($dnCols !== []) {
                $deletedSql    = $db->fieldExists('deleted', 'delivery_notes') ? ' AND deleted = 0' : '';
                $deliveryCount = (int) ($db->query(
                    "SELECT COUNT(*) AS cnt FROM {$prefix}delivery_notes WHERE (" . implode(' OR ', $dnCols) . "){$deletedSql}",
                    $dnArgs,
                )->getRowArray()['cnt'] ?? 0);
            }
        }

        $sale['sale_total'] = $grandTotal;
        $sale['paid_total'] = $paidTotal;
        $sale['line_count'] = count($lines);
        $normalized         = self::normalizeOrderRow($sale);

        $stage = match (true) {
            $normalized['sale_status'] === self::STATUS_CANCELED  => 'canceled',
            $normalized['sale_status'] === self::STATUS_SUSPENDED => 'quotation',
            $grandTotal > 0 && $amountDue <= 0.01                 => 'paid',
            $normalized['invoice_number'] !== ''                  => 'invoiced',
            default                                               => 'order',
        };

        return [
            'order'          => $normalized,
            'customer_email' => (string) ($sale['customer_email'] ?? ''),
            'customer_phone' => (string) ($sale['customer_phone'] ?? ''),
            'stage'          => $stage,
            'lines'          => $lines,
            'payments'       => $payments,
            'totals'         => [
                'untaxed'    => round($subtotal, 2),
                'tax'        => round($taxTotal, 2),
                'total'      => $grandTotal,
                'paid'       => round($paidTotal, 2),
                'amount_due' => $amountDue,
            ],
            'smart_stats' => [
                'lines'      => count($lines),
                'payments'   => count($payments),
                'deliveries' => $deliveryCount,
            ],
        ];
    }

    /**
     * @return list<array{id: int, name: string, sku: string, price: float}>
     */
    public function searchCatalogItems(int $orgId, string $query = '', int $limit = 20): array
    {
        $db     = Database::connect();
        $prefix = $db->getPrefix();
        $hasOrg = $db->fieldExists('organization_id', 'items');
        $where  = ['deleted = 0'];
        $binds  = [];

        if ($hasOrg) {
            $where[] = 'organization_id = ?';
            $binds[] = $orgId;
        }

        if (trim($query) !== '') {
            $like    = '%' . trim($query) . '%';
            $where[] = '(name LIKE ? OR item_number LIKE ?)';
            $binds[] = $like;
            $binds[] = $like;
        }

        $limitInt = max(1, min(50, $limit));
        $rows     = $db->query(
            "SELECT item_id, name, item_number, unit_price
             FROM {$prefix}items
             WHERE " . implode(' AND ', $where) . "
             ORDER BY name ASC
             LIMIT {$limitInt}",
            $binds,
        )->getResultArray();

        $out = [];

        foreach ($rows as $r) {
            $out[] = [
                'id'    => (int) $r['item_id'],
                'name'  => (string) $r['name'],
                'sku'   => (string) ($r['item_number'] ?? ''),
                'price' => round((float) ($r['unit_price'] ?? 0), 2),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id: int, name: string, email: string, phone: string}>
     */
    public function listCustomers(int $orgId, int $limit = 100): array
    {
        $db     = Database::connect();
        $prefix = $db->getPrefix();
        $hasOrg = $db->fieldExists('organization_id', 'customers');
        $where  = 'WHERE c.deleted = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND c.organization_id = ?';
            $binds[] = $orgId;
        }

        $limitInt = max(1, min(200, $limit));
        $rows     = $db->query(
            "SELECT c.person_id, TRIM(CONCAT(COALESCE(p.first_name, ''), ' ', COALESCE(p.last_name, ''))) AS full_name,
                    COALESCE(c.company_name, '') AS company_name,
                    COALESCE(p.email, '') AS email,
                    COALESCE(p.phone_number, '') AS phone_number
             FROM {$prefix}customers c
             INNER JOIN {$prefix}people p ON p.person_id = c.person_id
             {$where}
             ORDER BY full_name ASC
             LIMIT {$limitInt}",
            $binds,
        )->getResultArray();

        $out = [];

        foreach ($rows as $r) {
            $name  = trim((string) $r['full_name']);
            $comp  = trim((string) $r['company_name']);
            $out[] = [
                'id'    => (int) $r['person_id'],
                'name'  => $comp !== '' ? ($name !== '' ? "{$name} ({$comp})" : $comp) : ($name ?: ('Customer #' . $r['person_id'])),
                'email' => (string) $r['email'],
                'phone' => (string) $r['phone_number'],
            ];
        }

        return $out;
    }
}
