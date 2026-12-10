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
    </div>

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
                        <td><div style="display:flex;align-items:center;gap:12px"><x-avatar :user="$s" /><div><b>{{ $s->name }}</b><div class="muted" style="font-size:12px">{{ $s->login_id }}</div></div></div></td>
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
