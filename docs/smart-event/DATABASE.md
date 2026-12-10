# Smart Event — Phase 3 Database Notes

Migration: `database/migrations/2026_12_05_000001_create_smart_event_foundation_tables.php`

## Tables

- `smart_events`: event identity, lifecycle, timezone, dates, location, branding paths, settings, creator.
- `smart_event_memberships`: event-scoped user/role/permission JSON, unique by event/user/role.
- `smart_event_categories`: event-scoped dynamic categories, unique by event/name.
- `smart_event_participants`: accountless participant record, optional user link, category, VIP and status fields.
- `smart_event_cards`: one current card per participant, token hash, encrypted raw token, print/distribution/revocation state.
- `smart_event_activity_logs`: event-scoped operational/security actions and redacted metadata.

Migration 000002 removes the old one-card-per-participant uniqueness assumption and adds a participant/status index so revoked cards can remain in history while a replacement card is issued. The current active-card rule is enforced by the replacement service flow and should receive a database-level design review before high-volume production use.

## Safety

- Migration is additive and has a rollback method.
- Existing BPPPMNU tables are not modified.
- Foreign keys and event-first indexes enforce isolation and operational lookup.
- Participant number is unique inside an event.
- Card token hash is globally unique; raw token is encrypted and hidden from serialization.
- CSV export prefixes formula-like values with an apostrophe to reduce spreadsheet formula injection risk.
- Upload validation accepts only PNG/JPG/JPEG/WebP and configured size/dimension limits.

## Future compatibility

Sessions, consumption, VIP, display, offline, doorprize, and device tables remain separate future aggregates. No Phase 3 table requires a future feature to overload attendance or BPPPMNU tables.

