# Phase 3 Acceptance Matrix

Date: 2026-12-05  
Branch: `feature/nuist-smart-event`  
Phase 4 status: implementation in progress; Phase 3 gate evidence updated

## Status definitions

- **Implemented and verified:** exercised by automated test or direct migration/build evidence.
- **Implemented but not verified:** code exists, but required browser/MySQL/UI evidence is missing.
- **Partially implemented:** a usable subset exists but acceptance still has missing behavior.
- **Not implemented:** deliberately deferred to a later phase.
- **Blocked:** verification cannot proceed because of an environment or owner dependency.

## Matrix

| Area | Acceptance item | Status | Evidence / limitation |
|---|---|---|---|
| Foundation | bounded module, config, middleware, local/domain routes | Implemented and verified | PHP lint and `route:list --name=smart-event` |
| Foundation | event-scoped backend authorization | Implemented and verified | `SmartEventFoundationTest`, non-member 403 |
| Foundation | audit log for core changes | Implemented and verified | activity rows used by event/participant/category/card/access actions |
| Database | additive event/category/participant/card/access/activity schema | Implemented and verified | MySQL migration 000001 passed; SQLite migration/rollback passed |
| Database | card replacement-compatible indexes | Implemented and verified | migration 000002 passed on MySQL; SQLite rollback passed |
| Event | create/edit/detail | Implemented and verified | foundation test create; Blade cache passed |
| Event | search/status filtering | Implemented but not verified | controller/view present; browser flow unavailable |
| Event | published/ongoing/completed/archived transitions | Partially implemented | endpoint validates published/ongoing/completed/archived; dedicated archive UI and transition policy need follow-up |
| Event | logo/background upload validation | Implemented but not verified | MIME, size, dimensions; browser upload not exercised |
| Participant | manual CRUD | Implemented and verified | controller, request validation, foundation test data path |
| Participant | dynamic categories | Implemented and verified | category CRUD and participant relationship |
| Participant | XLSX import | Implemented but not verified | library available and route implemented; generated XLSX browser/import evidence remains pending |
| Participant | CSV import | Implemented and verified | 300 synthetic CSV import test |
| Participant | XLSX/CSV template | Implemented and verified | XLSX response assertions; CSV route implemented |
| Participant | XLSX/CSV export | Implemented and verified | XLSX response assertions; CSV formula-safe export path |
| Participant | preview/confirm/cancel | Implemented and verified | session-bound preview; test confirms only after confirm; cancel is return without confirm |
| Participant | duplicate/invalid row reporting | Implemented and verified | durable `smart_event_import_reports` migration/model/endpoint; targeted test asserts 300-row report |
| Smart ID | 300 synthetic cards | Implemented and verified | 300 cards, 300 unique token hashes |
| Smart ID | QR individual/preview | Implemented and verified | protected SVG endpoint assertion |
| Smart ID | token randomness/hash/encryption | Implemented and verified | `random_bytes`, SHA-256, encrypted hidden raw token |
| Smart ID | revoke/invalid QR | Implemented and verified | revoked QR endpoint returns 404 |
| Smart ID | replacement/old token invalidation | Implemented and verified | replacement test creates new card and revokes old |
| Smart ID | printed/distributed lifecycle | Implemented but not verified | backend status endpoint exists; no browser test yet |
| Smart ID | complete card history UI | Implemented but not verified | card list plus activity audit and replacement linkage; browser evidence pending |
| Access | Super Admin and event membership | Implemented and verified | backend checks and access UI |
| Access | operational role assignment/revocation | Implemented but not verified | backend role map and UI present; privilege matrix needs more tests |
| Access | privilege escalation prevention | Implemented but not verified | non-super-admin cannot grant Event Admin; complete role matrix browser evidence pending |
| Security | CSRF/auth/input validation | Implemented but not verified | standard web middleware and request validation; browser evidence unavailable |
| Security | formula injection protection | Implemented and verified | CSV/export mapper prefixes formula-like values |
| Security | cross-event card/participant isolation | Implemented and verified | event checks and foundation isolation test |
| Regression | BPPPMNU attendance | Implemented and verified | 58 passed, 269 assertions |
| Build | Vite production build | Implemented and verified | `npm run build` passed with existing Sass warnings |
| Visual | Anti-Slop rendered verification | Blocked | browser access host unavailable; manual owner checklist required |
| MySQL | migration, constraints, 300 synthetic card transaction | Implemented and verified | local `nuist-local`, 300/300/300 unique, transaction rolled back |
| Full suite | all repository tests | Blocked | process hit existing 128 MB PHP memory limit in FPDI PDF test; unrelated failures also present in prior run |

## Acceptance gaps remaining before a strict Phase 3 sign-off

1. Browser verification and screenshots at 1440, 1024, 768, and 390 widths.
2. Dedicated tests for search/filter/status/archive and all role combinations.
3. XLSX import with a real synthetic generated XLSX fixture.
4. Browser confirmation of durable import report and card history.
5. A final policy decision for archive transitions and production data retention.

