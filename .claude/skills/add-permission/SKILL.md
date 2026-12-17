---
name: add-permission
description: Add a new Restaurant admin permission key and wire it everywhere it must appear (Role::PERMISSIONS, default roles, route middleware, sidebar, plan features). Use when a new admin section needs access control.
argument-hint: "<key> <Label> e.g. expenses.manage Expenses"
---
# Add a Restaurant permission

Arguments: `$ARGUMENTS`. The key is `<section>.manage` or `<section>.view`. The label is what the Roles screen shows.

How access works: `User::hasPermission($key)` is true only when the user's **role** has the key (or `*` for
Owner) **and** the company's **plan** has it as a feature (`Plan::hasFeature`). The `permission:` route
middleware (`EnsureUserHasPermission`) tells the owner to upgrade when only the plan is missing it.

## Steps
1. Add `'<key>' => '<Label>'` to `Modules/Restaurant/app/Models/Role.php` → `PERMISSIONS`, next to the related keys.
2. Decide which default roles get it in `Modules/Restaurant/app/Support/DefaultRoles.php` (usually Manager).
   Ask the user if it's unclear. This only affects new restaurants. Existing roles keep their permissions, so tell
   the user they need to tick the new key on the Roles screen.
3. Protect the routes in `Modules/Restaurant/routes/admin.php`: `Route::middleware('permission:<key>')->group(...)`.
4. Guard the sidebar link (and any buttons on other pages) in
   `resources/views/admin/theme_one/component/layout.blade.php` with `auth()->user()?->hasPermission('<key>')`.
5. Plans: find how plan features are stored (`app/Models/Billing/Plan.php`, the `add_features_to_plans_table`
   migration, `config/billing.php`) and add the key to the plans that should include it. **Ask the user which
   plans** before you change anything there, because it affects what customers pay for.
6. Check with `grep -rn "'<key>'" Modules/Restaurant app config` that every place above is covered.
