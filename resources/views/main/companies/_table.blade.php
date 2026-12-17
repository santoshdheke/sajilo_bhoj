<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th>Type</th><th>Domain</th><th>Email</th><th>Status</th><th>Created</th></tr></thead>
        <tbody>
        @forelse ($companies as $company)
            <tr>
                <td><a href="{{ route('main.companies.show', $company) }}" class="fw-semibold text-decoration-none">{{ $company->name }}</a></td>
                <td><span class="badge text-bg-light type-badge">{{ $company->company_type }}</span></td>
                <td class="small">{{ ($company->domains->firstWhere('is_primary', true) ?? $company->domains->first())?->domain ?? '—' }}</td>
                <td class="small">{{ $company->email ?? '—' }}</td>
                <td>@include('main.companies._status')</td>
                <td class="small text-secondary">{{ $company->created_at?->format('Y-m-d') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">No workspaces found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
