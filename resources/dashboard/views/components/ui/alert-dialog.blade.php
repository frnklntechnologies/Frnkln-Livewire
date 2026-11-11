@props([
    'id' => null,
    'title' => null,
    'description' => null,
    'confirmText' => null,
    'cancelText' => 'Cancelar',
    'confirmVariant' => 'destructive',
    'action' => null,
    'method' => 'POST',
    'trigger' => null,
    'footer' => null,
])

@php
$dialogId = $id ?? 'alert_dialog_' . uniqid();
$hasCustomSlot = $slot->isNotEmpty();
$showDefaultHeader = !empty($title) || (!empty($description) && !$hasCustomSlot);
$showDefaultFooter = !empty($action) || !empty($confirmText) || !$hasCustomSlot;
@endphp

<div
    x-data="{
        open: false,
        actionUrl: '{{ $action ?? '' }}',
        method: '{{ $method }}',
        openWith(url = '', method = 'POST') {
            if (url) this.actionUrl = url;
            if (method) this.method = method;
            this.open = true;
        }
    }"
    x-modelable="open"
    class="{{ isset($trigger) ? 'inline' : 'contents' }}"
    {{ $attributes }}
    @open-confirm.window="if ($event.detail.id === '{{ $dialogId }}' || !$event.detail.id) { openWith($event.detail.action, $event.detail.method); }"
>
    @if(isset($trigger))
        <div @click="open = true" class="cursor-pointer inline-block">
            {{ $trigger }}
        </div>
    @endif

    <template x-teleport="body">
        <div
            x-show="open"
            x-trap.noscroll="open"
            @keydown.escape.window="open = false" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            {{-- Backdrop Overlay --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="open = false"
                class="fixed inset-0 backdrop-blur-sm transition-opacity"
            ></div>

            {{-- Dialog Box --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.stop
                data-slot="alert-dialog-content"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-lg rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-border/80 dark:border-white/10 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    @if($showDefaultHeader)
                        <div class="flex flex-col gap-1.5 text-left">
                            @if($title)
                                <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">
                                    {{ $title }}
                                </h3>
                            @endif
                            @if($description)
                                <p class="text-sm text-muted-foreground">
                                    {{ $description }}
                                </p>
                            @endif
                        </div>
                    @endif

                    @if($hasCustomSlot)
                        {{ $slot }}
                    @endif
                </div>

                @if(isset($footer))
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                        {{ $footer }}
                    </div>
                @elseif($showDefaultFooter)
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                        <x-ui.button
                            type="button"
                            variant="outline"
                            @click="open = false"
                        >
                            {{ $cancelText ?? 'Cancelar' }}
                        </x-ui.button>

                        @if($action)
                            <form :action="actionUrl" :method="method === 'GET' ? 'GET' : 'POST'">
                                @csrf
                                <input type="hidden" name="_method" :value="method">
                                <x-ui.button
                                    type="submit"
                                    :variant="$confirmVariant"
                                >
                                    {{ $confirmText ?? 'Confirmar' }}
                                </x-ui.button>
                            </form>
                        @else
                            <x-ui.button
                                type="button"
                                :variant="$confirmVariant"
                                @click="$dispatch('confirmed', { id: '{{ $dialogId }}' }); open = false;"
                            >
                                {{ $confirmText ?? 'Confirmar' }}
                            </x-ui.button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </template>
</div>
