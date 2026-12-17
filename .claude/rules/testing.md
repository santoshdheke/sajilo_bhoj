---
paths:
  - "tests/**"
  - "Modules/**/tests/**"
  - "phpunit.xml"
---
# Tests

- PHPUnit 12 (not Pest). Run `php artisan test`, or `php artisan test --filter=<Name>`.
- `phpunit.xml` points the default connection at in-memory SQLite, but the `restaurant`/`shop`/`school`
  connections are MySQL. Tests that touch module models must override them, e.g. in `setUp()` with
  `config(['database.connections.restaurant' => config('database.connections.sqlite')])`, then run that
  module's migrations. Don't let a test reach the developer's real MySQL databases.
- Module routes exist only for a host of the right company type. Make the request to the tenant's domain:
  `$this->get('http://'.$domain->domain.'/admin/dashboard')`.
- Every tenant feature needs an isolation test: create two companies, and prove that company B can't read or
  change company A's record (expect 404).
- Use factories (`Modules/<Name>/database/factories`) rather than hand-built arrays. Fake the mail
  (`Mail::fake()`) and the payment gateways (`Http::fake()`).
