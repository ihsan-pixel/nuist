# Registration Workflow

QR registration is server-authoritative. The scanner sends the 64-character token, an idempotency key, device identifier, and optional distribution flag. The server locks the event/card/participant, rejects revoked or inactive records, creates one registration per event-participant, and returns a duplicate response for repeats. Card distribution status is updated in the same transaction. Client-side offline mode is intentionally limited to connection/error feedback; no local success is shown before server confirmation.

Audit fields: operator, device identifier, method, server timestamp, registration status, and hashed client IP metadata.
