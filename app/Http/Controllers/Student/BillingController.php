<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\BalanceEntry;
use App\Models\EtransferPayment;
use App\Services\StripeService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        return view('student.billing', [
            'entries' => BalanceEntry::where('student_id', $me->id)->latest()->limit(50)->get(),
            'etransfers' => EtransferPayment::where('student_id', $me->id)->latest()->limit(10)->get(),
        ]);
    }

    public function checkout(Request $request, StripeService $stripe)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:' . StripeService::MIN_CLASSES, 'max:' . StripeService::MAX_CLASSES]]);

        try {
            return redirect()->away($stripe->checkoutUrl($request->user(), (int) $data['qty']));
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Could not start the payment. Please try again.');
        }
    }

    /** Stripe sends the student back here after paying. */
    public function success(Request $request, StripeService $stripe)
    {
        $sessionId = (string) $request->query('session_id');
        if ($sessionId === '') {
            return redirect()->route('student.billing.index');
        }

        try {
            $payment = $stripe->fulfill($sessionId);
        } catch (\Throwable $e) {
            report($e);
            $payment = null;
        }

        if ($payment && $payment->student_id === $request->user()->id) {
            return redirect()->route('student.dashboard')->with('status', 'Payment received. ' . $payment->classes_added . ' ' . str('class')->plural($payment->classes_added) . ' added.');
        }

        return redirect()->route('student.billing.index')->with('status', 'We are confirming your payment. Your classes appear here in a minute.');
    }
}
