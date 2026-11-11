{{-- Empty State --}}
<div x-show="config.files.length === 0 && config.folders.length === 0" class="flex flex-col h-64 items-center justify-center gap-2">
    <x-hugeicons-folder-01 class="h-12 w-12 text-muted-foreground/40" />
    <p class="text-muted-foreground" x-text="config.translations.no_items_found"></p>
</div>
