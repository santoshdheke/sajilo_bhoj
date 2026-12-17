@extends('main.layout')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 fw-bold mb-4">Dashboard</h1>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card stat p-3"><div class="text-secondary">All workspaces</div><div class="num">{{ $total }}</div></div>
        </div>
        @foreach ($types as $type => $count)
            <div class="col-6 col-lg-3">
                <a class="card stat p-3 text-decoration-none text-reset" href="{{ route('main.companies.index', ['type' => $type]) }}">
                    <div class="text-secondary text-capitalize">{{ $type }}s</div>
                    <div class="num">{{ $count['total'] }}</div>
                    @if ($count['suspended'])<div class="small text-danger">{{ $count['suspended'] }} suspended</div>@endif
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <a class="card p-3 text-decoration-none text-reset" href="{{ route('main.companies.index', ['status' => 'suspended']) }}">
                <div class="text-secondary">Suspended workspaces</div><div class="fs-4 fw-bold">{{ $suspended }}</div>
            </a>
        </div>
        <div class="col-md-6">
            <div class="card p-3">
                <div class="text-secondary">Pending Refer &amp; Earn withdrawals</div><div class="fs-4 fw-bold">{{ $pendingWithdrawals }}</div>
                <div class="small text-secondary">Pay out with <code>php artisan referrals:withdrawals</code></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 fw-bold mb-3">Latest sign-ups</h2>
            @include('main.companies._table', ['companies' => $latest])
        </div>
    </div>
@endsection
