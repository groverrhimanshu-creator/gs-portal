<x-app-layout :title="$user->name" :subtitle="$user->login_id . ' · ' . ($role === 'student' ? 'Student' : 'Teacher')">
    <x-slot name="actions">
        <a href="{{ route('admin.users.index', ['tab' => $role === 'teacher' ? 'teachers' : 'students']) }}" class="btn btn-s"><x-icon name="back" /> Back</a>
    </x-slot>

    @if ($role === 'student')
        <div class="grid-auto">
            <x-stat label="Classes left" :value="$user->classes_balance" :note="$user->classes_balance <= 0 ? 'Join class is blocked until payment' : 'Join class is on'" icon="calendar" :tone="$user->classes_balance <= 0 ? 'red' : ($user->classes_balance <= 2 ? 'amber' : 'green')" />
            <x-stat label="Price per class" :value="$user->price_per_class ? $user->currency . ' ' . number_format($user->price_per_class, 2) : 'Not set'" icon="card" tone="blue" />
            <x-stat label="Credit kept" :value="$user->currency . ' ' . number_format($user->credit, 2)" note="Leftover after whole classes" icon="check" tone="green" />
        </div>

        @if (!auth()->user()->isHead())
            <div class="card" style="font-size:14px">Payments are recorded by the head coordinator.</div>
        @else
        <form method="POST" action="{{ route('admin.users.payment', $user) }}" class="card" style="display:flex;flex-direction:column;gap:18px">
            @csrf
            <div>
                <h2 style="font-size:17px;font-weight:700">Record manual payment</h2>
                <p class="muted" style="margin:4px 0 0;font-size:13px">Cash, bank transfer or e-Transfer. (Students in Canada can also submit e-Transfers themselves; approve those on the Payments page.) Classes added = amount ÷ price per class, e.g. 130 ÷ 13 = 10.</p>
            </div>
            <div class="form-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
                <div class="field">
                    <x-input-label for="amount" :value="'Amount received (' . $user->currency . ')'" />
                    <x-text-input id="amount" type="number" step="0.01" min="0.01" name="amount" :value="old('amount')" required />
                    <x-input-error :messages="$errors->get('amount')" />
                </div>
                <div class="field">
                    <x-input-label for="method" value="Method" />
                    <select id="method" name="method" class="in">
                        @foreach (['Bank transfer', 'Interac e-Transfer', 'Cash', 'Other'] as $m)
                            <option @selected(old('method') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <x-input-label for="note" value="Reference or note" />
                    <x-text-input id="note" name="note" :value="old('note')" />
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end"><button class="btn btn-p"><x-icon name="check" /> Mark as paid</button></div>
        </form>
        @endif
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card" style="display:flex;flex-direction:column;gap:24px">
        @csrf
        @method('PUT')
        <h2 style="font-size:17px;font-weight:700">Details</h2>
        @include('admin.users._form')
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a href="{{ route('admin.users.index', ['tab' => $role === 'teacher' ? 'teachers' : 'students']) }}" class="btn btn-s">Back</a>
            <button class="btn btn-p">Save changes</button>
        </div>
    </form>

    <div class="card" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between">
        <div style="font-size:14px">Account is <span class="pill {{ $user->is_active ? 'ok' : 'mute' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <form method="POST" action="{{ route('admin.users.reset', $user) }}" data-confirm="A new temporary password will be created. You will see it on screen{{ $user->email ? ' and it is emailed to ' . $user->email : '' }}." data-confirm-title="Reset password?" data-confirm-btn="Yes, reset it">@csrf<button class="btn btn-s">Reset password</button></form>
            <form method="POST" action="{{ route('admin.users.toggle', $user) }}" @if($user->is_active) data-confirm="They will be signed out and cannot log in until you activate them again." data-confirm-title="Deactivate {{ $user->name }}?" data-confirm-btn="Yes, deactivate" data-danger="1" @endif>@csrf<button class="btn {{ $user->is_active ? 'btn-d' : 'btn-s' }}">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button></form>
        </div>
    </div>

    @if ($role === 'student')
        <section class="card" style="padding:0">
            <div class="cardhead"><h2>Class history</h2></div>
            <div class="scroll">
                <table class="tbl" style="min-width:560px">
                    <thead><tr><th>Date</th><th>What</th><th>Classes</th><th>Balance</th><th>By</th></tr></thead>
                    <tbody>
                    @forelse ($entries as $e)
                        <tr>
                            <td>{{ $e->created_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($e->reason)) }}@if($e->amount) · {{ $e->currency }} {{ $e->amount }}@endif @if($e->method) · {{ $e->method }}@endif</td>
                            <td><span class="pill {{ $e->change < 0 ? 'late' : 'ok' }}">{{ $e->change > 0 ? '+' : '' }}{{ $e->change }}</span></td>
                            <td style="font-weight:600">{{ $e->balance_after }}</td>
                            <td class="muted">{{ $e->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No payments yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-app-layout>
