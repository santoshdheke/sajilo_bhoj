---
name: module-crud
description: Scaffold a complete, tenant-safe CRUD section in a module (migration, model, controller, routes, permission, Blade page, sidebar link). Use when asked to add a new admin section/resource such as "add coupons", "add expenses page" or "manage vendors".
argument-hint: "<Module> <Entity> e.g. Restaurant Expense"
---
# Module CRUD scaffold

Arguments: `$ARGUMENTS` (module name, then entity name in singular StudlyCase). If either is missing, ask for it.

Before you start, read one complete existing section of the same module and copy its patterns exactly.
Reference sections:
- Restaurant: Supplier (`Http/Controllers/Admin/SupplierController.php`, `resources/views/admin/theme_one/supplier/`).
  The page has an AJAX modal form, JSON responses and Notyf toasts.
- School: Classroom (`ClassroomController` → `Requests/Classroom/*` → `Services/Classroom/ClassroomService`).
- Shop: pick the closest section under `Modules/Shop/app/Http/Controllers/Admin`.

## Steps
1. **Migration** in `Modules/<Module>/database/migrations/`, dated today:
   - `protected $connection = '<module lowercase>';`
   - `$table->foreignId('company_id')->constrained(Databases::common('companies'))->cascadeOnDelete();`
   - money as `decimal(12, 2)`, timestamps, and indexes on the columns used for filtering.
2. **Model** in `Modules/<Module>/app/Models/<Entity>.php`: the module's tenancy trait (`BelongsToCompany`,
   `BelongsToShop`, ...), `$connection`, an explicit `$fillable` (never `$guarded = []`), `$casts`, and relations.
3. **Factory**, if the module has a factories folder.
4. **Controller** in `Http/Controllers/Admin/<Entity>Controller.php`: index / store / update / destroy, following
   the reference section. Validation `exists:`/`unique:` rules must include the company condition.
   School: also add the Form Requests and the Service.
5. **Permission** (Restaurant): use the `add-permission` skill to add `<entities>.manage`.
6. **Routes** in `Modules/<Module>/routes/admin.php`, inside a `Route::middleware('permission:<key>')` group,
   with names `admin.<entity>.*` (School: `school.admin.<entities>.*`).
7. **View** `resources/views/admin/theme_one/<entity>/index.blade.php`, extending the module's admin layout.
   It has a table, an empty state, and a create/edit modal. Delete asks for confirmation with SweetAlert2.
8. **Sidebar link** in `resources/views/admin/theme_one/component/layout.blade.php`, wrapped in
   `@if(auth()->user()?->hasPermission('<key>'))`. Also add the page title in the `'admin.<entity>.*' => '<Title>'` map there.
9. **Verify**:
   - `php -l` on every new PHP file. Match the reference section's formatting (no Pint).
   - `php artisan migrate` (only `migrate`, never `fresh`).
   - Load the page with the `smoke-test` skill.
   - Optionally ask the `test-writer` agent for tests, including tenant isolation.

At the end, list every file created or changed and anything left for the user (e.g. adding the permission to plans).
