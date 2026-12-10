# Display Management Guide

Displays are event-scoped. Pairing returns a one-time token; only its hash is stored. Heartbeat updates `last_seen_at`. Rotation invalidates the previous token; revoke sets the display inactive. One audio leader is allowed per event; mirrors consume the same public state and do not claim a second welcome job.
