# ADR Decision Log — UBOS

Status legend: **Proposed** (awaiting approval) · **Accepted** · **Superseded**.
Each ADR lists options, recommendation, consequences, and a revisit trigger.

---

## ADR-001 — Tenancy topology
**Status:** Proposed

**Context:** Every core table will carry `organization_id`. Existing installs are single-company and must default to `organization_id = 1`. We need isolation without duplicating schema management per customer.

**Options**
1. Shared schema + `organization_id` + central scoping (recommended).
2. Schema-per-tenant.
3. Database-per-tenant.

**Decision:** Option 1. Central `TenantScope` in the base repository injects/validates `organization_id`; rollout flag `kernel.tenant_scope=enforce|audit`; CI isolation test per model.

**Consequences**
- Simple migrations, single connection pool, standard CI.
- Isolation depends on discipline + tests, not physical boundaries.
- Large tenants may later need partitioning/sharding by `organization_id`.

**Revisit when:** a tenant exceeds ~500M rows in a hot table, or a contract requires physical isolation.

---

## ADR-002 — Audit storage strategy
**Status:** Proposed

**Context:** `ospos_audit_log` already exists (audit_id, employee_id, action, entity_type, entity_id, ip_address, before_data, after_data, created_at), written only via `AuditLogger`. The admin plan proposed a new `audit_logs` table. Two stores would diverge.

**Options**
1. Extend existing `ospos_audit_log` with tenant/session/trace/seq/hash columns (recommended).
2. New `audit_logs` table, migrate old data.
3. External append-only sink (WORM/SIEM) with DB pointer.

**Decision:** Option 1 now; add hash-chain columns (`seq`, `prev_hash`, `hash`, `organization_id`, `trace_id`, `session_id`, `terminal_id`, `request_id`) nullable during backfill. Deny UPDATE/DELETE. Nightly chain verification. Option 3 can be layered later for enterprise retention.

**Consequences**
- Append-only tamper-evidence achievable inside the same DB.
- Slightly larger audit rows; hash verification job required.
- Legal-hold/retention handled by policy + archive job, not deletes.

**Revisit when:** regulatory retention exceeds DB practical size or a customer mandates WORM storage.

---

## ADR-003 — Event bus / outbox runtime
**Status:** Proposed

**Context:** Cross-domain triggers (`GoodsReceived` → inventory + finance + assets) must be reliable and replayable. Need a single event store.

**Options**
1. Transactional DB `outbox` + DB-polling worker (recommended for Phase 1).
2. Redis Streams / queue broker.
3. Direct synchronous cross-module calls.

**Decision:** Option 1. Events written in the same transaction as the state change; worker publishes and stamps `published_at`; consumers idempotent by `event_id`. Introduce a broker (Redis) only when throughput/latency demands it, behind the same `Publisher` interface.

**Consequences**
- No dual-write inconsistency; simplest ops; replay trivial.
- Polling latency (seconds) and DB load; acceptable at Phase 1 scale.
- Broker migration later is isolated behind the interface.

**Revisit when:** sustained event volume > ~1k/sec or sub-second delivery is required.

---

## ADR-004 — API authentication
**Status:** Proposed

**Context:** API-first foundation needs auth for web, workers, and future portals.

**Options**
1. Opaque API tokens (hashed at rest, scoped, revocable) now; OIDC later (recommended).
2. OIDC/OAuth2 immediately.
3. Session cookie only.

**Decision:** Option 1 for Phase 0–2. Token table with scopes, expiry, org binding; `Authorization: Bearer`; per-request tenant + scope check. Keep an `AuthProvider` abstraction so OIDC slots in for portals/SSO in Phase 4+.

**Consequences**
- Fast to ship, easy to revoke, works for workers and integrations.
- No SSO/MFA federation until OIDC phase.
- Abstraction avoids rework.

**Revisit when:** enterprise SSO/MFA or customer/supplier portal launch is required.

---

## ADR-005 — Party backfill & identity matching
**Status:** Proposed

**Context:** Customers, suppliers, employees, visitors, contacts currently live in separate tables. Domains 03/08/09/11 need one identity spine.

**Options**
1. Deterministic `match_key` (normalized tax_id, else normalized email, else name+phone) + manual reconciliation queue (recommended).
2. Fuzzy auto-merge.
3. No unification (link lazily per domain).

**Decision:** Option 1. Add `party_id` FKs to legacy tables, backfill with deterministic keys, dual-read during transition, conflicts land in a reconciliation queue (never silently merged). Merge is audited (`PartyMerged` event).

**Consequences**
- No duplicate identities in new domains; legacy keeps working.
- Some records require human reconciliation.
- Dual-read period needs monitoring.

**Revisit when:** backfill completes and legacy reads can be switched fully to `parties`.

---

## ADR-006 — Flagship industry template
**Status:** Proposed

**Context:** "Scales from 3-person startup to enterprise without changing software" requires a flagship template to prove configurability early.

**Options**
1. Retail/services hybrid (matches existing OSPOS strength) (recommended).
2. Manufacturing (BOM, work orders — heavier).
3. NGO/government (approvals-heavy, low inventory).

**Decision:** Option 1 for Phase 2–3. Template seeds departments, positions, approval workflows, request types, and retention classes.

**Consequences**
- Fastest path to a believable demo and to reuse existing inventory/sales.
- Other templates follow once the mechanism is proven.

**Revisit when:** a paying/priority vertical demands a different first template.

---

## ADR-007 — Protected kernel capacity
**Status:** Proposed

**Context:** 15 domains will compete with foundation work for the same engineers.

**Options**
1. Dedicated kernel pod (1 architect + 2 backend + 1 QA) shielded from domain requests for Phase 0–1 (recommended).
2. Shared pool with priority labels.
3. External contractors for foundation.

**Decision:** Option 1. Kernel pod owns tenancy, audit, events, party, config, CI gates. Domains consume, do not modify, kernel contracts without an ADR.

**Consequences**
- Foundation ships predictably; domains start slightly later.
- Clear ownership and review boundaries.
- Requires leadership to defend the shield.

**Revisit when:** Phase 1 exits and the kernel moves to maintenance mode.

---

## ADR-008 — Migration numbering & deploy discipline
**Status:** Proposed

**Context:** In-flight WIP migrations exist (including a broken `down()` in `20261125000000_AddPaymentReconciliationApproval.php`). New core migrations must not collide and every `down()` must be tested.

**Options**
1. Reserve a timestamp block per workstream; forward-only; `down()` tested in CI (recommended).
2. Ad hoc timestamps.
3. Squash into a single baseline.

**Decision:** Option 1. Reserve `20261201xxxxxx`–`20261231xxxxxx` for UBOS core; one concern per migration; CI runs up+down on a scratch DB; broken WIP migration fixed or excluded before Phase 0 merge.

**Consequences**
- Predictable ordering, testable rollbacks.
- Slight coordination overhead.
- Prevents the current class of failure (untested `down()` blocking `refresh`).

**Revisit when:** migrations are generated by tooling with automatic numbering.

---

## Approval checklist

- [ ] ADR-001 tenancy
- [ ] ADR-002 audit storage
- [ ] ADR-003 outbox runtime
- [ ] ADR-004 API auth
- [ ] ADR-005 party backfill
- [ ] ADR-006 flagship template
- [ ] ADR-007 kernel capacity
- [ ] ADR-008 migration discipline

Once these are **Accepted**, Phase 0 build can begin under the exit gates in `docs/phase-0-foundation-plan.md`.
