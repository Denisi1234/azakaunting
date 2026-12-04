<?php

use App\Libraries\AzaIcons;

if ($active_tab === 'accounts_receivable'): ?>
    <?php
    $paymentMethods = $payment_methods ?? [
        'Cash'          => 'Cash',
        'Bank Transfer' => 'Bank Transfer',
        'Mobile Money'  => 'Mobile Money',
        'Credit Card'   => 'Credit Card',
    ];
    $allOpenInvoices = [];
    $sumOutstanding  = 0.0;
    $sumCurrent      = 0.0;
    $sumOverdue      = 0.0;

    foreach ($ar ?? [] as $customerRow) {
        $customerLabel   = $customerRow['name'] ?: $customerRow['company_name'];
        $agingRow        = $customerRow['aging'] ?? [];
        $sumOutstanding += (float) ($agingRow['total'] ?? 0);
        $sumCurrent     += (float) ($agingRow['current'] ?? 0);
        $sumOverdue     += (float) ($agingRow['1_30'] ?? 0)
            + (float) ($agingRow['31_60'] ?? 0)
            + (float) ($agingRow['61_90'] ?? 0)
            + (float) ($agingRow['over_90'] ?? 0);

        foreach ($customerRow['open_invoices'] ?? [] as $inv) {
            $inv['customer_name'] = $customerLabel;
            $inv['person_id']     = (int) $customerRow['person_id'];
            $allOpenInvoices[]    = $inv;
        }
    }
    ?>

    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <a href="<?= site_url('payment_receipts/edit') ?>" class="btn btn-primary btn-sm">
                <?= AzaIcons::ui('plus', 14) ?> New Payment Receipt
            </a>
            <input type="text" id="aza-ar-search" class="form-control input-sm" placeholder="Filter customers or invoices..." style="width:240px;">
        </div>

        <?= form_open('accounting/accountsReceivable', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;margin:0;']) ?>
            <label for="ar_as_of_date" style="font-size:12px;color:#6b7280;margin:0;white-space:nowrap;">As of:</label>
            <input type="date" id="ar_as_of_date" name="as_of_date" class="form-control input-sm" style="width:auto;" value="<?= esc($as_of_date) ?>">
            <button type="submit" class="btn btn-default btn-sm">Refresh</button>
        <?= form_close() ?>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Outstanding</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($sumOutstanding) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Current (Not Due)</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($sumCurrent) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Overdue (1d – 90d+)</div>
            <div style="font-size:18px;font-weight:700;color:<?= $sumOverdue > 0.005 ? '#dc2626' : '#111827' ?>;margin-top:2px;"><?= to_currency($sumOverdue) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Open Invoices</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= count($allOpenInvoices) ?></div>
        </div>
    </div>

    <div class="aza-doc-sheet" style="padding:16px 20px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-ar-customers" aria-controls="tab-ar-customers" role="tab" data-toggle="tab">
                    Customer Ageing &amp; Credit (<?= count($ar ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-ar-invoices" aria-controls="tab-ar-invoices" role="tab" data-toggle="tab">
                    Open Invoices (<?= count($allOpenInvoices) ?>)
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:12px;">
            <div role="tabpanel" class="tab-pane active" id="tab-ar-customers">
                <div class="table-responsive">
                    <table class="aza-lines-table" id="aza-ar-customers-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th class="text-right">Credit Limit</th>
                                <th>Terms</th>
                                <th class="text-right">Current</th>
                                <th class="text-right">1-30d</th>
                                <th class="text-right">31-60d</th>
                                <th class="text-right">61-90d</th>
                                <th class="text-right">&gt;90d</th>
                                <th class="text-right">Outstanding</th>
                                <th>Update Credit</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ar)): ?>
                                <tr><td colspan="11" class="text-center text-muted" style="padding:24px;">No customers found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ar as $row): ?>
                                    <?php $customerOpenInvoices = $row['open_invoices'] ?? []; ?>
                                    <tr class="js-ar-filter-row" style="<?= ! empty($row['over_limit']) ? 'background:#fef2f2;' : '' ?>">
                                        <td>
                                            <strong><?= esc($row['name'] ?: $row['company_name']) ?></strong>
                                            <?php if (! empty($row['over_limit'])): ?>
                                                <span class="aza-pill is-danger" style="margin-left:6px;">Over Limit</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right"><?= $row['credit_limit'] !== null ? to_currency($row['credit_limit']) : '<span class="text-muted">Unlimited</span>' ?></td>
                                        <td><?= (int) $row['credit_terms_days'] ?>d</td>
                                        <td class="text-right"><?= to_currency($row['aging']['current']) ?></td>
                                        <td class="text-right"><?= to_currency($row['aging']['1_30']) ?></td>
                                        <td class="text-right"><?= to_currency($row['aging']['31_60']) ?></td>
                                        <td class="text-right"><?= to_currency($row['aging']['61_90']) ?></td>
                                        <td class="text-right"><?= to_currency($row['aging']['over_90']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($row['aging']['total']) ?></strong></td>
                                        <td>
                                            <?= form_open('accounting/updateCustomerCredit/' . (int) $row['person_id'], ['style' => 'display:flex;gap:4px;align-items:center;']) ?>
                                                <?= csrf_field() ?>
                                                <input type="number" step="0.01" min="0" name="credit_limit" class="form-control input-sm" style="width:86px;" value="<?= esc($row['credit_limit'] ?? '') ?>" placeholder="Limit">
                                                <input type="number" min="0" name="credit_terms_days" class="form-control input-sm" style="width:60px;" value="<?= (int) $row['credit_terms_days'] ?>" placeholder="Days">
                                                <button type="submit" class="btn btn-default btn-xs">Save</button>
                                            <?= form_close() ?>
                                        </td>
                                        <td class="text-right" style="white-space: nowrap;">
                                            <?php if ($customerOpenInvoices !== []): ?>
                                                <button type="button"
                                                        class="btn btn-primary btn-xs record-ar-payment-btn"
                                                        data-customer-id="<?= (int) $row['person_id'] ?>"
                                                        data-customer-name="<?= esc($row['name'] ?: $row['company_name']) ?>"
                                                        data-invoices="<?= esc(json_encode(array_map(static fn (array $inv): array => [
                                                            'sale_id'        => (int) $inv['sale_id'],
                                                            'invoice_number' => (string) ($inv['invoice_number'] ?: ('SALE-' . $inv['sale_id'])),
                                                            'due_amount'     => round((float) $inv['due_amount'], 2),
                                                        ], $customerOpenInvoices))) ?>">
                                                    Record Payment
                                                </button>
                                            <?php endif; ?>
                                            <?= anchor('accounting/customerStatement/' . (int) $row['person_id'], 'Statement', ['class' => 'btn btn-default btn-xs']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-ar-invoices">
                <div class="table-responsive">
                    <table class="aza-lines-table" id="aza-ar-invoices-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th class="text-right">Age</th>
                                <th class="text-right">Invoice Total</th>
                                <th class="text-right">Paid</th>
                                <th class="text-right">Balance Due</th>
                                <th>Record Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($allOpenInvoices === []): ?>
                                <tr><td colspan="8" class="text-center text-muted" style="padding:24px;">No open customer invoices as of <?= esc($as_of_date) ?>.</td></tr>
                            <?php else: ?>
                                <?php foreach ($allOpenInvoices as $inv): ?>
                                    <?php
                                    $invSaleId = (int) $inv['sale_id'];
                                    $invLabel  = (string) ($inv['invoice_number'] ?: ('SALE-' . $invSaleId));
                                    $invDue    = round((float) ($inv['due_amount'] ?? 0), 2);
                                    $invTotal  = round((float) ($inv['invoice_total'] ?? $invDue), 2);
                                    $invPaid   = round((float) ($inv['paid_amount'] ?? 0), 2);
                                    $ageDays   = (int) ($inv['age_days'] ?? 0);
                                    ?>
                                    <tr class="js-ar-filter-row">
                                        <td><strong><?= anchor('sales/invoice/' . $invSaleId, esc($invLabel)) ?></strong></td>
                                        <td><?= esc($inv['customer_name']) ?></td>
                                        <td><?= esc($inv['doc_date']) ?></td>
                                        <td class="text-right">
                                            <span class="aza-pill <?= $ageDays > 30 ? 'is-danger' : ($ageDays > 0 ? 'is-warning' : 'is-info') ?>">
                                                <?= $ageDays ?>d
                                            </span>
                                        </td>
                                        <td class="text-right"><?= to_currency($invTotal) ?></td>
                                        <td class="text-right"><?= to_currency($invPaid) ?></td>
                                        <td class="text-right"><strong><?= to_currency($invDue) ?></strong></td>
                                        <td>
                                            <?= form_open('accounting/recordReceivablePayment', ['style' => 'display:flex;gap:4px;align-items:center;']) ?>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="sale_id" value="<?= $invSaleId ?>">
                                                <input type="hidden" name="customer_id" value="<?= (int) $inv['person_id'] ?>">
                                                <select name="payment_type" class="form-control input-sm" style="width:120px;" required>
                                                    <?php foreach ($paymentMethods as $methodKey => $methodLabel): ?>
                                                        <option value="<?= esc($methodKey) ?>"><?= esc($methodLabel) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="number" name="payment_amount" class="form-control input-sm text-right" style="width:105px;" step="0.01" min="0.01" max="<?= esc(number_format($invDue, 2, '.', '')) ?>" value="<?= esc(number_format($invDue, 2, '.', '')) ?>" required>
                                                <input type="text" name="reference_code" class="form-control input-sm" style="width:95px;" maxlength="40" placeholder="Ref #">
                                                <button type="submit" class="btn btn-primary btn-xs">Pay</button>
                                            <?= form_close() ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade print_hide" id="recordArPaymentModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('accounting/recordReceivablePayment') ?>
                    <?= csrf_field() ?>
                    <input type="hidden" name="customer_id" id="ar_modal_customer_id" value="">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Record Customer Payment: <span id="ar_modal_customer_name"></span></h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="ar_modal_sale_id">Open Invoice</label>
                            <select name="sale_id" id="ar_modal_sale_id" class="form-control input-sm" required></select>
                        </div>
                        <div class="form-group">
                            <label for="ar_modal_payment_type">Payment Method</label>
                            <select name="payment_type" id="ar_modal_payment_type" class="form-control input-sm" required>
                                <?php foreach ($paymentMethods as $methodKey => $methodLabel): ?>
                                    <option value="<?= esc($methodKey) ?>"><?= esc($methodLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="ar_modal_payment_amount">Payment Amount</label>
                            <input type="number" name="payment_amount" id="ar_modal_payment_amount" class="form-control input-sm" step="0.01" min="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="ar_modal_payment_date">Payment Date</label>
                            <input type="date" name="payment_date" id="ar_modal_payment_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="ar_modal_reference_code">Reference # (Optional)</label>
                            <input type="text" name="reference_code" id="ar_modal_reference_code" class="form-control input-sm" maxlength="40" placeholder="Receipt / transaction ref">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Payment</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        $(document).ready(function() {
            $('#aza-ar-search').on('input', function() {
                const query = ($(this).val() || '').toString().toLowerCase().trim();
                $('.js-ar-filter-row').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(query === '' || text.includes(query));
                });
            });

            $(document).on('click', '.record-ar-payment-btn', function() {
                const btn = $(this);
                const customerId = btn.data('customer-id');
                const customerName = btn.data('customer-name') || '';
                let invoices = btn.data('invoices');
                if (typeof invoices === 'string') {
                    try {
                        invoices = JSON.parse(invoices);
                    } catch (e) {
                        invoices = [];
                    }
                }
                if (!Array.isArray(invoices) || invoices.length === 0) {
                    return;
                }

                $('#ar_modal_customer_id').val(customerId);
                $('#ar_modal_customer_name').text(customerName);

                const selectEl = $('#ar_modal_sale_id');
                selectEl.empty();
                invoices.forEach(function(inv) {
                    const dueFixed = Number(inv.due_amount || 0).toFixed(2);
                    const option = $('<option></option>')
                        .val(inv.sale_id)
                        .attr('data-due', dueFixed)
                        .text(inv.invoice_number + ' (Balance: ' + dueFixed + ')');
                    selectEl.append(option);
                });

                const firstDue = Number(invoices[0].due_amount || 0).toFixed(2);
                $('#ar_modal_payment_amount').attr('max', firstDue).val(firstDue);
                $('#recordArPaymentModal').modal('show');
            });

            $('#ar_modal_sale_id').on('change', function() {
                const due = $(this).find('option:selected').attr('data-due');
                if (due) {
                    $('#ar_modal_payment_amount').attr('max', due).val(due);
                }
            });
        });
    </script>

<?php elseif ($active_tab === 'customer_statement'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= anchor('accounting/accountsReceivable', '&laquo; Back to Receivables', ['class' => 'btn btn-default btn-sm']) ?>
        <?= form_open('accounting/customerStatement/' . (int) $statement['customer']['person_id'], ['method' => 'get', 'class' => 'form-inline pull-right']) ?>
            <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Update Range</button>
        <?= form_close() ?>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Customer Statement: <?= esc(trim(($statement['customer']['first_name'] ?? '') . ' ' . ($statement['customer']['last_name'] ?? ''))) ?></strong>
            <span class="pull-right"><?= esc($start_date) ?> to <?= esc($end_date) ?></span>
        </div>
        <div class="panel-body">
            <p>
                <strong>Credit Terms:</strong> <?= (int) ($statement['customer']['credit_terms_days'] ?? 30) ?> days
                &nbsp;|&nbsp;
                <strong>Credit Limit:</strong> <?= $statement['customer']['credit_limit'] !== null ? to_currency($statement['customer']['credit_limit']) : 'Unlimited' ?>
                &nbsp;|&nbsp;
                <strong>Opening Balance:</strong> <?= to_currency($statement['opening_balance']) ?>
            </p>
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th class="text-right">Charges (Debit)</th>
                        <th class="text-right">Payments/Credits</th>
                        <th class="text-right">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($statement['transactions'])): ?>
                        <tr><td colspan="7" class="text-center text-muted">No customer transactions in this date range.</td></tr>
                    <?php else: ?>
                        <?php foreach ($statement['transactions'] as $tx): ?>
                            <tr>
                                <td><?= esc($tx['date']) ?></td>
                                <td><?= esc($tx['reference']) ?></td>
                                <td><?= esc($tx['type']) ?></td>
                                <td><?= esc($tx['description']) ?></td>
                                <td class="text-right"><?= to_currency($tx['debit']) ?></td>
                                <td class="text-right"><?= to_currency($tx['credit']) ?></td>
                                <td class="text-right"><strong><?= to_currency($tx['balance']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="info">
                        <td colspan="6"><strong>Closing Balance Due</strong></td>
                        <td class="text-right"><strong><?= to_currency($statement['closing_balance']) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'accounts_payable'): ?>
    <?php
    $apTotalOut  = 0.0;
    $apCurrent   = 0.0;
    $apOverdue   = 0.0;
    foreach ($ap['supplier_aging'] ?? [] as $sRow) {
        $apTotalOut += (float) ($sRow['total'] ?? 0);
        $apCurrent  += (float) ($sRow['current'] ?? 0);
        $apOverdue  += (float) ($sRow['1_30'] ?? 0) + (float) ($sRow['31_60'] ?? 0) + (float) ($sRow['61_90'] ?? 0) + (float) ($sRow['over_90'] ?? 0);
    }
    ?>

    <!-- Single-Row Filter & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <input type="text" id="aza-ap-search" class="form-control input-sm" placeholder="Filter suppliers, invoices, or schedules..." style="width:260px;">
        </div>
        <?= form_open('accounting/accountsPayable', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;margin:0;']) ?>
            <label style="font-size:12px;color:#6b7280;margin:0;white-space:nowrap;">As of:</label>
            <input type="date" name="as_of_date" class="form-control input-sm" style="width:auto;" value="<?= esc($as_of_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Refresh</button>
        <?= form_close() ?>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Payables</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($apTotalOut) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Current (Not Due)</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($apCurrent) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Overdue (1d – 90d+)</div>
            <div style="font-size:18px;font-weight:700;color:<?= $apOverdue > 0.005 ? '#dc2626' : '#111827' ?>;margin-top:2px;"><?= to_currency($apOverdue) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Supplier Bills</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= count($ap['bills'] ?? []) ?></div>
        </div>
    </div>

    <!-- Notebook Tabs: Supplier Ageing | Supplier Bills | Payment Schedules -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-ap-aging" aria-controls="tab-ap-aging" role="tab" data-toggle="tab">
                    Supplier Ageing (<?= count($ap['supplier_aging'] ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-ap-bills" aria-controls="tab-ap-bills" role="tab" data-toggle="tab">
                    Supplier Invoices (<?= count($ap['bills'] ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-ap-schedules" aria-controls="tab-ap-schedules" role="tab" data-toggle="tab">
                    Payment Schedules (<?= count($ap['schedules'] ?? []) ?>)
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-ap-aging">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Supplier</th>
                                <th class="text-right">Current</th>
                                <th class="text-right">1-30d</th>
                                <th class="text-right">31-60d</th>
                                <th class="text-right">61-90d</th>
                                <th class="text-right">&gt;90d</th>
                                <th class="text-right">Total Liability</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ap['supplier_aging'])): ?>
                                <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No unpaid supplier invoices.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ap['supplier_aging'] as $s): ?>
                                    <tr class="js-ap-row">
                                        <td><strong><?= esc($s['supplier_name']) ?></strong></td>
                                        <td class="text-right"><?= to_currency($s['current']) ?></td>
                                        <td class="text-right"><?= to_currency($s['1_30']) ?></td>
                                        <td class="text-right"><?= to_currency($s['31_60']) ?></td>
                                        <td class="text-right"><?= to_currency($s['61_90']) ?></td>
                                        <td class="text-right"><?= to_currency($s['over_90']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($s['total']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-ap-bills">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>PO #</th>
                                <th>Supplier</th>
                                <th>Date</th>
                                <th>Due</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Paid</th>
                                <th class="text-right">Outstanding</th>
                                <th>Status</th>
                                <th class="print_hide">Schedule Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ap['bills'])): ?>
                                <tr><td colspan="10" class="text-center text-muted" style="padding:24px;">No supplier invoices recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ap['bills'] as $b): ?>
                                    <tr class="js-ap-row">
                                        <td><strong><?= esc($b['invoice_number']) ?></strong></td>
                                        <td class="text-muted"><?= esc($b['order_number'] ?? '—') ?></td>
                                        <td><?= esc($b['company_name'] ?: trim(($b['first_name'] ?? '') . ' ' . ($b['last_name'] ?? ''))) ?></td>
                                        <td><?= esc($b['invoice_date']) ?></td>
                                        <td><?= esc($b['due_date_effective']) ?></td>
                                        <td class="text-right"><?= to_currency($b['invoice_amount']) ?></td>
                                        <td class="text-right"><?= to_currency($b['paid_amount']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($b['outstanding']) ?></strong></td>
                                        <td>
                                            <span class="aza-pill <?= $b['payment_status'] === 'paid' ? 'is-success' : 'is-warning' ?>">
                                                <?= esc(ucfirst((string) $b['payment_status'])) ?>
                                            </span>
                                        </td>
                                        <td class="print_hide">
                                            <?php if ($b['outstanding'] > 0): ?>
                                                <?= form_open('accounting/scheduleSupplierPayment', ['style' => 'display:inline-flex;align-items:center;gap:4px;margin:0;flex-wrap:wrap;']) ?>
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="supplier_id" value="<?= (int) $b['supplier_id'] ?>">
                                                    <input type="hidden" name="po_invoice_id" value="<?= (int) $b['invoice_id'] ?>">
                                                    <input type="date" name="scheduled_date" class="form-control input-sm" style="width:auto;" value="<?= esc($b['due_date_effective']) ?>">
                                                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm text-right" style="width:90px;" value="<?= esc($b['outstanding']) ?>">
                                                    <select name="cash_account_id" class="form-control input-sm" style="width:auto;">
                                                        <?php foreach ($cash_accounts as $ca): ?>
                                                            <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <label class="small text-muted" style="margin:0;"><input type="checkbox" name="submit_for_auth" value="1" checked> Auth</label>
                                                    <button type="submit" class="btn btn-primary btn-xs">Schedule</button>
                                                <?= form_close() ?>
                                            <?php else: ?>
                                                <span class="text-muted small">Settled</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-ap-schedules">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Due Date</th>
                                <th>Supplier</th>
                                <th>Invoice</th>
                                <th class="text-right">Amount</th>
                                <th>Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ap['schedules'])): ?>
                                <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No scheduled supplier payments.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ap['schedules'] as $sch): ?>
                                    <tr class="js-ap-row">
                                        <td><?= esc($sch['due_date']) ?></td>
                                        <td><strong><?= esc($sch['company_name'] ?? '—') ?></strong></td>
                                        <td><?= esc($sch['invoice_number'] ?? '—') ?></td>
                                        <td class="text-right"><strong><?= to_currency($sch['amount_due']) ?></strong></td>
                                        <td><span class="aza-pill is-info"><?= esc(ucfirst((string) $sch['status'])) ?></span></td>
                                        <td class="text-muted"><?= esc($sch['notes'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-ap-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-ap-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>
<?php endif; ?>
