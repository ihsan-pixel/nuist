# Smart Event — Phase 3 Testing Notes

## Automated checks executed

1. `php -l` on all new PHP files: passed.
2. `php artisan route:list --name=smart-event --json`: passed; domain and local route groups registered.
3. SQLite temporary database migration:

```bash
rm -f /tmp/smart_event_phase3.sqlite
touch /tmp/smart_event_phase3.sqlite
XDG_CONFIG_HOME=/tmp DB_CONNECTION=sqlite DB_DATABASE=/tmp/smart_event_phase3.sqlite \
  php artisan tinker --execute="Schema::create('users', function(\$table){\$table->id(); \$table->timestamps(); });"
XDG_CONFIG_HOME=/tmp DB_CONNECTION=sqlite DB_DATABASE=/tmp/smart_event_phase3.sqlite \
  php artisan migrate --path=database/migrations/2026_12_05_000001_create_smart_event_foundation_tables.php --database=sqlite --force
```

Result: migration completed successfully on the isolated SQLite test database.

4. `XDG_CONFIG_HOME=/tmp php artisan test --filter=SmartEventFoundationTest --compact`: **3 passed, 24 assertions**, including synthetic 300-row import, 300 cards, QR, XLSX template/export, revocation, and replacement.
5. `XDG_CONFIG_HOME=/tmp php artisan test --filter=BpppmnuAttendanceTest --compact`: **58 passed, 269 assertions**. This protects the existing BPPPMNU module.
6. `XDG_CONFIG_HOME=/tmp php artisan view:cache`: passed.
7. `npm run build`: passed. Existing Sass/Bootstrap deprecation warnings remain; no build error occurred.

8. MySQL local verification: `APP_ENV=local`, database `nuist-local`, additive migrations 000001 and 000002 passed. A transaction created 300 synthetic participants and 300 cards with `unique_tokens=300`, then rolled back.
9. SQLite rollback verification: both Smart Event migrations applied and rolled back successfully on `/tmp/smart_event_rollback.sqlite`.

## Not yet executed

- Full PHPUnit suite with `php -d memory_limit=512M vendor/bin/pest --compact`: **123 passed, 27 failed, 571 assertions**. Failures are outside Smart Event and include existing PDF/FPDI assertions, navigation/biometric/Firebase/example and other pre-existing feature expectations. No Smart Event test failed in this run. The default-memory run still hit the existing FPDI memory limit; production memory was not changed.
- MySQL compatibility migration on a dedicated development/testing database.
- 300-row XLSX import specifically: not yet run; 300-row CSV import and 300-card generation are verified.
- Browser flow tests.
- `npm run build`.
- Screenshot verification at all required viewports: unavailable because the browser access host was unavailable in this environment. Static Blade cache and route checks passed instead.

These are reported as pending rather than claimed as passed.

