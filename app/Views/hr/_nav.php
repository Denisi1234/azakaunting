<?php
$activeHr = $active_hr ?? 'employees';
$isComp   = in_array($activeHr, ['allowances', 'deductions', 'loans', 'bulk_recovery'], true);
$isChange = in_array($activeHr, ['status_changes', 'particular_changes'], true);
$isOrg    = in_array($activeHr, ['departments', 'designations', 'stations', 'banks'], true);
?>
<style>
.hr-nav-tabs {
    border-bottom: 1px solid #cbd5e1;
    margin-bottom: 12px;
}
.hr-nav-tabs::before,
.hr-nav-tabs::after {
    display: none !important;
    content: none !important;
}
.hr-nav-tabs > li > a {
    border-radius: 0 !important;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    font-weight: 600;
}
.hr-nav-tabs > li.active > a,
.hr-nav-tabs > li.active > a:hover,
.hr-nav-tabs > li.active > a:focus {
    background: #0f766e !important;
    color: #ffffff !important;
    border-color: #0f766e !important;
    box-shadow: none !important;
}
.hr-nav-tabs .dropdown-menu {
    border-radius: 0 !important;
}
@media (max-width: 767px) {
    .hr-nav-tabs {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 6px !important;
        border-bottom: 0 !important;
        overflow: visible !important;
    }
    .hr-nav-tabs > li {
        float: none !important;
        margin: 0 !important;
        min-width: 0 !important;
    }
    .hr-nav-tabs > li > a {
        min-height: 42px;
        display: flex !important;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 8px 10px !important;
        font-size: 13px;
        white-space: normal !important;
    }
    .hr-nav-tabs .dropdown-menu {
        width: 100%;
        min-width: 200px;
    }
}
</style>
<ul class="nav nav-tabs accounting-dropdown-tabs hr-nav-tabs print_hide">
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
