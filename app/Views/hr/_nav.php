<?php
$activeHr = $active_hr ?? 'employees';
$isComp   = in_array($activeHr, ['allowances', 'deductions', 'loans', 'bulk_recovery'], true);
$isChange = in_array($activeHr, ['status_changes', 'particular_changes'], true);
$isOrg    = in_array($activeHr, ['departments', 'designations', 'stations', 'banks'], true);
?>
<ul class="nav nav-tabs print_hide" style="margin-bottom: 12px;">
    <li class="<?= $activeHr === 'employees' ? 'active' : '' ?>">
        <a href="<?= site_url('employees') ?>"><span class="glyphicon glyphicon-user">&nbsp;</span>All Employees</a>
    </li>
    <li class="dropdown <?= $isComp ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button">
            <span class="glyphicon glyphicon-usd">&nbsp;</span>Compensation &amp; Loans <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $activeHr === 'allowances' ? 'active' : '' ?>"><a href="<?= site_url('hr/allowances') ?>">Manage Allowances</a></li>
            <li class="<?= $activeHr === 'deductions' ? 'active' : '' ?>"><a href="<?= site_url('hr/deductions') ?>">Manage Deductions</a></li>
            <li class="<?= $activeHr === 'loans' ? 'active' : '' ?>"><a href="<?= site_url('hr/loans') ?>">Employee Loans / Advance Salary</a></li>
            <li class="<?= $activeHr === 'bulk_recovery' ? 'active' : '' ?>"><a href="<?= site_url('hr/bulkRecovery') ?>">Bulk Recovery Approvals</a></li>
        </ul>
    </li>
    <li class="dropdown <?= $isChange ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button">
            <span class="glyphicon glyphicon-transfer">&nbsp;</span>Staff Changes <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $activeHr === 'status_changes' ? 'active' : '' ?>"><a href="<?= site_url('hr/statusChanges') ?>">Status Changes (Hire / Reinstate / Suspend)</a></li>
            <li class="<?= $activeHr === 'particular_changes' ? 'active' : '' ?>"><a href="<?= site_url('hr/particularChanges') ?>">Particular Changes (Info / Station / Salary)</a></li>
        </ul>
    </li>
    <li class="dropdown <?= $isOrg ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button">
            <span class="glyphicon glyphicon-briefcase">&nbsp;</span>Org, Stations &amp; Banks <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $activeHr === 'departments' ? 'active' : '' ?>"><a href="<?= site_url('hr/departments') ?>">Departments &amp; Units</a></li>
            <li class="<?= $activeHr === 'designations' ? 'active' : '' ?>"><a href="<?= site_url('hr/designations') ?>">Designations</a></li>
            <li class="<?= $activeHr === 'stations' ? 'active' : '' ?>"><a href="<?= site_url('hr/stations') ?>">Stations / Branches</a></li>
            <li class="<?= $activeHr === 'banks' ? 'active' : '' ?>"><a href="<?= site_url('hr/banks') ?>">Registered Banks</a></li>
        </ul>
    </li>
</ul>
