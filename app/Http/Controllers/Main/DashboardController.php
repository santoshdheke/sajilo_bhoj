<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Models\Billing\WithdrawalRequest;
use App\Models\Company;
use Illuminate\View\View;

/** Control-panel overview: workspaces per type, suspended ones, latest sign-ups. */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $byType = Company::query()
            ->selectRaw('company_type, count(*) as total, sum(case when status then 0 else 1 end) as suspended')
            ->groupBy('company_type')
            ->get()
            ->keyBy('company_type');

        return view('main.dashboard', [
            'types' => collect(Company::TYPES)->mapWithKeys(fn ($type) => [$type => [
                'total' => (int) ($byType[$type]->total ?? 0),
                'suspended' => (int) ($byType[$type]->suspended ?? 0),
            ]]),
            'total' => Company::count(),
            'suspended' => Company::where('status', false)->count(),
            'pendingWithdrawals' => WithdrawalRequest::where('status', 'pending')->count(),
            'latest' => Company::with('domains')->latest()->limit(8)->get(),
        ]);
    }
}
