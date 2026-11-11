<div class="flex items-center justify-end space-x-2 space-y-2 relative bg-background px-4 py-3 {{ $layoutStyle === 'header' ? '' : 'border-t' }}">
    @if($layoutStyle === 'header')
        <div class="absolute top-0 left-0 right-0 h-[1px] bg-gradient-to-r from-black/15 via-black/[0.06] to-transparent dark:from-white/15 dark:via-white/[0.06] dark:to-transparent pointer-events-none"></div>
    @endif

    <div class="flex items-center space-x-2 mb-0">
        <p class="text-sm font-medium hidden sm:inline" x-text="config.translations.rows_per_page"></p>
        <div class="w-20">
            <x-ui.native-select
                x-model="config.pagination.per_page"
                @change="handlePerPageChange($event.target.value)"
                size="sm"
                class="h-8 text-xs font-medium"
            >
                <option value="12">12</option>
                <option value="24">24</option>
                <option value="36">36</option>
                <option value="48">48</option>
            </x-ui.native-select>
        </div>
    </div>

    <div class="flex items-center justify-center text-sm font-medium mb-0 px-2">
        <span x-text="(config.pagination.from || 0) + '-' + (config.pagination.to || 0) + ' ' + config.translations.of + ' ' + (config.pagination.total || 0)"></span>
    </div>

    <div class="flex items-center space-x-2">
        {{-- First --}}
        <x-ui.button variant="outline" size="icon-sm" class="hidden"
            type="button"
            @click="goToPage(1)"
            ::disabled="config.pagination.current_page <= 1"
           
            x-tooltip="config.translations.go_to_first">
            <x-hugeicons-arrow-left-double class="h-4 w-4" />
        </x-ui.button>
        {{-- Previous --}}
        <x-ui.button variant="outline" size="icon-sm"
            type="button"
            @click="goToPage(config.pagination.current_page - 1)"
            ::disabled="config.pagination.current_page <= 1"
           
            x-tooltip="config.translations.go_to_previous">
            <x-hugeicons-chevron-left class="h-4 w-4" />
        </x-ui.button>
        {{-- Next --}}
        <x-ui.button variant="outline" size="icon-sm"
            type="button"
            @click="goToPage(config.pagination.current_page + 1)"
            ::disabled="config.pagination.current_page >= config.pagination.last_page"
           
            x-tooltip="config.translations.go_to_next">
            <x-hugeicons-chevron-right class="h-4 w-4" />
        </x-ui.button>
        {{-- Last --}}
        <x-ui.button variant="outline" size="icon-sm" class="hidden"
            type="button"
            @click="goToPage(config.pagination.last_page)"
            ::disabled="config.pagination.current_page >= config.pagination.last_page"
           
            x-tooltip="config.translations.go_to_last">
            <x-hugeicons-arrow-right-double class="h-4 w-4" />
        </x-ui.button>
    </div>
</div>
