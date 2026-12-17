@extends('main.layout')

@section('title', 'Workspaces')

@section('content')
    <h1 class="h3 fw-bold mb-4">Workspaces</h1>

    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-5"><input name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Search name, email, phone or domain"></div>
        <div class="col-md-3">
            <select name="type" class="form-select">
                <option value="">All types</option>
                @foreach (\App\Models\Company::TYPES as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? null) === $type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Any status</option>
                <option value="active" @selected(($filters['status'] ?? null) === 'active')>Active</option>
                <option value="suspended" @selected(($filters['status'] ?? null) === 'suspended')>Suspended</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    </form>

    <div class="card"><div class="card-body">@include('main.companies._table')</div></div>
    <div class="mt-3">{{ $companies->links() }}</div>
@endsection
