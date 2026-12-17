<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EtransferPayment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A Canadian student tells us they sent an Interac e-Transfer. A coordinator confirms it. */
class EtransferController extends Controller
{
    public function store(Request $request)
    {
        $me = $request->user();

        if ($me->country !== 'CA') {
            abort(403, 'e-Transfer is for students in Canada.');
        }
        if (!$me->price_per_class || (float) $me->price_per_class <= 0) {
            return back()->with('error', 'Your price per class has not been set yet. Please contact your coordinator.');
        }
        if (EtransferPayment::where('student_id', $me->id)->where('status', 'pending')->count() >= 3) {
            return back()->with('error', 'You already have 3 payments waiting to be confirmed. Please wait for those first.');
        }

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:200'],
            'reference' => [
                'nullable', 'required_without:receipt', 'string', 'max:60', 'regex:/^[A-Za-z0-9 \-]+$/',
                // the same transaction number cannot be used twice (unless that request was turned down)
                Rule::unique('etransfer_payments', 'reference')->where(fn ($q) => $q->where('status', '!=', 'rejected')),
            ],
            'receipt' => ['nullable', 'required_without:reference', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'reference.required_without' => 'Enter the transaction (confirmation) number, or upload your receipt.',
            'receipt.required_without' => 'Upload your receipt, or enter the transaction number.',
            'reference.unique' => 'That transaction number has already been submitted.',
            'reference.regex' => 'The transaction number can only have letters, numbers, spaces and dashes.',
        ]);

        $qty = (int) $data['qty'];
        $amount = ((int) round((float) $me->price_per_class * 100) * $qty) / 100;
        $file = $request->file('receipt');

        EtransferPayment::create([
            'student_id' => $me->id,
            'classes' => $qty,
            'amount' => $amount,
            'currency' => $me->currency,
            'reference' => filled($data['reference'] ?? null) ? trim($data['reference']) : null,
            'receipt_path' => $file ? $file->store('etransfers', 'local') : null,
            'receipt_name' => $file?->getClientOriginalName(),
            'student_note' => $data['note'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Thank you. Your e-Transfer details were sent to the coordinator. Your classes are added as soon as it is confirmed.');
    }
}
