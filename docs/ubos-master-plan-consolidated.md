# UBOS — Consolidated Master Plan

**Source A (authoritative blueprint):** Admin's *Universal Business Operating System* plan — 8 elements, 15 domains, 5 universal capabilities, role-based workspaces.
**Source B:** `docs/platform-architecture-and-roadmap.md` (kernel-first strategy, transformation thesis).
**Source C:** `docs/phase-0-foundation-plan.md` (invariants, tenancy, audit, events).
**Source D:** `docs/audit-controls-catalog.md` (controls, SoD, WF work items).
**Mode:** Planning only — no build.

---

## 1. Verdict

The admin plan's framing is **correct and should be adopted**:
- The **8 elements** (People, Structures, Activities, Resources, Relationships, Rules, Objectives, Evidence) are a better conceptual model than "modules".
- The **5 universal capabilities** are the kernel — they match, and improve on, the "Everything is a Case" thesis.
- The **15 domains** are a complete, realistic map of a living company, including the functions traditional ERPs ignore (reception, correspondence, meetings, decisions).
- **Role-based workspaces** are the right UX inversion.

**One structural correction:** the admin plan's "Phase 1" merges the *foundation invariants* and the *universal core* into a single phase. That is too large and delays any proof of value. We insert a **Phase 0 — Foundation** (the invariants: tenancy, identity, audit, events, boundaries) and split the admin's core into **Phase 1A/1B/1C**. Everything else in the admin plan is preserved.

**One gap to close:** the admin plan does not explicitly unify **parties** (customer/supplier/visitor/employee/contact). Domains 03, 08, 09, 11 all need one identity model. Add a Party workstream to Phase 0/1A.

---

## 2. What we adopt verbatim

- 8 organizational elements as the platform ontology.
- 15 business domains as the release map.
- 5 universal capabilities as the shared kernel.
- Digital Organization Model (organizations → legal entities → branches → departments → positions → assignments → delegated authority).
- Event bus with `GoodsReceived`-style cross-domain triggers.
- Multi-tenant fields: `organization_id` (+ `legal_entity_id`, `branch_id`, `department_id` where applicable), defaulting existing installs to 1.
- The three verification scenarios (startup→enterprise, end-to-end computer purchase, meeting-decision tracking).

---

## 3. Critical review — strengths, gaps, conflicts

| # | Finding | Type | Recommendation |
|---|---------|------|----------------|
| 1 | "Phase 1" bundles foundation + all 5 capabilities + 8 elements | Risk | Insert Phase 0; split core into 1A/1B/1C |
| 2 | No unified Party model across customer/supplier/visitor/employee | Gap | Add `parties` + `party_roles` in Phase 0/1A |
| 3 | New `audit_logs` table proposed, but `ospos_audit_log` already exists | Conflict | **Extend/replace** existing `audit_log`; do not run two audit stores |
| 4 | `domain_events` vs our `outbox` naming | Conflict | One store, one name: transactional **outbox** publishing `domain_events` |
| 5 | "Every core table carries `organization_id`" but no enforcement mechanism | Gap | Central tenant scoping in base repository + isolation tests + rollout flags |
| 6 | `approval_limit` as a column on assignments | Risk | Keep as display/derived; enforce via `approval_policies` (data-driven, auditable) |
| 7 | Configurability/industry templates not explicit | Gap | Add config substrate (module registry, templates, custom fields) to Phase 1 |
| 8 | Workspaces deferred to Phase 6 | Risk | Ship **minimal** role workspaces in Phase 2 (reception/service desk) so UX thesis is proven early |
| 9 | No security/observability/CI-gate workstreams | Gap | Cross-cutting workstreams from Phase 0 onward |
| 10 | No retention/PII/legal-hold model | Gap | Fold into Document Control + Audit capabilities |
| 11 | No durations, staffing, or phase exit gates | Gap | Add gates + indicative timeline (below) |
| 12 | Migration timestamp `20261201000000` may collide with WIP migrations | Risk | Coordinate numbering; keep forward-only, tested |
| 13 | "Scales without changing software" needs precision | Risk | Say "config-first; domain logic may require code" — avoid overpromising |
| 14 | Existing GL/sales/inventory/payroll mapping not concrete | Gap | Add strangler mapping: existing tables → Domains 07/08/09/10, wrapped via case links |
| 15 | Intercompany/consolidation only implicit in `legal_entities` | Gap | Explicit intercompany + elimination work in Phase 5 |

---

## 4. The 8 elements → capabilities → tables (ontology map)

| Element | Meaning | Primary kernel tables | Capability |
|---|---|---|---|
| People | who acts / is affected | `parties`, `party_roles`, `employees`, `employee_assignments` | Identity + Request |
| Structures | how the company is organized | `organizations`, `legal_entities`, `branches`, `departments`, `sections`, `positions` | Identity |
| Activities | units of work | `universal_requests`, `tasks`, `service_tickets`, `work_orders` | Request + Task |
| Resources | things consumed/owned | items (legacy), `assets`, `facilities`, budgets, equipment | Domain |
| Relationships | links between parties/work | `party_roles`, `case_links`, `document_links`, contracts | Request + Document |
| Rules | how work must flow / who may act | `approval_workflows`, `approval_steps`, `approval_policies`, `delegated_authorities` | Workflow |
| Objectives | what success looks like | OKRs/KPIs, departmental targets, SLAs | Strategy/BI |
| Evidence | immutable proof | `documents`, `audit_log`, `domain_events`/outbox, `approval_records` | Document + Audit |

---

## 5. Revised phase model (0–6) with mapping

| UBOS phase | Admin phase | Our numbering | Purpose | Exit gate |
|---|---|---|---|---|
| **Phase 0** | (new) | Foundation | Invariants: tenancy, identity, party, audit, events, boundaries | Isolation + audit + event tests green |
| **Phase 1A** | Phase 1 | Universal Core — Organization | Org model, authority, departments, assignments | Org + assignments usable via API |
| **Phase 1B** | Phase 1 | Universal Core — Request/Workflow/Task/Document | 5 capabilities operational | One cross-dept request approved end-to-end, fully audited |
| **Phase 1C** | Phase 1 | Universal Core — Event bus + config | Outbox, projections seed, module registry, templates | Replay rebuilds projection; module toggled by config |
| **Phase 2** | Phase 2 | Front Office & Governance Ops | Reception, service desk, correspondence, meetings/decisions + minimal workspaces | Reception→ticket→decision→task→docs workflow live |
| **Phase 3** | Phase 3 | Resource Lifecycle | Procurement, inventory, assets, facilities, maintenance | Request→approval→PO→receive→asset→issue flow live |
| **Phase 4** | Phase 4 | People, Projects, Compliance | HR lifecycle, projects/operations, legal/risk/compliance | Leave→approval→payroll; project cost tracked |
| **Phase 5** | Phase 5 | Strategy, BI & Enterprise | OKRs/KPIs, consolidated BI, multi-entity/intercompany | Group consolidation + executive dashboard |
| **Phase 6** | Phase 6 | Full Workspaces & Portals | All role workspaces, customer/supplier portals | Every role works from a workspace, not raw modules |

> Note: minimal workspaces (Reception, Service Desk, Approver inbox) ship in **Phase 2**, not Phase 6 — the UX thesis must be proven early; Phase 6 completes the set.

---

## 6. Phase 0 — Foundation (condensed; see `phase-0-foundation-plan.md` for full detail)

**Invariants:** organizational identity · attribution · transaction context · event-driven changes · tamper-evident audit · tenant isolation · configuration-as-data · module boundaries · policy-driven authorization · observability.

**Workstreams:** Organization & tenant context · Identity/SoD/limits · Audit (hash-chained) · Event outbox · Party unification · Kernel skeleton/ADRs · API foundation · Config substrate · Observability · Security/compliance · Testing/CI gates · Docs/governance.

**Exit gate:** proven tenant isolation; append-only hash-chained audit with full write coverage; ordered idempotent outbox with replay; SoD/limits enforced; party backfilled; API + OpenAPI; CI gates required.

---

## 7. Phase 1 — Universal Core (refined)

### Phase 1A — Organization & authority
- `organizations`, `legal_entities` (parent_entity_id), `branches` (↔ stock_locations), `departments`/`sections` (tree, head_employee_id), `positions`, `employee_assignments` (multiple roles, acting/temporary, manager, approval scope), `delegated_authorities` (scope, validity).
- **Accept:** provision org → entity → branch → departments → positions → assignments; acting authority resolves correctly.

### Phase 1B — The five universal capabilities
1. **Universal Request Engine** — `universal_requests` (any actor → any department, type, status, priority, `payload_json`, gap-free reference), `case_links` to any domain record.
2. **Configurable Workflow & Approvals** — `approval_workflows`, `approval_steps`, `approval_policies` (amount ranges, required role/position, count), `approval_records` (immutable), SoD enforcement.
3. **Task, Deadline & Decision Engine** — `tasks` (polymorphic source, owner, due, status), SLA timers, escalations, decision→task auto-creation.
4. **Document Control & Evidence** — `documents` (versioning, classification, retention class, legal hold), `document_links` polymorphic.
5. **Audit Trail & Accountability** — extends Phase 0 audit across requests/approvals/tasks/docs.
- **Accept:** a request requiring 2 approvers with an amount threshold routes, enforces SoD, records immutable approvals, creates tasks with deadlines, attaches documents, and is fully traceable.

### Phase 1C — Event bus & configuration
- Transactional outbox + worker; event catalogue (`RequestSubmitted`, `ApprovalGranted`, `TaskCompleted`, `DecisionIssued`, …); projection seed.
- Module registry, feature flags, industry templates (seed data), custom fields.
- **Accept:** events replay to rebuild a projection; a module and a custom field are enabled without deploying code.

---

## 8. Phases 2–6 — refinements to the admin plan

**Phase 2 (Front Office & Governance Ops)**
- Reception (`visitors`, `visitor_visits`, `appointments`, `front_desk_calls`), correspondence (`incoming_mail`, `outgoing_mail`, `internal_memos`), meetings/decisions (`meetings`, `meeting_attendees`, `meeting_minutes`, `decisions`), service desk/incidents (`service_tickets` with SLA/escalation).
- **Ship minimal workspaces now:** Receptionist, Service Desk, Approver inbox, Manager.
- **Accept:** the visitor→complaint→refund-style workflow runs end-to-end with decisions auto-creating tracked tasks.

**Phase 3 (Resource Lifecycle)**
- Procurement (`purchase_requisitions`, `rfqs`, `purchase_orders` — integrate existing POs, `supplier_contracts`), inventory (reuse existing), assets (`assets`, `asset_allocations`), facilities (`facilities`, `maintenance_work_orders`).
- **Event wiring:** `GoodsReceived` → inventory + payable/accrual + asset registration (capitalization threshold).
- **Accept:** employee request → approval → PO → receipt → asset → issuance, one audit trail.

**Phase 4 (People, Projects, Compliance)**
- HR lifecycle via Universal Requests (leave, onboarding/offboarding, appraisal, disciplinary), payroll integration; projects/milestones/time/cost; legal/risk/compliance (`legal_cases`, `licenses_permits` with expiry alerts, `risk_register`, `inspections`, `compliance_audits`).
- **Accept:** leave request flows to payroll; expiring permit raises alert + task.

**Phase 5 (Strategy, BI & Enterprise)**
- OKRs/KPIs, departmental targets, consolidated multi-entity dashboards, cash-flow, variance/bottleneck analytics; intercompany + eliminations.
- **Accept:** group of entities consolidates; exec dashboard drills to source.

**Phase 6 (Full Workspaces & Portals)**
- Complete role workspaces + customer/supplier/employee portals.
- **Accept:** every role operates from a workspace; external parties self-serve within scope.

---

## 9. Naming & schema conflict resolutions (decide before building)

| Item | Decision |
|------|----------|
| Audit store | **Extend existing `ospos_audit_log`** (add org/session/terminal/request/seq/hash). Do **not** create `audit_logs`. |
| Event store | One transactional **`outbox`** that publishes **domain events**. Not two tables. |
| Party | `parties` + `party_roles`; backfill legacy people/customers/suppliers/employees with stable `party_id`. |
| Approval limits | Policy tables (`approval_policies`), not a mutable column. |
| Reference numbers | Reuse the atomic `DocumentSequence` service (already implemented for U-01). |
| Existing finance/inventory | Wrap as Domains 07/10 via `case_links`; do not rebuild GL/sales/inventory. |

---

## 10. Cross-cutting workstreams (apply to every phase)

- **Security & compliance:** MFA, secrets management, SCA/SBOM, headers/CSP, PII classification/masking, DSAR/retention/legal hold.
- **Observability:** structured logs (no PII), metrics, tracing, health checks, alerting.
- **Configurability:** module registry, feature flags, industry templates, custom fields, workflow/case-type definitions as data.
- **Testing & CI gates:** tenant isolation, audit completeness/tamper, SoD/limits, outbox replay/idempotency, migration safety, module-boundary check, golden-path trace.
- **Documentation & governance:** ADRs, data dictionary, runbooks, RACI, onboarding.

---

## 11. Traceability: admin plan → foundation work items

| Admin area | Mapped work |
|---|---|
| Organizations/entities/branches/departments/positions/assignments | F0-03, F0-04 |
| Multi-tenant isolation | F0-05, F0-06, F0-07 |
| Roles/authority/SoD/limits | F0-08, F0-09, F0-10, F0-11 |
| Audit trail | F0-12, F0-13, F0-14, F0-15, F0-16 |
| Domain event bus | F0-17, F0-18, F0-19 |
| Party (added) | F0-20, F0-21 |
| Universal requests/workflow/tasks/documents | Phase 1B (new IDs UB-1B-xx) |
| Config/templates | F0-25, F0-26, F0-27 |
| API | F0-22, F0-23, F0-24 |
| Security/observability | F0-28, F0-30 |
| CI gates / golden path | F0-31, F0-32 |

---

## 12. Timeline & staffing (bigger frame, indicative)

- **Phase 0:** 8–12 weeks.
- **Phase 1A/1B/1C:** 12–18 weeks.
- **Phase 2:** 10–14 weeks.
- **Phase 3:** 12–16 weeks.
- **Phase 4:** 12–16 weeks.
- **Phase 5:** 10–14 weeks.
- **Phase 6:** ongoing.

**Realistic path to full "C": ~18–24 months** with a stable core team (1 architect, 2–3 backend, 1–2 frontend, 1 QA, 1 domain analyst; + DevOps/SRE/security later). Value ships every phase; Phase 2 is the first visible "this is a real company platform" milestone.

---

## 13. Verification plan upgrade

**Automated (per phase):**
- `composer test` plus dedicated suites: tenant isolation, approval threshold routing, delegation/acting authority, SoD, cross-domain event triggers, audit completeness, outbox replay.
- Golden-path trace test per phase.

**Manual (acceptance):**
1. **Startup→Enterprise:** 1-location company → add subsidiary, branch, departments, workspace — no data migration.
2. **End-to-end computer purchase:** 9-step Employee Request → IT spec → RFQ/PO → budget check → receiving → asset registration → issuance, single audit trail.
3. **Meeting decision tracking:** record decision → auto tasks with owners/deadlines → executive dashboard.

**CI gates are mandatory to merge**, not advisory.

---

## 14. Decisions required before build

1. Tenancy topology: shared schema + `org_id` (recommended) vs DB-per-tenant.
2. Audit storage: same DB (extend `audit_log`) vs separate append-only archive.
3. Outbox worker: Redis-backed vs DB polling.
4. API auth: opaque tokens now vs OIDC immediately.
5. Party backfill match strategy (deterministic keys).
6. First industry template (flagship) for Phase 2/3.
7. Protected kernel capacity so domains do not starve the foundation.
8. Migration numbering coordination with in-flight WIP migrations.

---

## 15. Updated risk register

| Risk | Mitigation |
|---|---|
| "Phase 1" too big → 4+ months before value | Phase 0 + 1A/1B/1C split; ship vertical proof in Phase 2 |
| Two audit/event stores diverge | Extend existing `audit_log`; single `outbox` |
| Tenant retrofit breaks legacy | Central scoping, rollout flags, isolation tests |
| Party duplicates across domains | Deterministic match + reconciliation + dual-read |
| Overpromise "no code changes" | Config-first messaging; code where warranted |
| Workspaces too late | Minimal workspaces in Phase 2 |
| SoD/limits block operations | Configurable policies, dry-run, break-glass with audit |
| Scope creep across 15 domains | Phase exit gates; one reference workflow per phase |

---

*This consolidation adopts the admin's UBOS vision as the master blueprint, inserts the missing foundation phase, resolves the audit/event/party conflicts, and sequences delivery so value is proven continuously rather than at the end. Planning only — no implementation included.*
