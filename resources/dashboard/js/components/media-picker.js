/**
 * Media picker modal (Alpine component), loaded on demand when the picker is first opened.
 *
 * @param {object} config Values rendered by Blade (URLs, data and translated strings in config.i18n).
 */
export default function mediaPicker(config) {
    const t = (key) => config.i18n?.[key] ?? key;
    const typeAliases = { images: 'image', videos: 'video', documents: 'document', all: 'everything' };
    const normalizeType = (type) => typeAliases[type] ?? (type || 'everything');

    return {
        adminDir: config.adminDir,
        isOpen: false,
        items: [],
        folders: [],
        allFolders: [],
        breadcrumbs: [],
        currentFolderId: null,
        selectedItem: null,
        selectedItems: [],
        isMultiple: config.isMultiple,
        loading: false,
        uploading: false,
        uploadName: '',
        search: '',
        filterType: normalizeType(config.filterType),
        viewMode: 'grid',
        isDragging: false,
        maxUploadSizeMb: 10,
        onSelectCallback: null,

        // Modal states
        newFolderOpen: false,
        newFolderName: '',
        uploadModalOpen: false,
        filesToUpload: [],
        isDragOverUploadZone: false,
        isUploading: false,
        uploadProgress: 0,
        statusMessage: '',

        // Rename modal state
        renameModalOpen: false,
        renameItem: null,
        renameType: null,
        renameNewName: '',

        // Move modal state
        moveModalOpen: false,
        moveItem: null,
        moveType: null,
        moveTargetFolderId: '',

        // Delete confirm modal state
        deleteModalOpen: false,
        deleteItem: null,
        deleteType: null,

        // Context menu state
        contextMenu: {
            open: false,
            x: 0,
            y: 0,
            item: null,
            type: null,
        },

        init() {
            window.addEventListener('open-media-picker', (e) => {
                if (e.detail && (!e.detail.id || e.detail.id === config.pickerId)) {
                    this.onSelectCallback = e.detail.onSelect || null;
                    if (e.detail.type) {
                        this.filterType = normalizeType(e.detail.type);
                    }
                    if (typeof e.detail.multiple !== 'undefined') {
                        this.isMultiple = Boolean(e.detail.multiple);
                    }
                    this.open();
                }
            });
        },

        open() {
            this.isOpen = true;
            this.selectedItem = null;
            this.selectedItems = [];
            this.fetchMedia(this.currentFolderId);
        },

        close() {
            this.isOpen = false;
            this.selectedItem = null;
            this.selectedItems = [];
            this.onSelectCallback = null;
            this.closeContextMenu();
        },

        async fetchMedia(folderId = null) {
            this.loading = true;
            this.currentFolderId = folderId;

            try {
                const params = new URLSearchParams();
                if (folderId) params.append('folder_id', folderId);
                if (this.search) params.append('search', this.search);
                if (this.filterType && this.filterType !== 'everything') params.append('type', this.filterType);
                params.append('per_page', '60');

                const url = config.urls.index + '?' + params.toString();
                const res = await window.http.raw(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (res.ok) {
                    const data = await res.json();
                    this.items = (data.media && data.media.data) ? data.media.data : (data.data || []);
                    this.folders = data.folders || [];
                    this.allFolders = data.all_folders || [];
                    this.breadcrumbs = data.breadcrumbs || [];
                    if (data.max_upload_size) {
                        this.maxUploadSizeMb = data.max_upload_size;
                    }
                }
            } catch (err) {
                console.error('Erro ao buscar mídias:', err);
            } finally {
                this.loading = false;
            }
        },

        openFolder(folder) {
            const fId = folder.uuid || folder.id;
            this.fetchMedia(fId);
        },

        navigateBreadcrumb(b) {
            this.fetchMedia(b ? (b.uuid || b.id) : null);
        },

        selectItem(item) {
            if (this.isMultiple) {
                const idx = this.selectedItems.findIndex(i => (i.id || i.uuid) === (item.id || item.uuid));
                if (idx >= 0) {
                    this.selectedItems.splice(idx, 1);
                } else {
                    this.selectedItems.push(item);
                }
                this.selectedItem = this.selectedItems[this.selectedItems.length - 1] || null;
            } else {
                this.selectedItem = item;
                this.selectedItems = [item];
            }
        },

        isItemSelected(item) {
            if (this.isMultiple) {
                return this.selectedItems.some(i => (i.id || i.uuid) === (item.id || item.uuid));
            }
            return this.selectedItem && ((this.selectedItem.id || this.selectedItem.uuid) === (item.id || item.uuid));
        },

        insertItem(item) {
            if (!item) return;
            this.selectedItem = item;
            if (this.isMultiple) {
                if (!this.selectedItems.some(i => (i.id || i.uuid) === (item.id || item.uuid))) {
                    this.selectedItems.push(item);
                }
            } else {
                this.selectedItems = [item];
            }
            this.confirmSelection();
        },

        confirmSelection() {
            if (this.isMultiple) {
                if (this.selectedItems.length === 0) return;
                const urls = this.selectedItems.map(i => i.url || ('/storage/' + i.path));
                if (typeof this.onSelectCallback === 'function') {
                    this.onSelectCallback(urls, this.selectedItems);
                }
                window.dispatchEvent(new CustomEvent('media-selected', {
                    detail: { urls: urls, items: this.selectedItems, pickerId: config.pickerId }
                }));
            } else {
                if (!this.selectedItem) return;
                const url = this.selectedItem.url || ('/storage/' + this.selectedItem.path);

                if (typeof this.onSelectCallback === 'function') {
                    this.onSelectCallback(url, this.selectedItem);
                }

                window.dispatchEvent(new CustomEvent('media-selected', {
                    detail: { url: url, item: this.selectedItem, pickerId: config.pickerId }
                }));
            }

            this.close();
        },

        // Upload methods
        openUploadModal() {
            this.filesToUpload = [];
            this.uploadProgress = 0;
            this.isUploading = false;
            this.statusMessage = '';
            this.uploadModalOpen = true;
        },

        addFilesToUpload(fileList) {
            if (!fileList || fileList.length === 0) return;
            const newFiles = Array.from(fileList);
            this.filesToUpload = [...this.filesToUpload, ...newFiles];
        },

        removeFileFromUpload(idx) {
            this.filesToUpload = this.filesToUpload.filter((_, i) => i !== idx);
        },

        async submitUpload() {
            if (this.filesToUpload.length === 0 || this.isUploading) return;
            this.isUploading = true;
            this.uploadProgress = 20;
            this.statusMessage = 'Preparando arquivos...';

            const formData = new FormData();
            this.filesToUpload.forEach(f => {
                formData.append('files[]', f);
                formData.append('file', f);
            });
            formData.append('_token', config.csrfToken);
            if (this.currentFolderId) {
                formData.append('folder_id', this.currentFolderId);
            }

            try {
                this.uploadProgress = 50;
                this.statusMessage = `Enviando ${this.filesToUpload.length} arquivo(s)...`;
                const res = await window.http.raw(config.urls.store, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                this.uploadProgress = 90;
                if (res.ok) {
                    const data = await res.json();
                    this.uploadProgress = 100;
                    if (window.$toast) window.$toast.success(t('upload_success'));
                    this.uploadModalOpen = false;
                    this.filesToUpload = [];
                    await this.fetchMedia(this.currentFolderId);
                    if (data.files && data.files.length > 0) {
                        this.selectedItem = data.files[0];
                    }
                } else {
                    const err = await res.json();
                    if (window.$toast) window.$toast.error(err.message || 'Falha ao enviar arquivo.');
                }
            } catch(e) {
                console.error(e);
                if (window.$toast) window.$toast.error(t('connection_error_upload'));
            } finally {
                this.isUploading = false;
                this.uploadProgress = 0;
                this.statusMessage = '';
            }
        },

        // Folder Creation
        async createFolder() {
            const name = this.newFolderName.trim();
            if (!name) return;

            try {
                const res = await window.http.raw(config.urls.createFolder, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        name: name,
                        parent_id: this.currentFolderId || null
                    })
                });

                if (res.ok) {
                    this.newFolderOpen = false;
                    this.newFolderName = '';
                    if (window.$toast) window.$toast.success('Pasta criada com sucesso!');
                    await this.fetchMedia(this.currentFolderId);
                } else {
                    const err = await res.json();
                    if (window.$toast) window.$toast.error(err.message || 'Erro ao criar pasta.');
                }
            } catch (e) {
                console.error(e);
            }
        },

        // Context Menu & Item Actions
        openContextMenu(e, item, type) {
            this.contextMenu.item = item;
            this.contextMenu.type = type;
            this.contextMenu.x = Math.min(e.clientX, window.innerWidth - 220);
            this.contextMenu.y = Math.min(e.clientY, window.innerHeight - 260);
            this.contextMenu.open = true;
        },

        closeContextMenu() {
            this.contextMenu.open = false;
        },

        copyLink(url) {
            if (!url) return;
            navigator.clipboard.writeText(url);
            if (window.$toast) window.$toast.success(t('link_copied'));
            this.closeContextMenu();
        },

        downloadItem(item) {
            if (!item) return;
            const id = item.uuid || item.id;
            window.open('/' + this.adminDir + '/media/' + id + '/download', '_blank');
            this.closeContextMenu();
        },

        openRename(item, type) {
            this.renameItem = item;
            this.renameType = type;
            this.renameNewName = item.name || '';
            this.closeContextMenu();
            this.renameModalOpen = true;
        },

        async executeRename() {
            const name = this.renameNewName.trim();
            if (!name || !this.renameItem) return;
            const id = this.renameItem.uuid || this.renameItem.id;
            const url = this.renameType === 'folder'
                ? '/' + this.adminDir + '/media/folders/' + id
                : '/' + this.adminDir + '/media/' + id;

            try {
                const res = await window.http.raw(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ name: name })
                });

                if (res.ok) {
                    this.renameModalOpen = false;
                    if (window.$toast) window.$toast.success('Renomeado com sucesso!');
                    await this.fetchMedia(this.currentFolderId);
                } else {
                    const err = await res.json();
                    if (window.$toast) window.$toast.error(err.message || 'Erro ao renomear.');
                }
            } catch(e) {
                console.error(e);
            }
        },

        openMove(item, type) {
            this.moveItem = item;
            this.moveType = type;
            this.moveTargetFolderId = '';
            this.closeContextMenu();
            this.moveModalOpen = true;
        },

        async executeMove() {
            if (!this.moveItem) return;
            const id = this.moveItem.uuid || this.moveItem.id;
            const url = this.moveType === 'folder'
                ? '/' + this.adminDir + '/media/folders/' + id
                : '/' + this.adminDir + '/media/' + id;
            const payload = this.moveType === 'folder'
                ? { parent_id: this.moveTargetFolderId || null }
                : { folder_id: this.moveTargetFolderId || null };

            try {
                const res = await window.http.raw(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });

                if (res.ok) {
                    this.moveModalOpen = false;
                    if (window.$toast) window.$toast.success('Item movido com sucesso!');
                    await this.fetchMedia(this.currentFolderId);
                } else {
                    const err = await res.json();
                    if (window.$toast) window.$toast.error(err.message || 'Erro ao mover item.');
                }
            } catch(e) {
                console.error(e);
            }
        },

        openDelete(item, type) {
            this.deleteItem = item;
            this.deleteType = type;
            this.closeContextMenu();
            this.deleteModalOpen = true;
        },

        async executeDelete() {
            if (!this.deleteItem) return;
            const id = this.deleteItem.uuid || this.deleteItem.id;
            const url = this.deleteType === 'folder'
                ? '/' + this.adminDir + '/media/folders/' + id
                : '/' + this.adminDir + '/media/' + id;

            try {
                const res = await window.http.raw(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (res.ok) {
                    this.deleteModalOpen = false;
                    if (this.selectedItem && ((this.selectedItem.uuid || this.selectedItem.id) === id)) {
                        this.selectedItem = null;
                    }
                    this.selectedItems = this.selectedItems.filter(i => (i.uuid || i.id) !== id);
                    if (window.$toast) window.$toast.success(t('deleted_success'));
                    await this.fetchMedia(this.currentFolderId);
                } else {
                    const err = await res.json();
                    if (window.$toast) window.$toast.error(err.message || 'Erro ao excluir item.');
                }
            } catch(e) {
                console.error(e);
            }
        },

        formatSize(bytes) {
            if (!bytes || bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
        }
    };
}
