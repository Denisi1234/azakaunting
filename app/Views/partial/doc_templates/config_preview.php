<?php

[$title, $number, $description, $totalLabel] = $sample;
$isDelivery = $number === 'DN-001';
$isPayslip = $number === 'PS-001';
$value = $isPayslip ? '300,000.00' : '120,000.00';

$preview = view('partial/doc_templates/bootstrap_document', [
    'isTemplatePreview' => true,
    'documentFamily'   => $family,
    'doc'              => [
        'title'           => $title,
        'number'          => $number,
        'date'            => '01 Dec 2026',
        'company_name'    => 'Sample Company',
        'company_address' => 'Dodoma, Tanzania',
        'party_label'     => $isPayslip ? 'EMPLOYEE' : 'CUSTOMER',
        'party_info'      => $isPayslip ? 'Sample Employee' : 'Sample Customer',
        'show_prices'     => ! $isDelivery,
        'amount_only'     => $isPayslip,
        'qty_columns'     => $isDelivery ? 'delivery' : 'single',
        'items'           => [
            [
                'name'          => $description,
                'qty'           => $isDelivery ? '2' : '1',
                'price'    => $value,
                'total'        => $value,
                'ordered_qty'   => '2',
                'delivered_qty' => '2',
            ],
        ],
        'totals' => $isDelivery ? [] : [['label' => $totalLabel, 'value' => 'TZS ' . $value, 'emphasis' => true]],
    ],
]);

?>
<iframe title="<?= esc($title . ' template preview', 'attr') ?>"
        style="width:100%; height:610px; border:0; display:block;"
        sandbox
        srcdoc="<?= esc('<!doctype html><meta charset="utf-8">' . $preview, 'attr') ?>"></iframe>
