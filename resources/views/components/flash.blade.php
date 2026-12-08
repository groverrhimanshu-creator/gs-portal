@if (session('status'))
    <div class="flash ok" role="status" data-flash="ok"><x-icon name="check" /> {{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="flash bad" role="alert" data-flash="bad"><x-icon name="alert" /> {{ session('error') }}</div>
@endif
