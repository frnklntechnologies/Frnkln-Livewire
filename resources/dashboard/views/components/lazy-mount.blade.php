@props([
    'events' => [],
    'src' => null,
])

{{--
    Defers Alpine initialization of heavy, rarely-used content (modals, pickers) until one of
    the given window events fires. With `src`, the markup itself is fetched from the server on
    first use instead of being embedded in the page; otherwise the slot is mounted from a template.
    The triggering event is replayed once mounted so the component's own listeners receive it.
--}}
<div
    x-data="{
        ready: false,
        loading: false,
        async mount(event) {
            if (this.ready || this.loading) return;
            this.loading = true;
            @if ($src)
                try {
                    const html = await window.http.get(@js($src), { headers: { Accept: 'text/html' } });
                    this.$refs.target.innerHTML = html;
                    window.Alpine.initTree(this.$refs.target);
                    await window.mountLazyComponents?.(this.$refs.target);
                } catch (e) {
                    this.loading = false;
                    return;
                }
            @endif
            this.ready = true;
            this.loading = false;
            this.$nextTick(() => {
                window.dispatchEvent(new CustomEvent(event.type, { detail: event.detail }));
            });
        },
    }"
    @foreach ((array) $events as $eventName)
        x-on:{{ $eventName }}.window="mount($event)"
    @endforeach
>
    @if ($src)
        <div x-ref="target"></div>
    @else
        <template x-if="ready">
            <div>{{ $slot }}</div>
        </template>
    @endif
</div>