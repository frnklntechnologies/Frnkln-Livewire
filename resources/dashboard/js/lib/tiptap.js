/** Extracts { provider, id } from a YouTube, Vimeo or Dailymotion URL; null when unsupported. */
function parseVideoUrl(rawUrl) {
    const url = String(rawUrl || '').trim();
    let match = url.match(/(?:youtube\.com\/(?:watch\?(?:[^#]*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{6,15})/i);
    if (match) return { provider: 'youtube', id: match[1] };
    match = url.match(/vimeo\.com\/(?:video\/|channels\/[\w-]+\/|groups\/[\w-]+\/videos\/)?(\d{4,12})/i);
    if (match) return { provider: 'vimeo', id: match[1] };
    match = url.match(/(?:dailymotion\.com\/(?:video|embed\/video)\/|dai\.ly\/)([a-z0-9]{4,20})/i);
    if (match) return { provider: 'dailymotion', id: match[1] };
    return null;
}

export function richTextEditor(config = {}) {
    return {
        content: config.content || '',
        placeholder: config.placeholder || '',
        editor: null,
        setsOpen: false,
        setsQuery: '',
        setsView: 'list',
        emptyLine: false,
        plusTop: 0,
        imageBar: { open: false, altOpen: false, alt: '', top: 0, left: 0 },
        tableBar: { open: false, top: 0, left: 0 },
        plusLeft: 0,
        plusVisible: true,
        menuTop: 0,
        menuLeft: 0,
        readingTime: '00:00',
        sets: [
            { id: 'quote', label: 'Citação', icon: 'quote' },
            { id: 'table', label: 'Tabela', icon: 'table' },
            { id: 'media', label: 'Mídia', icon: 'image' },
            { id: 'video', label: 'Vídeo', icon: 'video' },
        ],
        videoModalOpen: false,
        videoUrl: '',
        videoError: false,
        rawHtmlMode: false,
        fullscreen: false,
        linkModalOpen: false,
        linkUrl: 'https://',
        turnIntoOpen: false,
        textColorOpen: false,
        highlightOpen: false,
        currentBlock: 'p',
        activeStates: {
            bold: false,
            italic: false,
            underline: false,
            strike: false,
            code: false,
            h1: false,
            h2: false,
            h3: false,
            blockquote: false,
            codeBlock: false,
            bulletList: false,
            orderedList: false,
            alignLeft: false,
            alignCenter: false,
            alignRight: false,
            alignJustify: false,
            canUndo: false,
            canRedo: false,
            inTable: false,
        },

        init() {
            this.$nextTick(async () => {
                if (typeof window.createRichEditor === 'function' && this.$refs.editorEl) {
                    this.editor = await window.createRichEditor(this.$refs.editorEl, {
                        content: this.content,
                        placeholder: this.placeholder,
                        onChange: (html) => {
                            this.content = html;
                            this.setsOpen = false;
                        },
                        onFocus: () => {
                            this.setsOpen = false;
                        },
                        onSelectionUpdate: (editor) => {
                            this.updateEmptyLine(editor);
                            this.updateImageBar(editor);
                            this.updateTableBar(editor);
                            this.updateReadingTime(editor.getText());
                            this.activeStates.bold = editor.isActive('bold');
                            this.activeStates.italic = editor.isActive('italic');
                            this.activeStates.underline = editor.isActive('underline');
                            this.activeStates.strike = editor.isActive('strike');
                            this.activeStates.code = editor.isActive('code');
                            this.activeStates.h1 = editor.isActive('heading', { level: 1 });
                            this.activeStates.h2 = editor.isActive('heading', { level: 2 });
                            this.activeStates.h3 = editor.isActive('heading', { level: 3 });
                            this.activeStates.blockquote = editor.isActive('blockquote');
                            this.activeStates.codeBlock = editor.isActive('codeBlock');
                            this.activeStates.bulletList = editor.isActive('bulletList');
                            this.activeStates.orderedList = editor.isActive('orderedList');
                            this.activeStates.alignLeft = editor.isActive({ textAlign: 'left' });
                            this.activeStates.alignCenter = editor.isActive({ textAlign: 'center' });
                            this.activeStates.alignRight = editor.isActive({ textAlign: 'right' });
                            this.activeStates.alignJustify = editor.isActive({ textAlign: 'justify' });
                            this.activeStates.canUndo = editor.can().undo();
                            this.activeStates.canRedo = editor.can().redo();
                            this.activeStates.inTable = editor.isActive('table');

                            if (this.activeStates.h1) this.currentBlock = 'h1';
                            else if (this.activeStates.h2) this.currentBlock = 'h2';
                            else if (this.activeStates.h3) this.currentBlock = 'h3';
                            else if (this.activeStates.blockquote) this.currentBlock = 'blockquote';
                            else if (this.activeStates.codeBlock) this.currentBlock = 'codeBlock';
                            else this.currentBlock = 'p';
                        }
                    });
                    this.updateReadingTime(this.editor.getText());
                }
            });
        },

        updateEmptyLine(editor) {
            const { $from, empty } = editor.state.selection;
            const wasEmptyLine = this.emptyLine;
            this.emptyLine = empty && $from.parent.type.name === 'paragraph' && $from.parent.content.size === 0;
            if (!this.emptyLine) {
                if (wasEmptyLine) {
                    this.setsOpen = false;
                }
                return;
            }
            this.updatePositions(editor);
        },

        updateImageBar(editor = this.editor) {
            const selection = editor?.state.selection;
            if (!selection?.node || selection.node.type.name !== 'image') {
                this.imageBar.open = false;
                this.imageBar.altOpen = false;
                return;
            }
            const dom = editor.view.nodeDOM(selection.from);
            const scroller = this.$refs.editorScroll;
            if (!dom || !scroller) {
                return;
            }
            const rect = dom.getBoundingClientRect();
            const bounds = scroller.getBoundingClientRect();
            this.imageBar.alt = selection.node.attrs.alt || '';
            this.imageBar.top = Math.min(rect.bottom, bounds.bottom) + 8;
            this.imageBar.left = bounds.left + bounds.width / 2;
            this.imageBar.open = rect.bottom > bounds.top && rect.top < bounds.bottom;
        },

        updateTableBar(editor = this.editor) {
            const scroller = this.$refs.editorScroll;
            if (!editor || !scroller || !editor.isActive('table')) {
                this.tableBar.open = false;
                return;
            }
            const node = editor.view.domAtPos(editor.state.selection.from).node;
            const table = (node.nodeType === 1 ? node : node.parentElement)?.closest('table');
            if (!table) {
                this.tableBar.open = false;
                return;
            }
            const rect = table.getBoundingClientRect();
            const bounds = scroller.getBoundingClientRect();
            // Keep the bar visible even when the table is taller than the viewport.
            this.tableBar.top = Math.min(rect.bottom + 8, bounds.bottom - 52);
            this.tableBar.left = Math.max(rect.left, bounds.left + 8);
            this.tableBar.open = rect.bottom > bounds.top && rect.top < bounds.bottom;
        },

        replaceImage() {
            window.dispatchEvent(new CustomEvent('open-media-picker', {
                detail: {
                    onSelect: (item) => {
                        const url = typeof item === 'string' ? item : (item?.url || item?.full_url);
                        if (url && this.editor) {
                            this.editor.chain().focus().updateAttributes('image', { src: url }).run();
                        }
                    }
                }
            }));
        },

        applyImageAlt() {
            this.editor?.chain().focus().updateAttributes('image', { alt: this.imageBar.alt }).run();
            this.imageBar.altOpen = false;
        },

        removeImage() {
            this.editor?.chain().focus().deleteSelection().run();
            this.imageBar.open = false;
        },

        updatePositions(editor = this.editor) {
            const scroller = this.$refs.editorScroll;
            if (!editor || !scroller) {
                return;
            }
            this.updateImageBar(editor);
            this.updateTableBar(editor);
            const bounds = scroller.getBoundingClientRect();
            const frame = this.fullscreen ? (this.$refs.editorCard || this.$root) : this.$root;
            this.menuLeft = frame.getBoundingClientRect().left;
            this.menuTop = bounds.top + 8;
            if (!this.emptyLine) {
                return;
            }
            const coords = editor.view.coordsAtPos(editor.state.selection.from);
            this.plusTop = coords.top - 6;
            this.plusLeft = this.menuLeft - 16;
            this.menuTop = this.plusTop + 38;
            this.plusVisible = coords.top >= bounds.top && coords.bottom <= bounds.bottom;
        },

        updateReadingTime(text) {
            const words = (text || '').trim().split(/\s+/).filter(Boolean).length;
            const seconds = Math.round((words / 200) * 60);
            const pad = (n) => String(n).padStart(2, '0');
            this.readingTime = pad(Math.floor(seconds / 60)) + ':' + pad(seconds % 60);
        },

        get filteredSets() {
            const query = this.setsQuery.trim().toLowerCase();
            return this.sets.filter((set) => set.label.toLowerCase().includes(query));
        },

        openSets() {
            this.setsQuery = '';
            this.updatePositions();
            this.setsOpen = true;
            this.$nextTick(() => this.$refs.setsSearch?.focus());
        },

        insertSet(id) {
            this.setsOpen = false;
            if (!this.editor) {
                return;
            }
            if (id === 'quote') {
                this.editor.chain().focus().toggleBlockquote().run();
            } else if (id === 'table') {
                this.editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run();
            } else if (id === 'media') {
                this.openMediaPicker();
            } else if (id === 'video') {
                this.videoUrl = '';
                this.videoError = false;
                this.videoModalOpen = true;
            }
        },

        insertVideo() {
            const video = parseVideoUrl(this.videoUrl);
            if (!video) {
                this.videoError = true;
                return;
            }
            this.editor?.chain().focus().setVideoEmbed(video).run();
            this.videoModalOpen = false;
        },

        toggleFullscreen() {
            this.fullscreen = !this.fullscreen;
            this.setsOpen = false;
            document.documentElement.classList.toggle('overflow-hidden', this.fullscreen);
            this.$nextTick(() => {
                this.updatePositions();
                this.editor?.commands.focus();
            });
        },

        toggleRawHtml() {
            this.rawHtmlMode = !this.rawHtmlMode;
            if (!this.rawHtmlMode && this.editor) {
                this.editor.commands.setContent(this.content, false);
            }
        },

        openMediaPicker() {
            window.dispatchEvent(new CustomEvent('open-media-picker', {
                detail: {
                    onSelect: (item) => {
                        if (!item) return;
                        const url = typeof item === 'string' ? item : (item.url || item.full_url);
                        if (url && this.editor) {
                            this.editor.chain().focus().setImage({ src: url, alt: item.name || '' }).run();
                        }
                    }
                }
            }));
        },


        setLink() {
            if (!this.linkUrl || this.linkUrl === 'https://') {
                this.editor?.chain().focus().unsetLink().run();
            } else {
                this.editor?.chain().focus().setLink({ href: this.linkUrl, target: '_blank' }).run();
            }
            this.linkModalOpen = false;
        },

        setTextColor(color) {
            if (color) {
                this.editor?.chain().focus().setColor(color).run();
            } else {
                this.editor?.chain().focus().unsetColor().run();
            }
            this.textColorOpen = false;
        },

        setHighlight(color) {
            if (color) {
                this.editor?.chain().focus().setHighlight({ color }).run();
            } else {
                this.editor?.chain().focus().unsetHighlight().run();
            }
            this.highlightOpen = false;
        }
    };
}


