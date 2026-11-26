# Phase 1 — Universal Core: Data Model & Semantics Spec

Planning artifact. No code. Companion to `docs/ubos-master-plan-consolidated.md` §7.
Covers Phase **1A** (organization/authority), **1B** (request/workflow/task/document), **1C** (event bus/config).

---

## 0. Conventions

- **Tenant key:** `organization_id` on every core table; `legal_entity_id`/`branch_id`/`department_id` where scope applies.
- **PKs:** `BIGINT UNSIGNED AUTO_INCREMENT` (consistent with existing schema). Exposed externally as opaque IDs; request/decision/receipt numbers come from the atomic `DocumentSequence` service (already implemented, U-01).
- **Timestamps:** `created_at`, `updated_at`; immutable evidence tables carry `created_at` only.
- **Soft delete:** `deleted_at` only on mutable master data; **never** on audit/approval/event/evidence.
- **Money:** `DECIMAL(15,2)` + `currency_code CHAR(3)`; FX via existing `exchange_rate`.
- **JSON:** `payload_json`, `before_json`, `after_json` for flexible data; promoted columns for anything queried/filtered.
- **Indexes:** every FK indexed; every `(organization_id, status, due_date)` style list query covered.
- **Enforcement (decision: shared schema recommended):** base repository injects `organization_id` on reads/writes; `TenantScope` guard rejects cross-org access; CI isolation test per model. Rollout flag `kernel.tenant_scope=enforce|audit`.
- **Migration order:** additive, forward-only, one concern per migration, all backfills idempotent, each with a `down()` that is tested (lesson from broken `AddPaymentReconciliationApproval` migration).
- **Naming:** reuse existing `ospos_audit_log`; single `outbox` table for events. Do **not** introduce `audit_logs` or `domain_events` tables.

---

## 1. Phase 1A — Organization & Authority

### 1.1 `organizations`
| Column | Type | Notes |
|---|---|---|
| organization_id | BIGINT PK | tenant root |
| name | VARCHAR(120) | |
| legal_name | VARCHAR(200) | |
| tax_id | VARCHAR(60) | |
| registration_no | VARCHAR(60) | |
| base_currency_code | CHAR(3) | |
| fiscal_year_start_month | TINYINT | 1–12 |
| timezone | VARCHAR(64) | |
| status | ENUM(active,suspended,archived) | |
| settings_json | JSON | per-tenant overrides |
| created_at/updated_at | DATETIME | |

Indexes: `UNIQUE(registration_no)` where not null.

### 1.2 `legal_entities`
| Column | Type | Notes |
|---|---|---|
| legal_entity_id | BIGINT PK | |
| organization_id | BIGINT FK | |
| parent_entity_id | BIGINT NULL FK→self | holding/subsidiary tree |
| name / legal_name | VARCHAR | |
| tax_id / registration_no | VARCHAR | |
| base_currency_code | CHAR(3) | |
| consolidation_method | ENUM(full,equity,none) | Phase 5 uses |
| status | ENUM(active,archived) | |

Index: `(organization_id, parent_entity_id)`.

### 1.3 `branches`
| Column | Type | Notes |
|---|---|---|
| branch_id | BIGINT PK | |
| organization_id / legal_entity_id | BIGINT FK | |
| name / code | VARCHAR | |
| address_json | JSON | |
| timezone | VARCHAR(64) | |
| stock_location_id | INT NULL FK | link to existing `stock_locations` |
| status | ENUM(active,archived) | |

### 1.4 `departments` + `sections`
`departments`: `department_id`, `organization_id`, `legal_entity_id`, `branch_id` (nullable = all), `parent_id` (self, for nested depts), `code`, `name`, `head_employee_id` (FK), `cost_center_code`, `status`.
`sections`: same shape with `department_id` FK (two-level clarity where needed).
Index: `(organization_id, parent_id)`, `UNIQUE(organization_id, code)`.

### 1.5 `positions`
`position_id`, `organization_id`, `department_id`, `title`, `grade`, `reports_to_position_id` (self), `is_management` BOOL, `default_approval_scope_json`, `status`.

### 1.6 `employee_assignments`
Supports multiple concurrent roles, acting/temporary, dotted reporting.
| Column | Type | Notes |
|---|---|---|
| assignment_id | BIGINT PK | |
| organization_id | BIGINT FK | |
| employee_id | INT FK→employees | reuse legacy person where possible |
| party_id | BIGINT FK | from Phase 0 party backfill |
| position_id | BIGINT FK | |
| department_id | BIGINT FK | |
| branch_id | BIGINT FK NULL | |
| manager_employee_id | INT NULL FK→employees | reporting line |
| assignment_type | ENUM(primary,secondary,acting,temporary) | |
| valid_from / valid_to | DATE/DATE NULL | validity window |
| is_active | BOOL | derived/maintained |
| created_at/updated_at | DATETIME | |

Index: `(organization_id, employee_id, is_active)`, `(organization_id, department_id)`.
Rule: at most one `primary` active assignment per employee (enforced in service + partial-unique check where supported).

### 1.7 `delegated_authorities`
`delegation_id`, `organization_id`, `delegator_employee_id`, `delegate_employee_id`, `scope_type` ENUM(approval,task,request,all), `scope_json` (department/amount/type filters), `valid_from`, `valid_to`, `reason`, `status`, `created_by`, timestamps.
Index: `(organization_id, delegate_employee_id, valid_from, valid_to)`.
Rule: a delegate may not exceed the delegator's own authority; no self-delegation; expiry checked at decision time.

### 1.8 Authority resolution (algorithm)
```
canApprove(employee, request):
  assignments = active assignments for employee (validity-windowed)
  authorities = approval_policies matched to request (type, dept, amount)
  if any policy is satisfied by an assignment (role/position/limit) -> eligible
  plus active delegated_authorities where delegate=employee, scope matches, window valid
  minus exclusions (SoD: requester, creator, beneficiary cannot approve own request)
  return eligible with the max amount allowed
```
`approval_limit` is **derived** from policy matching, not a stored mutable column.

---

## 2. Phase 0 prerequisite — Parties (identity spine)

### 2.1 `parties`
| Column | Type | Notes |
|---|---|---|
| party_id | BIGINT PK | canonical identity |
| organization_id | BIGINT FK | |
| party_type | ENUM(person,company) | |
| display_name | VARCHAR(200) | |
| legal_name | VARCHAR(200) | |
| tax_id | VARCHAR(60) NULL | |
| email / phone | VARCHAR | normalized |
| match_key | VARCHAR(120) | deterministic backfill key |
| status | ENUM(active,merged,archived) | |
| merged_into_party_id | BIGINT NULL | dedupe |
| created_at/updated_at | DATETIME | |

Index: `UNIQUE(organization_id, match_key)`, `(organization_id, display_name)`.

### 2.2 `party_roles`
`party_role_id`, `organization_id`, `party_id`, `role` ENUM(customer,supplier,employee,visitor,contact,shareholder,other), `domain_ref_type`, `domain_ref_id`, `valid_from`, `valid_to`, `status`.
Legacy customers/suppliers/employees keep their tables; a `party_id` FK is added and backfilled (dual-read during transition).
Index: `(organization_id, party_id, role)`, `(domain_ref_type, domain_ref_id)`.

---

## 3. Phase 1B — Universal Request Engine

### 3.1 `universal_requests`
| Column | Type | Notes |
|---|---|---|
| request_id | BIGINT PK | |
| organization_id / legal_entity_id / branch_id / department_id | BIGINT FK | context |
| reference | VARCHAR(40) | gap-free via DocumentSequence (`REQ-%Y-{DSEQ:6}`) |
| request_type | VARCHAR(60) | data-driven (leave, purchase, IT, refund, complaint…) |
| title | VARCHAR(200) | |
| description | TEXT | |
| requester_party_id / requester_employee_id | FK | origin/actor |
| on_behalf_of_party_id | BIGINT NULL | for agents/reception |
| status | ENUM(draft,submitted,in_review,approved,rejected,cancelled,closed) | |
| priority | ENUM(low,normal,high,urgent) | |
| amount / currency_code | DECIMAL/CHAR | nullable, drives routing |
| payload_json | JSON | type-specific fields |
| current_step_id | BIGINT NULL FK→approval_steps | |
| sla_due_at | DATETIME NULL | |
| closed_at | DATETIME NULL | |
| created_at/updated_at | DATETIME | |

Index: `UNIQUE(organization_id, reference)`, `(organization_id, status, priority, sla_due_at)`, `(organization_id, request_type, status)`, `(requester_employee_id)`.

### 3.2 `case_links` (polymorphic relationship element)
`link_id`, `organization_id`, `request_id`, `linked_type`, `linked_id`, `link_role`, `created_at`.
Index: `(organization_id, request_id)`, `(linked_type, linked_id)`.
Purpose: connect a request to sales, PO, asset, ticket, document, journal entry — this is how "no transaction without context" is enforced.

### 3.3 Request state machine
```
draft --submit--> submitted --route--> in_review
in_review --all steps approved--> approved --fulfil--> closed
in_review --any reject--> rejected
draft|submitted|in_review --cancel--> cancelled
approved --(resume/reopen, audited)--> in_review
```
Transitions are the only write path (service-enforced); each transition emits a domain event and writes `ospos_audit_log`.

---

## 4. Phase 1B — Workflow & Approvals

### 4.1 `approval_workflows`
`workflow_id`, `organization_id`, `name`, `request_type`, `department_id NULL` (null = any), `is_active`, `version`, `created_at`.

### 4.2 `approval_steps`
`step_id`, `organization_id`, `workflow_id`, `sequence`, `name`, `approval_mode` ENUM(any_one,all,quorum), `quorum_n`, `required_position_id NULL`, `required_role NULL`, `sla_hours`, `is_optional`, `created_at`.
Index: `UNIQUE(workflow_id, sequence)`.

### 4.3 `approval_policies` (the routing rules — data, not code)
`policy_id`, `organization_id`, `step_id`, `amount_min`, `amount_max`, `department_id`, `position_id`, `role`, `max_amount_allowed`, `sod_exclusions_json`, `is_active`.
Routing picks the workflow for `request_type`, then for each step resolves eligible approvers from policies + assignments + delegations, applies SoD, and materializes pending `approval_records`.

### 4.4 `approval_records` (immutable evidence)
| Column | Type | Notes |
|---|---|---|
| approval_id | BIGINT PK | |
| organization_id / request_id / step_id | FK | |
| approver_employee_id / approver_party_id | FK | |
| acted_as_employee_id | FK NULL | when acting via delegation |
| delegation_id | BIGINT NULL | |
| decision | ENUM(approved,rejected,abstained,delegated) | |
| comment | TEXT NULL | |
| decided_at | DATETIME | |
| created_at | DATETIME | |

Append-only: no update/delete; corrections are new records. Index: `(request_id, step_id)`, `(approver_employee_id, decided_at)`.

### 4.5 SoD rules (enforced, tested)
- Requester ≠ approver; request creator ≠ approver; on-behalf requester cannot self-approve.
- PO creator ≠ PO approver ≠ payment approver (per audit catalog).
- A delegate cannot approve what the delegator could not, nor act where a policy bans it.
- Break-glass override requires elevated role + reason + audit event + task follow-up.

---

## 5. Phase 1B — Tasks, Deadlines, Decisions

### 5.1 `tasks`
| Column | Type | Notes |
|---|---|---|
| task_id | BIGINT PK | |
| organization_id / department_id | FK | |
| title / description | VARCHAR/TEXT | |
| source_type / source_id | VARCHAR/BIGINT | polymorphic (request, meeting_decision, ticket, approval) |
| owner_employee_id / assigned_by_employee_id | FK | |
| priority | ENUM | |
| due_at | DATETIME NULL | |
| status | ENUM(open,in_progress,blocked,done,cancelled,overdue) | |
| completed_at | DATETIME NULL | |
| created_at/updated_at | DATETIME | |

Index: `(organization_id, owner_employee_id, status, due_at)`, `(source_type, source_id)`.
`overdue` is derived by scheduler, not a stale column.

### 5.2 Decisions (Phase 2 table, referenced here)
`decisions` rows auto-create one `tasks` row per action item (owner, due) inside the same transaction + event.

---

## 6. Phase 1B — Document Control & Evidence

### 6.1 `documents`
`document_id`, `organization_id`, `title`, `classification` ENUM(public,internal,confidential,restricted), `retention_class_id`, `status` ENUM(draft,active,superseded,archived,held), `current_version_id`, `created_by`, `created_at`.

### 6.2 `document_versions`
`version_id`, `organization_id`, `document_id`, `version_no`, `storage_ref`, `mime_type`, `size_bytes`, `sha256`, `uploaded_by`, `created_at`.
Index: `UNIQUE(document_id, version_no)`. Immutable.

### 6.3 `document_links`
`link_id`, `organization_id`, `document_id`, `linked_type`, `linked_id`, `link_role`, `created_at`.

### 6.4 `retention_classes`
`retention_class_id`, `organization_id`, `name`, `retain_years`, `disposition` ENUM(destroy,archive), `legal_hold_default`.
Legal hold sets `documents.status=held`, blocking disposition; every hold/release audited.

---

## 7. Phase 1C — Event bus (single outbox)

### 7.1 `outbox`
| Column | Type | Notes |
|---|---|---|
| event_id | BIGINT PK | |
| organization_id | BIGINT FK | |
| event_type | VARCHAR(80) | catalogue name |
| aggregate_type / aggregate_id | VARCHAR | source |
| payload_json | JSON | |
| occurred_at | DATETIME | |
| published_at | DATETIME NULL | null = pending |
| attempts | INT DEFAULT 0 | |
| last_error | TEXT NULL | |
| idempotency_key | VARCHAR(120) | dedupe |

Index: `(published_at, event_id)`, `UNIQUE(idempotency_key)`.
Written **in the same DB transaction** as the state change; a worker publishes then stamps `published_at`. Consumers are idempotent by `event_id`.

### 7.2 Event catalogue (seed)
`OrgProvisioned`, `RequestSubmitted`, `RequestRouted`, `ApprovalGranted`, `ApprovalRejected`, `RequestClosed`, `TaskCreated`, `TaskCompleted`, `TaskOverdue`, `DecisionIssued`, `DocumentUploaded`, `DocumentHeld`, `PartyMerged`, `GoodsReceived`, `ShiftClosed`, `VisitorCheckedIn`.
Each event: `{event_id, type, org_id, aggregate, actor, occurred_at, payload, trace_id}`.

### 7.3 Projections
Start with one projection (`request_status_view`) rebuilt from `outbox` to prove replay; expand per domain later. Replay must be deterministic and idempotent.

---

## 8. Phase 1C — Configuration substrate

- `modules` registry (key, name, enabled, version, dependencies) — toggling a module requires no deploy.
- `feature_flags` (org-scoped, percentage/whitelist).
- `domain_templates` (industry seeds: retail, services, manufacturing, NGO) — seed org structure + workflows + request types.
- `custom_fields` (entity_type, key, type, required, options_json) attached to requests/parties/assets.
Rule: case types, approval graphs, and field sets are **rows**, not code branches.

---

## 9. Audit extension (reuse `ospos_audit_log`)

Add columns (nullable during backfill): `organization_id`, `request_id`, `trace_id`, `terminal_id`, `session_id`, `seq` (per-org monotonic), `prev_hash`, `hash`.
- Append-only; no update/delete grants.
- `hash = sha256(prev_hash || canonical_row)`; verify chain in CI and nightly.
- Every write path (service layer) calls `AuditLogger`; CI gate fails if a write bypasses it.
- Retention per audit catalog; export/verify tooling required.

---

## 10. Acceptance / test matrix (Phase 1)

| Area | Test |
|---|---|
| Tenancy | cross-org read/write blocked for every model |
| Routing | amount thresholds pick correct workflow; dept-specific overrides |
| SoD | requester/creator/beneficiary cannot approve; delegate bounded |
| Delegation | acting authority valid only within window + scope |
| Approval | quorum/all/any modes; immutable records; no edits |
| Tasks | decision auto-creates tasks; overdue derivation |
| Documents | versioning, retention class, legal hold blocks disposition |
| Events | written in-transaction; replay rebuilds projection; idempotent consumers |
| Audit | every transition audited; hash chain verifies |
| Golden path | request→route→approve→tasks→docs→close, one trace |

---

## 11. Open decisions affecting this spec

1. Tenancy topology (shared schema recommended).
2. Audit storage (extend `ospos_audit_log` recommended).
3. Outbox worker runtime (DB polling recommended for Phase 1; Redis later).
4. API auth (opaque tokens now; OIDC later).
5. Party match-key strategy.
6. Migration number block reservation (coordinate with WIP migrations).
