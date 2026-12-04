<?php

use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var string      $sale_id
 * @var int         $sale_id_num
 * @var string      $transaction_time
 * @var string|null $transaction_date
 * @var string|null $customer
 * @var string|null $customer_info
 * @var int|null    $customer_id
 * @var string|null $employee
 * @var array       $cart
 * @var float       $subtotal
 * @var array       $taxes
 * @var float       $total
 * @var float       $discount
 * @var array       $payments
 * @var float       $amount_change
 * @var array       $config
 * @var string|null $company_logo
 */
$mergedTaxLines = [];

foreach ($taxes ?? [] as $taxKey => $taxVal) {
    if (is_array($taxVal)) {
        $amt   = (float) ($taxVal['tax_amount'] ?? $taxVal['sale_tax_amount'] ?? 0);
        $rate  = (float) ($taxVal['tax_rate'] ?? 0);
        $label = EnterpriseDocumentBuilder::normalizeTaxLabel(
            (string) ($taxVal['tax_group'] ?? $taxVal['name'] ?? $taxKey),
            $rate,
        );
    } else {
        $amt   = (float) $taxVal;
        $label = EnterpriseDocumentBuilder::normalizeTaxLabel((string) $taxKey);
    }
    $mergedTaxLines[$label] = ($mergedTaxLines[$label] ?? 0.0) + $amt;
}

$taxLines = [];

foreach ($mergedTaxLines as $label => $amt) {
    $taxLines[] = ['label' => $label, 'amount' => $amt];
}

$amountPaid = 0.0;

foreach ($payments ?? [] as $payment) {
    if (is_array($payment)) {
        $amountPaid += (float) ($payment['payment_amount'] ?? 0);
    }
}
$amountTendered = $amountPaid;
$changeDue      = abs((float) ($amount_change ?? 0));
if ($amountPaid > (float) ($total ?? 0) && $changeDue > 0.005) {
    $amountPaid = max(0.0, $amountPaid - $changeDue);
}
$balanceDue          = max(0.0, (float) ($total ?? 0) - $amountPaid);
$doc                 = EnterpriseDocumentBuilder::fromSale('invoice', get_defined_vars(), $config ?? null);
$doc['title']        = 'Sales Receipt';
$doc['html_id']      = 'receipt_wrapper';
$doc['meta_rows'][0] = ['label' => 'Receipt #', 'value' => $sale_id ?? $sale_id_num ?? ''];
$doc['totals']       = [
    ['label' => 'Subtotal', 'value' => to_currency($subtotal ?? 0)],
    ...array_map(static fn (array $line): array => [
        'label' => $line['label'] ?: 'VAT',
        'value' => to_currency($line['amount']),
    ], $taxLines),
    ['label' => 'Total', 'value' => to_currency($total ?? 0), 'is_grand' => true],
    ['label' => 'Amount Paid', 'value' => to_currency($amountPaid)],
];
if ($changeDue > 0.005) {
    $doc['totals'][] = ['label' => 'Cash Tendered', 'value' => to_currency($amountTendered)];
    $doc['totals'][] = ['label' => 'Change Due', 'value' => to_currency($changeDue)];
}
$doc['totals'][] = ['label' => 'Balance Due', 'value' => to_currency($balanceDue), 'is_grand' => true];

echo view('partial/doc_templates/bootstrap_document', ['doc' => $doc, 'hideDocumentToolbar' => true], ['saveData' => false]);
