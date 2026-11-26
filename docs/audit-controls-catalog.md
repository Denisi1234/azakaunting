# Audit & Internal Controls Catalog — OSPOS

**Document type:** Internal audit program and control catalogue
**Applies to:** All transactional, financial, inventory, procurement, and human-resource modules of OSPOS
**Framework basis:** COSO Internal Control — Integrated Framework; ISA 315 (risk identification); ISO/IEC 27001 Annex A (information security); SOC 2 Trust Services Criteria; local tax/fiscal regulations
**Status legend:** ✅ Implemented · ◐ Partial (exists but not control-grade) · ✗ Missing

> This catalogue defines, per module, the **control objective**, the **required control**, the **current state**, the **gap**, the **evidence the auditor will sample**, and the **audit test procedure**. Control IDs are stable and should be referenced in tickets, test cases, and evidence folders.

---

## 1. Universal controls (apply to every business document)

Every document in OSPOS (quotation, invoice, LPO, receipt, journal entry, payroll run, etc.) must satisfy the following before it can be considered audit-grade.

| ID | Control objective | Required control | Current state | Gap |
|----|-------------------|------------------|---------------|-----|
| U-01 | Documents are uniquely and sequentially identified | Gap-free, per-type, per-entity sequence; no reuse; void keeps number | ✅ `DocumentSequence` (atomic, `FOR UPDATE`) drives invoice/quote/work-order/receipt/delivery-note numbers; per-entity and per-period supported | Callers still pass entity 0 (multi-entity wiring lands with WF-56); credit-note/LPO use their own id-based numbering |
| U-02 | Documents have a controlled lifecycle | Defined statuses with permitted transitions; illegal transitions blocked server-side | ◐ Purchase orders, credit/debit notes, payroll, delivery notes have status fields | Transitions not uniformly enforced; no transition audit; no state-machine guards |
| U-03 | Posted documents are immutable | After posting, edit/delete forbidden; corrections via reversal document only | ✗ `deleted` flags and direct updates allowed on many tables | No immutability; corrections happen by editing history |
| U-04 | Every change is attributable | Created-by, updated-by, approved-by, timestamped, with actor identity | ◐ Some tables carry `created_by`/`updated_by`; many do not | Inconsistent actor capture; no session/terminal identity |
| U-05 | Every change is logged | Append-only, tamper-evident audit record of before/after | ◐ `audit_log` table and model exist, referenced in only ~3 places | Not wired to writes; no hash-chain; app can mutate/delete log rows |
| U-06 | Segregation of duties | Creator ≠ approver ≠ payer ≠ reconciler for material actions | ◐ Single permission model | No SoD conflict enforcement anywhere |
| U-07 | Authorization limits | Threshold-based approval (value, discount, credit, refund) | ◐ Sales price approval exists; PO approval exists | No monetary approval matrix; no discount/refund/credit-write-off thresholds |
| U-08 | Period control | Locked periods reject postings; reopen requires approval | ◐ Accounting lock date exists | Lock applies to GL only, not sales/stock/AR/AP/HR postings |
| U-09 | Data integrity | DB-level constraints, balanced entries, amount ≥ 0, FK integrity | ◐ FKs on many tables | No CHECK constraints on money/quantities; no DB-enforced journal balance |
| U-10 | Evidence retention | Documents, attachments, approvals retained for statutory period | ◐ Attachments supported (credit notes, receipts) | No retention schedule, archival tier, or legal-hold flag |
| U-11 | Access is least-privilege | Role-based, object/action granular, deny-by-default | ◐ Module/permission model | Not object/action granular; no periodic recertification |
| U-12 | Reports are reproducible | As-of timestamped, drill-down to source, access logged | ◐ Report controllers exist | No certification, no access logging, limited reconciliation reports |

---

## 2. Sales-to-Cash

### 2.1 Quotations
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| QUO-01 | Quotation numbered sequentially, versioned, expiry-dated | ◐ `quote_number`, quotation details on delivery notes | No enforced sequence/version; expiry not enforced |
| QUO-02 | Quotation→order/invoice conversion is controlled and traceable | ◐ Original quotation number carried to delivery note | No full chain linkage; conversion not audited |
| QUO-03 | Discounts/price overrides on quotation require approval | ◐ `SalesPriceApproval` | Not tied to quotation lifecycle |
| QUO-04 | Accepted quotation is locked against edits | ✗ | Editable after acceptance |
| QUO-05 | Rejected/expired quotations retained with reason | ◐ | No mandatory reason capture |

**Audit test:** Sample quotations by value band → verify sequence, approver authority, conversion trail, and lock-after-acceptance.

### 2.2 Sales Orders / Invoices
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| INV-01 | Invoice numbering gap-free and per-entity | ◐ `invoice_number` on sales | No formal sequence control; no per-entity range |
| INV-02 | Posted invoice immutable; corrections via credit note | ✗ Direct updates + `deleted` flag | Must reverse, not edit |
| INV-03 | Invoice totals independently recomputable (tax, discount) | ◐ | No control-total reconciliation |
| INV-04 | Price override and discount authorization logged with approver | ◐ `SalesPriceApproval`, `change_price` | No threshold matrix; not all overrides captured |
| INV-05 | Void/refund authorized and logged | ◐ Refund tracking | No authorization limit; weak audit trail |
| INV-06 | Receipt reprint logged | ✗ | No reprint tracking |
| INV-07 | Revenue cut-off controlled (business date vs system time) | ◐ `sale_time` | No business-date vs posting-date control |
| INV-08 | Duplicate-transaction detection | ✗ | None |
| INV-09 | Invoice ties to cash/payment and AR | ◐ | No automated sub-ledger⇄GL tie-out |

**Audit test:** Stratified sample of invoices → recompute tax/total, trace to payment and GL, verify approval for overrides/refunds, confirm no post-period edits.

### 2.3 Delivery Notes
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| DN-01 | Delivery note references source order/invoice/quotation | ✅ `original_*` reference fields | Traceability to stock posting unverified |
| DN-02 | Delivered vs remaining quantity reconciled | ◐ `delivered_quantity`, `remaining_quantity` | No variance approval |
| DN-03 | Proof of delivery captured (signature/photo) and retained | ✗ | No POD record |
| DN-04 | Delivery-performed-by attributable and authorized | ◐ `delivery_person_id` | No authorization trail |

### 2.4 Credit Notes & Debit Notes
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| CN-01 | Controlled lifecycle (draft→pending→approved→issued→applied→settled/refunded) | ✅ Full status set | Transitions not DB-enforced |
| CN-02 | Approval before issue; approval ≠ creator | ◐ `pending_approval`/`approved` states | No SoD enforcement |
| CN-03 | Applied/refunded amounts cannot exceed note value | ◐ `applied_amount`, `refunded_amount`, tolerance const | No DB constraint; app-only |
| CN-04 | Refund links to original invoice/payment | ◐ `sale_id`, payment records | No full refund-to-original-tender control |
| CN-05 | Attachments and reason retained | ✅ Attachment support | No retention/legal-hold |
| CN-06 | Note immutability after issue | ✗ `deleted` flag | Editable/reversible by update |

**Audit test:** Sample issued notes → verify approval SoD, arithmetic caps, linkage to invoice, and no post-issue modification.

---

## 3. Procure-to-Pay (LPO)

### 3.1 LPO / Purchase Orders
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| PO-01 | LPO numbered sequentially with revision control | ◐ `revision` field, statuses | No enforced gapless numbering |
| PO-02 | Approval workflow with monetary authority limits | ◐ `pending_approval`→`approved`/`rejected` | No value-threshold approval matrix; no approval-limit table |
| PO-03 | Creator ≠ approver | ✗ | Not enforced |
| PO-04 | Only editable in `draft`/`rejected` | ✅ `EDITABLE_STATUSES` | Enforce at DB/service boundary |
| PO-05 | Supplier quotations captured, compared, selected with rationale | ✅ `requestQuotation`, `saveQuotation`, `selectQuotation`, `rejectQuotation` | No mandatory comparison report/justification |
| PO-06 | Budget check before approval | ◐ `BUDGET_TOLERANCE` | No budget master/enforcement |
| PO-07 | Sent-to-supplier recorded with timestamp/actor | ◐ `sent_to_supplier` status | No transmission evidence |
| PO-08 | PO closed when fully received/paid | ◐ `partially_received`/`fully_received` | No 3-way-match closure gate |

**Audit test:** Sample LPOs above threshold → verify approval authority, quote comparison evidence, revision history, budget availability, and matching to receipt/invoice.

### 3.2 Receivings / Goods Receipt
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| GRN-01 | Receipt matched to LPO line (quantity, price) | ◐ Receivings module | No enforced 3-way match |
| GRN-02 | Over-receipt blocked or approved | ✗ | No tolerance control |
| GRN-03 | Receipt posts to stock and GR/IR accrual atomically | ◐ Stock posting | No automatic GR/IR accrual to GL |
| GRN-04 | Discrepancy/returns documented | ◐ | No discrepancy workflow |

### 3.3 Supplier / AP Master
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| AP-01 | Supplier bank/details change requires dual authorization + audit | ◐ Supplier module | No change audit or dual control (fraud vector) |
| AP-02 | Duplicate-invoice detection | ✗ | None |
| AP-03 | Payment run authorization dual control | ✗ | None |
| AP-04 | Vendor statement reconciliation | ✗ | None |

---

## 4. Cash, Payments & Banking

### 4.1 Payment Receipts
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| PR-01 | Receipt numbered and tied to invoice/customer | ✅ `receipt_number`, `invoice_reference` | Sequence control needed |
| PR-02 | Reversal/refund creates linked contra-receipt, never edits | ✅ `reversal_receipt_id`, `refund_receipt_id` | Enforce immutability |
| PR-03 | Deposit account and transaction reference captured | ✅ `deposit_account`, `transaction_reference` | No bank reconciliation link |
| PR-04 | Received-by attributable; SoD from reconciler | ◐ `received_by` | No SoD |
| PR-05 | Attachment (proof) required above threshold | ✅ Attachment field | No mandatory rule |

### 4.2 Payment Reconciliation
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| REC-01 | Daily expected vs collected by payment type/location | ✅ `expected_amount`, `collected_amount` | No processor/bank settlement feed |
| REC-02 | Variance investigated and signed off | ◐ `note`, `reconciled_by`, `reconciled_at` | No approval workflow for variances |
| REC-03 | Reconciler ≠ cashier | ✗ | Not enforced |
| REC-04 | Card settlements reconciled to processor | ✗ | None |

### 4.3 Register Shifts & Cashups
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| CSH-01 | Open/close cash counted and dual-witnessed | ◐ `opening_cash`, `closing_cash`, `expected_cash`, `cash_variance` | No witness field |
| CSH-02 | Cash variance explained and approved | ◐ `closing_note` | No approval/threshold |
| CSH-03 | Exactly one active shift per lane (unique key) | ✅ `active_key` | Good |
| CSH-04 | Cash-in-transit / safe drop logged | ✗ | None |
| CSH-05 | Cash-up reviewed before banking | ◐ Cashups module | No reviewer signature |

---

## 5. Inventory & Costing

| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| INVN-01 | Perpetual inventory with movement ledger as system of record | ◐ Quantities; `deleted` flags | No immutable movement ledger; deletes hide history |
| INVN-02 | Valuation method defined and consistently applied | ✗ | No FIFO/weighted-average engine |
| INVN-03 | Inventory and COGS auto-post to GL | ✗ | Manual journals only |
| INVN-04 | Physical count → variance → approved adjustment | ◐ Stock take exists | No variance approval workflow |
| INVN-05 | Batch/lot/expiry and recall traceability | ✗ | None |
| INVN-06 | Shrinkage/waste reason codes | ◐ Attributes/expenses | No dedicated shrinkage control |
| INVN-07 | Transfer in-transit accountability | ◐ `StockTransfers` | No in-transit state/approval |
| INVN-08 | Override of negative stock controlled | ✗ | None |

---

## 6. General Ledger & Financial Close

| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| GL-01 | Double-entry with enforced balancing | ✅ `journal_entries`, `journal_entry_lines`, debit/credit | Balance not DB-enforced |
| GL-02 | Chart of accounts governed; changes approved | ◐ `chart_of_accounts`, `saveAccount` | No change approval |
| GL-03 | Period lock across all sub-ledgers | ◐ `accounting_lock_date` | GL only; extend to sales/stock/AR/AP/HR |
| GL-04 | Sub-ledger → GL automated posting | ✗ | Manual only |
| GL-05 | FX rates sourced/approved; revaluation controlled | ◐ `exchange_rate`, multi-currency | No rate-source audit or revaluation run |
| GL-06 | Monthly close checklist with sign-offs | ✗ | None |
| GL-07 | Financial statements (TB, P&L, BS, CF) | ◐ Reports module | No certified statements or close evidence |

---

## 7. Tax & Fiscal

| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| TAX-01 | Tax codes with effective dates; changes audited | ◐ Tax codes/jurisdictions/categories | No effective-dating or change audit |
| TAX-02 | Jurisdiction-correct calculation and filing reports | ◐ | No filing-grade returns |
| TAX-03 | Fiscalization / e-invoicing / certified numbering | ✗ | None (legal blocker in many markets) |
| TAX-04 | VAT/GST collected⇄remitted reconciliation | ✗ | None |
| TAX-05 | Exemption certificates managed | ✗ | None |

---

## 8. Human Resources & Payroll

### 8.1 Employee Master
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| HR-01 | Employee master changes (role, pay, bank) audited and approved | ◐ HR fields, `Employee` model | No change audit/approval |
| HR-02 | Unique identity; terminated staff lose access same-day | ◐ `deleted` flag | No automated deprovisioning |
| HR-03 | PII protected (masked, encrypted, access-limited) | ✗ | No PII masking/encryption |

### 8.2 Salary Structures
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| SAL-01 | Pay rates versioned with effective dates | ◐ `salary_structures` (basic, hourly, allowances, deductions) | No versioning/effective dates |
| SAL-02 | Rate changes require HR + finance approval | ✗ | None |
| SAL-03 | Eligibility (pay_type) validated | ◐ `pay_type` | No change trail |

### 8.3 Payroll Runs & Items
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| PAY-01 | Lifecycle draft→approved→paid with timestamps | ✅ `status`, `created_by`, `approved_at`, `paid_at` | SoD not enforced |
| PAY-02 | Prepare ≠ approve ≠ disburse | ✗ | Not enforced |
| PAY-03 | Payroll recomputable from time + rates | ◐ `total_hours`, `basic_salary`, `allowances`, `deductions`, `net_pay` | No independent recomputation control |
| PAY-04 | Ghost-employee / duplicate-payment controls | ◐ `deleted` on items | No anomaly detection |
| PAY-05 | Statutory withholding & remittance reports | ✗ | None |
| PAY-06 | Payroll posts to GL | ✗ | None |
| PAY-07 | Paid items immutable; adjustments via new run | ✗ | Editable |

**Audit test:** Select payroll runs → recompute net pay from timeclock + salary structure, verify approver ≠ preparer ≠ payer, trace GL posting, and confirm terminated employees excluded.

### 8.4 Time & Attendance
| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| TCL-01 | Clock in/out immutable; corrections approved | ◐ `timeclocks`, `note`, `deleted` | No correction-approval workflow |
| TCL-02 | Overtime/exception flags and approval | ✗ | None |
| TCL-03 | Timeclock feeds payroll with reconciliation | ◐ | No reconciliation |
| TCL-04 | GPS/terminal source attestation | ✗ | None |

---

## 9. Customers, AR & Credit (B2B)

| ID | Control | Current state | Gap |
|----|---------|---------------|-----|
| AR-01 | Credit limit enforced at order entry | ◐ `CustomerCreditLimits` | Not enforced on posting |
| AR-02 | AR aging ties to GL | ✗ | None |
| AR-03 | Statements & dunning records | ✗ | None |
| AR-04 | Bad-debt provision & write-off approval | ✗ | None |
| AR-05 | Customer master change audit | ✗ | None |
| AR-06 | Terms/contract versioning | ✗ | None |

---

## 10. Supporting Modules

| Module | Key audit controls | Current state | Gap |
|--------|--------------------|---------------|-----|
| **Discounts** | Rule approval, effective dates, usage limits | ◐ `Discounts` | No rule engine/approval |
| **Gift Cards** | Issuance/reload/redemption audit; liability reconciliation | ◐ `Giftcards` | No liability↔GL tie-out |
| **Expenses** | Approval, receipt attachment, category policy | ◐ `Expenses` | No approval workflow |
| **Stock Transfers** | Dual authorization, in-transit state | ◐ `StockTransfers` | No approval/in-transit control |
| **Projects** | Budget vs actual, time/cost allocation | ◐ `Projects`, `Project_task` | No budget enforcement |
| **Employees/Roles** | Privileged access review, SoD matrix | ◐ | No recertification |
| **Notifications/Messages** | Not financial; ensure no PII leakage | ◐ | No content policy |
| **Bookmarks** | No financial impact | ✅ | — |

---

## 11. Segregation-of-Duties matrix (must be enforced)

| Process | Must be different people |
|---------|--------------------------|
| LPO | Requester ≠ Approver ≠ Receiver |
| Supplier master | Requester ≠ Approver (bank changes dual-approved) |
| Invoice / Sales | Creator ≠ Price/Discount approver ≠ Void/Refund approver |
| Credit/Debit note | Creator ≠ Approver |
| Payment receipt | Receiver ≠ Reconciler |
| Cash-up | Cashier ≠ Cash-up reviewer |
| Payroll | Preparer ≠ Approver ≠ Disburser |
| GL journal | Preparer ≠ Poster (for manual journals) |
| Period close | Preparer ≠ Reviewer |
| Access admin | Requester ≠ Grantor; admin activity reviewed |

**Current state:** ✗ No SoD conflict enforcement exists. **Remediation:** authorization-limit table + SoD rule engine checked at transition points, with at least two distinct `employee_id`s validated server-side.

---

## 12. Evidence & retention matrix

| Document | Evidence to retain | Suggested retention |
|----------|--------------------|---------------------|
| Quotation | PDF, approvals, conversion trail | 3–7 yrs |
| Invoice / Receipt | PDF, payment link, override approvals | 7–10 yrs (tax) |
| LPO / PO | Versioned PDF, quotes, approvals, revisions | 7–10 yrs |
| Goods receipt / Delivery note | Signed POD, discrepancy log | 7 yrs |
| Credit/Debit note | PDF, approval, attachments, linkage | 7–10 yrs |
| Journal entry | Source docs, preparer/poster, lock proof | 7–10 yrs |
| Payroll | Run report, approvals, statutory returns, GL posting | Per labor/tax law (often 6–10 yrs) |
| Timeclock | Raw punches, corrections, approvals | Per labor law |
| Audit log | Append-only export + hash manifest | ≥ statutory period |

---

## 13. Consolidated gap register (remediation priority)

**P0 — blocks any formal audit**
- Wire `audit_log` to **all** writes with before/after and actor identity; make it append-only and tamper-evident (hash-chain, restricted DB privileges).
- Enforce posted-document immutability; corrections via reversal documents only.
- Extend period lock (`accounting_lock_date`) to sales, stock, AR/AP, payroll postings.
- Implement gap-free per-entity document numbering for quotation/invoice/LPO/receipt/credit-note.
- Enforce SoD matrix server-side with authorization limits.
- Backup + tested restore evidence (RPO/RTO).

**P1 — financial-audit findings**
- 3-way match (LPO ⇄ receipt ⇄ invoice) with exception workflow.
- Automatic sub-ledger → GL posting (sales, inventory/COGS, AR/AP, payroll, tax).
- AR aging ⇄ GL tie-out; cash & card settlement reconciliation.
- Monthly close checklist with sign-offs and financial statements.
- Payroll approver/preparer/payer separation; statutory remittance reports.
- Supplier bank-change dual control; duplicate-invoice detection.

**P2 — compliance & security**
- MFA for privileged/finance roles; secrets management; SCA/SBOM; penetration test.
- PII inventory, masking/encryption, DSAR (access/erasure) workflow.
- Retention schedules with legal hold; archival tier.
- Audit-log retention, review, and SIEM export.

**P3 — enterprise / group level**
- Multi-entity master data, intercompany eliminations, consolidated financials.
- Group RBAC/SoD, group reporting, SSO/IdP federation, group DR.
- Central approval workflows and group-level control testing.

---

## 14. Universal audit test procedures (apply per module)

1. **Sequence test** — select the full range of a document number for a period; verify no gaps/duplicates and that voids retain numbers.
2. **Authorization test** — recompute the approver's authority vs transaction value/discount; confirm approver ≠ creator.
3. **Recomputation test** — independently recompute line totals, tax, discounts, and document totals from source data.
4. **Cut-off test** — compare document date against posting timestamp and period lock; confirm no post-period entries.
5. **Immutability test** — attempt (in a copy) to edit/delete a posted document; must fail or force a reversal.
6. **Traceability test** — follow quotation → order → delivery → invoice → payment → GL; confirm every hop is linked and logged.
7. **Audit-log completeness test** — for a sampled transaction, confirm every state change appears in `audit_log` with actor, timestamp, before/after, and no subsequent modification of the log.
8. **Reconciliation test** — agree sub-ledger totals (AR, AP, inventory, payroll, tax) to GL control accounts.
9. **SoD test** — for each process in §11, confirm the system rejects same-actor violations.
10. **Access test** — confirm least-privilege, terminated-user deprovisioning, and periodic recertification evidence.

---

## 15. Remediation sequence (recommended)

1. Audit foundation: append-only audit log + immutability + period lock + numbering + SoD engine.
2. Financial integrity: sub-ledger→GL automation + reconciliation reports + close workflow.
3. Procurement: 3-way match + approval matrix + supplier bank dual control.
4. Cash & payments: processor settlement reconciliation + cash-up review.
5. HR/payroll: approval separation + statutory reports + payroll→GL.
6. Compliance/security: MFA, PII controls, retention, vuln management.
7. Enterprise: multi-entity, consolidation, SSO federation.

---

*Prepared for internal audit readiness. Control IDs should be used as the reference key in test cases, tickets, and evidence repositories. This catalogue intentionally excludes exploit-specific identifiers and secrets.*

---

# Appendix A — Full Feature Inventory (status board)

Status: ✅ implemented · ◐ partial / not control-grade · ✗ missing
"WI" = work item in Appendix B.

## Accounting & GL
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Chart of accounts (CRUD, normal balance, opening balance) | ◐ | GL-02 | WF-20 |
| Manual journal entries (double-entry lines) | ✅ | GL-01 | WF-21 |
| Journal balance enforcement at DB level | ✗ | GL-01 | WF-21 |
| Trial balance / ledger view | ◐ | GL-07 | WF-22 |
| Period lock (accounting lock date) | ◐ | U-08, GL-03 | WF-05 |
| FX rates + revaluation | ◐ | GL-05 | WF-23 |
| Financial statements (P&L, BS, CF) | ◐ | GL-07 | WF-24 |
| Monthly close checklist + sign-off | ✗ | GL-06 | WF-24 |
| Automated sub-ledger → GL posting | ✗ | GL-04 | WF-25 |

## Audit Log (system)
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| `audit_log` table + model | ◐ | U-05 | WF-01 |
| Write coverage on all mutations | ✗ | U-05 | WF-01 |
| Before/after diff population | ✗ | U-05 | WF-01 |
| Append-only + hash-chain tamper evidence | ✗ | U-05 | WF-02 |
| Actor/session/terminal identity | ◐ | U-04 | WF-02 |
| Reviewer role + access-to-log logging | ✗ | U-05, U-11 | WF-18 |
| Retention + legal hold | ✗ | U-10 | WF-19 |
| Anomaly alerts (voids, overrides, till) | ✗ | U-05 | WF-40 |

## Access & Security
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Login + password hashing | ✅ | U-11 | — |
| Login throttle + CSRF + secure headers | ✅ | U-11 | — |
| Granular object/action permissions | ◐ | U-11 | WF-06 |
| SoD conflict engine | ✗ | U-06 | WF-07 |
| Authorization (monetary) limits | ✗ | U-07 | WF-08 |
| MFA for privileged/finance roles | ✗ | U-11 | WF-33 |
| Session hardening / timeout | ◐ | U-11 | WF-34 |
| Access recertification + deprovisioning | ✗ | U-11 | WF-35 |
| Secrets management | ✗ | — | WF-36 |
| Periodic access review report | ✗ | U-11 | WF-35 |

## Sales-to-Cash
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Register / checkout | ✅ | INV-01 | — |
| Split payments | ✅ | — | — |
| Suspended sales | ✅ | — | — |
| Refunds / returns | ◐ | INV-05 | WF-10 |
| Invoice numbering (gap-free, per-entity) | ◐ | U-01, INV-01 | WF-04 |
| Posted-invoice immutability + reversal | ✗ | U-03, INV-02 | WF-03 |
| Price override + discount approval limits | ◐ | INV-04, U-07 | WF-08 |
| Revenue cut-off (business vs posting date) | ✗ | INV-07 | WF-26 |
| Duplicate-transaction detection | ✗ | INV-08 | WF-27 |
| Receipt reprint logging | ✗ | INV-06 | WF-28 |
| Offline-first sale capture + sync | ✗ | — | WF-30 |
| Loyalty / rewards | ◐ | — | WF-43 |

## Quotations
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Quotation capture + details | ◐ | QUO-01 | WF-09 |
| Numbering + versioning + expiry | ✗ | QUO-01 | WF-09 |
| Accept→lock; conversion trace to invoice | ✗ | QUO-02, QUO-04 | WF-09 |
| Rejection/expiry reason capture | ◐ | QUO-05 | WF-09 |

## Delivery Notes
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Delivery note + source references | ✅ | DN-01 | — |
| Delivered/remaining quantity reconciliation | ◐ | DN-02 | WF-29 |
| Proof of delivery (signature/photo) | ✗ | DN-03 | WF-29 |
| Delivery authorization trail | ◐ | DN-04 | WF-29 |

## Credit / Debit Notes
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Status lifecycle | ✅ | CN-01 | WF-11 |
| DB-enforced transitions | ✗ | CN-01 | WF-11 |
| Approval SoD (creator ≠ approver) | ✗ | CN-02 | WF-11 |
| Apply/refund caps enforced in DB | ◐ | CN-03 | WF-11 |
| Post-issue immutability | ✗ | CN-06 | WF-11 |
| Attachments + refund linkage | ✅ | CN-04, CN-05 | — |

## Procure-to-Pay (LPO)
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| LPO lifecycle + revisions | ✅ | PO-01, PO-02 | WF-12 |
| Gap-free LPO numbering | ◐ | PO-01 | WF-12 |
| Monetary approval matrix + authority table | ✗ | U-07, PO-02 | WF-12 |
| Creator ≠ approver enforcement | ✗ | PO-03 | WF-12 |
| Supplier quotations (request/save/select/reject) | ✅ | PO-05 | WF-13 |
| Quote comparison justification report | ✗ | PO-05 | WF-13 |
| Budget check before approval | ◐ | PO-06 | WF-13 |
| 3-way match (LPO ⇄ receipt ⇄ invoice) | ✗ | PO-08, GRN-01 | WF-14 |
| Goods receipt + over-receipt control | ◐ | GRN-01..04 | WF-14 |
| GR/IR accrual posting | ✗ | GRN-03 | WF-14 |

## Cash, Payments & Banking
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Payment receipts + numbering | ◐ | PR-01 | WF-15 |
| Reversal/refund contra-receipt linkage | ✅ | PR-02 | WF-15 |
| Receipt immutability + SoD | ✗ | PR-02, PR-04 | WF-15 |
| Daily expected-vs-collected reconciliation | ✅ | REC-01 | WF-16 |
| Processor/bank settlement feed | ✗ | REC-04 | WF-16 |
| Variance approval + reconciler≠cashier | ✗ | REC-02, REC-03 | WF-16 |
| Register shift open/close + variance | ◐ | CSH-01..03 | WF-17 |
| Dual-witness cash count | ✗ | CSH-01 | WF-17 |
| Cash-in-transit / safe drop | ✗ | CSH-04 | WF-17 |
| Cash-up reviewer sign-off | ◐ | CSH-05 | WF-17 |

## Inventory & Items
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Items, kits, barcodes, images | ✅ | — | — |
| Perpetual quantity + movement ledger | ◐ | INVN-01 | WF-44 |
| Valuation (FIFO / weighted-average) | ✗ | INVN-02 | WF-45 |
| Inventory/COGS auto-post to GL | ✗ | INVN-03 | WF-25 |
| Physical count → variance approval | ◐ | INVN-04 | WF-46 |
| Batch/lot/expiry + recall | ✗ | INVN-05 | WF-47 |
| Shrinkage/waste reason codes | ◐ | INVN-06 | WF-46 |
| Stock transfers dual-auth + in-transit | ◐ | INVN-07 | WF-48 |
| Negative-stock override control | ✗ | INVN-08 | WF-49 |

## Tax & Fiscal
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Tax codes/categories/jurisdictions | ✅ | TAX-01 | WF-36 |
| Effective-dating + change audit | ✗ | TAX-01 | WF-36 |
| Filing-grade tax returns | ✗ | TAX-02 | WF-36 |
| Fiscalization / e-invoicing | ✗ | TAX-03 | WF-37 |
| VAT/GST collected⇄remitted recon | ✗ | TAX-04 | WF-36 |
| Exemption certificates | ✗ | TAX-05 | WF-36 |

## Human Resources & Payroll
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Employee master | ◐ | HR-01 | WF-31 |
| Roles/permissions assignment | ◐ | HR-01 | WF-31 |
| Employee change audit + approval | ✗ | HR-01 | WF-31 |
| Same-day deprovisioning | ◐ | HR-02 | WF-35 |
| PII masking/encryption | ✗ | HR-03 | WF-38 |
| Salary structures (basic/hourly/allowances/deductions) | ◐ | SAL-01 | WF-32 |
| Salary versioning + effective dates | ✗ | SAL-01 | WF-32 |
| Pay-rate change approval | ✗ | SAL-02 | WF-32 |
| Payroll run lifecycle (draft→approved→paid) | ✅ | PAY-01 | WF-31 |
| Prepare ≠ approve ≠ disburse | ✗ | PAY-02 | WF-31 |
| Payroll recomputation control | ◐ | PAY-03 | WF-31 |
| Ghost/duplicate-payment detection | ✗ | PAY-04 | WF-39 |
| Statutory withholding/remittance reports | ✗ | PAY-05 | WF-39 |
| Payroll → GL posting | ✗ | PAY-06 | WF-25 |
| Paid-payroll immutability | ✗ | PAY-07 | WF-31 |
| Timeclock clock in/out | ✅ | TCL-01 | WF-32 |
| Timeclock correction approval | ✗ | TCL-01 | WF-32 |
| Overtime/exception approval | ✗ | TCL-02 | WF-32 |
| Timeclock → payroll reconciliation | ✗ | TCL-03 | WF-32 |

## Customers, AR & Credit (B2B)
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Customer master + rewards | ◐ | AR-05 | WF-41 |
| Credit limits | ◐ | AR-01 | WF-41 |
| Credit-limit enforcement at posting | ✗ | AR-01 | WF-41 |
| AR aging → GL tie-out | ✗ | AR-02 | WF-41 |
| Statements + dunning | ✗ | AR-03 | WF-41 |
| Bad-debt provision + write-off approval | ✗ | AR-04 | WF-42 |
| Terms/contract versioning | ✗ | AR-06 | WF-41 |

## Suppliers & AP
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Supplier master | ◐ | AP-01 | WF-50 |
| Bank-detail change dual control + audit | ✗ | AP-01 | WF-50 |
| Duplicate-invoice detection | ✗ | AP-02 | WF-27 |
| Payment-run dual authorization | ✗ | AP-03 | WF-50 |
| Vendor statement reconciliation | ✗ | AP-04 | WF-50 |

## Supporting Modules
| Feature | Status | Control | WI |
|---------|:------:|---------|----|
| Discount definitions | ◐ | — | WF-08 |
| Discount rule engine + effective dates | ✗ | — | WF-08 |
| Gift cards issue/reload/redeem | ◐ | — | WF-44 |
| Gift-card liability → GL | ✗ | — | WF-44 |
| Expenses + categories | ◐ | — | WF-51 |
| Expense approval workflow | ✗ | — | WF-51 |
| Projects + tasks | ◐ | — | WF-52 |
| Project budget vs actual | ✗ | — | WF-52 |
| Reports (operational) | ◐ | U-12 | WF-22 |
| Report certification + access logging | ✗ | U-12 | WF-22 |
| Portal / external API | ◐ | — | WF-53 |
| API auth + idempotency + rate limit + audit | ✗ | — | WF-53 |
| Config / settings | ◐ | — | WF-54 |
| Config change audit | ✗ | — | WF-54 |
| Backup + tested restore (RPO/RTO) | ✗ | — | WF-55 |
| Notifications / messages / bookmarks | ✅ | — | — |

---

# Appendix B — Sequential Remediation Backlog

Work top-to-bottom. Each item is independently shippable and testable. Check the box when acceptance criteria are met and covered by a test.

## Phase 1 — Audit foundation (P0)
- [ ] **WF-01 Audit-log write coverage.** Wire `audit_log` into a shared base model/events so every create/update/delete records actor, entity, before/after, ip/session. *Accept:* sampled transaction shows one row per state change; no write path bypasses it.
- [ ] **WF-02 Audit-log integrity + identity.** Append-only + hash-chain; restrict DB privileges (no UPDATE/DELETE); add session/terminal/user-agent columns; nightly hash manifest. *Accept:* tampering is detectable; app cannot mutate log.
- [ ] **WF-03 Posted-document immutability.** Block edits/deletes on posted sales, credit/debit notes, receipts, payroll; corrections via reversal. *Accept:* posting then editing fails; reversal creates linked contra record.
- [x] **WF-04 Gap-free per-entity numbering.** Atomic `document_sequences` service wired to `{INV}`/`{ISEQ}`, `{QUO}`/`{QSEQ}`, `{WO}`/`{WSEQ}`, receipts, and a dedicated delivery-note `{DSEQ}` (no longer shares the invoice sequence). Remaining: credit-note/LPO numbering and real entity IDs from callers (WF-56). *Accept:* range scan shows no gaps/dupes.
- [ ] **WF-05 Period lock everywhere.** Extend `accounting_lock_date` to sales, stock, AR/AP, payroll. *Accept:* posting into locked period rejected with clear error.
- [ ] **WF-06 Granular permissions.** Object/action permissions, deny-by-default. *Accept:* role matrix test blocks unauthorized actions.
- [ ] **WF-07 SoD engine.** Enforce §11 matrix; require distinct actors at transitions. *Accept:* same-actor violation rejected server-side.
- [ ] **WF-08 Authorization limits.** Monetary approval matrix for LPO, discounts, refunds, credit write-offs, price overrides. *Accept:* over-limit action requires higher approver.

## Phase 2 — Sales, quotations, credits (P0/P1)
- [ ] **WF-09 Quotations.** Numbering, versioning, expiry, accept→lock, conversion trace, rejection reasons. *Accept:* full quotation→invoice trace report.
- [ ] **WF-10 Refunds/returns authorization.** Limits + audit + refund-to-original-tender. *Accept:* over-limit refund blocked; tender verified.
- [ ] **WF-11 Credit/debit notes.** DB-enforced transitions, approver≠creator, caps in DB, post-issue immutability. *Accept:* state-machine tests pass.
- [ ] **WF-12 LPO approval.** Gap-free numbering, authority matrix, creator≠approver. *Accept:* over-threshold LPO requires authorized approver.
- [ ] **WF-13 LPO quotes + budget.** Quote comparison justification report, budget check. *Accept:* approval blocked without comparison/budget evidence.
- [ ] **WF-14 3-way match + GRN.** PO⇄receipt⇄invoice match, over-receipt control, GR/IR accrual. *Accept:* mismatch flagged; accrual posts.

## Phase 3 — Cash, payments, banking (P1)
- [ ] **WF-15 Payment receipts.** Numbering, immutability, reversal linkage, SoD. *Accept:* reversal-only correction; receiver≠reconciler.
- [ ] **WF-16 Reconciliation.** Processor/bank settlement feed, variance approval, reconciler≠cashier. *Accept:* variance requires approval; settlement ties out.
- [ ] **WF-17 Register shifts/cashup.** Dual-witness count, cash-drop log, cash-up reviewer sign-off. *Accept:* variance without approval blocks close.
- [ ] **WF-18 Audit reviewer role.** Read-only auditor role; log access to audit log. *Accept:* auditor can read, cannot mutate.
- [ ] **WF-19 Retention + legal hold.** Retention schedule, archival tier, legal-hold flag, approved purge. *Accept:* purge blocked under hold.

## Phase 4 — Financial integrity & GL (P1)
- [ ] **WF-20 Chart-of-accounts governance.** Change approval + audit. *Accept:* CoA edits require approval.
- [ ] **WF-21 Journal balance.** DB-level balanced-entry enforcement. *Accept:* unbalanced entry rejected.
- [ ] **WF-22 Reporting/certification.** Trial balance/ledger, recon reports, as-of timestamps, access logging, drill-down. *Accept:* reports reproducible & logged.
- [ ] **WF-23 FX revaluation.** Rate-source audit + revaluation run. *Accept:* revaluation journal generated & approved.
- [ ] **WF-24 Close workflow + statements.** Monthly checklist, sign-offs, P&L/BS/CF. *Accept:* close requires sign-off chain.
- [ ] **WF-25 Sub-ledger → GL automation.** Auto-post sales, inventory/COGS, AR/AP, payroll, tax. *Accept:* sub-ledger totals tie to control accounts.
- [ ] **WF-26 Revenue cut-off.** Business-date vs posting-date control. *Accept:* post-period posting flagged.
- [ ] **WF-27 Duplicate detection.** Invoice/payment/sale duplicates. *Accept:* duplicate candidate blocked/flagged.
- [ ] **WF-28 Receipt reprint logging.** *Accept:* reprints appear in audit log.
- [ ] **WF-29 Delivery notes.** Quantity reconciliation, POD, authorization trail. *Accept:* POD required to close.

## Phase 5 — Reliability & scale (P1/P2)
- [ ] **WF-30 Offline-first capture + sync.** Local queue, idempotent replay, conflict handling. *Accept:* sale completes offline and reconciles on reconnect.
- [ ] **WF-31 HR/payroll controls.** Employee change audit, prep≠approve≠disburse, recomputation, paid immutability. *Accept:* SoD and recompute tests pass.
- [ ] **WF-32 Salary + timeclock.** Versioned rates, effective dates, rate-change approval, timeclock corrections/overtime approval, time→payroll reconciliation. *Accept:* payroll recomputes from approved time.
- [ ] **WF-33 MFA.** Privileged/finance roles. *Accept:* enforced, with recovery flow.
- [ ] **WF-34 Session hardening.** Timeout, rotation, fixation protection. *Accept:* security tests pass.
- [ ] **WF-35 Access lifecycle.** Recertification + same-day deprovisioning. *Accept:* terminated user loses access same day; review evidence generated.
- [ ] **WF-36 Secrets + vulnerability mgmt.** Vault, SCA/SBOM, patch SLA. *Accept:* no secrets in repo; scans in CI.
- [ ] **WF-37 Tax engine + filing.** Effective dating, filing returns, VAT recon, exemption certs. *Accept:* filing report reconciles.
- [ ] **WF-38 Fiscalization/e-invoicing.** Country fiscal signing + certified numbering. *Accept:* compliant receipts in target market.
- [ ] **WF-39 PII controls.** Classify, mask, encrypt; DSAR access/erasure. *Accept:* DSAR fulfilled within SLA; PII not in logs.
- [ ] **WF-40 Payroll statutory + anomaly.** Remittance reports, ghost/duplicate detection. *Accept:* anomalies flagged pre-payment.
- [ ] **WF-41 AR/B2B.** Credit-limit enforcement, AR aging→GL, statements, dunning, terms versioning. *Accept:* over-limit order blocked; aging ties out.
- [ ] **WF-42 Bad debt.** Provision + write-off approval. *Accept:* write-off requires approval.
- [ ] **WF-43 Loyalty.** Points issue/redeem audit + liability. *Accept:* liability reconciles.
- [ ] **WF-44 Gift cards.** Issue/reload/redeem audit + liability→GL. *Accept:* liability ties to GL.
- [ ] **WF-45 Inventory valuation.** FIFO/weighted-average engine. *Accept:* valuation reproducible.
- [ ] **WF-46 Stock counts + shrinkage.** Variance approval, waste reason codes. *Accept:* adjustments require approval.
- [ ] **WF-47 Batch/lot/expiry.** Recall traceability. *Accept:* lot recall report complete.
- [ ] **WF-48 Stock transfers.** Dual authorization + in-transit state. *Accept:* transit tracked, approved.
- [ ] **WF-49 Negative-stock control.** *Accept:* override requires approval.
- [ ] **WF-50 Supplier/AP controls.** Bank-change dual control, payment dual-auth, vendor statements. *Accept:* bank change requires 2 approvers.
- [ ] **WF-51 Expense approval.** Workflow + attachment policy. *Accept:* unapproved expense cannot post.
- [ ] **WF-52 Project budgets.** Budget vs actual enforcement. *Accept:* over-budget flagged.
- [ ] **WF-53 API/Portal hardening.** Auth, idempotency, rate limit, request audit. *Accept:* unauthenticated/duplicate requests rejected.
- [ ] **WF-54 Config change audit.** *Accept:* config edits logged with actor.
- [ ] **WF-55 Backup + DR.** Encrypted backups, tested restore, RPO/RTO docs. *Accept:* restore drill evidence archived.

## Phase 6 — Enterprise / group (P3)
- [ ] **WF-56 Multi-entity master data.** Entity/store/warehouse/cost-center dimensions; entity-scoped CoA. *Accept:* data isolates per entity.
- [ ] **WF-57 Intercompany + consolidation.** Intercompany postings, eliminations, group statements. *Accept:* consolidated statements balance.
- [ ] **WF-58 Group RBAC/SoD + SSO.** Entity-scoped roles, IdP federation. *Accept:* group access matrix enforced.
- [ ] **WF-59 Central approvals + group reporting.** Cross-entity approval workflows, group dashboards. *Accept:* group control testing evidence.

---

**Suggested cadence:** one work item per branch/worktree; each item lands with unit + integration tests and an evidence artifact (sample log/report) attached to its `WF-###` ticket. Ship Phase 1 before touching feature phases — every later item depends on audit foundation (WF-01..08).
