# NUIST Smart Event — Master Blueprint & Architecture Design

Status: Phase 2 — planning only  
Date: 2026-12-05  
Implementation status: no application source, migration, dependency, server configuration, commit, push, or deployment changed.

## 1. Executive decision

NUIST Smart Event should be a new bounded domain inside the existing Laravel repository, with its own routes, policies, permissions, tables, services, UI layouts, subdomain boundary, and audit trail. It should reuse low-level capabilities from NUIST and selectively reuse proven implementation patterns from BPPPMNU, but should not make Smart Event records depend on `BpppmnuEvent`, `BpppmnuMember`, or the `pengurus_bpppmnu` role.

Recommended option: **B — Smart Event module with shared services**.

The existing BPPPMNU module remains untouched and continues to own its current routes, tables, business rules, and tests. Any future convergence should happen through explicit shared contracts or adapters, not by changing BPPPMNU tables in place.

## 2. Repository evidence

| Area | Evidence | Finding |
|---|---|---|
| Framework | `composer.json`, `php artisan --version` | Laravel 12.49.0 |
| Frontend | `package.json`, `resources/views`, `resources/scss`, `resources/js` | Blade, Vite 4, Bootstrap 5.3.5, Sass, Skote foundation |
| Existing event domain | `app/Http/Controllers/AdminYayasan/BpppmnuEventController.php` | CRUD, publish/cancel, QR issue/revoke, scanner, guest import, report/export |
| Attendance service | `app/Services/BpppmnuAttendanceService.php` | server validation, row locking, token hashing, duplicate protection, location validation |
| Reporting | `app/Services/BpppmnuReportService.php` | registered/guest recap and status calculation |
| Authorization | `app/Http/Middleware/BpppmnuRole.php`, `routes/bpppmnu.php` | role-based BPPPMNU access; not event-level permissions |
| Existing UI | `resources/views/admin/bpppmnu/*.blade.php`, `resources/views/mobile/bpppmnu/*.blade.php` | admin event CRUD, recap, scanner, QR, mobile attendance |
| Tests | `tests/Feature/BpppmnuAttendanceTest.php`, `tests/js/bpppmnu-scanner.test.cjs` | access, QR, duplicate, time-window, scanner coverage |
| Realtime | `config/broadcasting.php`, `resources/js/echo.js` | Reverb/Echo configured globally; no Smart Event channel/event found |
| Queue | `config/queue.php` | default is `sync` unless environment overrides it |
| Device precedent | `app/Models/RegisteredAttendanceDevice.php` | reusable concepts, currently tied to school attendance |

## 3. Existing module map

### Reusable as patterns or adapters

- QR token lifecycle pattern from `BpppmnuAttendanceService`.
- Transaction and lock ordering: event scope first, then token/attendance mutation.
- Duplicate handling through unique constraints and idempotent responses.
- Public attendance validation: token hash, expiry, revocation, status, time window, capacity, optional location.
- Report/export conventions from `BpppmnuReportService` and `BpppmnuAttendanceExport`.
- Scanner test strategy from `tests/js/bpppmnu-scanner.test.cjs`.
- Bootstrap/Skote page composition and existing Sass partials.

### Must remain isolated

- `BpppmnuEvent` and all `bpppmnu_*` tables.
- `BpppmnuRole` as an authorization boundary.
- `BpppmnuMember` as an organizational membership model.
- BPPPMNU mobile routes, login redirects, and public confirmation flow.

### Must be created for Smart Event

- Smart Event aggregate, event-scoped permissions, participant/import/card/registration/session/consumption/VIP/display/device/offline/audit aggregates.
- Smart Event layouts and route namespaces.
- Server-side idempotency and offline synchronization contracts.

## 4. Architecture comparison

| Option | Benefits | Costs and risks | Decision |
|---|---|---|---|
| A. Extend BPPPMNU directly | Fastest first screen; reuses current controller/tables | Couples Smart Event to BPPPMNU users/roles/naming; migration risk; weak multi-event reuse | Reject for core domain |
| B. New Smart Event bounded module with shared services | Preserves BPPPMNU; supports any event; controlled reuse; additive migrations | More initial design; adapters/shared contracts need tests | **Recommend** |
| C. Fully independent module/repository | Maximum isolation | Duplicated auth, users, deployment, frontend, reporting, and operations; violates owner decision | Reject |

## 5. Domain boundaries

### Smart Event owns

Event lifecycle, event configuration, branding, event participant identity, categories, imports, card/token lifecycle, registration, sessions, consumption entitlements and claims, VIP protocol, welcome/agenda/closing displays, voice queue, doorprize eligibility/draw records, devices, offline sync, reports, and audit logs.

### NUIST shared infrastructure may provide

Authenticated user identity, existing application shell, storage abstraction, approved notification primitives, broadcasting transport, queue infrastructure, existing Excel/PDF/QR libraries, time/date helpers, and compatible authorization primitives.

### No implicit coupling

An event participant may optionally reference a NUIST user, but must be able to exist without a NUIST account. NIK, phone, email, and photo remain optional unless event configuration explicitly requires them.

## 6. Database gap analysis

### Existing tables

| Existing table/model | Current role | Constraint/relationship | Smart Event decision |
|---|---|---|---|
| `bpppmnu_events` / `BpppmnuEvent` | BPPPMNU event | `created_by` references `users`; BPPPMNU relations | Preserve; do not repurpose |
| `bpppmnu_event_invitations` | registered-user invitations | unique `(event_id,user_id)` | Preserve; reference only |
| `bpppmnu_event_attendances` | one attendance per invited user/event | unique `(event_id,user_id)` | Preserve; do not add sessions here |
| `bpppmnu_event_guest_invitations` | guest invitation | event-bound guest data | Preserve; not universal participant storage |
| `bpppmnu_event_guest_attendances` | guest attendance | guest invitation relationship; encrypted phone | Preserve; privacy precedent |
| `bpppmnu_event_qr_tokens` | event QR access token | unique hash, expiry/revocation/claim | Preserve; Smart Event needs a separate lifecycle |
| `users`, `bpppmnu_members` | NUIST identity/BPPPMNU membership | existing role/member semantics | Optional participant link only |
| `registered_attendance_devices`, `attendance_kiosk_logs` | attendance device precedent | school-attendance semantics | Reuse concepts, not tables without review |

### Proposed additive Smart Event tables

These are logical names, not migrations. Final names and index details require Phase 3 approval.

| Table | Purpose | Key design |
|---|---|---|
| `smart_events` | event aggregate | slug/status/timezone/dates/location/owner/config |
| `smart_event_memberships` | event-scoped access | unique event/user/role; granular permissions |
| `smart_event_categories` | dynamic participant categories | unique event/name; active/order |
| `smart_event_participants` | event participant record | number, names, organization, position, category, VIP, optional user link, status |
| `smart_event_imports` | import run metadata | uploader, checksum, state, counts, error report |
| `smart_event_import_rows` | preview/validation result | row number, normalized payload, errors, state |
| `smart_event_cards` | physical card lifecycle | print/distribution/replacement/revocation state |
| `smart_event_qr_tokens` | participant/card token lifecycle | hash, scoped expiry/revocation/replacement, no PII |
| `smart_event_registrations` | arrival/card handout | participant/operator/device/time/method/idempotency |
| `smart_event_sessions` | dynamic agenda/session | time/location/access rules/required/parallel state |
| `smart_event_session_eligibility` | session access | participant/category/group rules |
| `smart_event_session_attendances` | per-session attendance | unique session/participant; operator/device/method/times/idempotency |
| `smart_event_consumption_schedules` | configurable consumption slot | label/type/time/quota/rules |
| `smart_event_consumption_claims` | consumption transaction | schedule/participant uniqueness, operator/device/idempotency |
| `smart_event_vip_notifications` | protocol timeline | participant/state/recipient/read/source |
| `smart_event_voice_announcements` | generated/cached audio | script version/path/hash/priority/state |
| `smart_event_displays` | display registry | event/device/mode/heartbeat/active state |
| `smart_event_display_commands` | remote commands | sequence/idempotency/acknowledgement |
| `smart_event_prizes` | prize configuration | name/quantity/order/category/state |
| `smart_event_draws` | immutable draw/result | eligibility snapshot, secure random result, redraw reason |
| `smart_event_prize_claims` | winner validation | QR/operator/device/time/state |
| `smart_event_devices` | scanner/display registry | scoped token, operator, heartbeat, queue/error state |
| `smart_event_offline_batches` | sync envelope | device, receipt, state, conflict count |
| `smart_event_offline_transactions` | idempotent local operations | client UUID, operation, local/server time, payload hash, result |
| `smart_event_audit_logs` | security/operational audit | actor/device/action/target/redacted diff/reason |

### Database principles

1. Event-owned tables carry an event boundary and event-first indexes.
2. Additive migrations only; never rename/drop existing BPPPMNU columns.
3. QR tokens contain no personal data; use random token, hash lookup, expiry, revocation, and replacement.
4. Use unique constraints for idempotency, not only application checks.
5. Server receipt time is authoritative; local time is diagnostic evidence for offline operations.
6. Store eligibility snapshots for draws and report generation.
7. Define retention/anonymization before production import.

## 7. Event lifecycle

Recommended states: `draft → published → ongoing → completed → archived`; `cancelled` is a terminal exception. Transitions must be authorized, audited, and server-side validated. UI must display server state rather than infer it from the clock alone.

## 8. Subdomain architecture

Proposed host: `event.nuist.id` (provisional; DNS/owner approval required). Local/staging hosts must be environment-driven.

- Use a host-aware route group or domain middleware boundary.
- Keep existing NUIST and BPPPMNU route groups unchanged.
- Use separate Smart Event route names/prefixes.
- Use a dedicated session-cookie name/domain strategy; do not broaden the main NUIST cookie without security review.
- Use HTTPS, secure/httpOnly/same-site cookies, CSRF protection, and explicit CORS only where approved.
- Authorize private WebSocket channels by event membership and device/display token.

Successful login must not grant Smart Event access without an event membership/permission check.

## 9. Authorization model

Use the existing authenticated `User` as identity provider, but introduce event-scoped authorization:

| Role | Core capabilities |
|---|---|
| Super Admin | global setup/recovery, audited |
| Event Admin | configuration, participants, reports, permissions |
| Registration Officer | arrival/card distribution/correction with reason |
| Attendance Officer | session scan/manual correction in assigned scope |
| Consumption Officer | configured consumption validation |
| Protocol Officer | VIP timeline and notifications |
| Doorprize Operator | eligible preview, draw, reveal, redraw with reason, validation |
| Display Operator | display registration and commands |
| Viewer/Leadership | read-only dashboards/reports |

Checks cover route, event scope, action, and state transition. `BpppmnuRole` remains for BPPPMNU only.

## 10. Realtime architecture

Reverb is configured in `config/broadcasting.php` and Echo in `resources/js/echo.js`, but no Smart Event channel/event was found. Queue default is `sync` in `config/queue.php`.

Recommended rollout:

1. Define transport-neutral domain events.
2. Start with polling fallback and explicit stale/connection indicators.
3. Add private Reverb channels after capacity/security validation.
4. Move only approved Smart Event jobs to an approved queue connection; do not change global queue default without impact testing.
5. Use a transaction-safe outbox/publication approach.

Registration must enqueue welcome audio without waiting. VIP notifications require durable unread state. Display commands require sequence/acknowledgement. Doorprize result is committed backend truth; animation only visualizes it.

## 11. Offline scanner architecture

Offline applies to attendance-like operations after device authorization and preload. It cannot guarantee cross-device offline uniqueness.

### Client

- Service Worker for scanner shell.
- IndexedDB for minimal event/session/token lookup data and bounded transaction queue.
- Client UUID/idempotency key per mutation.
- Distinct `confirmed`, `queued offline`, `syncing`, `rejected`, and `conflict` states.
- Backoff retries; stop on authorization/session expiry.

### Server

- Device token scoped to event/capability.
- Bounded batch sync with per-item result and server receipt time.
- Unique client UUID plus business uniqueness constraints.
- Explicit conflicts; no silent overwrite.
- Consumption offline mitigation: one designated device/area, short offline window, reconcile before doorprize.
- Doorprize excludes unsynchronized attendance.

## 12. Security and concurrency

- Server validates mode, session, category, VIP, winner, time, and eligibility.
- Consistent lock order: event/config scope, then token/participant/session/prize.
- Rate limits on scan, sync, login, import, and draw.
- Redact PII from logs; hash IP/fingerprint when needed.
- Audit corrections, replacements, manual attendance, redraws, permission changes, and device disablement.
- Display/device credentials are revocable secrets; no durable admin credentials in local storage.

## 13. UI/UX architecture

The mandatory visual standard is `docs/smart-event/UI_UX_GUIDELINES.md`.

### Sitemap

**Admin:** Events, overview, participants, import preview/history, categories, ID cards/QR, sessions, consumption, VIP protocol, doorprize, displays/devices, reports, audit log, settings.

**Operations:** registration desk, universal scanner with mode/session, consumption scanner, prize validation, device status.

**Displays:** welcome screen, agenda board, doorprize display, closing summary.

### Layout

- Admin: Skote shell, high-density tables, dedicated pages for long forms.
- Scanner: mobile-first, large camera/status region, connection/queue state, manual fallback.
- Display: fullscreen 16:9, stable zones, safe margins, distance-readable, reduced-motion fallback.

## 14. MVP boundary

Phase 3 should begin with:

1. Event Management: create/edit/publish/archive, timezone/location, branding/config shell, event membership.
2. Participant Management: dynamic categories, Excel template/import preview/validation, duplicate detection, CRUD/search/filter, participant number, active/registration/card status.
3. Smart ID foundation: secure token lifecycle, preview/export contract, print/distribution status.

Scanner, sessions, consumption, VIP, welcome/voice, doorprize, displays, offline sync, device health, and advanced reporting follow after MVP contracts are approved.

## 15. Phase 3 acceptance gates

- Approve Option B and bounded-domain naming.
- Confirm production hostname and deployment owner.
- Confirm optional NUIST user linkage.
- Confirm event roles and grant authority.
- Approve queue/realtime operating model.
- Approve offline consumption rule.
- Approve retention/privacy policy.
- Approve MVP table names and additive migration strategy.

## 16. Risks, blockers, assumptions, approvals

### Risks

- Coupling to BPPPMNU could break production behavior.
- Offline consumption cannot guarantee cross-device uniqueness.
- Realtime/audio/display operations add deployment and observability requirements.
- 300+ operational scans and large imports need load testing.
- Global Reverb currently allows `allowed_origins => ['*']`; Smart Event should not inherit this without review.

### Blockers

- Production DNS/TLS owner is not identified in repository.
- Queue/Redis/Reverb capacity and hosting process are not established in audited files.
- No approved event-level permission model exists.
- No retention/privacy policy exists for participant data, audio, device fingerprints, and audit logs.

### Assumptions

- Existing authenticated NUIST users remain available for operators.
- Participants can exist without NUIST accounts.
- Existing Excel/QR libraries remain available unless later audit says otherwise.
- No external WhatsApp or paid TTS is used without approval.

### Owner approvals required

1. Option B bounded module.
2. Final hostname (provisional `event.nuist.id`).
3. Optional participant-to-user linkage.
4. Role grant/revocation authority.
5. Polling-first, Reverb-first, or hybrid realtime.
6. Offline consumption policy.
7. Data retention/export/deletion/audio policy.
8. Branding asset limits and storage.

## 17. Phase 2 prohibition

This blueprint intentionally adds no migrations, controllers, routes, models, services, JavaScript, Sass, dependencies, DNS, environment variables, queue configuration, or deployment changes.

