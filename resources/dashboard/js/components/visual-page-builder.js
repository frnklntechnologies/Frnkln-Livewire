/**
 * Visual Page Builder (Alpine component), loaded on demand by the builder page.
 *
 * @param {object} config Page data, URLs and translated strings (config.i18n) rendered by Blade.
 */
export default function visualPageBuilder(config) {
    const t = (key) => config.i18n?.[key] ?? key;

    return {
        // Core Data
        registeredBlocks: config.registeredBlocks || [],
        sliders: config.sliders || [],
        categories: config.categories || [],
        blogPosts: config.blogPosts || [],
        activeTheme: config.activeTheme || 'default',
        installedThemes: config.installedThemes || {},
        themeMode: config.themeMode || 'light',
        saveUrl: config.saveUrl,
        blockPreviewUrl: config.blockPreviewUrl || '',
        themePreviewCache: {},
        csrfToken: config.csrfToken,
        categoryLabels: config.categoryLabels || {},
        emptyCanvasPresets: config.emptyCanvasPresets || [],

        // Lock State
        isLockedByOther: Boolean(config.isLockedByOther),
        lockedByName: config.lockedByName || t('other_user'),
        heartbeatUrl: config.heartbeatUrl || '',
        releaseUrl: config.releaseUrl || '',
        takeoverUrl: config.takeoverUrl || '',
        heartbeatTimer: null,

        // Page Meta
        pageMeta: {
            id: config.page.id,
            lockKey: config.page.uuid || config.page.id,
            title: config.page.title || '',
            slug: config.page.slug || '',
            status: config.page.status || 'published',
            template: config.page.template || 'default',
            is_homepage: Boolean(config.page.is_homepage),
            public_url: config.page.public_url || '/',
        },

        // Builder Content & Undo/Redo History
        content: {
            version: '1.0',
            settings: { custom_css: '', page_background: '#ffffff' },
            sections: [],
        },
        history: [],
        historyIndex: 0,
        historyDebounceTimer: null,

        // UI State
        selectedId: null,
        selectedType: null,
        viewport: 'desktop',
        previewMode: false,
        activeSidebarTab: 'elements',
        searchQuery: '',
        isSaving: false,
        isDirty: false,
        navigatorOpen: false,
        collapsedNavNodes: {},
        revisionsModalOpen: false,

        // Quick Block Inserter State
        quickInserter: {
            open: false,
            columnId: null,
            insertIndex: 0,
            search: '',
        },

        // Clipboard, Context Menu, Column Resize & Draft Recovery State
        clipboard: null,
        contextMenu: { open: false, type: null, x: 0, y: 0 },
        resizing: null,
        draft: { available: false, savedAt: null, content: null },
        draftTimer: null,

        // Drag & Drop State
        dragSource: null,
        dragOverTarget: null,

        // Column Presets
        columnPresets: [
            { key: '1', label: '100%', bars: ['100%'] },
            { key: '1/2+1/2', label: '50 / 50', bars: ['50%', '50%'] },
            { key: '1/3+1/3+1/3', label: '3x 33%', bars: ['33.3%', '33.3%', '33.3%'] },
            { key: '1/4+1/4+1/4+1/4', label: '4x 25%', bars: ['25%', '25%', '25%', '25%'] },
            { key: '1/4+3/4', label: '25 / 75', bars: ['25%', '75%'] },
            { key: '3/4+1/4', label: '75 / 25', bars: ['75%', '25%'] },
        ],

        init() {
            const initial = config.page?.builder_content && Array.isArray(config.page.builder_content.sections)
                ? JSON.parse(JSON.stringify(config.page.builder_content))
                : {
                    version: '1.0',
                    settings: { custom_css: '', page_background: '#ffffff' },
                    sections: [],
                };

            this.content = initial;
            this.history = [JSON.parse(JSON.stringify(initial))];
            this.historyIndex = 0;

            this.loadClipboard();
            this.checkForDraft(initial);
            window.addEventListener('click', () => this.closeContextMenu());
            window.addEventListener('scroll', () => this.closeContextMenu(), true);

            // Lock Heartbeat & Unload Protection
            if (!this.isLockedByOther && this.heartbeatUrl) {
                this.sendHeartbeat();
                this.heartbeatTimer = setInterval(() => this.sendHeartbeat(), 30000);
            }

            let lockReleased = false;
            const releaseLock = () => {
                if (lockReleased || this.isLockedByOther || !this.releaseUrl) return;
                lockReleased = true;
                clearInterval(this.heartbeatTimer);
                const blob = new Blob([JSON.stringify({
                    type: 'pages',
                    id: this.pageMeta.lockKey,
                    _token: this.csrfToken
                })], { type: 'application/json' });
                navigator.sendBeacon(this.releaseUrl, blob);
            };
            window.addEventListener('pagehide', releaseLock);
            document.addEventListener('livewire:navigate', releaseLock, { once: true });

            window.addEventListener('beforeunload', (e) => {
                releaseLock();
                if (this.isDirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        },

        // Computed Properties
        get isThemeDark() {
            return this.themeMode === 'dark';
        },

        get canUndo() {
            return this.historyIndex > 0;
        },

        get canRedo() {
            return this.historyIndex < this.history.length - 1;
        },

        get groupedBlocks() {
            const q = (this.searchQuery || '').toLowerCase().trim();
            const filtered = this.registeredBlocks.filter(b =>
                !q ||
                (b.name && b.name.toLowerCase().includes(q)) ||
                (b.description && b.description.toLowerCase().includes(q)) ||
                (b.type && b.type.toLowerCase().includes(q))
            );

            const order = ['theme', 'basic', 'layout', 'media', 'interactive', 'plugins'];
            const groups = [];

            order.forEach(catKey => {
                const items = filtered.filter(b => b.category === catKey || (catKey === 'plugins' && b.category === 'plugin'));
                if (items.length > 0) {
                    groups.push({
                        key: catKey,
                        label: this.categoryLabels[catKey] || catKey,
                        items,
                    });
                }
            });

            const otherItems = filtered.filter(b => !order.includes(b.category) && b.category !== 'plugin');
            if (otherItems.length > 0) {
                groups.push({
                    key: 'other',
                    label: 'Outros',
                    items: otherItems,
                });
            }

            return groups;
        },

        get quickInserterBlocks() {
            const q = (this.quickInserter.search || '').toLowerCase().trim();
            if (!q) return this.registeredBlocks;
            return this.registeredBlocks.filter(b =>
                (b.name && b.name.toLowerCase().includes(q)) ||
                (b.description && b.description.toLowerCase().includes(q)) ||
                (b.type && b.type.toLowerCase().includes(q))
            );
        },

        get selectedElement() {
            if (!this.selectedId || !this.selectedType) return null;
            if (this.selectedType === 'section') {
                return (this.content.sections || []).find(s => s.id === this.selectedId) || null;
            }
            if (this.selectedType === 'block') {
                return this.findBlockById(this.selectedId);
            }
            return null;
        },

        // Helper: Find block recursively (supports top-level columns and core/columns sub-columns)
        findBlockById(blockId) {
            return this.locateBlock(blockId)?.block ?? null;
        },
        // Tree helpers (top-level columns and nested core/columns sub-columns)
        eachColumn(callback) {
            for (const sec of (this.content.sections || [])) {
                for (const row of (sec.rows || [])) {
                    for (const col of (row.columns || [])) {
                        if (callback(col, { sec, row, nested: false }) === true) return true;
                        for (const block of (col.blocks || [])) {
                            if (block.type === 'core/columns' && Array.isArray(block.props?.columns)) {
                                for (const subCol of block.props.columns) {
                                    if (callback(subCol, { sec, row, nested: true, parentBlock: block }) === true) return true;
                                }
                            }
                        }
                    }
                }
            }
            return false;
        },

        locateBlock(blockId) {
            let found = null;
            this.eachColumn((col, ctx) => {
                const idx = (col.blocks || []).findIndex(b => b.id === blockId);
                if (idx === -1) return false;
                found = { col, idx, block: col.blocks[idx], ...ctx };
                return true;
            });
            return found;
        },

        locateColumn(colId) {
            let found = null;
            this.eachColumn((col, ctx) => {
                if (col.id !== colId) return false;
                found = { col, ...ctx };
                return true;
            });
            return found;
        },

        locateRow(rowId) {
            for (const sec of (this.content.sections || [])) {
                const row = (sec.rows || []).find(r => r.id === rowId);
                if (row) return { sec, row };
            }
            return null;
        },

        cloneWithFreshIds(node) {
            const copy = JSON.parse(JSON.stringify(node));
            const walk = (value) => {
                if (Array.isArray(value)) {
                    value.forEach(walk);
                } else if (value && typeof value === 'object') {
                    if (typeof value.id === 'string' && /^(sec|row|col|subcol|blk)_/.test(value.id)) {
                        value.id = this.uid(value.id.split('_')[0]);
                    }
                    Object.values(value).forEach(walk);
                }
            };
            walk(copy);
            return copy;
        },

        containsBlockId(node, blockId) {
            const walk = (value) => {
                if (Array.isArray(value)) return value.some(walk);
                if (value && typeof value === 'object') {
                    return value.id === blockId || Object.values(value).some(walk);
                }
                return false;
            };
            return walk(node);
        },

        notify(message, type = 'success') {
            if (window.showToast) window.showToast(message, type);
        },

        // History Management
        commitHistory(immediate = true) {
            this.isDirty = true;
            const pushSnapshot = () => {
                const snapshot = JSON.parse(JSON.stringify(this.content));
                this.history = this.history.slice(0, this.historyIndex + 1);
                this.history.push(snapshot);
                if (this.history.length > 50) {
                    this.history.shift();
                }
                this.historyIndex = this.history.length - 1;
                this.queueDraftSave();
            };

            if (this.historyDebounceTimer) clearTimeout(this.historyDebounceTimer);
            if (immediate) {
                this.historyDebounceTimer = null;
                pushSnapshot();
            } else {
                this.historyDebounceTimer = setTimeout(() => {
                    this.historyDebounceTimer = null;
                    pushSnapshot();
                }, 400);
            }
        },

        flushPendingHistory() {
            if (!this.historyDebounceTimer) return;
            clearTimeout(this.historyDebounceTimer);
            this.historyDebounceTimer = null;
            this.commitHistory(true);
        },
        undo() {
            this.flushPendingHistory();
            if (!this.canUndo) return;
            this.historyIndex--;
            this.content = JSON.parse(JSON.stringify(this.history[this.historyIndex]));
            this.isDirty = true;
            this.queueDraftSave();
            this.revalidateSelection();
        },
        redo() {
            this.flushPendingHistory();
            if (!this.canRedo) return;
            this.historyIndex++;
            this.content = JSON.parse(JSON.stringify(this.history[this.historyIndex]));
            this.isDirty = true;
            this.queueDraftSave();
            this.revalidateSelection();
        },

        revalidateSelection() {
            if (!this.selectedId) return;
            const exists = this.selectedType === 'section'
                ? (this.content.sections || []).some(s => s.id === this.selectedId)
                : Boolean(this.findBlockById(this.selectedId));
            if (!exists) this.selectElement(null, null);
        },
        // Selection
        selectElement(id, type) {
            this.selectedId = id;
            this.selectedType = type;
            if (id && type) {
                this.activeSidebarTab = 'inspector';
            }
        },

        toggleNavNode(nodeId) {
            this.collapsedNavNodes[nodeId] = !this.collapsedNavNodes[nodeId];
        },

        // UID Generator
        uid(prefix = 'el') {
            return `${prefix}_${Math.random().toString(36).substring(2, 9)}`;
        },

        // Section Operations
        getWidthsForPreset(columnsLayout = '1') {
            if (columnsLayout === '1/2+1/2') return [6, 6];
            if (columnsLayout === '1/3+1/3+1/3') return [4, 4, 4];
            if (columnsLayout === '1/4+1/4+1/4+1/4') return [3, 3, 3, 3];
            if (columnsLayout === '1/4+3/4') return [3, 9];
            if (columnsLayout === '3/4+1/4') return [9, 3];
            if (columnsLayout === '1/3+2/3') return [4, 8];
            if (columnsLayout === '2/3+1/3') return [8, 4];
            return [12];
        },

        createSectionObject(columnsLayout = '1', indexNum = 1) {
            const widths = this.getWidthsForPreset(columnsLayout);
            return {
                id: this.uid('sec'),
                name: `Seção ${indexNum}`,
                settings: {
                    backgroundColor: 'transparent',
                    padding: { top: '60px', bottom: '60px', left: '0px', right: '0px' },
                    fullWidth: false,
                    containerType: 'container',
                },
                rows: [
                    {
                        id: this.uid('row'),
                        columns: widths.map(w => ({
                            id: this.uid('col'),
                            width: w,
                            blocks: [],
                        })),
                    },
                ],
            };
        },

        addSection(columnsLayout = '1') {
            const newSec = this.createSectionObject(columnsLayout, (this.content.sections?.length || 0) + 1);
            if (!Array.isArray(this.content.sections)) this.content.sections = [];
            this.content.sections.push(newSec);
            this.commitHistory(true);
            this.selectElement(newSec.id, 'section');
        },

        deleteSection(secId) {
            this.content.sections = (this.content.sections || []).filter(s => s.id !== secId);
            this.commitHistory(true);
            if (this.selectedId === secId) {
                this.selectElement(null, null);
            }
        },

        moveSection(secId, direction) {
            const idx = (this.content.sections || []).findIndex(s => s.id === secId);
            if (idx === -1) return;
            if (direction === 'up' && idx === 0) return;
            if (direction === 'down' && idx === this.content.sections.length - 1) return;

            const targetIdx = direction === 'up' ? idx - 1 : idx + 1;
            const temp = this.content.sections[idx];
            this.content.sections[idx] = this.content.sections[targetIdx];
            this.content.sections[targetIdx] = temp;
            this.commitHistory(true);
        },

        duplicateSection(secId) {
            const idx = (this.content.sections || []).findIndex(s => s.id === secId);
            if (idx === -1) return;
            const copy = this.cloneWithFreshIds(this.content.sections[idx]);
            copy.name = (copy.name || t('builder_section_n').replace(':number', idx + 1)) + t('builder_copy_suffix');
            this.content.sections.splice(idx + 1, 0, copy);
            this.commitHistory(true);
            this.selectElement(copy.id, 'section');
        },

        // Clipboard (persisted so elements can be pasted into other pages)
        loadClipboard() {
            try {
                const raw = localStorage.getItem('frnkln.builder.clipboard');
                this.clipboard = raw ? JSON.parse(raw) : null;
            } catch (e) {
                this.clipboard = null;
            }
        },

        get hasClipboard() {
            return Boolean(this.clipboard && this.clipboard.data);
        },

        copySelection(announce = true) {
            if (!this.selectedId) return false;
            let payload = null;
            if (this.selectedType === 'block') {
                const loc = this.locateBlock(this.selectedId);
                if (loc) payload = { kind: 'block', data: JSON.parse(JSON.stringify(loc.block)) };
            } else if (this.selectedType === 'section') {
                const sec = (this.content.sections || []).find(s => s.id === this.selectedId);
                if (sec) payload = { kind: 'section', data: JSON.parse(JSON.stringify(sec)) };
            }
            if (!payload) return false;

            this.clipboard = payload;
            try { localStorage.setItem('frnkln.builder.clipboard', JSON.stringify(payload)); } catch (e) {}
            if (announce) this.notify(t('builder_element_copied'));
            return true;
        },

        cutSelection() {
            if (!this.copySelection(false)) return;
            this.deleteSelection();
            this.notify(t('builder_element_cut'));
        },

        pasteClipboard() {
            this.loadClipboard();
            if (!this.hasClipboard) return;
            const { kind, data } = this.clipboard;
            const copy = this.cloneWithFreshIds(data);

            if (!Array.isArray(this.content.sections)) this.content.sections = [];

            if (kind === 'section') {
                const selectedIdx = this.selectedType === 'section'
                    ? this.content.sections.findIndex(s => s.id === this.selectedId)
                    : -1;
                const insertAt = selectedIdx !== -1 ? selectedIdx + 1 : this.content.sections.length;
                this.content.sections.splice(insertAt, 0, copy);
                this.commitHistory(true);
                this.selectElement(copy.id, 'section');
                return;
            }

            let target = null;
            let insertAt = null;
            if (this.selectedType === 'block') {
                const loc = this.locateBlock(this.selectedId);
                if (loc) { target = loc.col; insertAt = loc.idx + 1; }
            } else if (this.selectedType === 'section') {
                const sec = this.content.sections.find(s => s.id === this.selectedId);
                target = sec?.rows?.[0]?.columns?.[0] ?? null;
            }
            if (!target) {
                if (this.content.sections.length === 0) {
                    this.content.sections.push(this.createSectionObject('1', 1));
                }
                const lastSec = this.content.sections[this.content.sections.length - 1];
                target = lastSec.rows?.[0]?.columns?.[0] ?? null;
            }
            if (!target) return;

            if (!Array.isArray(target.blocks)) target.blocks = [];
            target.blocks.splice(insertAt ?? target.blocks.length, 0, copy);
            this.commitHistory(true);
            this.selectElement(copy.id, 'block');
        },

        duplicateSelection() {
            if (this.selectedType === 'block') this.duplicateBlock(this.selectedId);
            else if (this.selectedType === 'section') this.duplicateSection(this.selectedId);
        },

        moveSelection(direction) {
            if (this.selectedType === 'block') this.moveBlock(this.selectedId, direction);
            else if (this.selectedType === 'section') this.moveSection(this.selectedId, direction);
        },

        deleteSelection() {
            if (this.selectedType === 'block') this.deleteBlock(this.selectedId);
            else if (this.selectedType === 'section') this.deleteSection(this.selectedId);
        },

        // Context menu (right click)
        openContextMenu(event, id, type) {
            if (this.previewMode || this.isLockedByOther) return;
            this.selectElement(id, type);
            this.loadClipboard();
            const width = 208;
            const height = 296;
            this.contextMenu = {
                open: true,
                type,
                x: Math.min(event.clientX, window.innerWidth - width - 8),
                y: Math.min(event.clientY, window.innerHeight - height - 8),
            };
        },

        closeContextMenu() {
            if (this.contextMenu.open) this.contextMenu.open = false;
        },

        runContextAction(action) {
            this.closeContextMenu();
            const actions = {
                copy: () => this.copySelection(),
                cut: () => this.cutSelection(),
                paste: () => this.pasteClipboard(),
                duplicate: () => this.duplicateSelection(),
                up: () => this.moveSelection('up'),
                down: () => this.moveSelection('down'),
                delete: () => this.deleteSelection(),
            };
            actions[action]?.();
        },

        // Column resize by dragging the handle between two columns (Elementor style)
        startColumnResize(event, rowId, colIdx) {
            const located = this.locateRow(rowId);
            const left = located?.row.columns?.[colIdx];
            const right = located?.row.columns?.[colIdx + 1];
            const grid = event.currentTarget.closest('[data-row-grid]');
            if (!left || !right || !grid) return;

            const unit = grid.getBoundingClientRect().width / 12;
            const startX = event.clientX;
            const startLeft = left.width;
            const total = left.width + right.width;
            this.resizing = { rowId, colIdx, label: '' };

            const onMove = (e) => {
                const delta = Math.round((e.clientX - startX) / unit);
                const nextLeft = Math.min(total - 1, Math.max(1, startLeft + delta));
                left.width = nextLeft;
                right.width = total - nextLeft;
                this.resizing.label = `${Math.round((nextLeft / 12) * 100)}% · ${Math.round(((total - nextLeft) / 12) * 100)}%`;
            };
            const onUp = () => {
                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', onUp);
                document.body.style.cursor = '';
                document.body.style.userSelect = '';
                if (left.width !== startLeft) this.commitHistory(true);
                this.resizing = null;
            };

            document.body.style.cursor = 'col-resize';
            document.body.style.userSelect = 'none';
            window.addEventListener('pointermove', onMove);
            window.addEventListener('pointerup', onUp);
        },

        // Draft autosave (recover unsaved work after a crash or accidental close)
        get draftKey() {
            return `frnkln.builder.draft.${this.pageMeta.id}`;
        },

        queueDraftSave() {
            clearTimeout(this.draftTimer);
            this.draftTimer = setTimeout(() => {
                try {
                    localStorage.setItem(this.draftKey, JSON.stringify({
                        savedAt: new Date().toISOString(),
                        content: this.content,
                    }));
                } catch (e) {}
            }, 800);
        },

        checkForDraft(initial) {
            try {
                const raw = localStorage.getItem(this.draftKey);
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (draft?.content && JSON.stringify(draft.content) !== JSON.stringify(initial)) {
                    this.draft = { available: true, savedAt: draft.savedAt, content: draft.content };
                } else {
                    localStorage.removeItem(this.draftKey);
                }
            } catch (e) {}
        },

        restoreDraft() {
            if (!this.draft.content) return;
            this.content = JSON.parse(JSON.stringify(this.draft.content));
            this.commitHistory(true);
            this.draft = { available: false, savedAt: null, content: null };
            this.selectElement(null, null);
        },

        discardDraft() {
            try { localStorage.removeItem(this.draftKey); } catch (e) {}
            this.draft = { available: false, savedAt: null, content: null };
        },

        clearDraft() {
            clearTimeout(this.draftTimer);
            try { localStorage.removeItem(this.draftKey); } catch (e) {}
        },

        updateSectionName(secId, name) {
            const sec = (this.content.sections || []).find(s => s.id === secId);
            if (!sec) return;
            sec.name = name;
            this.commitHistory(false);
        },

        updateSectionSettings(secId, newSettings) {
            const sec = (this.content.sections || []).find(s => s.id === secId);
            if (!sec) return;
            sec.settings = { ...(sec.settings || {}), ...newSettings };
            this.commitHistory(false);
        },

        updateSectionPadding(secId, side, value) {
            const sec = (this.content.sections || []).find(s => s.id === secId);
            if (!sec) return;
            if (!sec.settings) sec.settings = {};
            if (!sec.settings.padding) sec.settings.padding = { top: '60px', bottom: '60px', left: '0px', right: '0px' };
            sec.settings.padding[side] = value;
            this.commitHistory(false);
        },

        getSectionLayoutKey(sec) {
            const cols = sec?.rows?.[0]?.columns || [];
            const widths = cols.map(c => c.width).join('+');
            const known = {
                '12': '1',
                '6+6': '1/2+1/2',
                '4+4+4': '1/3+1/3+1/3',
                '3+3+3+3': '1/4+1/4+1/4+1/4',
                '3+9': '1/4+3/4',
                '9+3': '3/4+1/4',
                '4+8': '1/3+2/3',
                '8+4': '2/3+1/3',
            };
            return known[widths] || 'custom';
        },
        updateSectionColumns(secId, columnsLayout) {
            const sec = (this.content.sections || []).find(s => s.id === secId);
            if (!sec || !sec.rows?.[0]) return;
            const widths = this.getWidthsForPreset(columnsLayout);
            const existingCols = sec.rows[0].columns || [];

            const newCols = widths.map((w, idx) => {
                if (existingCols[idx]) {
                    return { ...existingCols[idx], width: w };
                }
                return { id: this.uid('col'), width: w, blocks: [] };
            });

            if (existingCols.length > widths.length) {
                const extraBlocks = existingCols.slice(widths.length).flatMap(c => c.blocks || []);
                if (extraBlocks.length > 0) {
                    newCols[newCols.length - 1].blocks.push(...extraBlocks);
                }
            }

            sec.rows[0].columns = newCols;
            this.commitHistory(true);
        },

        // Block Operations
        createNewBlockInstance(blockMeta) {
            const props = JSON.parse(JSON.stringify(blockMeta.defaultProps || {}));
            if (blockMeta.type === 'core/columns') {
                props.columns = [
                    { id: this.uid('subcol'), width: 6, blocks: [] },
                    { id: this.uid('subcol'), width: 6, blocks: [] },
                ];
            }
            return {
                id: this.uid('blk'),
                type: blockMeta.type,
                props,
            };
        },

        addBlock(colId, blockMeta, insertIndex = undefined) {
            const target = this.locateColumn(colId);
            if (!target) return;

            const newBlock = this.createNewBlockInstance(blockMeta);

            if ((blockMeta.type === 'plugin/slider' || blockMeta.section) && target.sec) {
                target.sec.settings = {
                    ...(target.sec.settings || {}),
                    fullWidth: true,
                    containerType: 'fluid',
                    padding: { top: '0px', bottom: '0px', left: '0px', right: '0px' },
                };
            }

            if (!Array.isArray(target.col.blocks)) target.col.blocks = [];
            if (insertIndex !== undefined && insertIndex >= 0 && insertIndex <= target.col.blocks.length) {
                target.col.blocks.splice(insertIndex, 0, newBlock);
            } else {
                target.col.blocks.push(newBlock);
            }
            this.commitHistory(true);
            this.selectElement(newBlock.id, 'block');
        },
        addBlockFromSidebar(blockMeta) {
            if (!this.content.sections || this.content.sections.length === 0) {
                const newSec = this.createSectionObject('1', 1);
                const newBlock = this.createNewBlockInstance(blockMeta);
                if (blockMeta.type === 'plugin/slider' || blockMeta.section) {
                    newSec.settings.fullWidth = true;
                    newSec.settings.containerType = 'fluid';
                    newSec.settings.padding = { top: '0px', bottom: '0px', left: '0px', right: '0px' };
                }
                newSec.rows[0].columns[0].blocks.push(newBlock);
                this.content.sections = [newSec];
                this.commitHistory(true);
                this.selectElement(newBlock.id, 'block');
                return;
            }

            // Add to selected section's first column or last section's first column
            let targetColId = null;
            if (this.selectedType === 'section' && this.selectedElement) {
                targetColId = this.selectedElement.rows?.[0]?.columns?.[0]?.id;
            }
            if (!targetColId) {
                const lastSec = this.content.sections[this.content.sections.length - 1];
                targetColId = lastSec?.rows?.[0]?.columns?.[0]?.id;
            }
            if (targetColId) {
                this.addBlock(targetColId, blockMeta);
            }
        },

        deleteBlock(blockId) {
            const loc = this.locateBlock(blockId);
            if (!loc) return;
            loc.col.blocks.splice(loc.idx, 1);
            this.commitHistory(true);
            if (this.selectedId === blockId || this.containsBlockId(loc.block, this.selectedId)) {
                this.selectElement(null, null);
            }
        },
        duplicateBlock(blockId) {
            const loc = this.locateBlock(blockId);
            if (!loc) return;
            const copy = this.cloneWithFreshIds(loc.block);
            loc.col.blocks.splice(loc.idx + 1, 0, copy);
            this.commitHistory(true);
            this.selectElement(copy.id, 'block');
        },
        moveBlock(blockId, direction) {
            const loc = this.locateBlock(blockId);
            if (!loc) return;
            const targetIdx = direction === 'up' ? loc.idx - 1 : loc.idx + 1;
            if (targetIdx < 0 || targetIdx >= loc.col.blocks.length) return;
            const blocks = loc.col.blocks;
            [blocks[loc.idx], blocks[targetIdx]] = [blocks[targetIdx], blocks[loc.idx]];
            this.commitHistory(true);
        },
        updateBlockProps(blockId, newProps) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            b.props = { ...(b.props || {}), ...newProps };
            this.commitHistory(false);
        },

        // View-backed (theme/plugin) blocks: server-rendered preview + generic field inspector
        getRegisteredBlockMeta(type) {
            return this.registeredBlocks.find(b => b.type === type) || null;
        },
        isViewBlock(type) {
            return this.getRegisteredBlockMeta(type)?.preview === 'iframe';
        },
        getBlockFields(type) {
            const fields = this.getRegisteredBlockMeta(type)?.fields;
            return Array.isArray(fields) ? fields : [];
        },
        setBlockFieldValue(blockId, target, value) {
            if (!target?.key) return;
            if (target.index === undefined || target.index === null) {
                this.updateBlockProps(blockId, { [target.key]: value });
                return;
            }
            this.updateRepeaterItem(blockId, target.key, target.index, target.subKey, value);
        },
        repeaterItems(block, key) {
            const items = block?.props?.[key];
            return Array.isArray(items) ? items : [];
        },
        updateRepeaterItem(blockId, key, index, subKey, value) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = this.repeaterItems(b, key).map(item => ({ ...item }));
            if (!items[index]) return;
            items[index][subKey] = value;
            this.updateBlockProps(blockId, { [key]: items });
        },
        addRepeaterItem(blockId, field) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const blank = {};
            (field.fields || []).forEach(sub => {
                blank[sub.key] = sub.default ?? (sub.type === 'toggle' ? false : '');
            });
            this.updateBlockProps(blockId, { [field.key]: [...this.repeaterItems(b, field.key), blank] });
        },
        removeRepeaterItem(blockId, key, index) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = [...this.repeaterItems(b, key)];
            items.splice(index, 1);
            this.updateBlockProps(blockId, { [key]: items });
        },
        moveRepeaterItem(blockId, key, index, direction) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = [...this.repeaterItems(b, key)];
            const target = direction === 'up' ? index - 1 : index + 1;
            if (target < 0 || target >= items.length) return;
            [items[index], items[target]] = [items[target], items[index]];
            this.updateBlockProps(blockId, { [key]: items });
        },
        repeaterItemLabel(item, field) {
            const labelKey = field?.itemLabel;
            const value = labelKey ? item?.[labelKey] : '';
            return value ? String(value).replace(/<[^>]*>/g, '').substring(0, 40) : '';
        },
        refreshViewBlockPreview(block, iframe) {
            if (!iframe || !this.blockPreviewUrl) return;
            const payload = JSON.stringify({ type: block.type, props: block.props || {} });
            if (iframe.dataset.payload === payload) return;
            iframe.dataset.payload = payload;
            clearTimeout(iframe._previewTimer);
            iframe._previewTimer = setTimeout(async () => {
                try {
                    let html = this.themePreviewCache[payload];
                    if (html === undefined) {
                        const res = await window.http.post(this.blockPreviewUrl, JSON.parse(payload), { background: true });
                        html = res?.html || '';
                        this.themePreviewCache[payload] = html;
                    }
                    if (iframe.dataset.payload === payload) {
                        iframe.srcdoc = html;
                    }
                } catch (e) {
                    iframe.dataset.payload = '';
                }
            }, iframe.srcdoc ? 450 : 0);
        },
        fitViewBlockPreview(iframe) {
            const doc = iframe?.contentDocument;
            if (!doc?.body) return;
            const fit = () => {
                const height = doc.body.scrollHeight;
                if (height > 0 && Math.abs((parseInt(iframe.style.height, 10) || 0) - height) > 2) {
                    iframe.style.height = height + 'px';
                }
            };
            fit();
            iframe._resizeObserver?.disconnect();
            iframe._resizeObserver = new ResizeObserver(fit);
            iframe._resizeObserver.observe(doc.body);
            doc.addEventListener('load', fit, true);
            setTimeout(fit, 600);
            setTimeout(fit, 1800);
        },

        // Specialized Inspector Helpers
        updateInnerColumnsCount(blockId, count) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const existing = Array.isArray(b.props?.columns) ? b.props.columns : [];
            const w = Math.floor(12 / count);
            const nextCols = [];
            for (let i = 0; i < count; i++) {
                if (existing[i]) {
                    nextCols.push({ ...existing[i], width: w });
                } else {
                    nextCols.push({ id: this.uid('subcol'), width: w, blocks: [] });
                }
            }
            this.updateBlockProps(blockId, { columns: nextCols });
        },

        addAccordionItem(blockId) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = Array.isArray(b.props?.items) ? [...b.props.items] : [];
            items.push({ question: t('builder_new_question'), answer: t('builder_new_answer') });
            this.updateBlockProps(blockId, { items });
        },

        removeAccordionItem(blockId, idx) {
            const b = this.findBlockById(blockId);
            if (!b || !Array.isArray(b.props?.items)) return;
            const items = b.props.items.filter((_, i) => i !== idx);
            this.updateBlockProps(blockId, { items });
        },

        updateAccordionItem(blockId, idx, field, val) {
            const b = this.findBlockById(blockId);
            if (!b || !Array.isArray(b.props?.items)) return;
            b.props.items[idx][field] = val;
            this.commitHistory(false);
        },

        getTestimonialItems(block) {
            if (!block) return [];
            if (Array.isArray(block.props?.items) && block.props.items.length > 0) {
                return block.props.items;
            }
            return [{
                quote: block.props?.quote || t('builder_sample_quote'),
                author: block.props?.author || t('builder_sample_author'),
                role: block.props?.role || t('builder_sample_role'),
                avatar: block.props?.avatar || '',
                rating: block.props?.rating ?? 5,
            }];
        },

        addTestimonialItem(blockId) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = [...this.getTestimonialItems(b)];
            items.push({
                quote: t('builder_new_quote'),
                author: t('builder_new_customer'),
                role: 'CEO',
                avatar: '',
                rating: 5,
            });
            this.updateBlockProps(blockId, { items });
        },

        removeTestimonialItem(blockId, idx) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = this.getTestimonialItems(b).filter((_, i) => i !== idx);
            this.updateBlockProps(blockId, { items });
        },

        updateTestimonialItem(blockId, idx, field, val) {
            const b = this.findBlockById(blockId);
            if (!b) return;
            const items = JSON.parse(JSON.stringify(this.getTestimonialItems(b)));
            if (items[idx]) {
                items[idx][field] = val;
                const extra = idx === 0 ? { [field]: val } : {};
                this.updateBlockProps(blockId, { items, ...extra });
            }
        },

        removeGalleryImage(blockId, idx) {
            const b = this.findBlockById(blockId);
            if (!b || !Array.isArray(b.props?.images)) return;
            const images = b.props.images.filter((_, i) => i !== idx);
            this.updateBlockProps(blockId, { images });
        },

        moveGalleryImage(blockId, idx, delta) {
            const b = this.findBlockById(blockId);
            if (!b || !Array.isArray(b.props?.images)) return;
            const targetIdx = idx + delta;
            if (targetIdx < 0 || targetIdx >= b.props.images.length) return;
            const images = [...b.props.images];
            const [moved] = images.splice(idx, 1);
            images.splice(targetIdx, 0, moved);
            this.updateBlockProps(blockId, { images });
        },

        getAccordionItemClasses(block, isDark) {
            const bgType = block?.props?.bgType || 'card';
            if (bgType === 'transparent') {
                return isDark ? 'border-white/15 bg-transparent' : 'border-slate-200 bg-transparent';
            }
            if (bgType === 'solid') {
                return 'border-black/10 shadow-2xs';
            }
            return isDark ? 'border-white/10 bg-white/[0.03] shadow-2xs' : 'border-slate-200 bg-white shadow-2xs';
        },

        getAccordionItemStyle(block) {
            const styles = [];
            if (block?.props?.bgType === 'solid' && block?.props?.backgroundColor) {
                styles.push(`background-color: ${block.props.backgroundColor}`);
            }
            if (block?.props?.textColor) {
                styles.push(`color: ${block.props.textColor}`);
            }
            return styles.join('; ');
        },

        getSliderHeightClass(block) {
            const h = block?.props?.height || 'auto';
            if (this.viewport === 'mobile') return 'min-h-[320px]';
            if (h === 'screen' || h === '100vh') return 'h-screen min-h-[550px]';
            if (h === '75vh') return 'h-[75vh] min-h-[480px]';
            if (h === '50vh') return 'h-[50vh] min-h-[380px]';
            if (h === '380px') return 'h-[380px]';
            if (h === 'custom') return '';
            return 'min-h-[420px] sm:min-h-[520px]';
        },

        getSliderHeightStyle(block) {
            if (block?.props?.height === 'custom' && block?.props?.customHeight) {
                return `height: ${block.props.customHeight}`;
            }
            return '';
        },

        selectFeaturedBlogPost(blockId, postId) {
            if (!postId) {
                this.updateBlockProps(blockId, { postId: '', title: '', excerpt: '', image: '', buttonUrl: '' });
                return;
            }
            const post = (this.blogPosts || []).find(p => String(p.id) === String(postId));
            if (post) {
                this.updateBlockProps(blockId, {
                    postId: post.id,
                    title: post.title,
                    excerpt: post.description || '',
                    image: post.image || '',
                    buttonUrl: post.url || ('/' + post.slug),
                });
            } else {
                this.updateBlockProps(blockId, { postId });
            }
        },

        // Media Picker Integration
        openMediaPickerFor(targetType, elementId, subIndex = null) {
            const isMultiple = targetType === 'gallery_add';
            const mediaType = targetType === 'block_video' ? 'videos' : 'images';

            window.dispatchEvent(new CustomEvent('open-media-picker', {
                detail: {
                    id: 'builder-media-picker',
                    type: mediaType,
                    multiple: isMultiple,
                    onSelect: (result) => {
                        if (targetType === 'section_bg') {
                            const url = Array.isArray(result) ? result[0] : result;
                            this.updateSectionSettings(elementId, { backgroundImage: url });
                        } else if (targetType === 'block_field') {
                            const url = Array.isArray(result) ? result[0] : result;
                            this.setBlockFieldValue(elementId, subIndex, url);
                        } else if (targetType === 'block_src') {
                            const url = Array.isArray(result) ? result[0] : result;
                            this.updateBlockProps(elementId, { src: url });
                        } else if (targetType === 'block_video') {
                            const url = Array.isArray(result) ? result[0] : result;
                            this.updateBlockProps(elementId, { url: url });
                        } else if (targetType === 'testimonial_avatar') {
                            const url = Array.isArray(result) ? result[0] : result;
                            this.updateTestimonialItem(elementId, subIndex ?? 0, 'avatar', url);
                        } else if (targetType === 'gallery_add') {
                            const b = this.findBlockById(elementId);
                            if (!b) return;
                            const current = Array.isArray(b.props?.images) ? [...b.props.images] : [];
                            const added = Array.isArray(result) ? result : [result];
                            this.updateBlockProps(elementId, { images: [...current, ...added] });
                        }
                    }
                }
            }));
        },

        // Quick Block Inserter
        openQuickInserter(event, colId, insertIndex) {
            this.quickInserter.columnId = colId;
            this.quickInserter.insertIndex = insertIndex;
            this.quickInserter.search = '';
            this.quickInserter.open = true;
            this.$nextTick(() => {
                if (this.$refs.quickInserterSearch) {
                    this.$refs.quickInserterSearch.focus();
                }
            });
        },

        confirmQuickInsert(blockMeta) {
            if (this.quickInserter.columnId) {
                this.addBlock(this.quickInserter.columnId, blockMeta, this.quickInserter.insertIndex);
            }
            this.quickInserter.open = false;
        },

        // Drag & Drop Handlers
        onDragStartCatalog(event, blockMeta) {
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'copyMove';
                event.dataTransfer.setData('text/plain', blockMeta.type);
            }
            this.dragSource = { kind: 'catalog', blockMeta };
        },

        onDragStartBlock(blockId, colId, idx) {
            this.dragSource = { kind: 'canvas-block', blockId, sourceColId: colId, sourceIndex: idx };
        },

        onDragStartSection(sIdx) {
            this.dragSource = { kind: 'section', sourceIndex: sIdx };
        },

        onDragEnd() {
            this.dragSource = null;
            this.dragOverTarget = null;
        },

        onDragOverEmptyCanvas() {
            if (!this.dragSource) return;
            this.dragOverTarget = 'empty-canvas';
        },

        onDragOverSectionSlot(sIdx) {
            if (!this.dragSource) return;
            if (this.dragSource.kind === 'section' || this.dragSource.kind === 'catalog') {
                this.dragOverTarget = 'sec-slot-' + sIdx;
            }
        },

        onDragOverColumn(colId) {
            if (!this.dragSource || this.dragSource.kind === 'section') return;
            this.dragOverTarget = 'col-' + colId;
        },

        onDragOverBlockSlot(colId, bIdx) {
            if (!this.dragSource || this.dragSource.kind === 'section') return;
            this.dragOverTarget = 'slot-' + colId + '-' + bIdx;
        },

        onDragLeaveTarget() {
            this.dragOverTarget = null;
        },

        onDropOnEmptyCanvas() {
            if (!this.dragSource) return;
            if (this.dragSource.kind === 'catalog') {
                this.addBlockFromSidebar(this.dragSource.blockMeta);
            }
            this.onDragEnd();
        },

        onDropOnSectionSlot(targetIdx) {
            if (!this.dragSource) return;
            if (this.dragSource.kind === 'section') {
                const fromIdx = this.dragSource.sourceIndex;
                if (fromIdx !== targetIdx && fromIdx + 1 !== targetIdx) {
                    const [moved] = this.content.sections.splice(fromIdx, 1);
                    const insertAt = targetIdx > fromIdx ? targetIdx - 1 : targetIdx;
                    this.content.sections.splice(insertAt, 0, moved);
                    this.commitHistory(true);
                }
            } else if (this.dragSource.kind === 'catalog') {
                const newSec = this.createSectionObject('1', (this.content.sections?.length || 0) + 1);
                const newBlock = this.createNewBlockInstance(this.dragSource.blockMeta);
                newSec.rows[0].columns[0].blocks.push(newBlock);
                this.content.sections.splice(targetIdx, 0, newSec);
                this.commitHistory(true);
                this.selectElement(newBlock.id, 'block');
            }
            this.onDragEnd();
        },

        onDropOnColumn(targetColId) {
            if (!this.dragSource) return;
            if (this.dragSource.kind === 'catalog') {
                this.addBlock(targetColId, this.dragSource.blockMeta);
            } else if (this.dragSource.kind === 'canvas-block') {
                this.relocateBlock(this.dragSource.blockId, targetColId, undefined);
            }
            this.onDragEnd();
        },

        onDropOnBlockSlot(targetColId, targetIdx) {
            if (!this.dragSource) return;
            if (this.dragSource.kind === 'catalog') {
                this.addBlock(targetColId, this.dragSource.blockMeta, targetIdx);
            } else if (this.dragSource.kind === 'canvas-block') {
                this.relocateBlock(this.dragSource.blockId, targetColId, targetIdx);
            }
            this.onDragEnd();
        },

        relocateBlock(blockId, targetColId, targetIdx) {
            const source = this.locateBlock(blockId);
            const target = this.locateColumn(targetColId);
            // Never drop a block into itself or one of its own descendants, and never lose it
            // when the destination cannot be resolved.
            if (!source || !target || this.containsBlockId(source.block, targetColId)) return;

            const sameColumn = source.col.id === target.col.id;
            source.col.blocks.splice(source.idx, 1);

            if (!Array.isArray(target.col.blocks)) target.col.blocks = [];
            let insertAt = target.col.blocks.length;
            if (targetIdx !== undefined) {
                insertAt = sameColumn && source.idx < targetIdx ? Math.max(0, targetIdx - 1) : targetIdx;
            }
            target.col.blocks.splice(Math.min(insertAt, target.col.blocks.length), 0, source.block);

            this.commitHistory(true);
            this.selectElement(source.block.id, 'block');
        },
        // Styling & Rendering Helpers
        normalizeMediaUrl(url) {
            if (!url || typeof url !== 'string') return '';
            const trimmed = url.trim();
            if (!trimmed) return '';
            if (/^(https?:\/\/|\/|data:|blob:)/i.test(trimmed)) return trimmed;
            if (trimmed.startsWith('storage/')) return '/' + trimmed;
            return '/storage/' + trimmed;
        },

        sanitizeHtml(html) {
            if (!html || typeof html !== 'string') return '';
            return html
                .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
                .replace(/\son\w+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
                .replace(/javascript\s*:/gi, '');
        },

        isLightColor(hex) {
            if (!hex || hex === 'transparent') return true;
            const clean = hex.replace('#', '').trim();
            if (clean.length !== 3 && clean.length !== 6) return true;
            const full = clean.length === 3 ? clean.split('').map(c => c + c).join('') : clean;
            const r = parseInt(full.substring(0, 2), 16);
            const g = parseInt(full.substring(2, 4), 16);
            const b = parseInt(full.substring(4, 6), 16);
            if (isNaN(r) || isNaN(g) || isNaN(b)) return true;
            return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.55;
        },

        isSectionDark(sec) {
            const bg = sec?.settings?.backgroundColor;
            if (bg && bg !== 'transparent') {
                return !this.isLightColor(bg);
            }
            return this.isThemeDark;
        },

        sanitizeCssLength(value) {
            const text = String(value ?? '').trim();
            return /^\d+(\.\d+)?(px|vh|rem|em|%)$/.test(text) ? text : '';
        },

        getRowLayoutClass(sec) {
            const s = sec?.settings || {};
            const gaps = { none: 'gap-0', sm: 'gap-3', md: 'gap-6', lg: 'gap-10' };
            const aligns = { start: 'items-start', center: 'items-center', end: 'items-end', stretch: 'items-stretch' };
            return [gaps[s.columnGap] || 'gap-6', this.sanitizeCssLength(s.minHeight) ? '' : (aligns[s.verticalAlign] || '')].join(' ').trim();
        },

        isSectionHiddenOn(sec, device = this.viewport) {
            return Array.isArray(sec?.settings?.hideOn) && sec.settings.hideOn.includes(device);
        },

        toggleSectionHide(secId, device) {
            const sec = (this.content.sections || []).find(s => s.id === secId);
            if (!sec) return;
            const current = Array.isArray(sec.settings?.hideOn) ? sec.settings.hideOn : [];
            const next = current.includes(device) ? current.filter(d => d !== device) : [...current, device];
            this.updateSectionSettings(secId, { hideOn: next });
        },
        getSectionInlineStyle(sec) {
            const s = sec?.settings || {};
            const styles = [];
            if (s.backgroundColor && s.backgroundColor !== 'transparent') {
                styles.push(`background-color: ${s.backgroundColor}`);
            }
            if (s.backgroundImage) {
                const url = this.normalizeMediaUrl(s.backgroundImage).replace(/"/g, '\\"');
                styles.push(`background-image: url("${url}")`);
                styles.push(`background-size: ${s.backgroundSize || 'cover'}`);
                styles.push(`background-position: ${s.backgroundPosition || 'center'}`);
                styles.push(`background-repeat: no-repeat`);
            }
            const minHeight = this.sanitizeCssLength(s.minHeight);
            if (minHeight) {
                styles.push(`min-height: ${minHeight}`);
                styles.push('display: flex', 'flex-direction: column');
                const justifyMap = Object.freeze({ start: 'flex-start', center: 'center', end: 'flex-end', stretch: 'flex-start' });
                styles.push('justify-content: ' + (justifyMap[s.verticalAlign] || 'center'));
            }
            styles.push(`padding-top: ${s.padding?.top || '60px'}`);
            styles.push(`padding-bottom: ${s.padding?.bottom || '60px'}`);
            if (s.padding?.left && s.padding.left !== '0px') styles.push(`padding-left: ${s.padding.left}`);
            if (s.padding?.right && s.padding.right !== '0px') styles.push(`padding-right: ${s.padding.right}`);
            return styles.join('; ');
        },

        getSectionContainerClass(sec) {
            const s = sec?.settings || {};
            const isFull = Boolean(s.fullWidth) || s.containerType === 'fluid';
            const minHeightActive = Boolean(this.sanitizeCssLength(s.minHeight));
            if (isFull) return 'w-full';
            const hasCustomH = (s.padding?.left && s.padding.left !== '0px') || (s.padding?.right && s.padding.right !== '0px');
            const base = hasCustomH ? 'max-w-[1440px] mx-auto' : 'max-w-[1440px] mx-auto px-4 lg:px-8';
            return minHeightActive ? base + ' w-full' : base;
        },

        getColumnSpanClass(width) {
            if (this.viewport === 'mobile') return 'col-span-12';
            const map = {
                1: 'col-span-12 md:col-span-1',
                2: 'col-span-12 md:col-span-2',
                3: 'col-span-12 md:col-span-3',
                4: 'col-span-12 md:col-span-4',
                5: 'col-span-12 md:col-span-5',
                6: 'col-span-12 md:col-span-6',
                7: 'col-span-12 md:col-span-7',
                8: 'col-span-12 md:col-span-8',
                9: 'col-span-12 md:col-span-9',
                10: 'col-span-12 md:col-span-10',
                11: 'col-span-12 md:col-span-11',
                12: 'col-span-12',
            };
            return map[width] || 'col-span-12';
        },
        getHeadingSizeClass(tag) {
            const mobile = this.viewport === 'mobile';
            const map = {
                h1: mobile ? 'text-2xl sm:text-3xl font-black' : 'text-3xl sm:text-5xl font-black',
                h2: mobile ? 'text-xl sm:text-2xl font-extrabold' : 'text-2xl sm:text-4xl font-extrabold',
                h3: mobile ? 'text-lg sm:text-xl font-bold' : 'text-xl sm:text-2xl font-bold',
                h4: mobile ? 'text-base font-bold' : 'text-lg sm:text-xl font-bold',
                h5: 'text-base font-semibold',
                h6: 'text-sm font-semibold uppercase tracking-wider',
            };
            return map[tag] || map.h2;
        },

        getButtonVariantClasses(variant, isDark) {
            if (variant === 'secondary') {
                return isDark
                    ? 'bg-white/10 hover:bg-white/15 text-white border border-white/10 font-semibold'
                    : 'bg-slate-900 hover:bg-slate-800 text-white font-semibold shadow-sm';
            }
            if (variant === 'outline') {
                return isDark
                    ? 'border-2 border-white/25 text-white hover:bg-white/5 font-semibold'
                    : 'border-2 border-slate-300 text-slate-800 hover:bg-slate-50 font-semibold';
            }
            if (variant === 'ghost') {
                return isDark
                    ? 'text-white/80 hover:text-white hover:bg-white/5 font-semibold'
                    : 'text-slate-700 hover:text-slate-950 hover:bg-slate-100 font-semibold';
            }
            return 'bg-[var(--color-brand-primary,#e11d48)] hover:opacity-95 text-white font-bold shadow-lg';
        },

        getButtonSizeClasses(size) {
            if (size === 'sm') return 'px-4 py-2 text-xs';
            if (size === 'lg') return 'px-8 py-4 text-base';
            return 'px-6 py-3 text-sm';
        },

        getVideoEmbedInfo(rawUrl) {
            if (!rawUrl || typeof rawUrl !== 'string') return { type: 'empty', src: '' };
            const url = rawUrl.trim();
            if (!url) return { type: 'empty', src: '' };
            const ytMatch = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/);
            if (ytMatch && ytMatch[1]) {
                return { type: 'embed', src: `https://www.youtube.com/embed/${ytMatch[1]}` };
            }
            const vimeoMatch = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
            if (vimeoMatch && vimeoMatch[1]) {
                return { type: 'embed', src: `https://player.vimeo.com/video/${vimeoMatch[1]}` };
            }
            return { type: 'direct', src: this.normalizeMediaUrl(url) };
        },

        getPricingFeatures(block) {
            if (Array.isArray(block.props?.features) && block.props.features.length > 0) {
                return block.props.features;
            }
            return [
                t('builder_feature_1'),
                t('builder_feature_2'),
                t('builder_feature_3'),
                t('builder_feature_4'),
            ];
        },

        getSliderSlides(alias) {
            const found = (this.sliders || []).find(s => s.key === alias) || (this.sliders || [])[0];
            return found?.items || [];
        },

        getSliderActiveSlide(alias, idx) {
            const slides = this.getSliderSlides(alias);
            return slides[idx] || slides[0] || null;
        },

        getFilteredBlogPosts(block) {
            let list = [...(this.blogPosts || [])];
            const catId = block.props?.category ? String(block.props.category) : '';
            if (catId) {
                list = list.filter(p => String(p.category_id) === catId || (Array.isArray(p.categories) && p.categories.some(c => String(c.id) === catId)));
            }
            const limit = Math.max(1, Math.min(Number(block.props?.limit || 3), 12));
            return list.slice(0, limit);
        },

        getBlockMetaName(type) {
            const found = this.registeredBlocks.find(b => b.type === type);
            if (found) return found.name;
            if (this.isUnavailableBlock(type)) {
                const [themeId, name] = type.split('/');
                const label = name.replace(/-/g, ' ').replace(/^\w/, (c) => c.toUpperCase());
                return `${label} (${this.installedThemes[themeId] || themeId})`;
            }
            return type.replace('core/', '').replace('plugin/', '');
        },

        // Theme blocks (`{theme}/{block}`) whose theme is not active or no longer ships them: data kept, not rendered.
        isUnavailableBlock(type) {
            const namespace = String(type || '').split('/')[0];
            return namespace !== '' && namespace !== 'core' && namespace !== 'plugin' && !this.getRegisteredBlockMeta(type);
        },
        unavailableBlockMessage(type) {
            const themeId = String(type || '').split('/')[0];
            const themeName = this.installedThemes[themeId];
            return themeName && themeId !== this.activeTheme
                ? t('unavailable_theme_block').replace(':theme', themeName)
                : t('unavailable_block');
        },

        getBlockCategoryLabel(type) {
            const found = this.registeredBlocks.find(b => b.type === type);
            const cat = found?.category || 'basic';
            return this.categoryLabels[cat] || 'Bloco';
        },

        getBlockDisplayLabel(block) {
            const base = this.getBlockMetaName(block.type);
            const detail = block.props?.text || block.props?.title || block.props?.name || block.props?.label || '';
            return detail ? `${base}: ${String(detail).substring(0, 22)}` : base;
        },

        getBlockIconSvg(type) {
            const icons = {
                'core/heading': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 4v16M18 4v16M6 12h12"/></svg>',
                'core/text': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3M9 20h6M12 4v16"/></svg>',
                'core/button': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="10" rx="3"/><path d="M8 12h8"/></svg>',
                'core/image': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>',
                'core/columns': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M12 4v16"/></svg>',
                'core/spacer': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M8 9l4-4 4 4M8 15l4 4 4-4"/></svg>',
                'core/divider': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16"/></svg>',
                'core/accordion': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/></svg>',
                'core/blockquote': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1zm12 0c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/></svg>',
                'core/video': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="3"/><polygon points="10 9 15 12 10 15 10 9"/></svg>',
                'core/feature': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7L12 16.4 5.7 21l2.3-7-6-4.6h7.6z"/></svg>',
                'core/cta': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>',
                'core/stats': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>',
                'core/testimonial': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polygon points="19 8 20 10 22 10.3 20.5 11.7 20.9 14 19 12.9 17.1 14 17.5 11.7 16 10.3 18 10 19 8"/></svg>',
                'core/pricing': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
                'core/gallery': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
                'core/html': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
                'plugin/slider': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="14" rx="2"/><path d="M8 21h8"/></svg>',
                'plugin/blog': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/></svg>',
                'plugin/blog-posts': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/></svg>',
                'plugin/blog-featured': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
                'plugin/blog-categories': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
                'plugin/contacts': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
                'plugin/faq': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/></svg>',
            };
            return icons[type] || icons['core/feature'];
        },

        getFeatureIconSvg(name) {
            const map = {
                'Sparkles': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>',
                'Zap': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
                'Shield': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>',
                'Rocket': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/></svg>',
                'Star': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
                'Heart': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
                'Globe': '<svg class="w-full h-full" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>',
            };
            return map[name] || map['Sparkles'];
        },

        // Public URL Copy
        copyPublicUrl() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(this.pageMeta.public_url);
                if (window.showToast) {
                    window.showToast(t('url_copied'), 'success');
                }
            }
        },

        // Keyboard Shortcuts
        handleKeydown(e) {
            const tag = (e.target?.tagName || '').toLowerCase();
            const isInput = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable;

            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                this.save();
                return;
            }
            if (!isInput && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
                e.preventDefault();
                this.undo();
                return;
            }
            if (!isInput && ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z')))) {
                e.preventDefault();
                this.redo();
                return;
            }
            const hasTextSelection = Boolean(window.getSelection && window.getSelection().toString());
            const mod = e.ctrlKey || e.metaKey;
            if (!isInput && !this.previewMode && !this.isLockedByOther) {
                const key = e.key.toLowerCase();
                if (mod && key === 'c' && this.selectedId && !hasTextSelection) { e.preventDefault(); this.copySelection(); return; }
                if (mod && key === 'x' && this.selectedId && !hasTextSelection) { e.preventDefault(); this.cutSelection(); return; }
                if (mod && key === 'v') { e.preventDefault(); this.pasteClipboard(); return; }
                if (mod && key === 'd' && this.selectedId) { e.preventDefault(); this.duplicateSelection(); return; }
                if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown') && this.selectedId) {
                    e.preventDefault();
                    this.moveSelection(e.key === 'ArrowUp' ? 'up' : 'down');
                    return;
                }
            }
            if (!isInput && (e.key === 'Delete' || e.key === 'Backspace') && this.selectedId) {
                e.preventDefault();
                if (this.selectedType === 'block') this.deleteBlock(this.selectedId);
                else if (this.selectedType === 'section') this.deleteSection(this.selectedId);
                return;
            }
            if (e.key === 'Escape') {
                if (this.contextMenu.open) {
                    this.closeContextMenu();
                } else if (this.quickInserter.open) {
                    this.quickInserter.open = false;
                } else if (this.previewMode) {
                    this.previewMode = false;
                } else if (this.selectedId) {
                    this.selectElement(null, null);
                }
            }
        },

        // Lock Heartbeat & Takeover
        async sendHeartbeat() {
            if (this.isLockedByOther || !this.heartbeatUrl) return;
            try {
                const res = await window.http.raw(this.heartbeatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ type: 'pages', id: this.pageMeta.lockKey }),
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.status === 'locked' && data.lock && String(data.lock.user_id) !== String(config.currentUserId)) {
                        this.isLockedByOther = true;
                        this.lockedByName = data.lock.user_name || t('other_user');
                    }
                }
            } catch (err) {}
        },

        async forceTakeover() {
            if (!this.takeoverUrl) return;
            try {
                const res = await window.http.raw(this.takeoverUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ type: 'pages', id: this.pageMeta.lockKey }),
                });
                if (res.ok) {
                    window.location.reload();
                }
            } catch (err) {}
        },

        // Save Builder Content
        async save() {
            if (this.isSaving || this.isLockedByOther) return;
            this.isSaving = true;

            try {
                const res = await window.http.raw(this.saveUrl, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        builder_content: this.content,
                        title: this.pageMeta.title,
                        status: this.pageMeta.status,
                        template: this.pageMeta.template,
                    }),
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok) {
                    this.isDirty = false;
                    this.clearDraft();
                    if (window.showToast) {
                        window.showToast(data.message || t('page_updated'), 'success');
                    }
                } else {
                    if (window.showToast) {
                        window.showToast(data.message || t('save_failed'), 'danger');
                    }
                }
            } catch (err) {
                if (window.showToast) {
                    window.showToast(t('save_failed'), 'danger');
                }
            } finally {
                this.isSaving = false;
            }
        },
    };
}
