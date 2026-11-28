<?php
$activePay = $active_payroll ?? 'runs';
?>
<ul class="nav nav-tabs print_hide" style="margin-bottom: 12px;">
    <li class="<?= $activePay === 'runs' ? 'active' : '' ?>"><a href="<?= site_url('payroll') ?>">All Payrolls</a></li>
    <li class="<?= $activePay === 'compliance' ? 'active' : '' ?>"><a href="<?= site_url('payroll/compliance') ?>">Compliance (SDL / WCF / NSSF)</a></li>
    <li class="<?= $activePay === 'paye' ? 'active' : '' ?>"><a href="<?= site_url('payroll/paye') ?>">PAYE Brackets</a></li>
    <li class="<?= $activePay === 'health' ? 'active' : '' ?>"><a href="<?= site_url('payroll/healthInsurance') ?>">Health Insurance (NHIF)</a></li>
    <li class="<?= $activePay === 'returns' ? 'active' : '' ?>"><a href="<?= site_url('payroll/returns') ?>">Payroll Returns</a></li>
    <li class="<?= $activePay === 'accounting' ? 'active' : '' ?>"><a href="<?= site_url('payroll/accountingSettings') ?>">Accounting Settings</a></li>
</ul>
