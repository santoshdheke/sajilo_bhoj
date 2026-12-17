---
paths:
  - "Modules/**"
  - "app/Support/Workspace.php"
  - "bootstrap/app.php"
  - "routes/**"
---
# Modules and routing

- The modules are independent products. Don't import one module's classes into another (Restaurant ↔ Shop ↔ School).
  Shared code goes in `app/` (core), e.g. `app/Support`.
- Every module registers routes only for its own company type in its `Providers/RouteServiceProvider.php`
  (`Workspace::serves(Company::TYPE_X)`). That's why several modules can use the same URLs (`/`, `/login`,
  `/admin/dashboard`). Keep new route files behind the same check.
- Restaurant route groups:
  - `routes/web.php` is the public site and customer accounts (`ResolveTenant`, `EnsureWebsiteEnabled`).
  - `routes/admin.php` is `/admin`, `admin.` names, auth plus email verified plus subscription active. Wrap each
    section in `permission:<key>`.
  - `routes/api.php` is `/api`, `api.` names, the mobile app's JSON API (`staff_api` bearer guard, `ForceJsonResponse`).
  - `routes/register.php` is the sign-up page, also served on hosts that have no company yet.
- Route names are unique per module. Always link with `route('admin.x')`, never with a hard-coded URL.
- A new module needs: an entry in `modules_statuses.json`, a `Company::TYPE_*` constant, a DB connection in
  `config/database.php`, and an entry in `FreshCommand::MODULE_CONNECTIONS`.
