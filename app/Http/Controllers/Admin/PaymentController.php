<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceEntry;
use App\Models\User;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $tz = $request->user()->timezone;
        $monthStart = now($tz)->startOfMonth()->utc();

        $payments = BalanceEntry::with(['student', 'creator'])
            ->whereIn('reason', ['manual_payment', 'stripe'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%' . $request->input('q') . '%')))
            ->latest()->paginate(25)->withQueryString();

        // Money received this month, per currency (never add USD to INR).
        $revenue = BalanceEntry::whereIn('reason', ['manual_payment', 'stripe'])
            ->where('created_at', '>=', $monthStart)
            ->selectRaw('currency, SUM(amount) as total, COUNT(*) as n')
            ->groupBy('currency')->get();

        $due = User::where('role', 'student')->where('is_active', true)->where('classes_balance', '<=', 2)->orderBy('classes_balance')->get();

        return view('admin.payments', compact('payments', 'revenue', 'due'));
    }
}
