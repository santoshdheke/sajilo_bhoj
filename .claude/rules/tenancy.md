---
paths:
  - "Modules/**/app/Models/**/*.php"
  - "Modules/**/app/Http/**/*.php"
  - "Modules/**/app/Support/**/*.php"
  - "Modules/**/app/Services/**/*.php"
---
# Tenant isolation

One company's data must never leak to another company. Every change to models, controllers, services or
queries in a module must keep this true.

- A new model that stores per-company data:
  - Restaurant: `use BelongsToCompany;` (+ `BelongsToBranch` if it is per branch), `protected $connection = 'restaurant';`
  - Shop: `use BelongsToShop;`, `protected $connection = 'shop';`
  - School: `protected $connection = 'school';` and scope through the school's company the same way the
    existing School models do.
- Its migration needs a `company_id` column (see the migrations rule for the cross-database foreign key).
- Look up records through the scoped model, e.g. `Supplier::findOrFail($id)` or route model binding. Never look
  up a record by an id that came from the request on an unscoped query.
- `withoutGlobalScope('company')`, `withoutGlobalScopes()`, `DB::table(...)` and `DB::connection(...)->table(...)`
  on tenant tables bypass the scope. Only use them with a comment that says why, and add the
  `where('company_id', Tenancy::company()->id)` yourself.
- Validation `exists:` / `unique:` rules don't apply the global scope. Add the company condition, e.g.
  `Rule::exists('restaurant.suppliers', 'id')->where('company_id', Tenancy::company()->id)`.
- Queued jobs and console commands have no request, so `Tenancy::company()` is null there. Pass the company id
  explicitly.
- Plan limits: check `Support\PlanLimits` before creating records that the plan caps (tables, users, menu items...).
