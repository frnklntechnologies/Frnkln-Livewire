{{--
    Wireframe of one internal card (section) for the dashboard customizer previews.
    Rendered inside an Alpine x-for that exposes `internal` ({ title, size, preview: 'stat'|'chart' }).
--}}
<div :class="spanClass(internal.size)" class="min-w-0 rounded-md border bg-card p-1.5">
    <p class="truncate text-[9px] font-medium leading-tight text-muted-foreground" x-text="internal.title"></p>

    <template x-if="internal.preview === 'chart'">
        <div class="mt-1 flex h-7 items-end gap-0.5">
            <div class="h-[35%] flex-1 rounded-[2px] bg-primary/25"></div>
            <div class="h-[70%] flex-1 rounded-[2px] bg-primary/35"></div>
            <div class="h-[50%] flex-1 rounded-[2px] bg-primary/25"></div>
            <div class="h-full flex-1 rounded-[2px] bg-primary/45"></div>
            <div class="h-[60%] flex-1 rounded-[2px] bg-primary/30"></div>
            <div class="h-[80%] flex-1 rounded-[2px] bg-primary/35"></div>
        </div>
    </template>

    <template x-if="internal.preview !== 'chart'">
        <div class="mt-1 flex items-center justify-between gap-1">
            <div class="space-y-1">
                <div class="h-2 w-6 rounded-sm bg-muted-foreground/30"></div>
                <div class="h-1 w-10 rounded-full bg-muted-foreground/15"></div>
            </div>
            <div class="size-3.5 shrink-0 rounded bg-primary/20"></div>
        </div>
    </template>
</div>
