@props([
    'id' => null,
    'open' => null,
    'title' => null,
    'description' => null,
    'maxWidth' => 'sm:max-w-xl md:max-w-2xl',
    'showCloseButton' => true,
    'closeAction' => null,
    'class' => '',
])

@php
    $openVar = $open ?? 'open';
    $closeExpr = $closeAction ?? "{$openVar} = false";
    $resolvedTitle = is_string($title) ? html_entity_decode($title, ENT_QUOTES, 'UTF-8') : $title;
    $resolvedDescription = is_string($description) ? html_entity_decode($description, ENT_QUOTES, 'UTF-8') : $description;
@endphp

<div
    x-show="{{ $openVar }}"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    @keydown.escape.window="{{ $closeExpr }}"
>
    {{-- Floating Backdrop --}}
    <div
        x-show="{{ $openVar }}"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="{{ $closeExpr }}"
        class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
        aria-hidden="true"
    ></div>

    {{-- Slide-over Flex Shell --}}
    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 pointer-events-none">
        <div
            x-show="{{ $openVar }}"
            x-transition:enter="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="pointer-events-auto w-screen my-2 mr-2 sm:my-3 sm:mr-3 h-[calc(100vh-1rem)] sm:h-[calc(100vh-1.5rem)] {{ $maxWidth }} rounded-2xl sm:rounded-3xl border border-border/80 bg-muted/40 dark:bg-muted/20 text-foreground p-2 sm:p-2.5 shadow-2xl backdrop-blur-sm flex flex-col outline-none overflow-hidden {{ $class }}"
        >
            <div class="relative flex-1 min-h-0 flex flex-col rounded-xl sm:rounded-2xl bg-card shadow-2xs overflow-hidden">
                @if($showCloseButton)
                    <button
                        type="button"
                        @click="{{ $closeExpr }}"
                        class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-20 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden disabled:pointer-events-none"
                        aria-label="{{ __('views.shared.close') }}"
                    >
                        <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                        <span class="sr-only">{{ __('views.shared.close') }}</span>
                    </button>
                @endif

                @if($resolvedTitle || $resolvedDescription)
                    <div class="border-b border-border/70 bg-card flex shrink-0 items-start justify-between gap-4 px-6 py-4 pr-12">
                        <div class="flex-1 min-w-0 space-y-1">
                            @if($resolvedTitle)
                                <h3 class="text-base font-bold text-foreground truncate">
                                    {{ $resolvedTitle }}
                                </h3>
                            @endif
                            @if($resolvedDescription)
                                <p class="text-xs text-muted-foreground leading-relaxed">
                                    {{ $resolvedDescription }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>
    </div>
</div>

