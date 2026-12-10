# NUIST Smart Event — Progress

## Phase 4 gate status

Status: gate implementation in progress on `feature/nuist-smart-event`.

- Actual XLSX import with 300 synthetic participants: verified by automated test.
- Registration Desk, Registration Monitor, and On-site Registration: implemented and covered by feature flow checks.
- Card QR ZIP, Canva CSV/XLSX export, durable import report, revoke/replacement: implemented.
- Browser/camera visual verification: pending because browser access host is unavailable.

## Phase 3 status

Status: implementation complete for the approved Phase 3 foundation scope; waiting for owner approval before Phase 4.  
Branch: `feature/nuist-smart-event`  
Last updated: 2026-12-05

### Implemented

- Separate Smart Event configuration, middleware, routes, models, migration, controller, and Blade layout.
- Local fallback routes under `/smart-event` and domain route group for `smart-event.test`.
- Event list/search/status filter, create, edit, detail, publish/ongoing status transitions, and archive-ready status endpoint.
- Event-level membership/role assignment and revocation with backend permission checks.
- Dynamic event categories.
- Participant CRUD, search, category/VIP/card filters, CSV template, CSV export, import preview and confirm flow.
- Additive schema for events, memberships, categories, participants, cards, and activity logs.
- Encrypted raw card token storage, SHA-256 lookup hash, QR generation, card generation, and revocation-ready status model.
- Dashboard uses real event/participant/category/card counts only.
- Smart Event UI guidelines and Visual Contract standard retained.

### Explicitly not implemented in Phase 3

Scanner operations, session attendance, welcome/voice, realtime VIP notification, consumption, doorprize, agenda display, remote controller, closing summary, full offline synchronization, and device health monitor.

### Verification

## Current checkpoint — 2026-12-05

- Smart Event views are isolated on the standalone `smart-event.layout`; no Smart Event view extends the global BPPPMNU layout.
- Root cause guard applied to `admin-menu.blade.php` and `sidebar.blade.php`; Smart Event detail HTTP rendering no longer depends on `madrasah_id` or `ppdb_settings`.
- Smart Event tests: 6 passed, 56 assertions.
- BPPPMNU attendance regression: 58 passed, 269 assertions.
- Blade cache, route validation, PHP lint, Vite build and `git diff --check`: passed. Existing Sass deprecation warnings remain.
- Pending: actual MySQL multi-process concurrency harness, final Phase 4 documentation closure, and all Phase 5 aggregates/UI (welcome queue, voice abstraction, displays, VIP protocol/notifications, live dashboard).
- Visual and camera verification remain pending because browser access host is unavailable.
- Latest verification: Smart Event 6 passed / 56 assertions; BPPPMNU attendance 58 passed / 269 assertions; standalone layout rendered without BPPPMNU `ppdb_settings` dependency; build completed successfully.
- Actual MySQL multi-process concurrency remains pending and must not be represented as sequential verification.
- Concurrency harness implemented at `tests/Support/SmartEventMySqlConcurrencyHarness.php`. It uses `pcntl_fork`, a fresh MySQL PDO connection per child, row locks on event/card, and scoped cleanup. Actual local MySQL results: 3 workers → 1 registration, 0 failed workers, 26.89 ms; 5 workers → 1 registration, 0 failed workers, 38.08 ms. Initial inherited-PDO failure was fixed in the harness.
- Next implementation task: Phase 5 backend aggregates (durable welcome jobs, display registry, voice abstraction, VIP protocol/notifications) before UI work.
- Phase 5 backend foundation started: migration 000005 adds durable welcome jobs, scoped display registry, VIP protocol state, and idempotent VIP notifications. Models added under `app/Models/`. Successful registration now creates one welcome job after the transaction and one VIP notification for VIP participants; duplicate registration creates neither. Targeted Smart Event tests: 6 passed / 57 assertions. Migration applied to local `nuist-local`.
- Next task: add authenticated polling/display/queue/VIP controller endpoints and operator/public UI surfaces; voice remains browser SpeechSynthesis abstraction with no external service.
- Registration concurrency harness now calls `App\Services\SmartEventRegistrationService`, not a separate PDO simulation. Actual 5-process run initially exposed MySQL deadlocks; service now retries deadlock transactions up to 5 attempts. Retest: 1 registration, 0 failed workers, 48.08 ms.
- Added `SmartEventWelcomeQueueService` with MySQL `SKIP LOCKED` atomic claims, claim lease recovery, bounded retry (3 attempts), acknowledgement states, and VIP-priority ordering. Added event-scoped queue polling endpoint and bearer-token display heartbeat endpoint; SmartEvent relationships now expose welcome jobs and displays. Targeted Smart Event tests remain 6 passed / 57 assertions; queue-specific MySQL runtime test is next.
- Queue hardening added in migration `000006`: display ownership and hashed claim-token fields. `claim()` now returns a one-time transient token; `acknowledge()` rejects stale display/token claims with 409. MySQL local version verified as 8.0.44, compatible with `FOR UPDATE SKIP LOCKED`; migration applied successfully.
- End-to-end display/welcome path added: display pairing registration, bearer-token validation, revoke, heartbeat, queue claim, claim-token acknowledgement, and public Welcome Screen route. Welcome Screen has idle state, regular/VIP presentation, browser SpeechSynthesis activation/fallback, and automatic acknowledgement. Targeted test: 6 passed / 57 assertions; Blade cache passed. Runtime browser/audio verification remains pending.
- Operator/VIP surfaces added: Display Management UI with online/offline and audio leader/mirror state; VIP Protocol dashboard with arrival distinction, protocol statuses, internal notes, notification acknowledgement, and audit events. Routes: `/smart-event/events/{event}/displays` and `/smart-event/events/{event}/vip-protocol`. Targeted test remains 6 passed / 57 assertions; view cache passed.
- Welcome Controller UI added at `/smart-event/events/{event}/welcome/controller`: queue/current workload, wait estimate, pause/resume/skip/replay, idle/compact modes, audio mute/volume/speech-rate controls, display health, and 15-second refresh. All operator actions write audit events. Targeted test: 6 passed / 57 assertions; PHP lint and Blade cache passed.
- Completion sprint additions: migration 000007 adds participant public-welcome opt-out and display volume/mute fields; registration service suppresses welcome jobs for opted-out participants. Added display token rotation and audio settings endpoints, single audio-leader enforcement, and Live Attendance dashboard at `/smart-event/events/{event}/attendance` with actual arrival/VIP/queue/display data and refresh. Targeted tests: 6 passed / 57 assertions; migration applied locally; Blade cache passed.
- Final acceptance additions: Registration Monitor now supports JSON incremental cursor (`?after=<id>`); Phase 5 privacy/cursor test added. Targeted Smart Event tests: 7 passed / 62 assertions. Added Phase 5 acceptance, queue, voice, VIP, display, Welcome Screen, and Owner UAT documentation. Visual/camera/audio checks remain explicitly pending manual UAT.
- Final verification: MySQL 8.0.44 Phase 5 harness passed two-display simultaneous claim (one winner), stale acknowledgement rejection, lease recovery, and no failed workers in 43.01 ms. Smart Event 7/62 and BPPPMNU 58/269 passed; PHP lint, Blade cache, routes, Vite build, and diff check passed. Report: `PHASE_5_COMPLETION_REPORT.md`.
- Owner UAT preparation completed: local `nuist-local` migrations through 000007 are applied; demo event id 9 created with 30 synthetic participants (20 regular, 5 committee, 5 VIP), 30 cards, and opt-out participant `UAT-020`. Laravel server started at `http://127.0.0.1:8000`. Direct URLs and role guidance are in `OWNER_UAT_GUIDE.md`. Browser access from this execution sandbox remains unavailable; owner should open the URLs locally.

- Smart Event foundation test: 2 passed / 4 assertions.
- After Phase 3.1 hardening: Smart Event foundation test 3 passed / 24 assertions, including 300 synthetic import/cards and XLSX response paths.
- Existing BPPPMNU attendance regression: 58 passed / 269 assertions.
- Isolated SQLite migration: passed.
- Blade cache: passed.
- Vite build: passed with existing Sass deprecation warnings.
- Browser screenshot verification: unavailable because the browser access host was unavailable; this remains a release limitation.
- Full suite with temporary 512 MB CLI memory: 123 passed, 27 failed, 571 assertions; failures are unrelated existing tests. Default-memory run reaches the existing FPDI memory limit. Production memory was not changed.
- Browser verification remains blocked by unavailable browser access host; see `PHASE_3_ACCEPTANCE.md`.

