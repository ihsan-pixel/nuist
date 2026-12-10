# NUIST Smart Event — Technical Decisions

Status: Phase 2 decision log  
Date: 2026-12-05  
Scope: planning only; no application code changed

## D-001 — Bounded module in existing repository

**Decision:** Create a Smart Event domain with separate tables, routes, policies, services, layouts, and audit records.  
**Reason:** The owner requires the existing Laravel repository, while BPPPMNU data and roles are too organization-specific for a reusable event platform.  
**Evidence:** `routes/bpppmnu.php`, `app/Models/BpppmnuEvent.php`, `app/Http/Middleware/BpppmnuRole.php`, `database/migrations/2026_09_11_000001_create_bpppmnu_event_tables.php`.

## D-002 — Preserve BPPPMNU behavior and schema

**Decision:** Smart Event migrations must not alter or reinterpret `bpppmnu_*` tables in the MVP.  
**Reason:** Existing tests cover access isolation, QR lifecycle, duplicate scans, time windows, location checks, and legacy guest history.  
**Evidence:** `tests/Feature/BpppmnuAttendanceTest.php`, `app/Services/BpppmnuAttendanceService.php`, `app/Services/BpppmnuReportService.php`.

## D-003 — Optional user link, accountless participant

**Decision:** Smart Event participants are event records; an optional `user_id` link may support known users, but accounts are not required.  
**Reason:** Owner explicitly allows participants without NUIST accounts and does not require NIK, email, phone, or photo.  
**Evidence:** Master Instruction; current user-bound precedent in `app/Models/BpppmnuEventInvitation.php`.

## D-004 — Additive event-scoped database

**Decision:** New tables are event-scoped and introduced through additive migrations only.  
**Reason:** Supports multi-event isolation and rollback safety.  
**Evidence:** Existing event tables use event foreign keys and unique constraints in `database/migrations/2026_09_11_000001_create_bpppmnu_event_tables.php`.

## D-005 — Server-authoritative idempotency and locking

**Decision:** Registration, session attendance, consumption, draws, display commands, and offline sync require idempotency keys plus database uniqueness/transactions.  
**Reason:** Existing attendance code locks the event before mutating QR/attendance and tests idempotent scans.  
**Evidence:** `app/Services/BpppmnuAttendanceService.php`, `tests/Feature/BpppmnuAttendanceTest.php`.

## D-006 — QR contains no personal data

**Decision:** Use random tokens, hash lookup, scoped expiry/revocation/replacement, and no PII in QR payload.  
**Reason:** Existing service validates SHA-256 token hashes and the owner requires secure random QR tokens.  
**Evidence:** `app/Services/BpppmnuAttendanceService.php`, `app/Models/BpppmnuEventQrToken.php`.

## D-007 — Event-scoped authorization

**Decision:** Do not use `BpppmnuRole` as the Smart Event permission boundary; add event memberships and granular permissions.  
**Reason:** Current middleware authorizes a small global role set and cannot distinguish Registration, Protocol, Display, Doorprize, or Viewer.  
**Evidence:** `app/Http/Middleware/BpppmnuRole.php`, `routes/bpppmnu.php`.

## D-008 — Environment-driven subdomain boundary

**Decision:** Plan for a dedicated host, provisionally `event.nuist.id`, with host-aware routes and separate session/cookie review. No DNS or production config changes in Phase 2.  
**Open approval:** final hostname, TLS owner, session-cookie topology.

## D-009 — Polling fallback, then private Reverb

**Decision:** Define transport-neutral events; use polling fallback first and private Reverb channels after capacity/security validation.  
**Reason:** Reverb/Echo are configured globally, but no Smart Event channels/events were found; queue default is `sync`.  
**Evidence:** `config/broadcasting.php`, `resources/js/echo.js`, `config/queue.php`.  
**Open approval:** hosting capacity, Redis/queue availability, dedicated connection.

## D-010 — Bounded offline operation

**Decision:** Use Service Worker, IndexedDB, device-scoped idempotent sync, and explicit conflict states for scanner operations; do not claim cross-device offline consumption uniqueness.  
**Reason:** Disconnected devices cannot coordinate claims. Doorprize eligibility waits for synchronization.  
**Open approval:** one-device consumption policy, queue retention, reconciliation SLA.

## D-011 — Existing frontend foundation

**Decision:** No Tailwind, shadcn, second icon system, or frontend framework.  
**Reason:** Owner instruction and repository architecture require continuity.  
**Evidence:** `package.json`, `resources/scss`, existing BPPPMNU Blade views.

## D-012 — Anti-Slop is a cross-phase quality gate

**Decision:** Every Smart Event UI phase must follow `docs/smart-event/UI_UX_GUIDELINES.md`, based on `/Users/lpmnudiymacpro/.agents/skills/ui-anti-slop-codex/SKILL.md`.  
**Reason:** Owner explicitly made Anti-Slop mandatory throughout development.  
**Gate:** Visual Contract, acceptance criteria, build, rendered verification, responsive/accessibility/state checks, and documented fixes.

## D-013 — Dedicated pages for long CRUD/create flows

**Decision:** Event creation, import preview, and permission-heavy setup use dedicated pages; tables remain browsing surfaces.  
**Reason:** The Anti-Slop admin contract prioritizes scan speed and keeps creation from competing with records.

## D-014 — Phase 2 is documentation-only

**Decision:** This phase produces planning documents only.  
**Reason:** Owner prohibited source changes, migrations, dependency installation, server configuration, commit, push, and deployment.

## D-015 — Phase 3 local routing uses a safe fallback

**Decision:** Provide both an environment-driven domain route (`smart-event.test`) and a `/smart-event` local prefix.  
**Reason:** The owner requested domain-based routing but also an alternative when local DNS is unavailable. No DNS or system hosts file is changed automatically.

## D-016 — Phase 3 card tokens use encrypted raw token plus hash

**Decision:** Store a SHA-256 lookup hash and an encrypted raw token hidden from model serialization.  
**Reason:** QR preview/generation needs the raw token, while logs/API serialization must not expose it. This follows the existing BPPPMNU token pattern in `BpppmnuEventQrToken`.

## D-017 — Import preview uses session-bound temporary data

**Decision:** Phase 3 import preview stores a bounded preview in the authenticated session and only persists after explicit confirmation.  
**Reason:** This meets preview-before-write without adding future import tables before the import lifecycle/reporting requirements are implemented. A durable import batch is planned for a later phase.

## D-018 — Phase 3 realtime is not required for core workflows

**Decision:** Core event/participant/card workflows are synchronous and do not depend on Reverb, Redis, or global queue changes.  
**Reason:** Owner approved polling-first and prohibited installing Reverb/Redis or changing the global queue in Phase 3.

## D-019 — Card history must retain revoked cards

**Decision:** Replacement creates a new card record and revokes the old record; it must not overwrite history.  
**Reason:** The owner requires token invalidation, replacement, and card history. Migration 000002 removes the incompatible one-card-per-participant unique constraint and adds a supporting lookup index.

## D-020 — XLSX uses the existing Laravel Excel dependency

**Decision:** Use `maatwebsite/excel` already installed in the repository for XLSX template/export; no new dependency is added.  
**Evidence:** Composer package `maatwebsite/excel` version 3.1.67 and existing export classes.

## Open decision register

| ID | Decision needed | Impact if delayed |
|---|---|---|
| O-001 | Final hostname | blocks route/session/deployment design |
| O-002 | Approve bounded module | blocks naming and table implementation |
| O-003 | Role grant/revocation authority | blocks authorization policies |
| O-004 | Realtime/queue capacity model | blocks display/VIP/voice implementation |
| O-005 | Offline consumption rule | blocks offline acceptance criteria |
| O-006 | Retention/privacy policy | blocks import/audio/device/audit storage details |
| O-007 | Branding asset limits/storage | blocks branding upload validation |

