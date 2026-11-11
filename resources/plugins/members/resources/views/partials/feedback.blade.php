{{-- Flash messages of the member pages, styled without the dashboard UI kit (it is not loaded on the public site). --}}
@php
    $flashMessages = array_filter([
        'success' => session('success') ?? session('status'),
        'error' => session('error'),
    ]);
@endphp

@foreach($flashMessages as $type => $text)
    <div role="{{ $type === 'error' ? 'alert' : 'status' }}" @class([
        'mx-auto mb-6 max-w-md rounded-2xl border px-4 py-3 text-sm font-medium',
        'border-emerald-200 bg-emerald-50 text-emerald-800' => $type === 'success',
        'border-rose-200 bg-rose-50 text-rose-700' => $type === 'error',
    ])>{{ $text }}</div>
@endforeach
