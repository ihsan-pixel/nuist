# Smart Event — Local Browser Guide

## Preferred local fallback

Use the existing Laravel local host and the route prefix:

```text
http://localhost/smart-event
```

This fallback is intentionally available even when `smart-event.test` is not resolved. It uses the same Smart Event controllers and authorization boundary.

## Development hostname

The environment-driven default is:

```dotenv
SMART_EVENT_DOMAIN=smart-event.test
SMART_EVENT_LOCAL_PREFIX=smart-event
```

No DNS or macOS host configuration was changed by Phase 3. If the owner wants the domain route locally, add an approved local hosts entry pointing `smart-event.test` to `127.0.0.1`, then use `http://smart-event.test/`.

## Access

Authentication uses the existing NUIST login/session. Smart Event still checks event-level membership and permissions. Super Admin can create events and grant event roles. No test credential is created or written into the repository.

## Database safety

Run migrations only after verifying `.env` points to a local development/test database. Never use `migrate:fresh` or `migrate:reset` on the existing local application database.

