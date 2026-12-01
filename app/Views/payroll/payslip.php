<?= view('partial/header') ?>

<?php
$companySettings = config('OSPOS')->settings;
$companyName     = $companySettings['company'] ?? 'Aza Akaunting';
?>

<?= view('partial/print_receipt', [
    'config'           => $companySettings,
    'print_after_sale' => false,
    'selected_printer' => 'invoice_printer',
]) ?>

<div class="row print_hide" style="margin-bottom: 15px;">
    <div class="col-md-10 col-md-offset-1 text-right">
        <button class="btn btn-primary btn-sm" type="button" onclick="printdoc();">
            <span class="glyphicon glyphicon-print"></span> <?= lang('Payroll.print_payslip') ?>
        </button>
        <a href="<?= base_url('payroll') ?>" class="btn btn-default btn-sm">
            <span class="glyphicon glyphicon-arrow-left"></span> <?= lang('Common.back') ?>
        </a>
    </div>
</div>

<?php
$payType = ucfirst($item->pay_type);
if ($item->pay_type === 'hourly') {
    $payType .= ' (' . $item->total_hours . ' ' . lang('Payroll.hours') . ')';
}
$payMeta = [
    ['label' => lang('Payroll.payslip_no'), 'value' => '#' . $item->payroll_item_id],
    ['label' => lang('Payroll.period'), 'value' => $item->period_start . ' - ' . $item->period_end],
    ['label' => lang('Payroll.generated'), 'value' => date('Y-m-d H:i')],
];
if (! empty($item->paid_date)) {
    $payMeta[] = ['label' => lang('Payroll.paid_date'), 'value' => $item->paid_date];
}
$doc = [
    'title' => lang('Payroll.payslip'),
    'html_id' => 'payslip_receipt',
    'company_name' => $companyName,
    'party_label' => lang('Payroll.employee'),
    'party_info' => trim($item->first_name . ' ' . $item->last_name . "\n" . ($item->username ?? '')),
    'secondary_lines' => [
        ['label' => lang('Payroll.pay_type'), 'value' => $payType],
        ['label' => lang('Payroll.status'), 'value' => strtoupper($item->status)],
    ],
    'meta_rows' => $payMeta,
    'amount_only' => true,
    'items' => [
        ['name' => lang('Payroll.basic_salary'), 'total' => to_currency((float) $item->basic_salary)],
        ['name' => lang('Payroll.allowances'), 'total' => '+ ' . to_currency((float) $item->allowances)],
        ['name' => lang('Payroll.deductions'), 'total' => '- ' . to_currency((float) $item->deductions)],
    ],
    'totals' => [['label' => lang('Payroll.net_pay'), 'value' => to_currency((float) $item->net_pay), 'is_grand' => true]],
];
echo view('partial/doc_templates/bootstrap_document', ['doc' => $doc, 'hideDocumentToolbar' => true], ['saveData' => false]);
echo view('partial/footer');