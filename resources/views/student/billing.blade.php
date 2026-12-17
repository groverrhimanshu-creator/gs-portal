@php
    $u = auth()->user();
    $left = $u->classes_balance;
    $price = (float) ($u->price_per_class ?? 0);
@endphp
<x-app-layout title="Billing" subtitle="Pay by card, or send an Interac e-Transfer if you are in Canada">
    <div class="grid-auto">
        <x-stat label="Classes left" :value="$left" :note="$left > 0 ? 'Join class is on' : 'Join class is paused'" icon="calendar" :tone="$left <= 0 ? 'red' : ($left <= 2 ? 'amber' : 'green')" />
        <x-stat label="Price per class" :value="$price ? $u->currency . ' ' . number_format($price, 2) : 'Not set'" note="Set by your coordinator" icon="card" tone="blue" />
        <x-stat label="Credit kept" :value="$u->currency . ' ' . number_format($u->credit, 2)" note="Used on your next payment" icon="check" tone="green" />
    </div>

    @if (request('cancelled'))
        <div class="banner warn"><x-icon name="alert" /><div>Payment cancelled. You have not been charged.</div></div>
    @endif

    <section class="card" style="max-width:640px;display:flex;flex-direction:column;gap:18px">
        <div>
            <h2 style="font-size:17px;font-weight:700">Buy classes</h2>
            <p class="muted" style="margin:4px 0 0;font-size:13px">You pay on Stripe's secure page. Classes are added as soon as the payment goes through.</p>
        </div>

        @if ($price > 0)
            <form method="POST" action="{{ route('student.billing.checkout') }}" id="buyForm" style="display:flex;flex-direction:column;gap:18px">
                @csrf
                <div>
                    <div class="lbl" style="margin-bottom:8px">How many classes?</div>
                    <div class="seg full" id="qtySeg" role="group" aria-label="Number of classes">
                        @foreach ([5, 10, 20, 40] as $q)<button type="button" data-q="{{ $q }}" class="{{ $q === 10 ? 'on' : '' }}">{{ $q }}</button>@endforeach
                    </div>
                </div>
                <div class="field" style="max-width:220px">
                    <label for="qty">Or type a number</label>
                    <input class="in" type="number" id="qty" name="qty" min="1" max="{{ \App\Services\StripeService::MAX_CLASSES }}" value="10" required>
                    <x-input-error :messages="$errors->get('qty')" />
                </div>
                <div class="sumbox">
                    <div><span class="muted">Price per class</span><b>{{ $u->currency }} {{ number_format($price, 2) }}</b></div>
                    <div><span class="muted">Classes</span><b id="qtyOut">10</b></div>
                    <div style="border-top:1px solid #E3E8E4;padding-top:10px"><span class="muted">Total</span><b style="font-size:20px" id="totOut"></b></div>
                </div>
                <button class="btn btn-p btn-lg"><x-icon name="card" /> Pay by card</button>
            </form>
            <script>
                (function () {
                    var price = {{ $price }}, cur = @json($u->currency);
                    var qty = document.getElementById('qty');
                    function paint() {
                        var q = Math.max(1, parseInt(qty.value || '0', 10) || 0);
                        document.getElementById('qtyOut').textContent = q;
                        document.getElementById('totOut').textContent = cur + ' ' + (Math.round(price * 100) * q / 100).toFixed(2);
                        document.querySelectorAll('#qtySeg button').forEach(function (b) { b.classList.toggle('on', +b.dataset.q === q); });
                    }
                    document.querySelectorAll('#qtySeg button').forEach(function (b) { b.addEventListener('click', function () { qty.value = b.dataset.q; paint(); }); });
                    qty.addEventListener('input', paint);
                    paint();
                })();
            </script>
        @else
            <div class="banner warn"><x-icon name="alert" /><div>Your price per class has not been set yet. Please contact your coordinator.</div></div>
        @endif
        <p class="hint">Paid another way (bank transfer or cash)? Tell your coordinator and they will add your classes.</p>
    </section>

    @if ($u->country === 'CA')
        <section class="card" style="max-width:640px;display:flex;flex-direction:column;gap:18px">
            <div>
                <h2 style="font-size:17px;font-weight:700">Pay by Interac e-Transfer</h2>
                <p class="muted" style="margin:4px 0 0;font-size:13px">Send the e-Transfer from your bank, then tell us the transaction number or upload the receipt. Your classes are added once a coordinator confirms it.</p>
            </div>

            @if (!config('portal.etransfer_email'))
                <div class="banner warn"><x-icon name="alert" /><div>Please ask your coordinator for the e-Transfer email address.</div></div>
            @elseif ($price <= 0)
                <div class="banner warn"><x-icon name="alert" /><div>Your price per class has not been set yet. Please contact your coordinator.</div></div>
            @else
                <form method="POST" action="{{ route('student.billing.etransfer') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:18px">
                    @csrf
                    <div class="field" style="max-width:220px">
                        <label for="et_qty">How many classes are you paying for?</label>
                        <input class="in" type="number" id="et_qty" name="qty" min="1" max="200" value="{{ old('qty', 10) }}" required>
                        <x-input-error :messages="$errors->get('qty')" />
                    </div>
                    <div class="sumbox">
                        <div><span class="muted">Amount to send</span><b style="font-size:20px" id="etTot"></b></div>
                        <div><span class="muted">Send it to</span><b>{{ config('portal.etransfer_email') }}</b></div>
                        @if (config('portal.etransfer_note'))<div><span class="muted">Note</span><b>{{ config('portal.etransfer_note') }}</b></div>@endif
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="reference">Transaction (confirmation) number</label>
                            <input class="in" id="reference" name="reference" value="{{ old('reference') }}" maxlength="60" placeholder="e.g. CAbCd1Ef">
                            <x-input-error :messages="$errors->get('reference')" />
                        </div>
                        <div class="field">
                            <label for="receipt">Or upload your receipt (photo or PDF)</label>
                            <input class="in" type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf" style="padding:10px 14px">
                            <x-input-error :messages="$errors->get('receipt')" />
                        </div>
                        <div class="field full">
                            <label for="note">Anything we should know? (optional)</label>
                            <input class="in" id="note" name="note" value="{{ old('note') }}" maxlength="255">
                        </div>
                    </div>
                    <button class="btn btn-p btn-lg">I have sent the e-Transfer</button>
                </form>
                <script>
                    (function () {
                        var price = {{ $price }}, cur = @json($u->currency), q = document.getElementById('et_qty');
                        function paint() { var n = Math.max(1, parseInt(q.value || '0', 10) || 0); document.getElementById('etTot').textContent = cur + ' ' + (Math.round(price * 100) * n / 100).toFixed(2); }
                        q.addEventListener('input', paint); paint();
                    })();
                </script>
            @endif

            @if ($etransfers->isNotEmpty())
                <div>
                    <div class="lbl" style="margin-bottom:8px">Your e-Transfer requests</div>
                    <div class="scroll">
                        <table class="tbl" style="min-width:480px">
                            <thead><tr><th>Date</th><th>Classes</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                            @foreach ($etransfers as $e)
                                @php
                                    $b = $e->badge();
                                @endphp
                                <tr>
                                    <td>{{ $e->created_at->timezone($u->timezone)->format('d M Y, H:i') }}</td>
                                    <td>{{ $e->classes }}</td>
                                    <td>{{ $e->currency }} {{ number_format($e->amount, 2) }}</td>
                                    <td><span class="pill {{ $b[0] }}">{{ $b[1] }}</span>@if ($e->status === 'rejected' && $e->review_note)<div class="muted" style="font-size:12px;margin-top:3px">{{ $e->review_note }}</div>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    @endif

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>History</h2></div>
        <div class="scroll">
            <table class="tbl" style="min-width:520px">
                <thead><tr><th>Date</th><th>What</th><th>Classes</th><th>Balance</th></tr></thead>
                <tbody>
                @forelse ($entries as $e)
                    <tr>
                        <td>{{ $e->created_at->timezone($u->timezone)->format('d M Y, H:i') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($e->reason)) }}@if($e->amount) · {{ $e->currency }} {{ number_format($e->amount, 2) }}@endif @if($e->method) · {{ $e->method }}@endif</td>
                        <td><span class="pill {{ $e->change < 0 ? 'late' : 'ok' }}">{{ $e->change > 0 ? '+' : '' }}{{ $e->change }}</span></td>
                        <td style="font-weight:600">{{ $e->balance_after }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No payments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
