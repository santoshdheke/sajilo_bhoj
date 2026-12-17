<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Every workspace (restaurant, shop, school) from the control panel: list, details, suspend / activate. */
class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(Company::TYPES)],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $companies = Company::with('domains')
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('company_type', $type))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status === 'active'))
            ->when($filters['q'] ?? null, fn (Builder $query, $q) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhereHas('domains', fn (Builder $query) => $query->where('domain', 'like', "%{$q}%"))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('main.companies.index', compact('companies', 'filters'));
    }

    public function show(Company $company): View
    {
        $company->load('domains');

        return view('main.companies.show', compact('company'));
    }

    /** companies.status = false: each module's tenant middleware (ResolveTenant, ResolveShop, ResolveSchool) then answers 404. */
    public function toggleStatus(Company $company): RedirectResponse
    {
        $company->update(['status' => ! $company->status]);

        return back()->with('success', $company->status
            ? "{$company->name} is active again."
            : "{$company->name} has been suspended.");
    }
}
