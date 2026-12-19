@php($u = auth()->user())
@php($left = $u->classes_balance)
@php($hour = now($u->timezone)->hour)
<x-app-layout title="Home">
    <div>
        <div style="font-size:24px;font-weight:800">{{ $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') }}, {{ \Illuminate\Support\Str::of($u->name)->before(' ') }}</div>
        <div class="muted" style="font-size:14px;margin-top:4px">{{ $left > 0 ? "You have $left " . \Illuminate\Support\Str::plural('class', $left) . ' left.' : 'Your classes are paused until payment.' }}</div>
    </div>

    @if ($left <= 0)
        <div class="banner bad">
            <x-icon name="alert" />
            <div><b>You have no classes left.</b> You can still see your schedule and homework, but joining class is paused until payment. Please contact your coordinator or buy more classes.</div>
        </div>
    @elseif ($left <= 2)
        <div class="banner warn">
            <x-icon name="alert" />
            <div><b>Only {{ $left }} {{ \Illuminate\Support\Str::plural('class', $left) }} left.</b> Renew now so your lessons continue without a break.</div>
        </div>
    @endif

    <div class="grid-auto">
        <x-stat label="Classes left" :value="$left" :note="$left > 0 ? 'Join class is on' : 'Join class is paused'" icon="calendar" :tone="$left <= 0 ? 'red' : ($left <= 2 ? 'amber' : 'green')" />
        <x-stat label="Price per class" :value="$u->price_per_class ? $u->currency . ' ' . number_format($u->price_per_class, 2) : '-'" note="Set by your coordinator" icon="card" tone="blue" />
        <x-stat label="Your time zone" :value="str_replace('_', ' ', $u->timezone)" note="All class times are shown in this zone" icon="globe" tone="green" />
    </div>

    @if ($toRate->isNotEmpty())
        <section class="card" style="padding:0">
            <div class="cardhead"><h2>How was your class?</h2><span class="pill warn">{{ $toRate->count() }} waiting</span></div>
            <div style="padding:6px 22px 12px">
                @foreach ($toRate as $c)
                    <div class="rowline" style="flex-wrap:wrap;align-items:flex-start">
                        <div style="flex:1 1 190px;min-width:0">
                            <div style="font-weight:700;font-size:14px">{{ $c->subject }}</div>
                            <div class="muted" style="font-size:13px">with {{ $c->teacher->name }} · {{ $c->startsFor($u)->format('D d M, H:i') }}</div>
                        </div>
                        <x-feedback-form :c="$c" :action="route('student.feedback.store', $c)" prompt="Tell us how it went (optional)" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Upcoming classes</h2></div>
        <div style="padding:6px 22px 10px">
            @forelse ($upcoming as $c)
                <div class="rowline" style="flex-wrap:wrap">
                    <div style="width:110px;flex:none"><div style="font-weight:700;font-size:15px">{{ $c->startsFor($u)->format('H:i') }}</div><div class="muted" style="font-size:12px">{{ $c->startsFor($u)->format('D d M') }} · {{ $c->duration_minutes }} min</div></div>
                    <div style="flex:1 1 200px;min-width:0">
                        <div style="font-weight:700;font-size:14px">{{ $c->subject }}</div>
                        <div class="muted" style="font-size:13px">with {{ $c->teacher->name }}</div>
                    </div>
                    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px">
                        <x-resched :c="$c" :viewer="$u" :detail="true" />
                        @if ($left <= 0)
                            <button class="btn btn-s btn-sm" disabled title="Renew to join">Join paused</button>
                        @elseif ($c->isJoinable())
                            <form method="POST" action="{{ route('student.classes.join', $c) }}">@csrf<button class="btn btn-p btn-sm"><x-icon name="video" :size="16" /> Join class</button></form>
                        @else
                            <button class="btn btn-s btn-sm" disabled>Opens {{ $c->startsFor($u)->subMinutes(\App\Models\ClassSession::EARLY_JOIN_MINUTES)->format('H:i') }}</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty">No classes scheduled yet. Your coordinator will add them here.</div>
            @endforelse
        </div>
    </section>

    {{-- Payment popup at login: shown once per browser session when 2 or fewer classes are left --}}
    @if ($left <= 2)
        <form id="payForm" method="POST" action="{{ route('student.billing.checkout') }}">@csrf<input type="hidden" name="qty" id="qtyField" value="10"></form>
        <div class="modal" id="payPopup" role="dialog" aria-modal="true" aria-labelledby="popTitle">
            <div class="box">
                <span class="chip" style="width:56px;height:56px;border-radius:50%;background:{{ $left <= 0 ? '#FDECEC' : '#FFF4DB' }};color:{{ $left <= 0 ? '#B42318' : '#7A4A00' }}"><x-icon name="card" :size="26" /></span>
                <div>
                    <div id="popTitle" style="font-size:21px;font-weight:800">{{ $left <= 0 ? 'Your classes have run out' : "Only $left " . \Illuminate\Support\Str::plural('class', $left) . ' left' }}</div>
                    <p class="muted" style="margin:8px 0 0;font-size:15px;line-height:1.6">{{ $left <= 0 ? 'Joining class is paused. Renew to continue. Everything else still works.' : 'Renew now so your lessons continue without a break.' }}</p>
                </div>

                @if ($u->price_per_class)
                    <div>
                        <div class="lbl" style="margin-bottom:8px">How many classes?</div>
                        <div class="seg full" role="group" aria-label="Number of classes" id="qtySeg">
                            @foreach ([5, 10, 20, 40] as $q)
                                <button type="button" data-q="{{ $q }}" class="{{ $q === 10 ? 'on' : '' }}">{{ $q }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="sumbox">
                        <div><span class="muted">Your price per class</span><b>{{ $u->currency }} {{ number_format($u->price_per_class, 2) }}</b></div>
                        <div><span class="muted">Classes</span><b id="qtyOut">10</b></div>
                        <div style="border-top:1px solid #E3E8E4;padding-top:10px"><span class="muted">Total</span><b style="font-size:20px" id="totOut"></b></div>
                    </div>
                @endif

                <div style="display:flex;flex-direction:column;gap:8px">
                    @if ($u->price_per_class)
                        <button class="btn btn-p btn-lg" type="submit" form="payForm"><x-icon name="card" /> Pay by card</button>
                    @else
                        <button class="btn btn-p btn-lg" type="button" disabled>Price not set. Contact your coordinator</button>
                    @endif
                    <button class="btn btn-s" type="button" id="popLater">{{ $left <= 0 ? 'Close' : 'Remind me later' }}</button>
                    <p class="hint" style="text-align:center;margin:0">Already paid another way? Your coordinator will add your classes.</p>
                </div>
            </div>
        </div>
        <script>
            (function () {
                var key = 'ls_pay_popup_{{ $u->id }}', pop = document.getElementById('payPopup');
                try { if (sessionStorage.getItem(key)) return; } catch (e) {}
                pop.classList.add('open');
                var price = {{ (float) ($u->price_per_class ?? 0) }}, cur = @json($u->currency);
                function set(q) {
                    var o = document.getElementById('qtyOut'); if (!o) return;
                    o.textContent = q;
                    var qf = document.getElementById('qtyField'); if (qf) qf.value = q;
                    document.getElementById('totOut').textContent = cur + ' ' + (q * price).toFixed(2);
                    document.querySelectorAll('#qtySeg button').forEach(function (b) { b.classList.toggle('on', +b.dataset.q === q); });
                }
                document.querySelectorAll('#qtySeg button').forEach(function (b) { b.addEventListener('click', function () { set(+b.dataset.q); }); });
                set(10);
                document.getElementById('popLater').addEventListener('click', function () {
                    pop.classList.remove('open');
                    try { sessionStorage.setItem(key, '1'); } catch (e) {}
                });
            })();
        </script>
    @endif
</x-app-layout>
