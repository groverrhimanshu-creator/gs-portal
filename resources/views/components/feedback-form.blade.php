@props(['c', 'action', 'prompt' => 'Leave a comment (optional)'])
@once
    <style>
        .fb{display:flex;gap:10px;flex-wrap:wrap;align-items:center;flex:1 1 380px}
        .stars{display:inline-flex;flex-direction:row-reverse;gap:2px;position:relative}
        .stars input{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none}
        .stars label{font-size:30px;line-height:1;color:#C9D1CB;cursor:pointer;padding:0 1px}
        .stars input:checked ~ label,.stars label:hover,.stars label:hover ~ label{color:#F5A400}
        .stars input:focus-visible + label{outline:2px solid #24A148;outline-offset:2px;border-radius:4px}
    </style>
@endonce
<form method="POST" action="{{ $action }}" class="fb">
    @csrf
    <div class="stars" role="radiogroup" aria-label="Rating out of 5">
        @for ($i = 5; $i >= 1; $i--)
            <input type="radio" name="rating" id="rt{{ $c->id }}-{{ $i }}" value="{{ $i }}" required>
            <label for="rt{{ $c->id }}-{{ $i }}" title="{{ $i }} out of 5">&#9733;</label>
        @endfor
    </div>
    <input class="in" type="text" name="comment" maxlength="1000" placeholder="{{ $prompt }}" style="flex:1 1 200px;min-height:40px">
    <button class="btn btn-p btn-sm" style="min-height:40px">Send feedback</button>
</form>
