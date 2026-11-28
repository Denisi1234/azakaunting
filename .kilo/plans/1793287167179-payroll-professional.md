# Professional Payroll Feature Plan

## Goal
Replace the minimal payroll scaffold with a professional payroll module: employee salary structures, payroll runs (period-based), per-employee payroll items, status workflow (draft/approved/paid), payments, reports, and permissions.

## Scope
- Salary structures per employee (basic, allowances, deductions, tax).
- Payroll runs covering a period for all/selected employees.
- Payroll item lines (earnings/deductions) with computed net pay.
- Workflow: draft -> approved -> paid; payment recording.
- Payroll report (summary by employee/period).
- UI following OSPOS patterns (manage table, form, bootstrap-table).

## Data Model
- `salary_structures`: employee_id (PK/FK), basic_salary, allowances, deductions, notes.
- `payroll_runs`: payroll_run_id, period_start, period_end, status (draft/approved/paid), created_by, created_at.
- `payroll_items`: payroll_item_id, payroll_run_id, employee_id, basic_salary, allowances, deductions, net_pay, status, paid_date, notes.
- `payroll_payments`: payment_id, payroll_item_id, amount, payment_type, paid_date (optional phase 2).

## Workflow
1. Create salary structure per employee (HR).
2. Create payroll run for a period (select employees or all).
3. Generate items from salary structures; allow per-item overrides.
4. Approve run (locks edits) -> mark paid (records payment).
5. Reports: payroll summary by period/employee.

## Affected Areas
- DB migrations: `salary_structures`, `payroll_runs`, `payroll_items` (replace current single `payroll` table).
- Models: `Salary_structure`, `Payroll_run`, `Payroll_item`.
- Controller: `Payroll` (manage runs + items).
- Views: `payroll/manage.php` (runs), `payroll/run_form.php`, `payroll/items.php`.
- Routes, language keys, module/grant seeding, icon.
- Reports integration (phase 2).

## Decisions (resolved)
- Phase 1: generic earnings/deductions entered manually; statutory rules (NSSF/PAYE/SDL/WCF) deferred to phase 2.
- Reuse OSPOS table/filter/manage patterns (bootstrap-table, restoreTableFilters).
- Currency/decimals via OSPOS config.
- Permissions via `grants`/`permissions` like other modules.
- HR integration: link to `employees` (person_id) and reuse employee info; store salary structure per employee.
- Keep OSPOS CSS/UI conventions; add `payroll.svg` icon.


## Risks
- Migration partial runs (already handled by drop+rerun).
- Name collision between controller/model classes (alias model import).
- Need icon asset.

## Ten-Phase Plan
1. Salary structures (model, migration table, CRUD, HR link).
2. Payroll run creation (period, status workflow).
3. Run generation from salary structures (items).
4. Item editing/overrides + net pay calc.
5. Approval workflow (draft->approved lock).
6. Payment recording (paid status, paid_date).
7. Payroll summary report.
8. OSPOS-style manage UI + filters + bootstrap-table.
9. Language keys all variants + icon.
10. Tests (model/controller) + lint/typecheck.

## Validation
- Migrations run clean.
- Admin sees module and can create run.
- Items generated and edited.
- Approval/payment transitions work.
- PHPUnit tests pass.

## Open Questions
- Tax computation rules per jurisdiction (defer to phase 2).
- Multi-currency (defer).
