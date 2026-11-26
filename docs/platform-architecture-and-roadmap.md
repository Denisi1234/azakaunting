# Company Operating Platform (COP) — Architecture & Build Roadmap

**Program name:** Company Operating Platform (COP)
**Base:** Extension of the OSPOS codebase (CodeIgniter 4, PHP 8.2+, MySQL)
**Positioning:** A configurable digital representation of how a company actually operates — front desk to CEO — not a collection of hardcoded department modules.
**Companion docs:** `docs/audit-controls-catalog.md` (controls, SoD, audit, work items WF-###)

---

## 1. Vision and scope decision

Three possible horizons were described:

- **A — Company administration:** reception, employees, departments, meetings, documents, tickets, approvals.
- **B — Complete business operations:** A + sales, purchasing, inventory, projects, services, transactions.
- **C — Complete enterprise ecosystem:** B + multi-entity/subsidiaries, governance, BI, external integrations.

**Recommendation:** adopt **C as the north star**, but build and ship in the order **A → B → C**. C is not a phase you jump to; it is what falls out for free *if the kernel is built correctly*. Chasing C directly without a kernel is how ERPs die.

The decision to lock in now: **we are building a platform, not an app.** Every feature must answer "does this belong in the kernel, in a vertical module, or in configuration?" If it can be configuration, it must not be code.

---

## 2. Core thesis: "Everything is a Case"

The unifying abstraction that makes seven departments one system is **the Activity/Case**, backed by a **workflow engine** and an **event-sourced timeline**.

A "case" is any unit of work that moves between people:

- a visitor arriving at reception,
- a customer complaint,
- a leave request,
- a purchase requisition,
- a maintenance ticket,
- a refund request,
- a document to be dispatched,
- an onboarding task.

They differ only by **type**, **fields**, **workflow**, **parties**, and **SLA** — not by architecture. Build the case engine once; every department reuses it.

> Rule: departments do not get their own bespoke workflow code. They get a *case type* + *workflow definition* + *configuration*.

Financial and inventory **transactions** (invoice, payment, stock movement, journal entry) stay as strongly-typed domain records, but they are *linked* to cases and emit the same domain events.

---

## 3. Architecture — layered, modular monolith

Do **not** start with microservices. OSPOS is a CI4 monolith; the winning move is a **modular monolith with enforced boundaries** and an event bus. Extract services later only where scale demands.

```
┌───────────────────────────────────────────────────────────────┐
│ Presentation: ops console · cashier/register · self-service   │
│               portal · mobile · dashboards                     │
├───────────────────────────────────────────────────────────────┤
│ Application/API: REST/JSON controllers → application services  │
├───────────────────────────────────────────────────────────────┤
│ Vertical modules: FrontOffice · HR · Procurement · Finance ·   │
│                   Inventory · Projects · Maintenance · Sales   │
├───────────────────────────────────────────────────────────────┤
│ PLATFORM KERNEL (shared by all verticals)                      │
│  Org & Identity · Party · Activity/Case · Workflow/Approval ·  │
│  Document/Records · Notification · Audit · Event Bus ·         │
│  Config/Module Registry · Custom Fields · Reporting projections│
├───────────────────────────────────────────────────────────────┤
│ Data: MySQL 8 (OLTP) · outbox/events · object storage · cache  │
└───────────────────────────────────────────────────────────────┘
```

**Dependency rule:** verticals depend on the kernel; the kernel never depends on verticals. Communication between verticals is via **domain events**, not direct calls.

### 3.1 Platform kernel components

| Kernel module | Responsibility |
|---|---|
| **Organization** | Organizations, legal entities, branches, departments (tree), positions, reporting lines, employee assignments |
| **Identity & Access** | Users, employees, roles, permissions, SoD, MFA, SSO |
| **Party** | Unified person/org, roles (customer/supplier/visitor/employee/contact) |
| **Activity / Case** | Generic work item, type registry, timeline, tasks, assignments, SLA |
| **Workflow / Approval** | Definitions, steps, transitions, policies (thresholds/roles), instances, approvals |
| **Documents / Records** | Files, versions, links to any entity, correspondence, retention |
| **Notification** | In-app, email, SMS, webhooks; templated |
| **Audit** | Append-only, tamper-evident, before/after, actor/session |
| **Event Bus** | Domain events + transactional outbox; consumers/projections |
| **Config** | Module registry, industry templates, feature flags, custom fields |
| **Reporting** | Read-model projections, KPIs, dashboards, scheduled reports |

### 3.2 Event-driven backbone

- Every state change emits a **domain event** (`CaseCreated`, `CaseAssigned`, `ApprovalGranted`, `InvoicePosted`, `StockMoved`).
- Persist events to an **outbox table** in the same DB transaction as the state change; a worker publishes them.
- Consumers update read models (dashboards), send notifications, post to GL, call external systems.
- This gives audit, integrations, analytics, and decoupling **for free**, and makes the audit catalogue's "everything is logged" requirement structural rather than bolted on.

---

## 4. Domain model (kernel)

### 4.1 Organization & people

```
organizations(id, name, industry, settings_json)
legal_entities(id, org_id, name, tax_id, base_currency)
branches(id, org_id, name, address, timezone)
departments(id, org_id, parent_id, name, code, kind)
positions(id, org_id, name, level)
employees(id, org_id, person_id, employee_no, status)
employee_assignments(id, employee_id, department_id, position_id, manager_id, effective_from, effective_to)
```

- Departments form a **tree** with no fixed vocabulary (`kind` is free text). Industry templates seed a starter tree; companies can add/edit/remove.
- Reporting hierarchy lives in `employee_assignments.manager_id` (dotted lines supported via multiple assignments).

### 4.2 Party (unifies today's `people`/`customers`/`suppliers`/`employees`)

```
parties(id, org_id, kind[person|org], display_name, ...)
party_roles(id, party_id, role[customer|supplier|visitor|employee|contact], ...)
```

Keep existing tables during migration; backfill into `party` and link via `party_id` on legacy rows. New features use `party`.

### 4.3 Activity / Case (the heart)

```
case_types(id, org_id, code, name, default_workflow_id, sla_minutes, config_json)
cases(id, org_id, case_type_id, reference, subject_party_id, origin, department_id,
      assignee_id, status, priority, opened_at, due_at, closed_at, parent_case_id, metadata_json)
case_events(id, case_id, event_type, actor_id, payload_json, created_at)   -- append-only timeline
case_tasks(id, case_id, title, assignee_id, due_at, status)
case_links(id, case_id, linked_type, linked_id)                              -- link to invoice, PO, employee, document...
```

- **`reference`** is a gap-free per-org/per-type number (reuse the `DocumentSequence` service built for U-01).
- `origin` ∈ reception, customer, supplier, internal, system, email, api.
- `status` is driven by the workflow instance, not free-set.
- Custom fields per `case_type` handled by `custom_fields`/`custom_field_values` (or a validated JSON schema in `metadata_json` initially).

### 4.4 Workflow & approval engine

```
workflow_definitions(id, org_id, code, name, version, status)
workflow_steps(id, workflow_id, seq, kind[task|approval|notification|automation], config_json)
workflow_transitions(id, workflow_id, from_step, to_step, condition_json)
workflow_instances(id, workflow_id, case_id, current_step_id, status, started_at, ended_at)
approval_policies(id, org_id, case_type_id, min_amount, max_amount, required_role, required_count)
approvals(id, instance_id, step_id, approver_id, decision, decided_at, comment)
```

- Approval limits are **data**, not `if` statements — satisfies audit control U-07 and SoD U-06.
- The engine enforces legal transitions (U-02) and blocks same-actor self-approval (SoD).
- Visual **workflow builder** writes these tables; no code per process.

### 4.5 Documents, communication, visits, services

```
documents(id, org_id, title, storage_key, mime, size, version, retention_class)
document_links(id, document_id, linked_type, linked_id)
correspondence(id, org_id, direction[in|out], from_party_id, to_party_id, subject, status, case_id)
visits(id, org_id, party_id, host_employee_id, purpose, badge_no, checked_in_at, checked_out_at, case_id)
service_catalog(id, org_id, code, name, description, owner_department_id, sla_minutes)
```

`visits` and `service_catalog` are what conventional accounting ERPs miss; they make A ("complete administration") real.

---

## 5. Configurability — how one system serves every industry

The platform ships **industry templates** that are just seeded configuration, not forks:

- Hospital: departments (Reception, OPD, Lab, Pharmacy), case types (patient registration, lab request, prescription), workflows.
- Construction: Projects, Engineering, Site, Equipment, Procurement; case types (site inspection, variation request, equipment request).
- Hotel: Reservations, Front desk, Housekeeping, F&B; case types (guest request, maintenance).
- Manufacturing: Production, QA, Maintenance, Warehouse; case types (quality incident, work order).
- Consultancy: Clients, Projects, Timesheets, Billing; case types (engagement request, deliverable review).

Onboarding flow: **register org → choose industry → seed departments/case types/workflows/modules → assign employees → activate modules**. Companies can create departments and case types you never anticipated.

**Module registry & feature flags** enable per-org activation. **Custom fields** avoid schema changes for customer-specific data. **Custom case types + workflows** mean most new "features" are configuration, not releases.

---

## 6. Multi-tenancy & organization scale

- **Phase 1: shared DB, `org_id` on every table**, enforced by a global scoping layer in the data access base model. Ship this from day one — retrofitting tenancy later is brutal.
- Legal entities/branches are *within* an org; consolidation (Dimension C) aggregates entities under one org or a group.
- Later option: DB-per-tenant for large customers, behind the same repository interface.
- Entity/store/warehouse/cost-center dimensions carry through to finance, inventory, and reporting.

---

## 7. Reference workflow (proves the whole thesis)

**Walk-in customer complaint → refund**, the example from the vision, end-to-end:

1. **Reception** creates a `visit` + a `case` of type `complaint` (origin=reception, subject party, host). → `CaseCreated` event.
2. Kernel assigns to **Customer Service** department via workflow step; SLA timer starts.
3. CS **investigates** → adds `case_events`, creates a linked `case_task`, escalates to responsible department.
4. Responsible dept **resolves** and requests a **refund** → creates a `refund_request` case (or sub-case) linked to the original.
5. **Finance** validates; **Management** approves via `approvals` using `approval_policies` (amount thresholds) — SoD enforced.
6. Finance posts refund to **AR/GL** (transaction module) and links it to the case.
7. CS **communicates** resolution (notification + correspondence), closes the case.
8. **Dashboard** shows: complaints open/closed, by department, SLA breach, resolution time, financial impact.

Seven functions, **one workflow, one audit trail, zero bespoke systems.**

---

## 8. Build strategy

1. **Modular monolith**, CI4, with namespace boundaries per module (`app/Modules/FrontOffice/...`).
2. **API-first:** UI calls application services/REST; enables portal, mobile, integrations.
3. **Vertical slices:** every increment delivers a thin end-to-end slice (schema → service → API → UI → test → audit), never a horizontal "all models, no UI" layer.
4. **Event + outbox** from the first transaction.
5. **Configuration over code** for anything a customer could reasonably want different.
6. **Audit & SoD in the kernel**, not per feature (see `audit-controls-catalog.md` — implement WF-01..08 early).
7. **ADRs** (architecture decision records) for every kernel decision.
8. **Testing:** kernel has unit + integration + concurrency tests; each vertical has an end-to-end reference test.

---

## 9. Roadmap (phased, each phase independently shippable)

> Estimates assume a small core team (see §10). Durations are indicative, not commitments.

### Phase 0 — Foundation & guardrails (6–10 weeks)
- Tenant scoping base model (`org_id` everywhere it matters), seed one default org.
- Module directory structure + boundaries + ADR template.
- Event bus + transactional outbox + worker.
- Audit log wired to all writes, append-only + hash-chain (WF-01, WF-02).
- Party abstraction + backfill from people/customers/suppliers/employees.
- REST API skeleton + auth (tokens), OpenAPI spec.
- CI/CD, migrations discipline, observability (logs/metrics).
- **Accept:** a trivial case can be created via API, emits an event, and produces a complete audit row.

### Phase 1 — Platform kernel (10–14 weeks)
- Organization: orgs, entities, branches, department tree, positions, assignments.
- Activity/Case: types, cases, timeline, tasks, links, SLA, gap-free references.
- Workflow/Approval engine + policies + SoD guards (WF-07, WF-08, U-02).
- Document store + links + retention classes.
- Notifications (in-app + email adapter).
- Custom fields + module registry + industry template seeding.
- Admin UI: org builder, case-type builder, workflow builder.
- **Accept:** define a new case type + workflow entirely through UI, route it through 3 steps and 2 approvals, fully audited.

### Phase 2 — Reference vertical: Front Office (8–12 weeks)
- Reception & visitor management, appointments, service catalog.
- Ticketing/complaints/help desk.
- Document receiving/dispatch, correspondence.
- CRM-lite over parties.
- End-to-end reference workflow (§7) + manager dashboard.
- **Accept:** the walk-in→ticket→refund→resolution workflow runs fully in-product with SLA + audit + dashboard.

### Phase 3 — Back-office verticals reusing the kernel (10–14 weeks)
- HR requests: leave, onboarding/offboarding, disciplinary, appraisals (kernel-driven).
- Procurement requisitions → approval → PO (integrate existing `PurchaseOrders`).
- Maintenance requests (FM), fleet requests.
- Meeting/board-secretariat management; policy/contract administration.
- **Accept:** at least three new verticals ship with **no new workflow code**, only config + thin UI.

### Phase 4 — Finance & commerce integration (12–16 weeks)
- Link cases/approvals to AR/AP/refunds and GL posting (sub-ledger→GL, WF-25).
- Budget checks in approvals (WF-13).
- Harden accounting close, reconciliation, tax/fiscalization (WF-16, WF-24, WF-36, WF-37, WF-38).
- **Accept:** approved refund flows to GL automatically; sub-ledger ties to control accounts.

### Phase 5 — Intelligence & control (ongoing)
- KPI/SLA dashboards, cross-department analytics, audit analytics, risk/compliance dashboards.
- Scheduled reporting, drill-down to source case/transaction.
- **Accept:** every KPI traces to source records; report access is logged.

### Phase 6 — Enterprise ecosystem (ongoing, C)
- Multi-entity consolidation, intercompany, group reporting (WF-56..59).
- SSO/IdP federation, group RBAC/SoD.
- External integrations/EDI, partner portal, marketplace of industry templates.
- **Accept:** a group of entities consolidates and is governed from one console.

---

## 10. Team & operating model

- 1 platform architect (kernel ownership, ADRs).
- 2–3 backend engineers (kernel + verticals).
- 1–2 frontend engineers (ops console, builders).
- 1 QA/automation engineer.
- 1 product/domain analyst (workflow modeling with real businesses).
- Later: DevOps/SRE, security/compliance.

Cadence: 2-week vertical slices; kernel changes gated by ADR + tests; every slice includes audit + permissions + tests + docs.

---

## 11. Technology choices (pragmatic)

- **Stay on CodeIgniter 4 / MySQL 8** to leverage existing OSPOS assets (sales, inventory, GL, payroll, purchasing). Do not rewrite the framework.
- **Redis** for cache + queue; **S3-compatible** object storage for documents.
- **OpenAPI** for the API; token auth; later OAuth2/OIDC.
- **Optional** full-text search (Meilisearch/OpenSearch) for documents/cases.
- **Observability**: structured logs, metrics, tracing; alerting from day one.

If the kernel could be started fresh with no legacy, a more modular framework might be chosen — but reuse of OSPOS's finance/inventory is worth more than framework purity. The kernel is framework-agnostic in design, so extraction remains possible.

---

## 12. Non-functional requirements (design-in, not retrofit)

- **Tenant isolation** — every query scoped; automated isolation tests.
- **Audit & immutability** — append-only, hash-chained; posted transactions reversed, never edited.
- **Availability** — target 99.9%; offline-first for POS lanes (WF-30).
- **Security** — MFA, least privilege, secrets management, SAST/SCA, penetration testing.
- **Privacy** — PII classification, masking, DSAR, retention schedules (WF-39).
- **Performance** — case list/dashboard p95 targets; read-model projections for heavy reports.
- **Extensibility** — new case type/workflow/department via config, no release.

---

## 13. Top risks & mitigations

| Risk | Mitigation |
|---|---|
| Scope explosion ("build every department") | Kernel-first; one reference vertical; config for the rest |
| Tenancy retrofitted late | `org_id` from Phase 0 |
| Workflow engine becomes bespoke spaghetti | Data-driven definitions; test matrix; no per-process code |
| Departments hardcoded per industry | Industry templates = seed data, not forks |
| Audit/SoD bolted on later | Kernel features; implement WF-01..08 in Phase 0 |
| Performance collapse on dashboards | Event-driven read models; no heavy joins on OLTP |
| Customization requests become forks | Custom fields + custom case types + workflow builder |
| Team drowns in breadth | Vertical slices with explicit acceptance criteria |

---

## 14. Anti-goals (explicitly do NOT do these)

- Do **not** build all departments before proving one connected workflow.
- Do **not** hardcode department lists; departments are data.
- Do **not** give each workflow its own code path; use the engine.
- Do **not** microservice the kernel early.
- Do **not** fork the product per industry; ship templates.
- Do **not** couple UI directly to DB tables; go through services/API.
- Do **not** defer audit, tenancy, or SoD.

---

## 15. MVP definition & success metrics

**MVP = Phase 0 + Phase 1 + Phase 2 reference workflow.**
A visitor/customer case can be: registered at reception → routed to a department → worked with a timeline → escalated → approved (SoD + limits) → linked to a finance action → resolved → visible on a manager dashboard — all fully audited, with the workflow and case type defined through the UI.

**Success metrics**
- Time to onboard a new industry template: **days, not a release cycle**.
- Time to add a new case type + workflow: **configuration only, no deploy**.
- Cross-department case resolution time and SLA compliance: measurable.
- Every action traceable to actor + timestamp + before/after.
- Sub-ledger reconciles to GL automatically.

---

## 16. Immediate next actions

1. Approve the kernel-first strategy and the reference workflow (Phase 2 slice).
2. Write ADRs: tenancy model, event/outbox, case abstraction, workflow representation.
3. Execute Phase 0 foundation (starting with tenant scoping + audit wiring WF-01/02, which are already partially built).
4. Draft the first industry template (choose the flagship: retail/hospital/construction) and model its case types.
5. Stand up the reference workflow schema + API contract in `app/Modules/Core/`.

*This document is the north star; the audit catalogue is the control backbone. Together they define what to build and how to prove it is trustworthy.*

---

## 17. Transformation strategy: from accounting system to company platform

This is the part most teams get wrong. The transformation is **not** "add HR, reception, and ticketing modules to a POS." It is a change of **center of gravity**.

### 17.1 The inversion (the one idea that defines the whole program)

Today OSPOS is **transaction-first**: the sale, purchase order, or journal entry is the atom of the system; people and departments are annotations (`employee_id`, `customer_id`). Accounting is the product.

A company operating platform is **work-first / actor-first**: the organization and the work moving through it are the atom; money and stock are **consequences** of that work. Accounting becomes one consumer — the "reality ledger" — not the center.

> **Transformation thesis:** *We are not adding departments to an accounting system. We are inverting the center so that the organization and its work become the system of record, and money and stock become its downstream ledger.*

### 17.2 The three planes (and where value lives)

| Plane | What it holds | Today | Target |
|---|---|---|---|
| **1. Organization** | orgs, entities, branches, departments, positions, employees, reporting lines, roles | thin (flat employees + module grants) | first-class, hierarchical, configurable |
| **2. Work / Activity** | visits, tickets, requests, approvals, tasks, SLAs, documents | scattered/absent | universal case + workflow engine |
| **3. Reality / Ledger** | sales, purchases, inventory, payments, GL, payroll, tax | the center | a **projection/consumer** of planes 1–2 |

Value in a real company lives in planes 1 and 2; plane 3 is consequence and control. OSPOS today is almost entirely plane 3.

### 17.3 The governing rule: "no transaction without context"

Every financial or inventory posting must carry:

1. **Actor** — the employee, in a department, in a position (not just a user id).
2. **Origin** — the activity/case that caused it, or an explicit system origin.
3. **Authorization** — who approved it and under which policy (threshold/role).

This single rule is what turns "accounting software" into "a company that keeps proper books." It also makes the audit catalogue's requirements (`docs/audit-controls-catalog.md`) structural instead of bolted on.

### 17.4 Strangler-fig migration (do NOT big-bang rewrite)

Keep the working POS, finance, inventory, and payroll running while the kernel grows around them.

1. **Org spine first** — add `org_id`, department, position, assignment; backfill from existing `employees`/`people`.
2. **Party unification** — backfill `people`/`customers`/`suppliers`/`employees` into `party` + `party_roles`; legacy rows keep a `party_id`.
3. **Kernel beside the monolith** — case engine, workflow, documents, notifications, audit, event bus.
4. **Wrap legacy documents as cases** — a purchase order, a credit note, a refund, a leave request becomes a case with a workflow and a `case_links` row. No rewrite of the financial tables; they gain context.
5. **Dual-write events** — legacy writes emit domain events; consumers build projections and notifications.
6. **GL as projection** — journal postings reference the originating case/event; sub-ledgers tie to control accounts.
7. **Retire legacy paths incrementally** — once a vertical runs on the kernel, remove its bespoke approval logic.

This means **the company never stops operating** during the transformation, and every quarter ships visible value.

### 17.5 What we keep vs. rewrite

| Keep (plane 3 — hard-won, wrap it) | Refactor (control & identity) | Add (planes 1–2) |
|---|---|---|
| Double-entry GL, sales, inventory, purchasing, payroll, tax | permissions → department/position-aware RBAC + SoD; employee master → org assignments; notifications → communication hub; controllers → application services; reporting → projections | org model, party, case engine, workflow/approval policies, documents, visits, service catalog, event bus |

Frameworks and finance/inventory logic stay. The **permission model, employee model, and control flow** are where the real rewrite happens.

### 17.6 The UX inversion (how users feel the change)

- From **"menus of modules"** → to **role-based workspaces**: receptionist sees visits/tickets; cashier sees register; HR sees requests; approver sees an **inbox of decisions**; CEO sees dashboards.
- From **"open a screen and enter a document"** → to **"my work queue"**: cases assigned to me, tasks due, approvals waiting, SLA at risk.
- A **unified inbox** (cases + tasks + approvals + notifications) becomes the front door for the whole company.
- Money screens remain, but they are reached *from* the work, not instead of it.

### 17.7 What "professional company" must mean (acceptance)

The transformation is real only when a single question can be answered from one system:

> *"Who did it, in which department, why, under which policy, what did it cost, and did it meet its SLA?"*

If that answer requires stitching three tools or reading free-text comments, the transformation is not done.

### 17.8 Transformation failure modes (guardrails)

- Turning the case engine into a limitless form-builder that can no longer enforce controls.
- Letting cases bypass the ledger (work without financial consequence) or the ledger bypass cases (postings without context).
- Hardcoding either departments **or** workflows — both must be data.
- Big-bang rewrite that freezes the business.
- Announcing "ERP" before one connected workflow proves the kernel.
- Duplicating approval logic per feature instead of one policy engine.

### 17.9 Transformation milestones (value every quarter)

- **Q1:** org spine + tenancy + audit/event backbone; "who did what" becomes answerable.
- **Q2:** party unification + case engine; two legacy documents wrapped as cases.
- **Q3:** workflow/approval policies + SoD; unified inbox.
- **Q4:** reference front-office workflow live end-to-end; manager dashboard.
- **Then:** back-office verticals by configuration, then GL-as-projection and industry templates.

The destination is not a bigger accounting package. It is an **operating system for the company**, where the books are a faithful output of how the company actually runs.
