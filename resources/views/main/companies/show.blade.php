@extends('main.layout')

@section('title', $company->name)

@section('content')
    <a href="{{ route('main.companies.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Workspaces</a>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-3">
        <h1 class="h3 fw-bold mb-0">{{ $company->name }} @include('main.companies._status')</h1>
        <form method="POST" action="{{ route('main.companies.status', $company) }}"
              onsubmit="return confirm('{{ $company->status ? 'Suspend this workspace? Its website and admin panel will stop loading (404) until you activate it again.' : 'Activate this workspace again?' }}')">
            @csrf @method('PATCH')
            <button class="btn {{ $company->status ? 'btn-outline-danger' : 'btn-success' }}">
                {{ $company->status ? 'Suspend workspace' : 'Activate workspace' }}
            </button>
        </form>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card"><div class="card-body">
                <h2 class="h6 fw-bold mb-3">Details</h2>
                <dl class="row mb-0">
                    <dt class="col-4 fw-medium text-secondary">Type</dt><dd class="col-8 text-capitalize">{{ $company->company_type }}</dd>
                    <dt class="col-4 fw-medium text-secondary">Email</dt><dd class="col-8">{{ $company->email ?? '—' }}</dd>
                    <dt class="col-4 fw-medium text-secondary">Phone</dt><dd class="col-8">{{ $company->phone ?? '—' }}</dd>
                    <dt class="col-4 fw-medium text-secondary">Address</dt><dd class="col-8">{{ $company->address ?? '—' }}</dd>
                    <dt class="col-4 fw-medium text-secondary">Sign-up</dt><dd class="col-8">{{ $company->isVerified() ? 'Finished' : 'Not finished (email not verified)' }}</dd>
                    <dt class="col-4 fw-medium text-secondary">Created</dt><dd class="col-8">{{ $company->created_at?->format('Y-m-d H:i') }}</dd>
                </dl>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card"><div class="card-body">
                <h2 class="h6 fw-bold mb-3">Domains</h2>
                <ul class="list-unstyled mb-0">
                    @forelse ($company->domains as $domain)
                        <li class="mb-1">
                            <a href="{{ request()->getScheme() }}://{{ $domain->domain }}" target="_blank" rel="noopener">{{ $domain->domain }}</a>
                            @if ($domain->is_primary)<span class="badge text-bg-light">primary</span>@endif
                        </li>
                    @empty
                        <li class="text-secondary">No domains.</li>
                    @endforelse
                </ul>
            </div></div>
        </div>
    </div>
@endsection
