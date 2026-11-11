@props([
    'id' => null,
    'title' => null,
    'description' => null,
    'trigger' => null,
    'footer' => null,
    'maxWidth' => 'sm:max-w-lg',
    'showCloseButton' => true,
    'trap' => true,
    'class' => '',
])

@php
$dialogId = $id ?? 'dialog_' . uniqid();
@endphp

<div
    x-data="{
        open: false,
        init() {
            window.addEventListener('open-dialog', (e) => {
                if (e.detail === '{{ $dialogId }}' || e.detail?.id === '{{ $dialogId }}') {
                    this.open = true;
                }
            });
            window.addEventListener('close-dialog', (e) => {
                if (e.detail === '{{ $dialogId }}' || e.detail?.id === '{{ $dialogId }}') {
                    this.open = false;
                }
            });
        }
    }"
    x-modelable="open"
    class="{{ isset($trigger) ? 'inline-block' : 'contents' }} {{ $class }}"
    {{ $attributes->except('class') }}
>
    @if(isset($trigger))
        <div @click="open = true" class="cursor-pointer inline-block">
            {{ $trigger }}
        </div>
    @endif

    <template x-teleport="body">
        <div
            x-show="open"
            @if($trap) x-trap.noscroll="open" @endif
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
                class="fixed inset-0 bg-black/50 dark:bg-black/70 backdrop-blur-sm transition-opacity"
                aria-hidden="true"
            ></div>

            {{-- Dialog Content Box --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.stop
                data-slot="dialog-content"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] {{ $maxWidth }} rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-border/80 dark:border-white/10 text-foreground gap-3.5 p-1.5 sm:p-2 {{ $class }}"
            >
                {{-- Inner Card Body --}}
                <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                    @if($showCloseButton)
                        <button
                            type="button"
                            @click="open = false"
                            class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden disabled:pointer-events-none"
                            aria-label="{{ __('views.shared.close') }}"
                        >
                            <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                        </button>
                    @endif

                    @if($title || $description)
                        <div class="flex flex-col gap-1.5 text-left pr-7">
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

                    <div class="space-y-4">
                        {{ $slot }}
                    </div>
                </div>

                @if(isset($footer))
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                        {{ $footer }}
                    </div>
                @endif
            </div>
        </div>
    </template>
</div>
