/**
 * Single date / date-time picker (Alpine component) built on the same flatpickr as <x-date-range-picker>.
 * Rendered by <x-ui.date-picker>; loaded on demand.
 *
 * The real input keeps the native submission format (`Y-m-d` or `Y-m-d\TH:i`), so controllers that used
 * <input type="date|datetime-local"> keep working; users see a localized `d/m/Y` (`d/m/Y H:i`) field.
 *
 * @param {{ enableTime: boolean }} config
 */
export default function datePicker(config) {
    const localizedNames = (locale, options, count, dateFor) => Array.from({ length: count }, (_, i) => {
        const name = new Intl.DateTimeFormat(locale, options).format(dateFor(i)).replace(/\.$/, '');
        return name.charAt(0).toUpperCase() + name.slice(1);
    });

    return {
        picker: null,

        async init() {
            const input = this.$refs.input;
            if (!input || typeof window.loadFlatpickr !== 'function') {
                return;
            }

            const flatpickr = await window.loadFlatpickr();
            const locale = document.documentElement.lang || 'en';

            this.picker = flatpickr(input, {
                enableTime: !!config.enableTime,
                time_24hr: true,
                dateFormat: config.enableTime ? 'Y-m-d\\TH:i' : 'Y-m-d',
                altInput: true,
                altFormat: config.enableTime ? 'd/m/Y H:i' : 'd/m/Y',
                altInputClass: input.className,
                allowInput: true,
                disableMobile: true,
                locale: {
                    firstDayOfWeek: 0,
                    weekdays: {
                        shorthand: localizedNames(locale, { weekday: 'short' }, 7, (i) => new Date(2024, 0, 7 + i)),
                        longhand: localizedNames(locale, { weekday: 'long' }, 7, (i) => new Date(2024, 0, 7 + i)),
                    },
                    months: {
                        shorthand: localizedNames(locale, { month: 'short' }, 12, (i) => new Date(2024, i, 1)),
                        longhand: localizedNames(locale, { month: 'long' }, 12, (i) => new Date(2024, i, 1)),
                    },
                },
                // Let x-model / listeners on the real input see the change.
                onChange: () => input.dispatchEvent(new Event('input', { bubbles: true })),
            });

            // The visible field takes over the id so <label for="..."> keeps focusing it.
            const altInput = this.picker.altInput;
            if (altInput && input.id) {
                altInput.id = input.id;
                input.removeAttribute('id');
            }
            if (altInput && input.placeholder) {
                altInput.placeholder = input.placeholder;
            }
        },

        /** Reflect a value set from outside (e.g. an x-model bound to the parent scope). */
        sync(value) {
            if (!this.picker) {
                return;
            }
            const current = this.picker.input.value;
            if ((value || '') !== current) {
                this.picker.setDate(value || null, false);
            }
        },

        destroy() {
            this.picker?.destroy();
            this.picker = null;
        },
    };
}
