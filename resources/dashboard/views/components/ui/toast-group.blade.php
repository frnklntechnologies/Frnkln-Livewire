@props([
    'position' => null,
    'expanded' => false,
])

@php
    $position = $position ?? config('frnkln.toast.position', 'bottom right');
@endphp

{{-- Stacked toasts (collapsed stack, expands on hover). Fed by window.showToast() / the `toast-show` document event. --}}
<section
    x-data="toastGroup(@js(['position' => $position, 'expanded' => (bool) $expanded]))"
    x-on:toast-show.document="add($event.detail)"
    x-on:mouseenter="hovered = true; pause()"
    x-on:mouseleave="hovered = false; resume()"
    :class="containerClasses"
    :style="`height: ${containerHeight}px`"
    class="fixed z-100 w-[calc(100%-2rem)] sm:w-sm transition-[height] duration-300 ease-out"
    aria-live="polite"
    aria-label="{{ __('client.notifications') }}"
    wire:ignore
>
    <template x-for="(toast, index) in toasts" :key="toast.id">
        <div
            :style="styleFor(toast, index)"
            :data-variant="toast.variant"
            class="absolute inset-x-0 transition-all duration-300 ease-out will-change-transform"
            role="status"
        >
            <div
                x-init="$nextTick(() => toast.height = $el.offsetHeight)"
                class="p-2 flex rounded-[0.875rem] shadow-lg bg-card text-card-foreground border border-border"
            >
                <div class="flex-1 flex items-start gap-4 overflow-hidden">
                    <div class="flex-1 py-1.5 ps-2.5 flex gap-2 min-w-0">
                        <svg x-show="toast.variant === 'success'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="shrink-0 mt-0.5 size-4 text-lime-600 dark:text-lime-400">
                            <path fill-rule="evenodd" d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14Zm3.844-8.791a.75.75 0 0 0-1.188-.918l-3.7 4.79-1.649-1.833a.75.75 0 1 0-1.114 1.004l2.25 2.5a.75.75 0 0 0 1.15-.043l4.25-5.5Z" clip-rule="evenodd" />
                        </svg>
                        <svg x-show="toast.variant === 'warning'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="shrink-0 mt-0.5 size-4 text-amber-500 dark:text-amber-400">
                            <path fill-rule="evenodd" d="M6.701 2.25c.577-1 2.02-1 2.598 0l5.196 9a1.5 1.5 0 0 1-1.299 2.25H2.804a1.5 1.5 0 0 1-1.3-2.25l5.197-9ZM8 4a.75.75 0 0 1 .75.75v3a.75.75 0 1 1-1.5 0v-3A.75.75 0 0 1 8 4Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                        </svg>
                        <svg x-show="toast.variant === 'info'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="shrink-0 mt-0.5 size-4 text-cyan-500 dark:text-cyan-400">
                            <path fill-rule="evenodd" d="M15 8A7 7 0 1 1 1 8a7 7 0 0 1 14 0ZM9 5a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM6.75 8a.75.75 0 0 0 0 1.5h.75v1.75a.75.75 0 0 0 1.5 0v-2.5A.75.75 0 0 0 8.25 8h-1.5Z" clip-rule="evenodd" />
                        </svg>
                        <svg x-show="toast.variant === 'danger'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="shrink-0 mt-0.5 size-4 text-rose-500 dark:text-rose-400">
                            <path fill-rule="evenodd" d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14ZM8 4a.75.75 0 0 1 .75.75v3a.75.75 0 0 1-1.5 0v-3A.75.75 0 0 1 8 4Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                        </svg>

                        <div class="min-w-0">
                            <div x-show="toast.heading" x-text="toast.heading" class="font-medium text-sm text-foreground pb-2"></div>
                            <div
                                x-text="toast.text"
                                :class="toast.heading ? 'font-normal text-muted-foreground' : 'font-medium text-foreground'"
                                class="text-sm wrap-break-word"
                            ></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            x-on:click="dismiss(toast.id)"
                            class="inline-flex items-center justify-center h-8 w-8 rounded-md text-muted-foreground hover:bg-muted hover:text-foreground transition-colors cursor-pointer"
                            aria-label="{{ __('views.shared.close') }}"
                        >
                            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</section>
