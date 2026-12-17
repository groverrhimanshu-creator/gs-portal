<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceEntry;
use App\Models\EtransferPayment;
use App\Models\User;
use App\Services\BalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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

        // Money received this month, per currency (never add CAD to USD).
        $revenue = BalanceEntry::whereIn('reason', ['manual_payment', 'stripe'])
            ->where('created_at', '>=', $monthStart)
            ->selectRaw('currency, SUM(amount) as total, COUNT(*) as n')
            ->groupBy('currency')->get();

        $due = User::where('role', 'student')->where('is_active', true)->where('classes_balance', '<=', 2)->orderBy('classes_balance')->get();

        $pending = EtransferPayment::with('student')->where('status', 'pending')->oldest()->get();
        $reviewed = EtransferPayment::with(['student', 'reviewer'])->where('status', '!=', 'pending')->latest('reviewed_at')->limit(10)->get();

        return view('admin.payments', compact('payments', 'revenue', 'due', 'pending', 'reviewed'));
    }

    /** Head coordinator: the money arrived. Adds the classes exactly like a manual payment. */
    public function approve(Request $request, EtransferPayment $etransfer, BalanceService $balance): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01', 'max:100000']]);

        try {
            DB::transaction(function () use ($etransfer, $data, $balance, $request) {
                $e = EtransferPayment::whereKey($etransfer->id)->lockForUpdate()->firstOrFail();
                if (!$e->isPending()) {
                    throw new InvalidArgumentException('This request was already reviewed.');
                }
                $balance->recordPayment(
                    $e->student, (float) $data['amount'], 'Interac e-Transfer',
                    'Ref: ' . ($e->reference ?: 'receipt uploaded'), $request->user()->id
                );
                $e->update([
                    'status' => 'approved', 'amount' => $data['amount'],
                    'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
                ]);
            });
        } catch (InvalidArgumentException $ex) {
            return back()->with('error', $ex->getMessage());
        }

        return back()->with('status', 'Approved. Classes were added for ' . $etransfer->student->name . '.');
    }

    public function reject(Request $request, EtransferPayment $etransfer): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        if (!$etransfer->isPending()) {
            return back()->with('error', 'This request was already reviewed.');
        }
        $etransfer->update([
            'status' => 'rejected', 'review_note' => $data['reason'],
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
        ]);

        return back()->with('status', 'Request turned down. The student can see your reason.');
    }
}
