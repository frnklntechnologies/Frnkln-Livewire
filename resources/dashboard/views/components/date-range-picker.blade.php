@props([
    'startDateName' => 'start_date',
    'endDateName' => 'end_date',
    'startDate' => null,
    'endDate' => null,
    'align' => 'right',
    'class' => '',
])

@php
    $startVal = old($startDateName, $startDate);
    $endVal = old($endDateName, $endDate);
    $alignmentClasses = $align === 'left' ? 'left-0' : 'right-0';
@endphp
@once
    @frnklnAssets('vendor/libs/css/flatpickr.css')
@endonce

<div
    x-data="{
        startDate: @js($startVal ?? ''),
        endDate: @js($endVal ?? ''),
        displayValue: '',
        openMenu: false,
        picker: null,
        pickerLoading: false,

        formatDate(d) {
            const pad = (n) => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        },

        formatHuman(str) {
            if (!str) return '';
            const parts = str.split('-');
            if (parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
            return str;
        },

        updateDisplay() {
            if (this.startDate && this.endDate) {
                this.displayValue = this.formatHuman(this.startDate) + ' — ' + this.formatHuman(this.endDate);
            } else if (this.startDate) {
                this.displayValue = this.formatHuman(this.startDate);
            } else {
                this.displayValue = @js(__('client.select_period'));
            }
        },

        setPreset(preset) {
            const today = new Date();
            let start = new Date();
            let end = new Date();

            switch (preset) {
                case 'today':
                    break;
                case 'yesterday':
                    start.setDate(today.getDate() - 1);
                    end.setDate(today.getDate() - 1);
                    break;
                case 'last7':
                    start.setDate(today.getDate() - 6);
                    break;
                case 'last14':
                    start.setDate(today.getDate() - 13);
                    break;
                case 'last28':
                    start.setDate(today.getDate() - 27);
                    break;
                case 'last30':
                    start.setDate(today.getDate() - 29);
                    break;
                case 'this_month':
                    start = new Date(today.getFullYear(), today.getMonth(), 1);
                    break;
                case 'last_month':
                    start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    end = new Date(today.getFullYear(), today.getMonth(), 0);
                    break;
            }

            this.startDate = this.formatDate(start);
            this.endDate = this.formatDate(end);
            this.updateDisplay();

            if (this.picker) {
                this.picker.setDate([this.startDate, this.endDate]);
            }
            this.openMenu = false;
            this.$dispatch('range-changed', { start: this.startDate, end: this.endDate });
            this.$dispatch('date-range-changed', { start: this.startDate, end: this.endDate });
        },

        init() {
            this.updateDisplay();

            this.$watch('openMenu', (isOpen) => {
                if (isOpen) {
                    this.$nextTick(() => {
                        this.initPicker();
                    });
                }
            });
        },

        async initPicker() {
            if (this.picker || this.pickerLoading || typeof window.loadFlatpickr !== 'function' || !this.$refs.flatpickrContainer) {
                if (this.picker && this.startDate && this.endDate) {
                    this.picker.setDate([this.startDate, this.endDate]);
                }
                return;
            }

            const appLocale = document.documentElement.lang || 'en';
            const localizedNames = (options, count, dateFor) => Array.from({ length: count }, (_, i) => {
                const name = new Intl.DateTimeFormat(appLocale, options).format(dateFor(i)).replace(/\.$/, '');
                return name.charAt(0).toUpperCase() + name.slice(1);
            });

            this.pickerLoading = true;
            const flatpickr = await window.loadFlatpickr();
            this.pickerLoading = false;
            if (this.picker || !this.$refs.flatpickrContainer) {
                return;
            }

            this.picker = flatpickr(this.$refs.flatpickrContainer, {
                inline: true,
                mode: 'range',
                dateFormat: 'Y-m-d',
                defaultDate: this.startDate && this.endDate ? [this.startDate, this.endDate] : [],
                locale: {
                    firstDayOfWeek: 0,
                    weekdays: {
                        shorthand: localizedNames({ weekday: 'short' }, 7, (i) => new Date(2024, 0, 7 + i)),
                        longhand: localizedNames({ weekday: 'long' }, 7, (i) => new Date(2024, 0, 7 + i)),
                    },
                    months: {
                        shorthand: localizedNames({ month: 'short' }, 12, (i) => new Date(2024, i, 1)),
                        longhand: localizedNames({ month: 'long' }, 12, (i) => new Date(2024, i, 1)),
                    },
                    rangeSeparator: ' ' + @js(__('client.until')) + ' ',
                },
                onChange: (selectedDates) => {
                    if (selectedDates.length === 2) {
                        this.startDate = this.formatDate(selectedDates[0]);
                        this.endDate = this.formatDate(selectedDates[1]);
                        this.updateDisplay();
                        this.$dispatch('range-changed', { start: this.startDate, end: this.endDate });
                        this.$dispatch('date-range-changed', { start: this.startDate, end: this.endDate });
                        this.openMenu = false;
                    }
                }
            });
        }
    }"
    class="relative inline-block {{ $class }}"
>
    {{-- Trigger Button --}}
    <div class="flex items-center gap-1">
        <x-ui.button
            type="button"
            variant="outline"
            @click="openMenu = !openMenu"
            class="hover:bg-accent/60"
        >
            <x-hugeicons-calendar-03 class="h-4 w-4 text-muted-foreground shrink-0" />
            <span x-text="displayValue" class="truncate max-w-[200px] sm:max-w-none"></span>
            <x-hugeicons-arrow-down-01 class="h-3 w-3 text-muted-foreground ml-1" />
        </x-ui.button>
    </div>

    {{-- Dropdown Presets & Picker --}}
    <div
        x-show="openMenu"
        @click.outside="openMenu = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95" x-cloak
        class="absolute {{ $alignmentClasses }} mt-2 rounded-2xl border bg-card p-3 shadow-2xl z-50 flex flex-col sm:flex-row gap-3 text-card-foreground min-w-[320px] sm:min-w-[480px]"
    >
        {{-- Quick Presets --}}
        <div class="flex flex-col gap-1 w-full sm:w-36 border-b sm:border-b-0 sm:border-r border-border/60 pb-2 sm:pb-0 sm:pr-3 shrink-0">
            <span class="text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 px-2">Presets</span>
            <button type="button" @click="setPreset('today')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors">{{ __('views.date_range_picker.today') }}</button>
            <button type="button" @click="setPreset('yesterday')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors">{{ __('views.date_range_picker.yesterday') }}</button>
            <button type="button" @click="setPreset('last7')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors font-medium">{{ __('views.date_range_picker.last_7_days') }}</button>
            <button type="button" @click="setPreset('last14')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors">{{ __('views.date_range_picker.last_14_days') }}</button>
            <button type="button" @click="setPreset('last28')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors">{{ __('views.date_range_picker.last_28_days') }}</button>
            <button type="button" @click="setPreset('last30')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors font-medium">{{ __('views.date_range_picker.last_30_days') }}</button>
            <button type="button" @click="setPreset('this_month')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors">{{ __('views.date_range_picker.this_month') }}</button>
            <button type="button" @click="setPreset('last_month')" class="text-left px-2 py-1.5 rounded-lg text-xs hover:bg-accent cursor-pointer transition-colors">{{ __('views.date_range_picker.last_month') }}</button>
        </div>

        {{-- Calendar Picker --}}
        <div class="flex-1 flex flex-col items-center justify-center min-w-[308px] overflow-hidden">
            <div x-ref="flatpickrContainer"></div>
        </div>
    </div>

    {{-- Hidden Form Inputs --}}
    <input type="hidden" name="{{ $startDateName }}" :value="startDate" />
    <input type="hidden" name="{{ $endDateName }}" :value="endDate" />
</div>

