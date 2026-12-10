# Phase 4 Acceptance

## Visual Contract

The card and registration surfaces are compact operational tools: Bootstrap/Skote surfaces, clear status hierarchy, useful actions only, mobile-first scanner controls, keyboard-visible focus, and no decorative gradients, glass effects, or redundant cards. Scanner success is green, attention is yellow, invalid/error is red, VIP is gold, and connectivity is blue/gray.

## Acceptance criteria

- Card search/filter, individual QR, ZIP QR download, printed/distributed timestamps, revoke, replacement, and event-scoped history/audit work.
- Registration validates QR server-side, is transactionally idempotent, prevents duplicates and revoked-card use, and records operator/device/method/audit data.
- Scanner supports camera selection, continuous scan debounce, manual fallback, permission/error/retry states, and connection state.
- Durable import reports and the Phase 3 archive/access gates remain regression-safe.
- Browser visual verification is performed at 1440, 1024, 768, and 390px before Phase 4 sign-off.

## Verification status

Automated Smart Event tests: 7 passed, 62 assertions, including actual generated XLSX fixture with 300 synthetic participants, Canva export, privacy opt-out, cursor response, and registration service paths. Local migrations through 000007 applied. Registration Desk, On-site Registration, Monitor, card history, QR ZIP, Canva export, and MySQL registration concurrency are implemented. Functional Phase 4 gate is closed; browser visual/camera verification remains pending because the browser access host is unavailable.
