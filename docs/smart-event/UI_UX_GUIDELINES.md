# NUIST Smart Event — UI/UX Guidelines

Status: mandatory standard for every Smart Event phase  
Design foundation: existing NUIST Skote layout, Bootstrap 5.3.5, Blade, Vite, Sass, and existing icon family  
Anti-Slop skill: `/Users/lpmnudiymacpro/.agents/skills/ui-anti-slop-codex/SKILL.md`

## 1. Mandatory workflow

Every UI phase follows this sequence:

1. Audit nearest Blade layout, Sass partials, assets, routes, JavaScript, and existing patterns.
2. Classify the surface: admin/internal tool, platform app, dashboard, mobile scanner, or fullscreen display.
3. Declare a Visual Contract before editing.
4. Implement the smallest coherent change using existing Bootstrap/Sass patterns.
5. Define acceptance criteria, including functional states and responsive behavior.
6. Build assets when frontend files change.
7. Render and inspect at required viewports.
8. Self-review against this document and record defects/fixes in the phase decision log.

UI is not complete until rendered verification occurs or the inability to render is explicitly reported.

## 2. Visual Contract template

```md
Visual Contract
- Surface:
- User job:
- Reference family:
- Design source:
- Density:
- Layout:
- CRUD create mode:
- Required states:
- Forbidden tells:
- Verification:
```

For CRUD, state whether creation is inline, modal, drawer, or dedicated page. Long, permission-sensitive, or import-heavy flows use a dedicated page so the primary table remains scannable.

## 3. NUIST visual language

- Preserve existing light/dark theme behavior and Skote shell.
- Use established NUIST brand and semantic colors; do not introduce an unrelated palette.
- Use restrained surfaces, borders, and shadows for grouping rather than decoration.
- Use the existing typography scale and icon family consistently.
- Use one radius and spacing rhythm per surface.
- Use real labels and backend states. Never ship fabricated production metrics or participants.
- Keep copy concise, operational, and Indonesian unless the existing screen requires another language.

## 4. Surface contracts

### Admin/internal tool

Tables/lists are the primary browsing surface. Include search, filters, pagination, status, timestamps, ownership, safe row actions, and explicit empty/loading/validation/error/disabled/permission states. Use dedicated pages for long forms and imports. Destructive actions require confirmation.

Forbidden: marketing heroes, giant decorative KPIs, persistent blank create forms, hidden critical actions, and nested card stacks.

### Mobile scanner

Camera-back-first, touch targets at least 44px, explicit mode/session/event identity, connection state, queue count, camera state, last result, retry, and manual fallback. Continuous scanning must debounce and clearly pause/resume. Camera denial must not be treated as a scan failure without an actionable manual path.

Success, duplicate/queued, invalid/not eligible, and offline states must be text-labeled; color alone is insufficient.

### Fullscreen display

Target 16:9 landscape with safe margins and stable zones. Use large type, high contrast, short copy, low chrome, and no operator controls. Welcome is triggered only by successful registration; duplicate scans do not replay automatically. Respect `prefers-reduced-motion` and provide idle/fallback states when realtime/audio is unavailable.

## 5. Required state inventory

Define applicable states for every operational component: initial/idle, loading, empty, success, duplicate, queued offline, syncing, invalid/not eligible, validation error, server/network error, permission denied, disabled/expired/revoked, stale connection, and reduced-motion fallback.

## 6. Accessibility and resilience

- Target WCAG AA contrast for normal text, minimum 4.5:1.
- Pair color with label/icon/text; never use color as the only status signal.
- Provide accessible names for icon-only buttons.
- Keep focus visible and keyboard order logical.
- Label inputs and place errors beside fields.
- Use status/`aria-live` regions for scan and sync results without stealing focus.
- Give responsive tables meaningful headers and intentional overflow handling.
- Preserve readable 16px mobile body text unless platform convention requires otherwise.
- Avoid motion that delays scanning or causes repeated announcements.

## 7. Anti-Slop prohibitions

Do not introduce default purple/violet/indigo gradients, excessive glassmorphism, fake dashboard screenshots, repeated KPI cards without a decision purpose, unjustified cards inside cards, oversized empty hero whitespace, decorative badges/icons, mixed icon families, arbitrary typography, invented production data, buttons without real actions, or animations that delay operations.

## 8. Acceptance criteria for each UI phase

- Primary user job is visible without marketing explanation.
- Main and destructive action hierarchy is clear.
- Real empty/loading/error/duplicate/permission/offline states exist where applicable.
- No unintended horizontal overflow at 390px.
- Layout is checked at 1440×900, 1024×768, 768px width, and 390×844.
- Focus, contrast, labels, touch targets, reduced motion, and console errors are checked.
- `npm run build` passes when frontend files change.
- Screenshot/render critique and fixes are recorded before completion.

## 9. Verification record

```md
### Visual verification — [screen/date]
- Viewports: 1440×900, 1024×768, 768px, 390×844
- Checked: hierarchy, alignment, overflow, contrast, focus, empty/loading/error, motion, console
- Findings:
- Fixes:
- Remaining limitation:
```

## 10. Reusable pattern rules

- Prefer Bootstrap utilities and existing Sass partials before new CSS.
- Keep page-specific styles scoped; move repeated patterns to `resources/scss/custom`.
- Keep server-rendered labels and values authoritative; JavaScript enhances but does not redefine business state.
- Use dedicated pages for Event Management and import preview; use focused operational screens for Scanner and Display.

## 11. Phase 3.1 manual visual checklist

Until browser automation is available, the owner should inspect Dashboard, Event list/detail/form, Participants list/form/import preview, Categories, Smart ID actions, and Access at 1440px, 1024px, 768px, and 390px. Confirm no unintended horizontal overflow, table controls remain reachable, forms preserve labels/errors, empty states are informative, and every visible button performs a real action. This checklist is not a substitute for automated screenshot verification.

