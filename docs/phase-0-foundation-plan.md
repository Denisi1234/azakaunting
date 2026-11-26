# Phase 0 — Platform Foundation Plan

**Status:** Planning only (no build started)
**Program:** Company Operating Platform (COP)
**Companion docs:** `docs/platform-architecture-and-roadmap.md` (vision & phases), `docs/audit-controls-catalog.md` (controls & WF items)
**Purpose of this document:** Define — in a much bigger frame than "add `org_id` and an audit table" — the foundation on which the entire company platform stands, and the sequence to deliver it.

---

## 1. Reframing Phase 0

Phase 0 is **not** plumbing. It is where we set the **invariants** that decide whether the whole platform can be built without collapsing under its own weight. Every later feature (reception, tickets, HR, procurement, finance) will either honor these invariants or fight them forever.

Phase 0 delivers a *substrate*, not a feature. If we get the substrate right, verticals become configuration plus thin UI. If we get it wrong, every vertical re-implements identity, approval, audit, and tenancy — and the "monster" becomes unmaintainable.

> **Phase 0 goal:** establish the organizational operating substrate — identity, context, events, audit, boundaries, and configuration — so that every subsequent capability is a *consumer* of the platform, not a new silo.

---

## 2. The ten foundational invariants

These are the non-negotiables Phase 0 must make true. They are the real deliverable.

1. **Identity is organizational.** Every actor is an employee, in a department, in a position, with a role — never a bare user id or a flat permission grant.
2. **Every action is attributable.** Actor, session, terminal, request id, timestamp — for every state change.
3. **Every transaction has context.** Financial/inventory postings reference an originating activity (or explicit system origin) and an authorization.
4. **Every change is an event.** State changes emit domain events through a transactional outbox; consumers build read models and integrations.
5. **Every change is audited, append-only and tamper-evident.** Before/after, hash-chained, immutable, retained.
6. **Every query is tenant-scoped.** Data cannot leak across organizations; isolation is enforced centrally, not per query.
7. **Configuration is data.** Departments, case types, workflows, approvals, custom fields, module activation — no code per customer/industry.
8. **Modules respect boundaries.** Verticals depend on the kernel; the kernel depends on no vertical; cross-module communication is via events.
9. **Authorization is policy-driven.** Segregation of duties and monetary limits are enforced by one engine, not scattered `if` statements.
10. **The platform is observable and reproducible.** Structured logs, metrics, health checks, migrations, and tests prove the invariants continuously.

Each workstream below exists to make one or more of these true.

---

## 3. Phase 0 definition of done

Phase 0 is complete when, on a realistic dataset:

- A new organization can be provisioned, with a department tree, positions, and employees, in minutes.
- Every write via the application produces (a) an audit record and (b) a domain event, with actor + context.
- A sample transaction (e.g., an item edit and a purchase-order approval) can be traced end-to-end: actor → department → action → before/after → approval policy → event → audit.
- Cross-tenant access is impossible and proven by automated isolation tests.
- Every entity that matters is reachable through a versioned, authenticated API with a consistent error model.
- A new department/case-type/workflow can be added by configuration only.
- Authorization, SoD, and limits are enforced by the policy engine and covered by tests.
- CI gates block merges that violate invariants (isolation, audit completeness, migration safety, SoD).
- ADRs document every foundational decision.

---

## 4. Workstreams (the bigger frame)

Phase 0 is organized into **12 workstreams**, run partly in parallel, with hard dependencies.

### W1 — Organization & tenant context
**Makes invariant 1, 6 true.**
- Kernel entities: `organizations`, `legal_entities`, `branches`, `departments` (tree), `positions`, `employee_assignments`, `reporting_lines`.
- Request-scoped **OrganizationContext** (current org, entity, branch, department scope) resolved at bootstrap, injected into services and the data layer.
- Central **tenant scoping** in the base model/repository: every query automatically constrained; opt-in explicit cross-tenant for admin/reporting.
- Provisioning flow + default org backfill.
- **Accept:** isolation test suite proves no cross-org read/write; context is available everywhere and testable.

### W2 — Identity, access & segregation of duties
**Makes invariants 1, 9 true.**
- Employee identity ↔ user account; session carries org + assignments.
- RBAC (role → permission) **plus** ABAC hooks (department/position/ownership).
- **SoD engine** (creator ≠ approver ≠ payer ≠ reconciler) and **authorization limits** (value/discount/credit/refund thresholds) as data.
- MFA, session hardening, deprovisioning, access recertification.
- **Accept:** same-actor and over-limit actions are rejected server-side with tests; SoD matrix configurable.

### W3 — Audit, immutability & evidence
**Makes invariants 2, 5 true.**
- Extend `audit_log` with org/entity/actor/session/terminal/request + before/after + sequence + `prev_hash`/`hash`.
- **Append-only** enforcement (app layer + restricted DB privileges), **hash-chain** tamper evidence, periodic manifest/export.
- Coverage wired to all mutations via a shared model base/events — no write path bypasses it.
- Audit access is itself audited; reviewer role; retention classes + legal hold.
- **Accept:** audit completeness test walks sampled transactions; tampering is detectable; log cannot be edited via app.

### W4 — Event backbone & outbox
**Makes invariant 4 true.**
- Domain event catalogue (per module), event envelope (id, org, type, version, payload, actor, occurred_at, trace_id).
- **Transactional outbox** written in the same transaction as state changes.
- Worker/publisher with **idempotent** consumers and replay; dead-letter handling.
- Projection/read-model framework seed.
- **Accept:** an action produces exactly one ordered event stream; replay rebuilds a projection identically.

### W5 — Party unification
**Makes invariant 1, 3 true (subjects of work).**
- `parties` + `party_roles` (customer/supplier/visitor/employee/contact).
- Backfill from existing `people`/`customers`/`suppliers`/`employees`; dual-read during transition.
- Stable `party_id` referenced by new kernel entities.
- **Accept:** a visitor, customer, supplier, and employee resolve to one party model; no duplicate identity in new features.

### W6 — Kernel skeleton, module boundaries & ADRs
**Makes invariant 8 true.**
- `app/Modules/Core/...` kernel structure; vertical module directories.
- Enforced dependency direction (kernel ↛ vertical); static/dependency checks in CI.
- Thin controllers → application services → repositories; shared error/response model.
- ADR log for every foundational choice.
- **Accept:** a sample vertical slice consumes kernel APIs only; boundary check fails the build if violated.

### W7 — API-first foundation
**Makes invariants 6, 7, 10 true at the interface layer.**
- Token auth; versioned REST API (`/api/v1`); consistent error envelope; pagination/filtering/sorting conventions.
- Idempotency keys for mutating endpoints; rate limiting; request tracing.
- OpenAPI spec as the contract; generated/validated clients.
- **Accept:** every kernel entity is reachable via documented API; idempotent retries are safe.

### W8 — Configuration substrate
**Makes invariant 7 true.**
- Org settings, feature flags, module registry, industry templates (seed data).
- Custom fields scaffold (validation + storage strategy).
- Case-type/workflow definitions as data (foundation for Phase 1; not the full builder yet).
- **Accept:** activating a module and adding a custom field requires no deploy.

### W9 — Observability & operations
**Makes invariant 10 true.**
- Structured logging (no PII/secrets), metrics, tracing, health/readiness, admin diagnostics.
- Migration discipline: forward-only, tested, reversible where safe; data backfill jobs.
- Backup/restore proof (RPO/RTO), runbooks.
- **Accept:** a failure is diagnosable from logs/metrics/traces; restore drill evidence archived.

### W10 — Security & compliance baseline
- Secrets management (no secrets in repo/env committed), SCA/SBOM, patch SLA.
- Secure headers/CSP, input validation, rate limits, encryption for PII at rest.
- PII classification, masking in logs, retention schedule, DSAR scaffolding.
- **Accept:** baseline security checklist passes; no secrets/PII in logs; dependencies scanned in CI.

### W11 — Testing & quality gates
**Makes all invariants continuously true.**
- Test pyramid: unit (kernel), integration (DB), concurrency (races), isolation (tenancy), audit completeness, migration/backfill tests.
- CI gates: isolation test, audit coverage test, SoD test, migration safety, static analysis, CS-Fixer.
- Reference "golden path" test: one transaction traced across context → audit → event.
- **Accept:** gates are required to merge; golden-path test is green and stable.

### W12 — Documentation & governance
- ADRs, data dictionary, runbooks, RACI, onboarding guide, decision log.
- **Accept:** a new engineer can run the platform and understand the invariants from docs alone.

---

## 5. Work breakdown (planning IDs)

Estimates are **T-shirt sizes** for planning, not commitments. Dependencies noted.

| ID | Work item | WS | Size | Depends on |
|----|-----------|----|:----:|------------|
| F0-01 | ADR set: tenancy, event/outbox, audit, case abstraction, module boundaries | W6/W12 | M | — |
| F0-02 | Kernel module skeleton + dependency-boundary check in CI | W6 | S | F0-01 |
| F0-03 | `organizations`/`legal_entities`/`branches` schema + default-org backfill | W1 | M | F0-02 |
| F0-04 | Department tree, positions, employee assignments + reporting lines | W1 | M | F0-03 |
| F0-05 | OrganizationContext service + request bootstrap + session binding | W1 | M | F0-03 |
| F0-06 | Tenant scoping base model/repository + cross-tenant guard | W1 | L | F0-05 |
| F0-07 | Tenant isolation test suite (read/write, joins, reports) | W11/W1 | M | F0-06 |
| F0-08 | Identity: employee↔user, session org/assignments, MFA hook | W2 | M | F0-04 |
| F0-09 | RBAC + ABAC hooks (department/position/ownership) | W2 | L | F0-08 |
| F0-10 | SoD engine (policy data + enforcement points) | W2 | L | F0-09 |
| F0-11 | Authorization limits engine (value/discount/refund/credit) | W2 | M | F0-10 |
| F0-12 | Audit schema upgrade (actor/session/terminal/request/seq/hash) | W3 | M | F0-02 |
| F0-13 | Hash-chain append-only AuditLogger + restricted DB privileges | W3 | M | F0-12 |
| F0-14 | Audit coverage wiring via shared model base/events | W3 | L | F0-13 |
| F0-15 | Audit reviewer role, access-to-log auditing, retention/legal hold | W3 | M | F0-13 |
| F0-16 | Audit completeness + tamper-detection tests | W11/W3 | M | F0-14 |
| F0-17 | Domain event envelope + catalogue conventions | W4 | S | F0-01 |
| F0-18 | Transactional outbox + idempotent publisher/worker | W4 | L | F0-17 |
| F0-19 | Projection/read-model seed + replay test | W4 | M | F0-18 |
| F0-20 | `parties`/`party_roles` schema + backfill + dual-read | W5 | M | F0-03 |
| F0-21 | Party integration into new kernel refs | W5 | S | F0-20 |
| F0-22 | API auth (tokens) + error envelope + pagination conventions | W7 | M | F0-02 |
| F0-23 | Idempotency keys + rate limiting + request tracing | W7 | M | F0-22 |
| F0-24 | OpenAPI contract for kernel entities | W7/W12 | M | F0-22 |
| F0-25 | Org settings + feature flags + module registry | W8 | M | F0-03 |
| F0-26 | Industry template seeding format | W8 | S | F0-25 |
| F0-27 | Custom-fields scaffold (validation + storage) | W8 | M | F0-25 |
| F0-28 | Structured logging + metrics + tracing + health checks | W9 | M | F0-02 |
| F0-29 | Migration discipline + backfill job framework + restore drill | W9 | M | F0-03 |
| F0-30 | Security baseline: secrets, SCA/SBOM, headers, PII masking | W10 | M | F0-02 |
| F0-31 | CI gates: isolation, audit, SoD, migration, static analysis | W11 | M | F0-07, F0-16, F0-10 |
| F0-32 | Golden-path trace test (context→audit→event) | W11 | M | F0-05, F0-14, F0-18 |
| F0-33 | Docs: data dictionary, runbooks, onboarding, RACI | W12 | M | ongoing |

---

## 6. Kernel data model seed (Phase 0 slice)

Phase 0 introduces only the *minimum* kernel tables needed to prove invariants — not the full case/workflow engine (that is Phase 1).

```
organizations(id, name, industry, settings_json, status, created_at)
legal_entities(id, org_id, name, tax_id, base_currency, status)
branches(id, org_id, name, address, timezone, status)
departments(id, org_id, parent_id, name, code, kind, status)
positions(id, org_id, name, level, status)
employees(id, org_id, person_id, employee_no, status)
employee_assignments(id, employee_id, department_id, position_id, manager_id, effective_from, effective_to)
parties(id, org_id, kind, display_name, ...)
party_roles(id, party_id, role, status)
outbox(id, org_id, event_id, event_type, version, payload_json, occurred_at, published_at, attempts, status)
audit_log(..., org_id, session_id, terminal_id, request_id, seq, prev_hash, hash)
```

Case/workflow/document/visit tables are **designed** in Phase 0 but **created** in Phase 1.

---

## 7. Tenancy & migration strategy (the hard part)

Tenancy is the single highest-risk retrofit. Strategy:

1. **Add `org_id` nullable + backfill to default org** on all tenant-bearing tables (phased by module).
2. **Central scoping** in the base repository: if `org_id` present and context active → auto-`where org_id = ?`; block cross-tenant unless explicitly elevated.
3. **Dual-write window** for tables that must remain compatible with legacy controllers.
4. **Backfill jobs** are idempotent, resumable, and tested against realistic volumes.
5. **Isolation tests** run in CI for every module as it is onboarded.
6. **Rollout flag** per module flips reads/writes onto the scoped path; rollback flips back.

Never expose unscoped raw queries in new code; the base repository is the only sanctioned DB access for tenant data.

---

## 8. Audit & event detail (why they are separate but linked)

- **Audit** answers *"what changed, by whom, and can it be trusted?"* — immutable, hash-chained, human/legal evidence.
- **Events** answer *"what happened, so the rest of the platform can react?"* — ordered, replayable, integration-oriented.
- Both are written for significant state changes. Audit is the legal record; events drive projections and workflows.
- Every event carries the actor/session/request context, so an event can be correlated to its audit entry by `request_id`/`event_id`.
- Producers never publish directly; the outbox guarantees no event is lost when a transaction commits.

---

## 9. Identity & authorization detail

- **Authentication** establishes the session; **authorization** is evaluated per action using: permission + department + position + ownership + policy (limits/SoD).
- **SoD** is expressed as conflict rules over role/action pairs and enforced at transition boundaries (approve, pay, reconcile, post, close, grant access).
- **Limits** are threshold records (org, action, min/max, required role/count) evaluated by one engine.
- Every denial is logged (security event) and surfaced to the user with a policy reason.

---

## 10. API & contract detail

- `/api/v1/<resource>`; consistent envelope `{data, meta, errors}`; stable error codes.
- Token auth now; OIDC/OAuth2 later; scope tokens to org + permissions.
- Idempotency-Key required on mutating endpoints; replays return the original result.
- OpenAPI generated from contracts; breaking changes require a new version.

---

## 11. Testing strategy & CI gates (invariant defense)

| Gate | Proves |
|------|--------|
| Tenant isolation suite | Invariant 6 |
| Audit completeness + tamper detection | Invariants 2, 5 |
| SoD + limits suite | Invariant 9 |
| Event outbox ordering/replay/idempotency | Invariant 4 |
| Migration/backfill safety | Invariant 10 |
| Static boundary check (kernel ↛ vertical) | Invariant 8 |
| Golden-path trace test | Invariants 2, 3, 4 |
| Static analysis + CS-Fixer | Code quality |

Merges blocked unless gates pass; flaky tests quarantined and fixed, not ignored.

---

## 12. Timeline & staffing (indicative)

Assume a core team of 1 architect, 2–3 backend, 1–2 frontend, 1 QA, 1 product/domain analyst.

- **Sprint 0–1:** ADRs, kernel skeleton, org schema + context (F0-01..05).
- **Sprint 2–3:** tenant scoping + isolation tests; audit schema + hash-chain (F0-06,07,12,13).
- **Sprint 4–5:** audit coverage, event outbox, party backfill (F0-14,16,17,18,20).
- **Sprint 6–7:** RBAC/SoD/limits; API foundation; observability (F0-08..11,22..28).
- **Sprint 8+:** config substrate, security baseline, CI gates, golden path, docs (F0-25..33).

Indicative duration: **8–12 weeks** for a focused team; longer if run alongside vertical work. Every 2 weeks ships an invariant proven by tests.

---

## 13. Risk register

| Risk | Impact | Mitigation |
|------|--------|------------|
| Tenancy retrofit breaks legacy queries | High | Central scoping + per-module rollout flags + isolation tests |
| Audit coverage gaps (write paths bypass) | High | Shared model base + CI coverage test; no raw writes in new code |
| Event/outbox complexity derails delivery | Medium | Minimal envelope first; projections deferred; replay tested early |
| SoD/limits over-constrained, blocks operations | Medium | Configurable policies; dry-run mode; break-glass with audit |
| Party migration creates duplicate identities | Medium | Deterministic match keys + reconciliation report + dual-read |
| Kernel scope creep turns into Phase 1 | Medium | Explicit out-of-scope list; gate reviews |
| Performance regressions from scoping/joins | Medium | Indexing plan; projections; query budgets |
| Team bandwidth split across verticals | High | Protect kernel capacity; verticals only after invariants proven |

---

## 14. Exit gates (Phase 0 → Phase 1)

Phase 1 (case/workflow kernel) may begin only when:

1. Tenant isolation suite is green across onboarded tables.
2. Audit is append-only/hash-chained with completeness + tamper tests green.
3. Outbox publishes ordered, idempotent events; replay rebuilds a projection.
4. SoD + limits engine enforces and is tested.
5. Party model is backfilled and used by new kernel refs.
6. API foundation + OpenAPI published for kernel entities.
7. CI gates required on the default branch.
8. ADRs complete for all foundational decisions.

---

## 15. Explicitly out of scope for Phase 0

- The full case/activity engine and workflow builder (Phase 1).
- Front-office/reception/ticketing UI (Phase 2).
- Industry-specific modules and dashboards (later phases).
- Full GL-as-projection, fiscalization, e-invoicing (Phase 4).
- Multi-entity consolidation and SSO federation (Phase 6).

Phase 0 stops at *proving the invariants*, not at delivering business features.

---

## 16. Mapping to the audit catalogue (WF items)

Phase 0 absorbs the audit foundation work already catalogued:

| Phase 0 item | Audit WF |
|---|---|
| F0-12..16 (audit) | WF-01, WF-02, WF-18, WF-19 |
| F0-06,07 (tenancy) | U-06/U-11 supporting, WF-06 |
| F0-09..11 (RBAC/SoD/limits) | WF-06, WF-07, WF-08 |
| F0-05/08 (period/context) | groundwork for WF-05 |
| F0-18/19 (events) | enables WF-25 (sub-ledger→GL), reporting |
| F0-31/32 (gates) | continuous control evidence |

---

## 17. ADR backlog (write before building)

1. Tenancy model: shared schema + `org_id` vs DB-per-tenant.
2. Data access: base repository + scoping semantics and elevation.
3. Audit model: hash-chain design, storage, retention, DB privilege model.
4. Event/outbox: envelope, ordering, idempotency, replay, DLQ.
5. Party model: unification and backfill/match strategy.
6. Identity/authorization: RBAC + ABAC + policy engine boundaries.
7. SoD/limits: rule representation and enforcement points.
8. Module boundaries: namespaces, dependency rules, CI enforcement.
9. API: versioning, error envelope, idempotency, auth.
10. Configuration: settings/flags/templates/custom fields representation.
11. Case abstraction (design now, build Phase 1).
12. Observability and data-retention standards.

---

## 18. Next decision points (before any build)

1. **Tenancy topology** — shared schema now (recommended) vs DB-per-tenant from day one.
2. **Default org strategy** — single default org backfill for existing installs.
3. **Audit storage** — same DB vs append-only archive/secondary store.
4. **Queue/worker runtime** — Redis-backed worker vs DB outbox polling (choose for OSPOS constraints).
5. **API auth** — opaque tokens now vs OIDC immediately.
6. **Event scope** — which Phase 0 actions emit events first (audit/approval/party recommended).
7. **Protected kernel capacity** — staffing commitment to avoid verticals starving foundation work.

---

*Planning artifact only. No implementation is included in this document; execution begins after the ADR and decision points above are resolved.*
