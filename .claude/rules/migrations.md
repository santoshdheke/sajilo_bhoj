---
paths:
  - "database/migrations/**"
  - "Modules/**/database/migrations/**"
---
# Migrations

- Which database:
  - `database/migrations` is the core (default connection): companies, domains, plans, billing, super admins.
  - `Modules/<Name>/database/migrations` is that module's connection. Set `protected $connection = '<module>';`
    on the migration, the same as its sibling files.
- File name: `YYYY_MM_DD_NNNNNN_<action>_<table>.php`, dated today, numbered after the last file in that folder.
- Never edit a migration that has already run on a server. Add a new one instead (`add_x_to_y_table`).
- Every `up()` needs a working `down()`.
- Tenant tables need `company_id`. `companies` lives in the core database, so reference it the way the existing
  module migrations do:
  `$table->foreignId('company_id')->constrained(Databases::common('companies'))->cascadeOnDelete();`
  (`App\Support\Databases`).
- Money columns are `decimal(12, 2)` (the most common size here), never float.
- Run only `php artisan migrate`. `migrate:fresh`, `migrate:reset` and `db:wipe` drop every database: ask first.
