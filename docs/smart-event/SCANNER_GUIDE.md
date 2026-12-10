# Smart QR Scanner Guide

The registration desk uses the existing `public/vendor/jsqr/jsQR.js` asset, prefers the rear camera, continuously scans with debounce, and exposes a camera selector plus manual participant search. Permission denial, unavailable camera, offline state, timeout, invalid/revoked QR, duplicate, and success are separate operational states. Browser support and camera permissions must be checked on the target device. Full offline queueing and Welcome voice feedback are deferred to Phase 5.
