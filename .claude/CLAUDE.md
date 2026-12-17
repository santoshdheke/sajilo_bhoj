# SajiloBhoj (sajilo_voj)

A multi-tenant SaaS on Laravel 13 / PHP 8.3+. Each customer company (a "workspace") gets its own domain, and its
type decides which module serves it: **Restaurant**, **Shop** or **School** (nwidart/laravel-modules, see
`modules_statuses.json`). The main domain (`MAIN_DOMAIN` in .env) runs the SajiloBhoj control panel.

## Commands
- Dev server stack: `composer dev` (serve + queue + pail + vite)
- Tests: `php artisan test` (or `composer test`)
- Syntax check one file: `php -l path/to/file.php` (a hook runs it after every PHP edit)
- Formatting: the codebase does **not** follow Pint's preset (it aligns `=>` arrows, among other things). Don't
  run Pint on existing files: it rewrites the whole file. Match the style of the surrounding code by hand.
- Routes for a host: routes are registered **per host type**, so `php artisan route:list` from the CLI only shows
  the core routes. Check module routes in `Modules/<Name>/routes/*.php` instead.
- Fresh DB: `php artisan migrate:fresh` is overridden (`app/Console/Commands/FreshCommand.php`) to also wipe the
  restaurant/shop/school databases. It destroys all data: never run it without asking.

## Architecture
- `app/` is the core shared by every module: `Company`, `Domain`, `SuperAdmin`, billing (`app/Billing`, eSewa and
  Khalti top-ups, wallet, referrals), and the control panel (`app/Http/Controllers/Main`, `routes/main.php`).
- `app/Support/Workspace.php` maps a host to its company and type. `Workspace::serves(Company::TYPE_X)` decides
  which module registers its routes for the request. Hosts without a company get the 410 "create your workspace"
  page (`RequireWorkspace` middleware).
- `Modules/<Name>/` holds one product each. They have the same layout: `app/{Http,Models,Support,Providers}`,
  `routes/{web,admin,register,api}.php`, `resources/views`, `database/migrations`.
- **Four databases** (`config/database.php`): the default one (core), plus `restaurant`, `shop` and `school`
  connections. Module models set `protected $connection = '<module>'`; module migrations must use the same connection.
- Scheduled jobs live in `routes/console.php`: `billing:settle` runs hourly and `db:backup` runs daily.

## Tenancy (most important rule)
- Restaurant: `ResolveTenant` middleware binds `app('tenant')` and `app('tenant_branch')`. Read them through
  `Modules\Restaurant\Support\Tenancy::company()` / `::branch()`.
- Tenant-owned models **must** use the `BelongsToCompany` (and, where relevant, `BelongsToBranch`) trait. It adds
  the global scope and fills `company_id` on create. Shop uses `BelongsToShop`.
- Never use `withoutGlobalScopes()`, raw `DB::table()` or a manual `company_id` lookup on tenant data unless the
  reason is written in a comment.

## Conventions
- Views are namespaced and themed: `view('restaurant::admin.theme_one.supplier.index')`. New screens go in the
  current theme folder (`theme_one`). School views have no theme folder: `school::admin.classroom.index`.
- UI: Bootstrap 5.3 + Bootstrap Icons from CDN, jQuery, Notyf (toasts), SweetAlert2 (confirms), Select2.
  Admin CRUD screens usually post via AJAX and get a `JsonResponse` back.
- Restaurant admin routes are gated per section with `->middleware('permission:<key>')`. Keys are listed in
  `Modules\Restaurant\Models\Role::PERMISSIONS`. A new admin section needs a new key there.
- Money: `Modules\Restaurant\Support\Money::format()`. Default currency NPR. Local time: `Support\LocalTime`.
- School module style: thin controllers, Form Requests (`Http/Requests/<Entity>/`), and services
  (`Services/<Entity>/<Entity>Service.php`).
- Code comments explain *why*, in full sentences, matching the existing style.

## Local environment gotchas
- The local site runs as **www-data** (nginx + php-fpm) on hosts such as `first.sajilovoj.local` or
  `spice-route.test`. Test a tenant page with `curl -H "Host: <tenant-host>" ...` or `--resolve`.
- Rendering Blade from the CLI writes compiled views that www-data can't `touch()`. Then the site fails with
  "touch(): Utime failed". In CLI scripts set `VIEW_COMPILED_PATH` to a temp folder. If it already happened,
  run `php artisan view:clear`.
- `.env` holds real secrets (DB, mail, payment gateways, `ANTHROPIC_API_KEY`). Don't print it and don't commit it.

## Further rules
Topic rules are in `.claude/rules/` (some load only for matching paths). Agents are in `.claude/agents/`, and
skills are in `.claude/skills/`.
