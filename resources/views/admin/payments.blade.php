<x-app-layout title="Payments" subtitle="Card payments from Stripe and manual payments you recorded">
    <x-slot name="actions">
        <form method="GET"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search student" class="search" aria-label="Search student"></form>
    </x-slot>

    <div class="grid-auto">
        @forelse ($revenue as $r)
            <x-stat :label="'Received this month (' . $r->currency . ')'" :value="$r->currency . ' ' . number_format($r->total, 2)" :note="$r->n . ' ' . str('payment')->plural($r->n)" icon="card" tone="green" />
        @empty
            <x-stat label="Received this month" value="0" note="No payments yet" icon="card" tone="green" />
        @endforelse
        <x-stat label="Students to chase" :value="$due->count()" note="2 or fewer classes left" icon="alert" tone="amber" />
        <x-stat label="e-Transfers to confirm" :value="$pending->count()" :note="$pending->count() ? 'Check the money arrived, then approve' : 'Nothing waiting'" icon="check" :tone="$pending->count() ? 'amber' : 'green'" />
    </div>

    @if ($pending->isNotEmpty() || $reviewed->isNotEmpty())
        <section class="card" style="padding:0">
            <div class="cardhead"><h2>Interac e-Transfers</h2><span class="muted" style="font-size:13px">Confirm in your bank that the money arrived, then approve</span></div>
            <div class="scroll">
                <table class="tbl" style="min-width:820px">
                    <thead><tr><th>Sent</th><th>Student</th><th>Classes</th><th>Amount</th><th>Proof</th><th style="text-align:right">Action</th></tr></thead>
                    <tbody>
                    @foreach ($pending as $e)
                        <tr>
                            <td>{{ $e->created_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}</td>
                            <td><a class="lnk" href="{{ route('admin.users.edit', $e->student_id) }}">{{ $e->student->name }}</a></td>
                            <td>{{ $e->classes }}</td>
                            <td style="font-weight:700">{{ $e->currency }} {{ number_format($e->amount, 2) }}</td>
                            <td>
                                @if ($e->reference)<div>Ref <b>{{ $e->reference }}</b></div>@endif
                                @if ($e->receipt_path)<a class="lnk" href="{{ route('etransfer.receipt', $e) }}">Open receipt</a>@endif
                                @if ($e->student_note)<div class="muted" style="font-size:12px">{{ $e->student_note }}</div>@endif
                            </td>
                            <td style="text-align:right">
                                @if (auth()->user()->isHead())
                                    <div style="display:inline-flex;flex-direction:column;gap:8px;align-items:flex-end">
                                        <form method="POST" action="{{ route('admin.etransfers.approve', $e) }}" style="display:flex;gap:6px;align-items:center">
                                            @csrf
                                            <input class="in" type="number" step="0.01" min="0.01" name="amount" value="{{ $e->amount }}" style="width:110px;min-height:36px" aria-label="Amount received">
                                            <button class="btn btn-p btn-sm">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.etransfers.reject', $e) }}" style="display:flex;gap:6px;align-items:center">
                                            @csrf
                                            <input class="in" name="reason" placeholder="Reason" required maxlength="255" style="width:150px;min-height:36px">
                                            <button class="btn btn-d btn-sm">Turn down</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="muted" style="font-size:13px">Waiting for the head coordinator</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @foreach ($reviewed as $e)
                        @php($b = $e->badge())
                        <tr style="opacity:.8">
                            <td>{{ $e->created_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}</td>
                            <td>{{ $e->student->name }}</td>
                            <td>{{ $e->classes }}</td>
                            <td>{{ $e->currency }} {{ number_format($e->amount, 2) }}</td>
                            <td>@if ($e->reference)Ref {{ $e->reference }}@endif @if ($e->receipt_path)<a class="lnk" href="{{ route('etransfer.receipt', $e) }}">Receipt</a>@endif</td>
                            <td style="text-align:right"><span class="pill {{ $b[0] }}">{{ $b[1] }}</span><div class="muted" style="font-size:12px">{{ $e->reviewer?->name }}@if ($e->review_note) · {{ $e->review_note }}@endif</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Payment history</h2></div>
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>Date</th><th>Student</th><th>Amount</th><th>Classes</th><th>Method</th><th>Recorded by</th></tr></thead>
                <tbody>
                @forelse ($payments as $p)
                    <tr>
                        <td>{{ $p->created_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}</td>
                        <td><a class="lnk" href="{{ route('admin.users.edit', $p->student_id) }}">{{ $p->student->name }}</a></td>
                        <td style="font-weight:700">{{ $p->currency }} {{ number_format($p->amount, 2) }}</td>
                        <td><span class="pill ok">+{{ $p->change }}</span></td>
                        <td>@if ($p->reason === 'stripe')<span class="pill info">Card</span>@else<span class="pill mute">{{ $p->method ?: 'Manual' }}</span>@endif</td>
                        <td class="muted">{{ $p->creator?->name ?? ($p->reason === 'stripe' ? 'Stripe' : 'System') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No payments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="pagi">{{ $payments->links() }}</div>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Students who need to pay</h2></div>
        <div class="scroll">
            <table class="tbl" style="min-width:520px">
                <thead><tr><th>Student</th><th>Status</th><th>Price per class</th><th style="text-align:right">Action</th></tr></thead>
                <tbody>
                @forelse ($due as $s)
                    <tr>
                        <td><div style="display:flex;align-items:center;gap:12px"><x-avatar :user="$s" /><div><b>{{ $s->name }}</b><div class="muted" style="font-size:12px">{{ $s->email }}</div></div></div></td>
                        <td>@if ($s->classes_balance <= 0)<span class="pill late">No classes left</span>@else<span class="pill warn">{{ $s->classes_balance }} left</span>@endif</td>
                        <td>{{ $s->price_per_class ? $s->currency . ' ' . number_format($s->price_per_class, 2) : 'Not set' }}</td>
                        <td style="text-align:right"><a href="{{ route('admin.users.edit', $s) }}" class="btn btn-s btn-sm">Record payment</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Everyone is paid up.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
