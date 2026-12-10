# Owner UAT Guide

## Prepared demo

- Event: `SIMULASI RAKERWIL LP MA'ARIF NU PWNU DIY`
- Local event id: `9`
- 30 synthetic participants: 20 regular, 5 committee, 5 VIP.
- Participant `UAT-020` has public welcome opt-out.
- 30 Smart ID cards and QR tokens generated.
- Prepared scoped roles: `uat-display@smart-event.local`, `uat-protocol@smart-event.local`, `uat-registration@smart-event.local`. Local UAT password for these newly-created accounts: `UAT-SmartEvent-2026!`. Super Admin owner account remains unchanged.

## Direct local URLs

- Dashboard: `http://127.0.0.1:8000/smart-event`
- Detail: `http://127.0.0.1:8000/smart-event/events/9`
- Participants: `http://127.0.0.1:8000/smart-event/events/9/participants`
- Smart ID Cards: `http://127.0.0.1:8000/smart-event/events/9/cards`
- Registration Desk/QR Scanner: `http://127.0.0.1:8000/smart-event/events/9/registration`
- Registration Monitor: `http://127.0.0.1:8000/smart-event/events/9/registration/monitor`
- Welcome Screen: `http://127.0.0.1:8000/smart-event/events/9/welcome`
- Welcome Controller: `http://127.0.0.1:8000/smart-event/events/9/welcome/controller`
- Display Management: `http://127.0.0.1:8000/smart-event/events/9/displays`
- VIP Protocol: `http://127.0.0.1:8000/smart-event/events/9/vip-protocol`
- Live Attendance: `http://127.0.0.1:8000/smart-event/events/9/attendance`

1. Run `php artisan serve` and open `/smart-event`.
2. Use a `super_admin` for event setup; use event memberships `display`, `protocol`, or `registration` for scoped operations.
3. Import the existing 300-row synthetic XLSX fixture path through Participants, generate cards, and scan a QR from Registration Desk.
4. Open `/smart-event/events/{event}/welcome/controller` and `/smart-event/events/{event}/welcome` in separate windows. Pair a display through the display registration endpoint, set its token, and verify claim/ack.
5. Verify duplicate QR shows duplicate and does not add a second welcome job.
6. Mark one participant `public_welcome_opt_out`; verify registration succeeds but no public welcome appears.
7. Register a VIP, open `/vip-protocol`, acknowledge its notification, update escort status, and verify the arrival time remains unchanged.
8. Open `/attendance`; verify actual arrival totals, VIP totals, queue count, and display health. Use JSON `?after=<id>` for incremental polling.

Manual checklist: camera secure-context permission, audio activation/autoplay, Indonesian voice quality, two-display mirror behavior, responsive admin widths, and public 16:9 readability. These checks are pending until an actual browser/device is available.
