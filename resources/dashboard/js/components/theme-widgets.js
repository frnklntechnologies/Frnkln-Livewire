/**
 * Appearance → Widgets (Alpine component, loaded on demand).
 *
 * Two columns: the available widgets (searchable catalog) and the widget areas of the active theme. A widget is
 * placed by dragging it from the catalog into an area (or with its "+" button); placed widgets are reordered or
 * moved between areas by dragging their handle. Every change is saved right away; placing a widget reloads the
 * page (SPA navigation) so its settings form is rendered.
 *
 * @param {object} config Values rendered by Blade: storeUrl, reorderUrl and translated strings in config.i18n.
 */
export default function themeWidgets(config) {
    const t = (key) => config.i18n?.[key] ?? key;

    return {
        search: '',
        openAddMenu: null,
        busy: false,

        init() {
            this.$nextTick(() => this.initSortables());
        },

        /** Whether a catalog entry matches the search (name or description, accent-insensitive). */
        matches(element) {
            const query = this.normalize(this.search);
            if (!query) {
                return true;
            }

            return this.normalize(element.dataset.search || '').includes(query);
        },

        normalize(value) {
            return String(value).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
        },

        initSortables() {
            const Sortable = window.Sortable;
            if (!Sortable) {
                return;
            }

            if (this.$refs.catalog) {
                new Sortable(this.$refs.catalog, {
                    group: { name: 'theme-widgets', pull: 'clone', put: false },
                    sort: false,
                    draggable: '[data-widget-key]',
                    filter: 'button',
                    preventOnFilter: false,
                    animation: 150,
                    ghostClass: 'opacity-40',
                });
            }

            this.$root.querySelectorAll('[data-widget-list]').forEach((list) => {
                new Sortable(list, {
                    group: 'theme-widgets',
                    handle: '[data-widget-handle]',
                    draggable: '[data-widget-uuid], [data-widget-key]',
                    animation: 180,
                    ghostClass: 'opacity-40',
                    onAdd: (event) => this.onAdd(event),
                    onEnd: (event) => {
                        // Reordered in an area or moved to another one (drops from the catalog are handled by onAdd).
                        if (event.item.dataset.widgetUuid && (event.from !== event.to || event.oldIndex !== event.newIndex)) {
                            this.persist();
                        }
                    },
                });
            });
        },

        /** A widget dropped from the catalog: create it, then save the order of its area where it was dropped. */
        async onAdd(event) {
            const key = event.item.dataset.widgetKey;
            if (!key) {
                return;
            }

            try {
                const result = await window.http.post(config.storeUrl, { sidebar: event.to.dataset.widgetList, widget: key });
                event.item.removeAttribute('data-widget-key');
                event.item.dataset.widgetUuid = result.uuid;
                await this.persist({ silent: true });
                this.reload(result.message);
            } catch (error) {
                event.item.remove();
                window.$toast?.error(t('add_failed'));
            }
        },

        /** "+" button of a catalog entry: place the widget at the end of an area. */
        async add(key, sidebar) {
            if (this.busy) {
                return;
            }

            this.busy = true;
            this.openAddMenu = null;

            try {
                const result = await window.http.post(config.storeUrl, { sidebar, widget: key });
                this.reload(result.message);
            } catch (error) {
                window.$toast?.error(t('add_failed'));
            } finally {
                this.busy = false;
            }
        },

        /** Save the order (and area) of every placed widget. */
        async persist({ silent = false } = {}) {
            const sidebars = {};
            this.$root.querySelectorAll('[data-widget-list]').forEach((list) => {
                sidebars[list.dataset.widgetList] = [...list.querySelectorAll('[data-widget-uuid]')].map((item) => item.dataset.widgetUuid);
            });

            try {
                const result = await window.http.post(config.reorderUrl, { sidebars });
                if (!silent) {
                    window.$toast?.success(result?.message ?? t('reordered'));
                }
            } catch (error) {
                window.$toast?.error(t('reorder_failed'));
            }
        },

        reload(message) {
            if (window.Livewire?.navigate) {
                document.addEventListener('livewire:navigated', () => window.$toast?.success(message), { once: true });
                window.Livewire.navigate(window.location.href, { preserveScroll: true });
            } else {
                window.location.reload();
            }
        },
    };
}
