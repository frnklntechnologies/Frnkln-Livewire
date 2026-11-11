{{--
    Wireframe of a dashboard card for the customizer layout preview.
    Rendered inside an Alpine scope that exposes `card` ({ title, internal_cards }).
--}}
<div {{ $attributes->merge(['class' => 'min-w-0 rounded-lg border bg-background p-2']) }}>
    <p class="mb-1.5 truncate text-[11px] font-semibold" x-text="card.title"></p>

    <template x-if="card.internal_cards.some((internal) => internal.visible)">
        <div class="grid grid-cols-12 gap-1">
            <template x-for="internal in card.internal_cards.filter((item) => item.visible)" :key="'preview-' + card.id + '-' + internal.id">
                <x-dashboard.customizer-section-skeleton />
            </template>
        </div>
    </template>

    <template x-if="!card.internal_cards.some((internal) => internal.visible)">
        <div class="space-y-1">
            <div class="h-1.5 w-2/3 rounded-full bg-muted-foreground/20"></div>
            <div class="h-1.5 w-1/3 rounded-full bg-muted-foreground/15"></div>
        </div>
    </template>
</div>
