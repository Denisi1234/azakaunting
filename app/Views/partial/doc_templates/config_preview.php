<?php

[$title, $number, $description, $totalLabel] = $sample;
$isDelivery                                  = $number === 'DN-001';
$isPayslip                                   = $number === 'PS-001';
$value                                       = $isPayslip ? '300,000.00' : '120,000.00';

$preview = view('partial/doc_templates/bootstrap_document', [
    'isTemplatePreview'   => true,
    'hideDocumentToolbar' => true,
    'documentFamily'      => $family,
    'documentTableStyle'  => $tableStyle ?? null,
    'docLayoutOverrides'  => $docLayoutOverrides ?? [],
    'doc'                 => [
        'title'                 => $title,
        'number'                => $number,
        'date'                  => '02 Dec 2026',
        'date_label'            => $isDelivery ? 'Dispatch Date' : 'Invoice Date',
        'due_label'             => $isDelivery ? null : 'Due Date',
        'valid_until'           => $isDelivery ? '' : '16 Dec 2026',
        'status'                => $isDelivery ? 'DISPATCHED' : ($isPayslip ? 'PAID' : 'PAYMENT DUE'),
        'show_ribbon'           => $isPayslip,
        'company_name'          => 'AZA GROUP LTD',
        'company_address'       => 'Plot 42 Nyerere Road, Dodoma, Tanzania',
        'party_label'           => $isPayslip ? 'EMPLOYEE' : 'CUSTOMER',
        'party_info'            => $isPayslip ? "Amina Hassan\nFinance Department" : "Acme Corporation Ltd\nKariakoo Business Park\nDar es Salaam, Tanzania",
        'show_prices'           => ! $isDelivery,
        'show_tax'              => ! $isDelivery && ! $isPayslip,
        'amount_only'           => $isPayslip,
        'qty_columns'           => $isDelivery ? 'delivery' : 'single',
        'payment_communication' => $number,
        'items'                 => [
            [
                'sku'           => 'ITEM-01',
                'name'          => $description,
                'description'   => $isDelivery ? 'Checked and packed for dispatch' : 'Delivered per approved schedule',
                'qty'           => $isDelivery ? '2.00' : '1.00',
                'price'         => $value,
                'tax'           => '18% VAT',
                'total'         => $value,
                'ordered_qty'   => '2.00',
                'delivered_qty' => '2.00',
                'remaining_qty' => '0.00',
            ],
        ],
        'totals' => $isDelivery ? [] : [
            ['label' => 'Untaxed Amount', 'value' => 'TZS ' . $value],
            ['label' => $totalLabel, 'value' => 'TZS ' . $value, 'is_primary' => true, 'is_grand' => true],
        ],
    ],
]);
?>
<iframe title="<?= esc($title . ' template preview', 'attr') ?>"
        style="width:100%; height:580px; border:0; display:block;"
        sandbox
        srcdoc="<?= esc('<!doctype html><meta charset="utf-8">' . $preview, 'attr') ?>"></iframe>
