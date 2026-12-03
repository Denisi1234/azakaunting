<?php
/**
 * @var array $suspended_sales
 * @var array $config
 */

use App\Models\Customer;
use App\Models\Dinner_table;
use App\Models\Employee;

$this->dinner_table = model(Dinner_table::class);
?>

<style>
    @media (min-width: 768px) {
        .modal-dlg .modal-dialog {
            width: 750px !important;
        }
    }
</style>

<div class="table-responsive">
    <table id="suspended_sales_table" class="table table-hover" style="margin-bottom: 0; font-size: 13px;">
        <thead>
            <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
                <th><?= esc(lang('Sales.suspended_doc_id')) ?></th>
                <th><?= esc(lang('Sales.date')) ?></th>
                <?php if ($config['dinner_table_enable']) { ?>
                    <th><?= esc(lang('Sales.table')) ?></th>
                <?php } ?>
                <th><?= esc(lang('Sales.customer')) ?></th>
                <th><?= esc(lang('Sales.employee')) ?></th>
                <th><?= esc(lang('Sales.comments')) ?></th>
                <th class="text-right"><?= esc(lang('Sales.unsuspend_and_delete')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($suspended_sales as $suspendedSale) { ?>
                <tr>
                    <td><strong><?= esc($suspendedSale['doc_id']) ?></strong></td>
                    <td class="text-muted"><?= esc(date($config['dateformat'], strtotime($suspendedSale['sale_time']))) ?></td>
                    <?php if ($config['dinner_table_enable']) { ?>
                        <td><?= esc($this->dinner_table->get_name($suspendedSale['dinner_table_id'])) ?></td>
                    <?php } ?>
                    <td>
                        <?php
                        if (isset($suspendedSale['customer_id'])) {
                            $customer     = model(Customer::class);
                            $customerData = $customer->get_info($suspendedSale['customer_id']);
                            echo esc("{$customerData->first_name} {$customerData->last_name}");
                        } else {
                            echo '&nbsp;';
                        }
                ?>
                    </td>
                    <td>
                        <?php
                if (isset($suspendedSale['employee_id'])) {
                    $employee     = model(Employee::class);
                    $employeeData = $employee->get_info($suspendedSale['employee_id']);
                    echo esc("{$employeeData->first_name} {$employeeData->last_name}");
                } else {
                    echo '&nbsp;';
                }
                ?>
                    </td>
                    <td><?= esc($suspendedSale['comment']) ?></td>
                    <td class="text-right">
                        <?= form_open('sales/unsuspend') ?>
                        <?= form_hidden('suspended_sale_id', $suspendedSale['sale_id']) ?>
                        <button type="submit" name="submit" id="submit" class="aza-pos-cta-primary" style="height: 28px; padding: 0 12px; font-size: 12px;">
                            <?= esc(lang('Sales.unsuspend')) ?>
                        </button>
                        <?= form_close() ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
