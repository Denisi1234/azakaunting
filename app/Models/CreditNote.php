<?php

namespace App\Models;

use App\Libraries\AccountingPostingService;
use App\Libraries\PosRefund;
use App\Libraries\TenantContext;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Model;
use Config\OSPOS;
use DateTimeImmutable;

class CreditNote extends Model
{
    public const STATUS_DRAFT            = 'draft';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_APPROVED         = 'approved';
    public const STATUS_ISSUED           = 'issued';
    public const STATUS_APPLIED          = 'applied';
    public const STATUS_REFUNDED         = 'refunded';
    public const STATUS_SETTLED          = 'settled';
    public const STATUS_CANCELLED        = 'cancelled';
    public const PAYMENT_TYPE            = 'Credit Note';
    private const TOLERANCE              = 0.0001;
    private const MAX_ATTACHMENT_BYTES   = 10485760;
    private const ATTACHMENT_EXTENSIONS  = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'];

    protected $table            = 'credit_notes';
    protected $primaryKey       = 'credit_note_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [];
    private array $errors       = [];

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getInfo(int $creditNoteId): ?object
    {
        $hasOrganization = $this->db->fieldExists('organization_id', 'customers');
        $hasSaleOrganization = $this->db->fieldExists('organization_id', 'sales');
        $builder = $this->db->table('credit_notes AS cn');
        $builder->select('cn.*, CONCAT(cp.first_name, " ", cp.last_name) AS customer_name, c.company_name, cp.email, cp.phone_number, s.invoice_number, s.sale_time, sl.location_name', false);
        $builder->join('customers AS c', 'c.person_id = cn.customer_id');
        $builder->join('people AS cp', 'cp.person_id = c.person_id');
        $builder->join('sales AS s', 's.sale_id = cn.sale_id', 'left');
        $builder->join('stock_locations AS sl', 'sl.location_id = cn.restock_location_id', 'left');
        if ($hasOrganization) {
            $builder->where('c.organization_id', TenantContext::getOrganizationId());
        }
        if ($hasSaleOrganization) {
            $builder->groupStart()->where('cn.sale_id', null)->orWhere('s.organization_id', TenantContext::getOrganizationId())->groupEnd();
        }
        $builder->where('cn.credit_note_id', $creditNoteId);
        $builder->where('cn.deleted', 0);

        $row = $builder->get()->getRow();

        return $row === null ? null : $this->hydrateSummary($row);
    }

    public function getAll(array $filters = []): array
    {
        $hasOrganization = $this->db->fieldExists('organization_id', 'customers');
        $hasSaleOrganization = $this->db->fieldExists('organization_id', 'sales');
        $builder = $this->db->table('credit_notes AS cn');
        $builder->select('cn.*, CONCAT(cp.first_name, " ", cp.last_name) AS customer_name, c.company_name, s.invoice_number', false);
        $builder->join('customers AS c', 'c.person_id = cn.customer_id');
        $builder->join('people AS cp', 'cp.person_id = c.person_id');
        $builder->join('sales AS s', 's.sale_id = cn.sale_id', 'left');
        if ($hasOrganization) {
            $builder->where('c.organization_id', TenantContext::getOrganizationId());
        }
        if ($hasSaleOrganization) {
            $builder->groupStart()->where('cn.sale_id', null)->orWhere('s.organization_id', TenantContext::getOrganizationId())->groupEnd();
        }
        $builder->where('cn.deleted', 0);

        if (! empty($filters['status'])) {
            $builder->where('cn.status', $filters['status']);
        }

        if (! empty($filters['customer_id'])) {
            $builder->where('cn.customer_id', (int) $filters['customer_id']);
        }

        if (! empty($filters['start_date'])) {
            $builder->where('cn.credit_date >=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $builder->where('cn.credit_date <=', $filters['end_date']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('cn.credit_note_number', $search)
                ->orLike('cn.reason', $search)
                ->orLike('s.invoice_number', $search)
                ->orLike('cp.first_name', $search)
                ->orLike('cp.last_name', $search)
                ->orLike('c.company_name', $search)
                ->groupEnd();
        }

        $builder->orderBy('cn.credit_date', 'desc');
        $builder->orderBy('cn.credit_note_id', 'desc');

        $rows = [];

        foreach ($builder->get()->getResult() as $row) {
            $rows[] = $this->hydrateSummary($row);
        }

        return $rows;
    }

    public function getItems(int $creditNoteId): array
    {
        return $this->db->table('credit_note_items AS cni')
            ->select('cni.*, i.name, i.item_number, i.stock_type')
            ->join('items AS i', 'i.item_id = cni.item_id')
            ->where('cni.credit_note_id', $creditNoteId)
            ->orderBy('cni.sale_line', 'asc')
            ->get()
            ->getResultArray();
    }

    public function getAllocations(int $creditNoteId): array
    {
        return $this->db->table('credit_note_allocations AS cna')
            ->select('cna.*, s.invoice_number, CONCAT(p.first_name, " ", p.last_name) AS employee_name', false)
            ->join('sales AS s', 's.sale_id = cna.sale_id', 'left')
            ->join('employees AS e', 'e.person_id = cna.allocated_by', 'left')
            ->join('people AS p', 'p.person_id = e.person_id', 'left')
            ->where('cna.credit_note_id', $creditNoteId)
            ->orderBy('cna.allocated_at', 'asc')
            ->get()
            ->getResultArray();
    }

    public function getRefunds(int $creditNoteId): array
    {
        return $this->db->table('credit_note_refunds AS cnr')
            ->select('cnr.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name', false)
            ->join('employees AS e', 'e.person_id = cnr.refunded_by', 'left')
            ->join('people AS p', 'p.person_id = e.person_id', 'left')
            ->where('cnr.credit_note_id', $creditNoteId)
            ->orderBy('cnr.refunded_at', 'asc')
            ->get()
            ->getResultArray();
    }

    public function getEvents(int $creditNoteId): array
    {
        return $this->db->table('credit_note_events AS cne')
            ->select('cne.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name', false)
            ->join('employees AS e', 'e.person_id = cne.created_by', 'left')
            ->join('people AS p', 'p.person_id = e.person_id', 'left')
            ->where('cne.credit_note_id', $creditNoteId)
            ->orderBy('cne.event_id', 'asc')
            ->get()
            ->getResultArray();
    }

    public function getAttachments(int $creditNoteId): array
    {
        return $this->db->table('credit_note_attachments')
            ->where('credit_note_id', $creditNoteId)
            ->orderBy('attachment_id', 'asc')
            ->get()
            ->getResultArray();
    }

    public function getAttachment(int $creditNoteId, int $attachmentId): ?object
    {
        $builder = $this->db->table('credit_note_attachments');
        $builder->where('credit_note_id', $creditNoteId);
        $builder->where('attachment_id', $attachmentId);

        return $builder->get()->getRow();
    }

    public function getInvoiceForCredit(int $saleId): ?object
    {
        if ((new PosRefund($this->db))->hasCompletedRefund($saleId)) {
            return null;
        }

        $hasOrganization = $this->db->fieldExists('organization_id', 'sales');
        $builder = $this->db->table('sales AS sales');
        $builder->select('sales.sale_id, sales.sale_time, sales.customer_id, sales.invoice_number, sales.sale_type, sales.employee_id, sales.comment, cp.first_name, cp.last_name, cp.email, cp.phone_number, cp.address_1, cp.address_2, cp.city, cp.state, cp.zip, cp.country, c.company_name', false);
        $builder->join('people AS cp', 'cp.person_id = sales.customer_id');
        $builder->join('customers AS c', 'c.person_id = sales.customer_id');
        if ($hasOrganization) {
            $builder->where('sales.organization_id', TenantContext::getOrganizationId());
        }
        $builder->where('sales.sale_id', $saleId);
        $builder->where('sales.deleted', 0);
        $builder->where('sales.sale_status', COMPLETED);
        $builder->where('sales.customer_id IS NOT NULL');
        $builder->whereIn('sales.sale_type', [SALE_TYPE_POS, SALE_TYPE_INVOICE]);

        return $builder->get()->getRow();
    }

    public function getEligibleSales(): array
    {
        $hasOrganization = $this->db->fieldExists('organization_id', 'sales');
        $builder = $this->db->table('sales AS s');
        $builder->select('s.sale_id, s.sale_time, s.invoice_number, s.customer_id, CONCAT(cp.first_name, " ", cp.last_name) AS customer_name, c.company_name', false);
        $builder->join('people AS cp', 'cp.person_id = s.customer_id');
        $builder->join('customers AS c', 'c.person_id = s.customer_id');
        if ($hasOrganization) {
            $builder->where('s.organization_id', TenantContext::getOrganizationId());
        }
        $builder->where('s.deleted', 0);
        $builder->where('s.sale_status', COMPLETED);
        $builder->where('s.customer_id IS NOT NULL');
        $builder->whereIn('s.sale_type', [SALE_TYPE_POS, SALE_TYPE_INVOICE]);
        $builder->orderBy('s.sale_time', 'desc');
        $builder->limit(500);

        return $builder->get()->getResultArray();
    }

    public function getSaleLines(int $saleId, ?int $excludeCreditNoteId = null): array
    {
        if (! model(Sale::class)->exists($saleId)) {
            return [];
        }

        $taxSubquery = $this->db->table('sales_items_taxes AS sit')
            ->select('sit.sale_id, sit.item_id, sit.line, SUM(sit.item_tax_amount) AS tax_amount', false)
            ->where('sit.sale_id', $saleId)
            ->groupBy(['sit.sale_id', 'sit.item_id', 'sit.line'])
            ->getCompiledSelect();

        $creditedBuilder = $this->db->table('credit_note_items AS cni')
            ->select('cni.sale_line, SUM(cni.quantity) AS credited_quantity', false)
            ->join('credit_notes AS cn', 'cn.credit_note_id = cni.credit_note_id')
            ->where('cn.sale_id', $saleId)
            ->where('cn.deleted', 0)
            ->where('cn.status !=', self::STATUS_CANCELLED)
            ->groupBy('cni.sale_line');

        if ($excludeCreditNoteId !== null && $excludeCreditNoteId > 0) {
            $creditedBuilder->where('cni.credit_note_id !=', $excludeCreditNoteId);
        }

        $creditedSubquery = $creditedBuilder->getCompiledSelect();

        $builder = $this->db->table('sales_items AS si');
        $builder->select('si.*, i.name, i.item_number, i.stock_type, COALESCE(tax.tax_amount, 0) AS tax_amount, COALESCE(credited.credited_quantity, 0) AS credited_quantity', false);
        $builder->join('items AS i', 'i.item_id = si.item_id');
        $builder->join('(' . $taxSubquery . ') AS tax', 'tax.sale_id = si.sale_id AND tax.item_id = si.item_id AND tax.line = si.line', 'left');
        $builder->join('(' . $creditedSubquery . ') AS credited', 'credited.sale_line = si.line', 'left');
        $builder->where('si.sale_id', $saleId);
        $builder->orderBy('si.line', 'asc');

        $rows = $builder->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['available_quantity'] = round(max(0, (float) $row['quantity_purchased'] - (float) $row['credited_quantity']), 4);
            $row['tax_amount']         = round((float) $row['tax_amount'], 4);
        }
        unset($row);

        return $rows;
    }

    public function saveDraft(array $data, int $employeeId, ?int $creditNoteId = null): int
    {
        $this->errors = [];

        $saleId  = (int) ($data['sale_id'] ?? 0);
        $invoice = $this->getInvoiceForCredit($saleId);
        if ($invoice === null) {
            return $this->fail('invalid_invoice');
        }

        $creditDate = $this->normalizeDate($data['credit_date'] ?? null);
        if ($creditDate === false) {
            return $this->fail('invalid_date');
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            return $this->fail('reason_required');
        }

        $notes             = trim((string) ($data['notes'] ?? ''));
        $restock           = ! empty($data['restock']);
        $restockLocationId = $this->normalizeId($data['restock_location_id'] ?? null);

        if ($restock) {
            if ($restockLocationId === null || ! $this->locationExists($restockLocationId)) {
                return $this->fail('location_required');
            }
        } else {
            $restockLocationId = null;
        }

        if ($creditNoteId !== null) {
            $existing = $this->getInfo($creditNoteId);
            if ($existing === null || $existing->status !== self::STATUS_DRAFT) {
                return $this->fail('not_editable');
            }
        }

        $saleLines = [];

        foreach ($this->getSaleLines($saleId, $creditNoteId) as $saleLine) {
            $saleLines[(int) $saleLine['line']] = $saleLine;
        }

        $taxIncluded   = (bool) (config(OSPOS::class)->settings['tax_included'] ?? false);
        $moneyDecimals = max(0, totals_decimals());
        $items         = [];
        $subtotal      = 0.0;
        $taxTotal      = 0.0;
        $total         = 0.0;
        $seenLines     = [];

        foreach ((array) ($data['items'] ?? []) as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }

            $quantity = $this->normalizeQuantity($rawItem['quantity'] ?? 0);
            if ($quantity === false || $quantity <= 0) {
                continue;
            }

            $saleLineNumber = (int) ($rawItem['sale_line'] ?? 0);
            if (! isset($saleLines[$saleLineNumber]) || isset($seenLines[$saleLineNumber])) {
                return $this->fail('invalid_line');
            }

            $saleLine = $saleLines[$saleLineNumber];
            if ($quantity - (float) $saleLine['available_quantity'] > self::TOLERANCE) {
                return $this->fail('quantity_exceeded');
            }

            $unitPrice = $this->normalizeAmount($rawItem['unit_price'] ?? $saleLine['item_unit_price']);
            if ($unitPrice === false || $unitPrice < 0) {
                return $this->fail('invalid_price');
            }

            $discount     = $this->normalizeAmount($rawItem['discount'] ?? $saleLine['discount']);
            $discountType = (int) ($rawItem['discount_type'] ?? $saleLine['discount_type']) === PERCENT ? PERCENT : 1;
            if ($discount === false || $discount < 0 || ($discountType === PERCENT && $discount > 100)) {
                return $this->fail('invalid_discount');
            }

            $taxAmount = $this->lineTaxAmount($rawItem, $saleLine, $quantity);
            if ($taxAmount === false) {
                return $this->fail('invalid_tax');
            }

            $gross          = round($quantity * $unitPrice, 4);
            $discountAmount = $discountType === PERCENT
                ? round($gross * $discount / 100, 4)
                : min($discount, $gross);
            $net       = round(max(0, $gross - $discountAmount), 4);
            $lineTotal = round($taxIncluded ? $net : $net + $taxAmount, $moneyDecimals);

            $seenLines[$saleLineNumber] = true;
            $items[]                    = [
                'sale_line'     => $saleLineNumber,
                'item_id'       => (int) $saleLine['item_id'],
                'description'   => $this->limitText(trim((string) ($rawItem['description'] ?? $saleLine['description'] ?: $saleLine['name'])), 255),
                'serialnumber'  => $this->limitText((string) ($saleLine['serialnumber'] ?? ''), 30),
                'quantity'      => round($quantity, 4),
                'unit_price'    => round($unitPrice, 4),
                'discount'      => round($discount, 4),
                'discount_type' => $discountType,
                'tax_amount'    => round($taxAmount, 4),
                'line_total'    => $lineTotal,
                'cost_price'    => round((float) $saleLine['item_cost_price'], 4),
                'item_location' => $saleLine['item_location'] === null ? null : (int) $saleLine['item_location'],
            ];

            $subtotal += $net;
            $taxTotal += $taxAmount;
            $total += $lineTotal;
        }

        if ($items === []) {
            return $this->fail('item_required');
        }

        $subtotal = round($subtotal, 4);
        $taxTotal = round($taxTotal, 4);
        $total    = round($total, $moneyDecimals);
        if ($total <= 0) {
            return $this->fail('amount_required');
        }

        $now  = date('Y-m-d H:i:s');
        $note = [
            'customer_id'         => (int) $invoice->customer_id,
            'sale_id'             => $saleId,
            'credit_date'         => $creditDate,
            'reason'              => $this->limitText($reason, 255),
            'notes'               => $notes === '' ? null : $notes,
            'subtotal'            => $subtotal,
            'tax_total'           => $taxTotal,
            'total'               => $total,
            'restock'             => $restock ? 1 : 0,
            'restock_location_id' => $restockLocationId,
            'updated_by'          => $employeeId,
            'updated_at'          => $now,
        ];

        $isNew = $creditNoteId === null;
        $this->db->transBegin();
        $refunds = new PosRefund($this->db);
        if ($refunds->findReceipt($saleId, lock: true) === null || $refunds->hasCompletedRefund($saleId)) {
            $this->db->transRollback();

            return $this->fail('invalid_invoice');
        }

        if ($isNew) {
            $note += [
                'status'     => self::STATUS_DRAFT,
                'created_by' => $employeeId,
                'created_at' => $now,
            ];
            $this->db->table('credit_notes')->insert($note);
            $creditNoteId = (int) $this->db->insertID();
            $this->db->table('credit_notes')
                ->where('credit_note_id', $creditNoteId)
                ->update(['credit_note_number' => 'CN-' . date('Y') . '-' . str_pad((string) $creditNoteId, 6, '0', STR_PAD_LEFT)]);
        } else {
            $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update($note);
            $this->db->table('credit_note_items')->where('credit_note_id', $creditNoteId)->delete();
        }

        foreach ($items as $item) {
            $item['credit_note_id'] = $creditNoteId;
            $item['created_at']     = $now;
            $this->db->table('credit_note_items')->insert($item);
        }

        $freshNote = $this->getInfo($creditNoteId);
        if ($freshNote === null) {
            $this->db->transRollback();

            return $this->fail('save_failed');
        }

        $this->recordEvent(
            $creditNoteId,
            $isNew ? 'created' : 'updated',
            $freshNote->status,
            lang('CreditNotes.event_saved'),
            $employeeId,
            $now,
        );

        if (! $this->db->transCommit()) {
            $this->db->transRollback();

            return $this->fail('save_failed');
        }

        return $creditNoteId;
    }

    public function submitForApproval(int $creditNoteId, int $employeeId): bool
    {
        $this->db->transBegin();

        $note = $this->lockNote($creditNoteId);
        if ($note === null || $note->status !== self::STATUS_DRAFT) {
            $this->db->transRollback();

            return false;
        }

        $now          = date('Y-m-d H:i:s');
        $threshold    = $this->getApprovalThreshold();
        $autoApproved = $threshold > 0 && (float) $note->total <= $threshold;
        $status       = $autoApproved ? self::STATUS_APPROVED : self::STATUS_PENDING_APPROVAL;
        $update       = [
            'status'       => $status,
            'submitted_by' => $employeeId,
            'submitted_at' => $now,
            'updated_by'   => $employeeId,
            'updated_at'   => $now,
        ];

        if ($autoApproved) {
            $update += [
                'approved_by'      => $employeeId,
                'approved_at'      => $now,
                'approval_comment' => lang('CreditNotes.auto_approved'),
            ];
        }

        $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update($update);
        $this->recordEvent($creditNoteId, 'submitted', $status, lang('CreditNotes.event_submitted'), $employeeId, $now);

        if ($autoApproved) {
            $this->recordEvent($creditNoteId, 'auto_approved', self::STATUS_APPROVED, lang('CreditNotes.event_auto_approved'), $employeeId, $now);
        }

        return $this->db->transCommit();
    }

    public function approve(int $creditNoteId, int $employeeId, ?string $comment = null): bool
    {
        $this->db->transBegin();

        $note = $this->lockNote($creditNoteId);
        if ($note === null || $note->status !== self::STATUS_PENDING_APPROVAL || (int) $note->created_by === $employeeId) {
            $this->db->transRollback();

            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update([
            'status'           => self::STATUS_APPROVED,
            'approved_by'      => $employeeId,
            'approved_at'      => $now,
            'approval_comment' => $this->limitText(trim((string) $comment), 255),
            'updated_by'       => $employeeId,
            'updated_at'       => $now,
        ]);
        $this->recordEvent($creditNoteId, 'approved', self::STATUS_APPROVED, lang('CreditNotes.event_approved'), $employeeId, $now);

        return $this->db->transCommit();
    }

    public function issue(int $creditNoteId, int $employeeId): bool
    {
        $this->db->transBegin();

        $note = $this->lockNote($creditNoteId);
        if ($note === null || $note->status !== self::STATUS_APPROVED) {
            $this->db->transRollback();

            return false;
        }

        $now         = date('Y-m-d H:i:s');
        $restock     = (int) $note->restock === 1;
        $restockData = [];

        if ($restock) {
            $locationId = $note->restock_location_id === null ? null : (int) $note->restock_location_id;
            if ($locationId === null || ! $this->locationExists($locationId)) {
                $this->db->transRollback();

                return false;
            }

            $itemModel     = model(Item::class);
            $quantityModel = model(Item_quantity::class);
            $inventory     = model(Inventory::class);

            foreach ($this->getItems($creditNoteId) as $item) {
                if ((float) $item['quantity'] <= 0 || (int) $item['stock_type'] !== HAS_STOCK) {
                    continue;
                }

                $quantity = (float) $item['quantity'];
                if (! $quantityModel->changeQuantity((int) $item['item_id'], $locationId, $quantity)) {
                    $this->db->transRollback();

                    return false;
                }

                $inventory->insert([
                    'trans_date'      => $now,
                    'trans_items'     => (int) $item['item_id'],
                    'trans_user'      => $employeeId,
                    'trans_location'  => $locationId,
                    'trans_comment'   => 'Credit Note ' . $note->credit_note_number,
                    'trans_inventory' => $quantity,
                ], false);

                $itemModel->undelete((int) $item['item_id']);
            }

            $restockData = [
                'restocked_at' => $now,
                'restocked_by' => $employeeId,
            ];
        }

        $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update($restockData + [
            'status'     => self::STATUS_ISSUED,
            'issued_by'  => $employeeId,
            'issued_at'  => $now,
            'updated_by' => $employeeId,
            'updated_at' => $now,
        ]);
        $this->recordEvent($creditNoteId, 'issued', self::STATUS_ISSUED, lang('CreditNotes.event_issued'), $employeeId, $now);

        if (! $this->db->transCommit()) {
            return false;
        }

        (new AccountingPostingService($this->db))->postCreditNoteIssued($creditNoteId, $employeeId);

        return true;
    }

    public function applyToInvoice(int $creditNoteId, int $saleId, float $amount, int $employeeId, ?string $notes = null): bool
    {
        $amount = round($amount, max(0, totals_decimals()));
        if ($amount <= 0) {
            return false;
        }

        $this->db->transBegin();

        $note = $this->lockNote($creditNoteId);
        if ($note === null || ! in_array($note->status, [self::STATUS_ISSUED, self::STATUS_APPLIED], true)) {
            $this->db->transRollback();

            return false;
        }

        $remaining = $this->remainingFromNote($note);
        if ($amount - $remaining > self::TOLERANCE) {
            $this->db->transRollback();

            return false;
        }

        $invoice = $this->getInvoiceForCredit($saleId);
        if ($invoice === null || (int) $invoice->customer_id !== (int) $note->customer_id) {
            $this->db->transRollback();

            return false;
        }

        $outstanding = $this->getOutstandingAmount($saleId, (int) $note->customer_id);
        if ($amount - $outstanding > self::TOLERANCE) {
            $this->db->transRollback();

            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('sales_payments')->insert([
            'sale_id'         => $saleId,
            'payment_type'    => self::PAYMENT_TYPE,
            'payment_amount'  => $amount,
            'cash_refund'     => 0,
            'cash_adjustment' => 0,
            'employee_id'     => $employeeId,
            'payment_time'    => $now,
            'reference_code'  => $note->credit_note_number,
        ]);
        $paymentId = (int) $this->db->insertID();

        $this->db->table('credit_note_allocations')->insert([
            'credit_note_id' => $creditNoteId,
            'sale_id'        => $saleId,
            'payment_id'     => $paymentId > 0 ? $paymentId : null,
            'amount'         => $amount,
            'notes'          => $notes === null || trim($notes) === '' ? null : $this->limitText(trim($notes), 255),
            'allocated_by'   => $employeeId,
            'allocated_at'   => $now,
        ]);

        $appliedAmount = round((float) $note->applied_amount + $amount, 4);
        $newStatus     = $this->consumedStatus($appliedAmount, (float) $note->refunded_amount, (float) $note->total);
        $update        = [
            'applied_amount' => $appliedAmount,
            'status'         => $newStatus,
            'updated_by'     => $employeeId,
            'updated_at'     => $now,
        ];

        if ($newStatus === self::STATUS_SETTLED) {
            $update += ['settled_by' => $employeeId, 'settled_at' => $now];
        }

        $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update($update);
        $this->recordEvent($creditNoteId, 'applied', $newStatus, sprintf(lang('CreditNotes.event_applied'), $invoice->invoice_number ?? $saleId), $employeeId, $now);

        if ($newStatus === self::STATUS_SETTLED) {
            $this->recordEvent($creditNoteId, 'settled', self::STATUS_SETTLED, lang('CreditNotes.event_settled'), $employeeId, $now);
        }

        return $this->db->transCommit();
    }

    public function refund(int $creditNoteId, float $amount, ?string $method, ?string $reference, int $employeeId, ?string $notes = null): bool
    {
        $amount = round($amount, max(0, totals_decimals()));
        if ($amount <= 0) {
            return false;
        }

        $this->db->transBegin();

        $note = $this->lockNote($creditNoteId);
        if ($note === null || ! in_array($note->status, [self::STATUS_ISSUED, self::STATUS_APPLIED], true)) {
            $this->db->transRollback();

            return false;
        }

        if ($amount - $this->remainingFromNote($note) > self::TOLERANCE) {
            $this->db->transRollback();

            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('credit_note_refunds')->insert([
            'credit_note_id' => $creditNoteId,
            'amount'         => $amount,
            'refund_method'  => $this->limitText(trim((string) $method), 40),
            'reference'      => $this->limitText(trim((string) $reference), 64),
            'notes'          => $notes === null || trim($notes) === '' ? null : $this->limitText(trim($notes), 255),
            'refunded_by'    => $employeeId,
            'refunded_at'    => $now,
        ]);

        $refundedAmount = round((float) $note->refunded_amount + $amount, 4);
        $newStatus      = $this->consumedStatus((float) $note->applied_amount, $refundedAmount, (float) $note->total);
        $update         = [
            'refunded_amount' => $refundedAmount,
            'status'          => $newStatus,
            'updated_by'      => $employeeId,
            'updated_at'      => $now,
        ];

        if ($newStatus === self::STATUS_SETTLED) {
            $update += ['settled_by' => $employeeId, 'settled_at' => $now];
        }

        $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update($update);
        $this->recordEvent($creditNoteId, 'refunded', $newStatus, lang('CreditNotes.event_refunded'), $employeeId, $now);

        if ($newStatus === self::STATUS_SETTLED) {
            $this->recordEvent($creditNoteId, 'settled', self::STATUS_SETTLED, lang('CreditNotes.event_settled'), $employeeId, $now);
        }

        if (! $this->db->transCommit()) {
            return false;
        }

        (new AccountingPostingService($this->db))->postCreditNoteRefund($creditNoteId, $amount, $method, $employeeId);

        return true;
    }

    public function cancel(int $creditNoteId, int $employeeId, ?string $reason = null): bool
    {
        $this->db->transBegin();

        $note = $this->lockNote($creditNoteId);
        if ($note === null || ! in_array($note->status, [self::STATUS_DRAFT, self::STATUS_PENDING_APPROVAL, self::STATUS_APPROVED], true)) {
            $this->db->transRollback();

            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->update([
            'status'        => self::STATUS_CANCELLED,
            'cancelled_by'  => $employeeId,
            'cancelled_at'  => $now,
            'cancel_reason' => $reason === null || trim($reason) === '' ? null : $this->limitText(trim($reason), 255),
            'updated_by'    => $employeeId,
            'updated_at'    => $now,
        ]);
        $this->recordEvent($creditNoteId, 'cancelled', self::STATUS_CANCELLED, lang('CreditNotes.event_cancelled'), $employeeId, $now);

        return $this->db->transCommit();
    }

    public function addAttachment(int $creditNoteId, mixed $file, int $employeeId): bool
    {
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->hasMoved()) {
            return false;
        }

        $note = $this->getInfo($creditNoteId);
        if ($note === null || $note->status !== self::STATUS_DRAFT) {
            return false;
        }

        $extension = strtolower((string) $file->getClientExtension());
        if (! in_array($extension, self::ATTACHMENT_EXTENSIONS, true) || $file->getSize() > self::MAX_ATTACHMENT_BYTES) {
            return false;
        }

        $directory = FCPATH . 'uploads/credit_notes';
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return false;
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        if (! $file->move($directory, $storedName)) {
            return false;
        }

        $inserted = $this->db->table('credit_note_attachments')->insert([
            'credit_note_id' => $creditNoteId,
            'file_name'      => $this->limitText(basename((string) $file->getClientName()), 255),
            'stored_name'    => $storedName,
            'mime_type'      => $this->limitText((string) $file->getClientMimeType(), 100),
            'file_size'      => (int) $file->getSize(),
            'uploaded_by'    => $employeeId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        if (! $inserted) {
            @unlink($directory . DIRECTORY_SEPARATOR . $storedName);
        }

        return $inserted;
    }

    public function deleteAttachment(int $creditNoteId, int $attachmentId): bool
    {
        $attachment = $this->getAttachment($creditNoteId, $attachmentId);
        if ($attachment === null) {
            return false;
        }

        $note = $this->getInfo($creditNoteId);
        if ($note === null || $note->status !== self::STATUS_DRAFT) {
            return false;
        }

        $this->db->table('credit_note_attachments')
            ->where('credit_note_id', $creditNoteId)
            ->where('attachment_id', $attachmentId)
            ->delete();

        @unlink(FCPATH . 'uploads/credit_notes/' . basename((string) $attachment->stored_name));

        return true;
    }

    public function getCustomerInvoices(int $customerId): array
    {
        if (! model(Customer::class)->exists($customerId)) {
            return [];
        }

        return model(Customer::class)->getOutstandingSales($customerId);
    }

    public function getOutstandingAmount(int $saleId, int $customerId): float
    {
        foreach ($this->getCustomerInvoices($customerId) as $sale) {
            if ((int) $sale['sale_id'] === $saleId) {
                return round((float) $sale['balance'], 4);
            }
        }

        return 0.0;
    }

    public function getRemainingAmount(int $creditNoteId): float
    {
        $note = $this->getInfo($creditNoteId);

        return $note === null ? 0.0 : $this->remainingFromNote($note);
    }

    public function getApprovalThreshold(): float
    {
        $threshold = config(OSPOS::class)->settings['credit_note_approval_threshold'] ?? 0;

        return is_numeric($threshold) ? max(0, (float) $threshold) : 0.0;
    }

    public function getDashboardMetrics(): array
    {
        $builder = $this->db->table('credit_notes AS n')
            ->select('n.status, COUNT(*) AS note_count, COALESCE(SUM(n.total), 0) AS total', false)
            ->select('COALESCE(SUM(GREATEST(n.total - n.applied_amount - n.refunded_amount, 0)), 0) AS outstanding', false)
            ->where('n.deleted', 0)->groupBy('n.status');
        $organizationId = TenantContext::getOrganizationId();
        if ($this->db->fieldExists('organization_id', 'customers')) {
            $builder->whereIn('n.customer_id', $this->db->table('customers')->select('person_id')->where('organization_id', $organizationId));
        }
        if ($this->db->fieldExists('organization_id', 'sales')) {
            $builder->groupStart()->where('n.sale_id', null)
                ->orWhereIn('n.sale_id', $this->db->table('sales')->select('sale_id')->where('organization_id', $organizationId))->groupEnd();
        }
        $rows = $builder->get()->getResultArray();
        $statuses = [
            self::STATUS_DRAFT,
            self::STATUS_PENDING_APPROVAL,
            self::STATUS_APPROVED,
            self::STATUS_ISSUED,
            self::STATUS_APPLIED,
            self::STATUS_REFUNDED,
            self::STATUS_SETTLED,
            self::STATUS_CANCELLED,
        ];
        $byStatus = [];

        foreach ($statuses as $status) {
            $byStatus[$status] = ['count' => 0, 'total' => 0.0, 'outstanding' => 0.0];
        }

        foreach ($rows as $row) {
            if (! isset($byStatus[$row['status']])) {
                continue;
            }

            $byStatus[$row['status']] = [
                'count'       => (int) $row['note_count'],
                'total'       => round((float) $row['total'], 4),
                'outstanding' => round((float) $row['outstanding'], 4),
            ];
        }

        return [
            'by_status'            => $byStatus,
            'pending_count'        => $byStatus[self::STATUS_PENDING_APPROVAL]['count'],
            'ready_to_issue_count' => $byStatus[self::STATUS_APPROVED]['count'],
            'cancelled_count'      => $byStatus[self::STATUS_CANCELLED]['count'],
            'consumed_count'       => $byStatus[self::STATUS_APPLIED]['count'] + $byStatus[self::STATUS_REFUNDED]['count'] + $byStatus[self::STATUS_SETTLED]['count'],
            'outstanding_credit'   => round($byStatus[self::STATUS_ISSUED]['outstanding'], 4),
        ];
    }

    private function hydrateSummary(object $note): object
    {
        $note->remaining_amount = $this->remainingFromNote($note);

        return $note;
    }

    private function remainingFromNote(object $note): float
    {
        return round(max(0, (float) $note->total - (float) $note->applied_amount - (float) $note->refunded_amount), 4);
    }

    private function consumedStatus(float $applied, float $refunded, float $total): string
    {
        if ($applied + $refunded + self::TOLERANCE < $total) {
            return self::STATUS_ISSUED;
        }

        if ($applied > self::TOLERANCE && $refunded > self::TOLERANCE) {
            return self::STATUS_SETTLED;
        }

        return $refunded > self::TOLERANCE ? self::STATUS_REFUNDED : self::STATUS_APPLIED;
    }

    private function recordEvent(int $creditNoteId, string $eventType, ?string $status, string $description, int $employeeId, string $createdAt): void
    {
        $this->db->table('credit_note_events')->insert([
            'credit_note_id' => $creditNoteId,
            'event_type'     => $eventType,
            'status'         => $status,
            'description'    => $this->limitText($description, 255),
            'created_by'     => $employeeId,
            'created_at'     => $createdAt,
        ]);
    }

    private function lockNote(int $creditNoteId): ?object
    {
        $sql = 'SELECT * FROM ' . $this->db->prefixTable('credit_notes') . ' WHERE credit_note_id = ? AND deleted = 0';
        $params = [$creditNoteId];
        foreach (['sales' => 'sale_id', 'customers' => 'customer_id'] as $table => $column) {
            if ($this->db->fieldExists('organization_id', $table)) {
                $key = $table === 'customers' ? 'person_id' : $column;
                $ownership = $column . ' IN (SELECT ' . $key . ' FROM '
                    . $this->db->prefixTable($table) . ' WHERE organization_id = ?)';
                $sql .= $table === 'sales' ? ' AND (sale_id IS NULL OR ' . $ownership . ')' : ' AND ' . $ownership;
                $params[] = TenantContext::getOrganizationId();
            }
        }
        if ($this->db->DBDriver === 'MySQLi') {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->query($sql, $params)->getRow();
    }

    private function lineTaxAmount(array $rawItem, array $saleLine, float $quantity): false|float
    {
        if (array_key_exists('tax_amount', $rawItem) && $rawItem['tax_amount'] !== '' && $rawItem['tax_amount'] !== null) {
            $taxAmount = $this->normalizeAmount($rawItem['tax_amount']);

            return $taxAmount === false || $taxAmount < 0 ? false : $taxAmount;
        }

        $originalQuantity = (float) $saleLine['quantity_purchased'];
        if ($originalQuantity <= 0) {
            return 0.0;
        }

        return round((float) $saleLine['tax_amount'] * $quantity / $originalQuantity, 4);
    }

    private function normalizeDate(mixed $date): false|string
    {
        $date = trim((string) $date);
        if ($date === '') {
            return date('Y-m-d');
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : false;
    }

    private function normalizeAmount(mixed $amount): false|float
    {
        if (! is_numeric($amount)) {
            return false;
        }

        return round((float) $amount, 4);
    }

    private function normalizeQuantity(mixed $quantity): false|float
    {
        if (! is_numeric($quantity)) {
            return false;
        }

        return round((float) $quantity, 4);
    }

    private function normalizeId(mixed $id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }

        $id = (int) $id;

        return $id > 0 ? $id : null;
    }

    private function locationExists(int $locationId): bool
    {
        return model(Stock_location::class)->is_allowed_location($locationId);
    }

    private function limitText(?string $text, int $limit): string
    {
        $text = (string) $text;

        return function_exists('mb_substr') ? mb_substr($text, 0, $limit) : substr($text, 0, $limit);
    }

    private function fail(string $error): int
    {
        $this->errors[] = $error;

        return -1;
    }
}
