{{-- Flash messages of the member pages (field errors are shown under each field). --}}
@if(session('success') || session('status'))
    <div class="consora-alert" role="status">{{ session('success') ?? session('status') }}</div>
@endif
@if(session('error'))
    <div class="consora-alert is-error" role="alert">{{ session('error') }}</div>
@endif
