<?php

namespace App\Http\Controllers;

use App\Models\EtransferPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Receipts are kept outside /public. Only coordinators and the student who uploaded one may open it. */
class EtransferReceiptController extends Controller
{
    public function __invoke(Request $request, EtransferPayment $etransfer)
    {
        $me = $request->user();
        abort_unless($me->isAdmin() || $me->id === $etransfer->student_id, 403);
        abort_unless($etransfer->receipt_path && Storage::disk('local')->exists($etransfer->receipt_path), 404, 'No receipt was uploaded.');

        return Storage::disk('local')->download($etransfer->receipt_path, $etransfer->receipt_name ?: basename($etransfer->receipt_path));
    }
}
