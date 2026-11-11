    <script>
        function mediaManagerApp(config) {
            return {
                config: config,
                viewMode: 'grid',
                gridSize: 3,
                isSidebarCollapsed: true,
                selectedItems: [],
                selectedDetailFile: null,
                searchQuery: config.filters.search || '',
                draggedItem: null,
                dragOverFolderId: null,
                processing: false,
                copied: false,
                usages: [],
                loadingUsages: false,

                // Modals
                createFolderOpen: false,
                newFolderName: '',
                renameOpen: false,
                renameItem: null,
                renameType: 'file',
                renameValue: '',
                moveOpen: false,
                moveItems: [],
                targetMoveFolderId: null,
                deleteConfirmOpen: false,
                itemsToDelete: [],
                forceDeleteConfirmOpen: false,
                itemsToForceDelete: [],
                restoreConfirmOpen: false,
                itemsToRestore: [],
                emptyTrashModalOpen: false,

                // Upload
                uploadOpen: false,
                uploadFiles: [],
                uploadDragActive: false,
                isUploading: false,
                uploadProgress: 0,
                uploadStatusMessage: '',

                // Image Editor
                imageEditorOpen: false,
                editFile: null,
                editorMode: 'alttext',
                altTextValue: '',
                effects: { brightness: 100, contrast: 100, saturate: 100, sepia: 0, grayscale: 0, blur: 0 },
                cropBox: null,
                cropRatio: null,
                naturalWidth: 0,
                naturalHeight: 0,
                isDirty: false,
                isSaving: false,
                confirmSaveOpen: false,

                // Context Menu
                contextMenu: {
                    open: false,
                    x: 0,
                    y: 0,
                    item: null,
                    type: 'file',
                },

                initApp() {
                    // Read preferences from cookies
                    const matchMode = document.cookie.match(new RegExp('(^| )media_view_mode=([^;]+)'));
                    if (matchMode && (matchMode[2] === 'grid' || matchMode[2] === 'list')) {
                        this.viewMode = matchMode[2];
                    }
                    const matchSize = document.cookie.match(new RegExp('(^| )media_grid_size=([^;]+)'));
                    if (matchSize) {
                        const parsed = parseInt(matchSize[2], 10);
                        if (parsed >= 1 && parsed <= 5) this.gridSize = parsed;
                    }
                    const matchSide = document.cookie.match(new RegExp('(^| )sidebar_collapsed=([^;]+)'));
                    if (matchSide) {
                        this.isSidebarCollapsed = matchSide[2] === 'true';
                    }

                    // Window click dismiss context menu
                    window.addEventListener('click', () => {
                        this.contextMenu.open = false;
                    });
                },

                reload() {
                    this.goToUrl(window.location.href);
                },

                handleEscape() {
                    if (this.contextMenu.open) { this.contextMenu.open = false; return; }
                    if (this.confirmSaveOpen) { this.confirmSaveOpen = false; return; }
                    if (this.imageEditorOpen) { this.closeImageEditor(); return; }
                    if (this.uploadOpen && !this.isUploading) { this.uploadOpen = false; return; }
                    if (this.restoreConfirmOpen) { this.restoreConfirmOpen = false; return; }
                    if (this.deleteConfirmOpen) { this.deleteConfirmOpen = false; return; }
                    if (this.forceDeleteConfirmOpen) { this.forceDeleteConfirmOpen = false; return; }
                    if (this.emptyTrashModalOpen) { this.emptyTrashModalOpen = false; return; }
                    if (this.moveOpen) { this.moveOpen = false; return; }
                    if (this.renameOpen) { this.renameOpen = false; return; }
                    if (this.createFolderOpen) { this.createFolderOpen = false; return; }
                    if (this.selectedDetailFile) { this.selectedDetailFile = null; return; }
                },

                toggleSidebar() {
                    this.isSidebarCollapsed = !this.isSidebarCollapsed;
                    document.cookie = `sidebar_collapsed=${this.isSidebarCollapsed}; path=/; max-age=31536000`;
                },

                handleViewModeChange(mode) {
                    this.viewMode = mode;
                    document.cookie = `media_view_mode=${mode}; path=/; max-age=31536000`;
                },

                handleGridSizeChange(size) {
                    this.gridSize = parseInt(size, 10);
                    document.cookie = `media_grid_size=${this.gridSize}; path=/; max-age=31536000`;
                },

                // Navigation
                mediaUrl(suffix = '') {
                    const base = (this.config?.routes?.index || '/app/media').replace(/\/+$/, '');
                    return suffix ? `${base}/${String(suffix).replace(/^\/+/, '')}` : base;
                },

                goToUrl(url) {
                    if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                        window.Livewire.navigate(url);
                    } else {
                        window.location.href = url;
                    }
                },

                goToFolder(folder) {
                    const id = folder.uuid || folder.id;
                    const url = new URL(this.config.routes.index, window.location.origin);
                    url.searchParams.set('folder_id', id);
                    if (this.config.filters.type && this.config.filters.type !== 'everything') {
                        url.searchParams.set('type', this.config.filters.type);
                    }
                    if (this.config.filters.sort_field) {
                        url.searchParams.set('sort_field', this.config.filters.sort_field);
                        url.searchParams.set('sort_direction', this.config.filters.sort_direction);
                    }
                    this.goToUrl(url.toString());
                },

                navigateBack() {
                    if (this.config.isFavorites || this.config.isTrash) {
                        this.goToUrl(this.config.routes.index);
                        return;
                    }
                    const crumbs = this.config.breadcrumbs || [];
                    if (crumbs.length > 1) {
                        const parent = crumbs[crumbs.length - 2];
                        const url = new URL(this.config.routes.index, window.location.origin);
                        url.searchParams.set('folder_id', parent.uuid || parent.id);
                        this.goToUrl(url.toString());
                    } else {
                        this.goToUrl(this.config.routes.index);
                    }
                },

                handleSearch(query) {
                    const url = new URL(window.location.href);
                    if (query && query.trim()) {
                        url.searchParams.set('search', query.trim());
                    } else {
                        url.searchParams.delete('search');
                    }
                    url.searchParams.delete('page');
                    this.goToUrl(url.toString());
                },

                handleFilterChange(type) {
                    const url = new URL(window.location.href);
                    if (type && type !== 'everything') {
                        url.searchParams.set('type', type);
                    } else {
                        url.searchParams.delete('type');
                    }
                    url.searchParams.delete('page');
                    this.goToUrl(url.toString());
                },

                handleSortChange(field, direction) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('sort_field', field);
                    url.searchParams.set('sort_direction', direction);
                    url.searchParams.delete('page');
                    this.goToUrl(url.toString());
                },

                handlePerPageChange(perPage) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('per_page', perPage);
                    url.searchParams.delete('page');
                    this.goToUrl(url.toString());
                },

                goToPage(page) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('page', page);
                    this.goToUrl(url.toString());
                },

                // Selection
                isItemSelected(item, type) {
                    if (!item) return false;
                    const id = item.uuid || item.id;
                    return this.selectedItems.some(i => {
                        if (i.type !== type) return false;
                        if (item.uuid && i.uuid && item.uuid === i.uuid) return true;
                        if (item.id && i.id && String(item.id) === String(i.id)) return true;
                        if (id && i.id && String(id) === String(i.id)) return true;
                        if (id && i.uuid && String(id) === String(i.uuid)) return true;
                        return false;
                    });
                },

                toggleItemSelection(item, type) {
                    if (!item) return;
                    const id = item.uuid || item.id;
                    const index = this.selectedItems.findIndex(i => {
                        if (i.type !== type) return false;
                        if (item.uuid && i.uuid && item.uuid === i.uuid) return true;
                        if (item.id && i.id && String(item.id) === String(i.id)) return true;
                        if (id && i.id && String(id) === String(i.id)) return true;
                        if (id && i.uuid && String(id) === String(i.uuid)) return true;
                        return false;
                    });
                    if (index >= 0) {
                        this.selectedItems.splice(index, 1);
                    } else {
                        this.selectedItems.push({
                            id: id,
                            uuid: item.uuid || null,
                            name: item.name || '',
                            type: type,
                            is_favorite: !!item.is_favorite
                        });
                    }
                },

                isAllSelected() {
                    const total = (this.config.files.length + this.config.folders.length);
                    return total > 0 && this.selectedItems.length === total;
                },

                toggleSelectAll(checked) {
                    if (checked) {
                        const all = [];
                        this.config.folders.forEach(f => {
                            all.push({ id: f.uuid || f.id, uuid: f.uuid, name: f.name, type: 'folder', is_favorite: !!f.is_favorite });
                        });
                        this.config.files.forEach(f => {
                            all.push({ id: f.uuid || f.id, uuid: f.uuid, name: f.name, type: 'file', is_favorite: !!f.is_favorite });
                        });
                        this.selectedItems = all;
                    } else {
                        this.selectedItems = [];
                    }
                },

                // Details Drawer
                selectDetail(file) {
                    this.selectedDetailFile = file;
                    this.fetchUsages(file);
                },

                handlePreviewClick(file) {
                    if (file?.type === 'image' && this.config.permissions.filesEdit) {
                        this.openImageEditor(file);
                    }
                },

                async fetchUsages(file) {
                    if (!file) return;
                    this.loadingUsages = true;
                    this.usages = [];
                    try {
                        const id = file.uuid || file.id;
                        const res = await window.http.raw(this.mediaUrl(`${id}/usages`), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (res.ok) {
                            this.usages = await res.json();
                        }
                    } catch (e) {
                        console.error('Failed to load usages:', e);
                    } finally {
                        this.loadingUsages = false;
                    }
                },

                async trackFileAccess(file) {
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        await window.http.raw(this.config.routes.trackAccess, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ id: file.id, type: 'file' })
                        });
                    } catch (e) {}
                },

                copyUrl(url) {
                    if (!url) return;
                    navigator.clipboard.writeText(url).then(() => {
                        this.copied = true;
                        if (window.$toast) window.$toast.success(this.config.translations.link_copied);
                        setTimeout(() => { this.copied = false; }, 2000);
                    }).catch(() => {
                        if (window.$toast) window.$toast.error(this.config.translations.copy_failed);
                    });
                },

                downloadFile(file) {
                    if (!file) return;
                    const id = file.uuid || file.id;
                    window.location.href = this.mediaUrl(`${id}/download`);
                },

                async handleBulkDownload() {
                    const fileItems = this.selectedItems.filter(i => i.type === 'file');
                    if (fileItems.length === 0) return;
                    this.processing = true;
                    if (window.$toast) window.$toast.info('Preparando download...');

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await window.http.raw(this.config.routes.bulkDownload, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ items: fileItems })
                        });
                        if (!res.ok) throw new Error('Download failed');

                        const blob = await res.blob();
                        const blobUrl = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = blobUrl;
                        a.download = `media-export-${Date.now()}.zip`;
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(blobUrl);
                        document.body.removeChild(a);
                        this.selectedItems = [];
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro ao baixar arquivos');
                    } finally {
                        this.processing = false;
                    }
                },

                // Favorites
                async toggleFavorite(item, type) {
                    const id = item.uuid || item.id;
                    const isFolder = type === 'folder';
                    const url = isFolder ? this.mediaUrl(`folders/${id}/favorite`) : this.mediaUrl(`${id}/favorite`);
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                    // Optimistic update: the item and the sidebar "top favorites" list change immediately.
                    const setFavorite = (value) => {
                        item.is_favorite = value;
                        if (this.selectedDetailFile && (this.selectedDetailFile.uuid === id || this.selectedDetailFile.id === id)) {
                            this.selectedDetailFile.is_favorite = value;
                        }
                        this.syncTopFavorite(item, type);
                    };
                    const previous = !!item.is_favorite;
                    setFavorite(!previous);

                    try {
                        const res = await window.http.raw(url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!res.ok) {
                            setFavorite(previous);
                            if (window.$toast) window.$toast.error('Falha ao alternar favorito');
                            return;
                        }
                        // The server list is authoritative (ordered by usage, limited per type).
                        const data = await res.json().catch(() => null);
                        if (data && data.top_favorites) {
                            this.config.topFavorites = {
                                folders: data.top_favorites.folders || [],
                                media: data.top_favorites.media || [],
                            };
                        }
                    } catch (e) {
                        setFavorite(previous);
                        if (window.$toast) window.$toast.error('Erro de conexão');
                    }
                },

                // Add or remove an item from the sidebar "top favorites" list to match its favorite state.
                syncTopFavorite(item, type) {
                    const key = type === 'folder' ? 'folders' : 'media';
                    const id = item.uuid || item.id;
                    const isSame = (fav) => (fav.uuid || fav.id) === id;
                    if (!this.config.topFavorites) {
                        this.config.topFavorites = { folders: [], media: [] };
                    }
                    const list = (this.config.topFavorites[key] || []).filter((fav) => !isSame(fav));
                    if (item.is_favorite && list.length < 5) {
                        list.push({ ...item, is_favorite: true });
                    }
                    this.config.topFavorites[key] = list;
                },

                async handleBulkFavorite(fav) {
                    if (this.selectedItems.length === 0) return;
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await window.http.raw(this.config.routes.bulkFavorite, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                            body: JSON.stringify({ items: this.selectedItems, favorite: fav })
                        });
                        if (res.ok) {
                            if (window.$toast) window.$toast.success('Favoritos atualizados');
                            this.reload();
                        } else {
                            if (window.$toast) window.$toast.error('Falha ao atualizar favoritos');
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão');
                    } finally {
                        this.processing = false;
                    }
                },

                // Drag & Drop Moving
                handleDragStart(e, item, type) {
                    const selected = this.isItemSelected(item, type);
                    const itemsToMove = selected ? this.selectedItems : [{ id: item.uuid || item.id, uuid: item.uuid, name: item.name, type: type, is_favorite: !!item.is_favorite }];
                    if (!selected) {
                        this.selectedItems = itemsToMove;
                    }
                    this.draggedItem = itemsToMove[0];
                    e.dataTransfer.setData('application/json', JSON.stringify(itemsToMove));
                    e.dataTransfer.effectAllowed = 'move';
                },

                handleDragEnd() {
                    this.draggedItem = null;
                    this.dragOverFolderId = null;
                },

                handleDragOver(e, folderId) {
                    if (!this.draggedItem) return;
                    if (this.draggedItem.type === 'folder' && (this.draggedItem.id === folderId || this.draggedItem.uuid === folderId)) return;
                    this.dragOverFolderId = folderId;
                },

                handleDragLeave() {
                    this.dragOverFolderId = null;
                },

                async handleDrop(e, targetFolderId) {
                    this.dragOverFolderId = null;
                    try {
                        const dataStr = e.dataTransfer.getData('application/json');
                        if (!dataStr) return;
                        const items = JSON.parse(dataStr);
                        if (!items || items.length === 0) return;

                        const validItems = items.filter(i => !(i.type === 'folder' && (i.id === targetFolderId || i.uuid === targetFolderId)));
                        if (validItems.length === 0) return;

                        this.processing = true;
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                        if (validItems.length === 1) {
                            const item = validItems[0];
                            const isFolder = item.type === 'folder';
                            const updateUrl = isFolder ? this.mediaUrl(`folders/${item.id}`) : this.mediaUrl(`${item.id}`);
                            const body = isFolder ? { parent_id: targetFolderId } : { folder_id: targetFolderId };

                            const res = await window.http.raw(updateUrl, {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify(body)
                            });
                            if (res.ok) {
                                if (window.$toast) window.$toast.success('Item movido com sucesso');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao mover item');
                            }
                        } else {
                            const res = await window.http.raw(this.config.routes.bulkUpdate, {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ items: validItems, parent_id: targetFolderId })
                            });
                            if (res.ok) {
                                if (window.$toast) window.$toast.success('Itens movidos com sucesso');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao mover itens');
                            }
                        }
                    } catch (err) {
                        console.error('Error on drop:', err);
                    } finally {
                        this.processing = false;
                    }
                },

                // Context Menu
                openContextMenu(e, item, type) {
                    this.contextMenu.item = item;
                    this.contextMenu.type = type;
                    this.contextMenu.x = Math.max(12, Math.min(e.clientX, window.innerWidth - 240));
                    this.contextMenu.y = Math.max(12, Math.min(e.clientY, window.innerHeight - 340));
                    this.contextMenu.open = true;
                },

                // Create Folder
                async submitCreateFolder() {
                    if (!this.newFolderName.trim() || this.processing) return;
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await window.http.raw(this.config.routes.createFolder, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ name: this.newFolderName.trim(), parent_id: this.config.currentFolderId })
                        });
                        if (res.ok) {
                            this.createFolderOpen = false;
                            this.newFolderName = '';
                            if (window.$toast) window.$toast.success('Pasta criada com sucesso');
                            this.reload();
                        } else {
                            const data = await res.json();
                            if (window.$toast) window.$toast.error(data.message || 'Falha ao criar pasta');
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão ao criar pasta');
                    } finally {
                        this.processing = false;
                    }
                },

                // Rename
                openRenameDialog(item, type) {
                    this.renameItem = item;
                    this.renameType = type;
                    let name = item.name;
                    if (type === 'file' && name.includes('.')) {
                        name = name.substring(0, name.lastIndexOf('.'));
                    }
                    this.renameValue = name;
                    this.renameOpen = true;
                },

                async submitRename() {
                    if (!this.renameValue.trim() || !this.renameItem || this.processing) return;
                    this.processing = true;
                    try {
                        let finalName = this.renameValue.trim();
                        if (this.renameType === 'file' && this.renameItem.name.includes('.')) {
                            const ext = this.renameItem.name.substring(this.renameItem.name.lastIndexOf('.'));
                            if (!finalName.endsWith(ext)) {
                                finalName += ext;
                            }
                        }

                        const id = this.renameItem.uuid || this.renameItem.id;
                        const isFolder = this.renameType === 'folder';
                        const url = isFolder ? this.mediaUrl(`folders/${id}`) : this.mediaUrl(`${id}`);
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                        const res = await window.http.raw(url, {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ name: finalName })
                        });
                        if (res.ok) {
                            this.renameOpen = false;
                            this.renameItem = null;
                            if (window.$toast) window.$toast.success('Renomeado com sucesso');
                            this.reload();
                        } else {
                            const data = await res.json();
                            if (window.$toast) window.$toast.error(data.message || 'Falha ao renomear');
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão');
                    } finally {
                        this.processing = false;
                    }
                },

                // Move Dialog
                openMoveDialog(items) {
                    this.moveItems = items.map(i => ({ id: i.uuid || i.id, uuid: i.uuid, name: i.name, type: i.type || 'file' }));
                    this.targetMoveFolderId = null;
                    this.moveOpen = true;
                },

                getFolderNameById(id) {
                    const f = this.config.allFoldersForMove.find(f => f.id === id || f.uuid === id);
                    return f ? f.name : this.config.translations.root;
                },

                isFolderMoveDisabled(f) {
                    return this.moveItems.some(i => i.type === 'folder' && (i.id === f.id || i.uuid === f.uuid || i.id === f.uuid));
                },

                async submitMove() {
                    if (this.moveItems.length === 0 || this.processing) return;
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        if (this.moveItems.length === 1) {
                            const item = this.moveItems[0];
                            const isFolder = item.type === 'folder';
                            const updateUrl = isFolder ? this.mediaUrl(`folders/${item.id}`) : this.mediaUrl(`${item.id}`);
                            const body = isFolder ? { parent_id: this.targetMoveFolderId } : { folder_id: this.targetMoveFolderId };

                            const res = await window.http.raw(updateUrl, {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify(body)
                            });
                            if (res.ok) {
                                this.moveOpen = false;
                                this.moveItems = [];
                                if (window.$toast) window.$toast.success('Movido com sucesso');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao mover');
                            }
                        } else {
                            const res = await window.http.raw(this.config.routes.bulkUpdate, {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ items: this.moveItems, parent_id: this.targetMoveFolderId })
                            });
                            if (res.ok) {
                                this.moveOpen = false;
                                this.moveItems = [];
                                if (window.$toast) window.$toast.success('Itens movidos com sucesso');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao mover');
                            }
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão ao mover');
                    } finally {
                        this.processing = false;
                    }
                },

                // Delete to Trash
                openDeleteDialog(items) {
                    this.itemsToDelete = items.map(i => ({ id: i.uuid || i.id, uuid: i.uuid, name: i.name, type: i.type || 'file' }));
                    this.deleteConfirmOpen = true;
                },

                async submitDelete() {
                    if (this.itemsToDelete.length === 0 || this.processing) return;
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        if (this.itemsToDelete.length === 1) {
                            const item = this.itemsToDelete[0];
                            const isFolder = item.type === 'folder';
                            const url = isFolder ? this.mediaUrl(`folders/${item.id}`) : this.mediaUrl(`${item.id}`);
                            const res = await window.http.raw(url, {
                                method: 'DELETE',
                                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                            });
                            if (res.ok) {
                                this.deleteConfirmOpen = false;
                                this.itemsToDelete = [];
                                if (window.$toast) window.$toast.success('Movido para a lixeira');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao excluir item');
                            }
                        } else {
                            const res = await window.http.raw(this.config.routes.bulkDestroy, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ items: this.itemsToDelete })
                            });
                            if (res.ok) {
                                this.deleteConfirmOpen = false;
                                this.itemsToDelete = [];
                                if (window.$toast) window.$toast.success('Itens movidos para a lixeira');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao excluir itens');
                            }
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão ao excluir');
                    } finally {
                        this.processing = false;
                    }
                },

                // Force Delete
                openForceDeleteDialog(items) {
                    this.itemsToForceDelete = items.map(i => ({ id: i.uuid || i.id, uuid: i.uuid, name: i.name, type: i.type || 'file' }));
                    this.forceDeleteConfirmOpen = true;
                },

                async submitForceDelete() {
                    if (this.itemsToForceDelete.length === 0 || this.processing) return;
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        if (this.itemsToForceDelete.length === 1) {
                            const item = this.itemsToForceDelete[0];
                            const isFolder = item.type === 'folder';
                            const url = isFolder ? this.mediaUrl(`folders/${item.id}/force-delete`) : this.mediaUrl(`${item.id}/force-delete`);
                            const res = await window.http.raw(url, {
                                method: 'DELETE',
                                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                            });
                            if (res.ok) {
                                this.forceDeleteConfirmOpen = false;
                                this.itemsToForceDelete = [];
                                if (window.$toast) window.$toast.success('Excluído permanentemente');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao excluir');
                            }
                        } else {
                            const res = await window.http.raw(this.config.routes.bulkForceDestroy, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ items: this.itemsToForceDelete })
                            });
                            if (res.ok) {
                                this.forceDeleteConfirmOpen = false;
                                this.itemsToForceDelete = [];
                                if (window.$toast) window.$toast.success('Itens excluídos permanentemente');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao excluir itens');
                            }
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão');
                    } finally {
                        this.processing = false;
                    }
                },

                // Restore
                openRestoreDialog(items, type = null) {
                    let list = Array.isArray(items) ? items : [items];
                    this.itemsToRestore = list.map(i => ({
                        id: i.uuid || i.id,
                        uuid: i.uuid,
                        name: i.name,
                        type: type || i.type || (i.mime_type ? 'file' : 'folder')
                    }));
                    this.restoreConfirmOpen = true;
                },

                handleRestoreItem(item, type) {
                    this.openRestoreDialog(item, type);
                },

                handleBulkRestore() {
                    this.openRestoreDialog(this.selectedItems);
                },

                async submitRestore() {
                    if (this.itemsToRestore.length === 0 || this.processing) return;
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        if (this.itemsToRestore.length === 1) {
                            const item = this.itemsToRestore[0];
                            const isFolder = item.type === 'folder';
                            const id = item.uuid || item.id;
                            const url = isFolder ? this.mediaUrl(`folders/${id}/restore`) : this.mediaUrl(`${id}/restore`);
                            const res = await window.http.raw(url, {
                                method: 'PUT',
                                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                            });
                            if (res.ok) {
                                this.restoreConfirmOpen = false;
                                this.itemsToRestore = [];
                                if (window.$toast) window.$toast.success('{{ __('media::media.flash_file_restored') }}');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao restaurar');
                            }
                        } else {
                            const res = await window.http.raw(this.config.routes.bulkRestore, {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ items: this.itemsToRestore })
                            });
                            if (res.ok) {
                                this.restoreConfirmOpen = false;
                                this.itemsToRestore = [];
                                if (window.$toast) window.$toast.success('{{ __('media::media.flash_items_restored') }}');
                                this.reload();
                            } else {
                                if (window.$toast) window.$toast.error('Falha ao restaurar');
                            }
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão ao restaurar');
                    } finally {
                        this.processing = false;
                    }
                },

                // Empty Trash
                async submitEmptyTrash() {
                    this.processing = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await window.http.raw(this.config.routes.emptyTrash, {
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (res.ok) {
                            this.emptyTrashModalOpen = false;
                            if (window.$toast) window.$toast.success('Lixeira esvaziada com sucesso');
                            this.reload();
                        } else {
                            if (window.$toast) window.$toast.error(this.config.translations.trash_empty_failed || 'Falha ao esvaziar lixeira');
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro ao esvaziar lixeira');
                    } finally {
                        this.processing = false;
                        this.emptyTrashModalOpen = false;
                    }
                },

                // Upload
                handleUploadDrop(e) {
                    this.uploadDragActive = false;
                    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                        this.uploadFiles = [...this.uploadFiles, ...Array.from(e.dataTransfer.files)];
                    }
                },

                handleUploadFileSelect(e) {
                    if (e.target.files && e.target.files.length > 0) {
                        this.uploadFiles = [...this.uploadFiles, ...Array.from(e.target.files)];
                    }
                },

                removeUploadFile(idx) {
                    this.uploadFiles.splice(idx, 1);
                },

                cancelUpload() {
                    this.uploadFiles = [];
                    this.uploadProgress = 0;
                    this.uploadStatusMessage = '';
                    this.isUploading = false;
                    this.uploadOpen = false;
                },

                async submitUpload() {
                    if (this.uploadFiles.length === 0 || this.isUploading) return;
                    this.isUploading = true;
                    this.uploadProgress = 5;

                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const totalFiles = this.uploadFiles.length;

                    for (let i = 0; i < totalFiles; i++) {
                        const file = this.uploadFiles[i];
                        this.uploadStatusMessage = `(${i + 1}/${totalFiles}) ${file.name}`;
                        this.uploadProgress = Math.round(((i) / totalFiles) * 100);

                        const formData = new FormData();
                        formData.append('files[]', file);
                        if (this.config.currentFolderId) {
                            formData.append('folder_id', this.config.currentFolderId);
                        }

                        try {
                            const res = await window.http.raw(this.config.routes.store, {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: formData
                            });
                            if (!res.ok) {
                                const err = await res.json();
                                if (window.$toast) window.$toast.error(err.message || 'Falha no upload de ' + file.name);
                            }
                        } catch (e) {
                            if (window.$toast) window.$toast.error('Erro de rede no upload de ' + file.name);
                        }
                    }

                    this.uploadProgress = 100;
                    this.uploadOpen = false;
                    this.uploadFiles = [];
                    if (window.$toast) window.$toast.success('Upload concluído com sucesso!');
                    this.reload();
                },

                // Image Editor
                openImageEditor(file) {
                    this.editFile = file;
                    this.altTextValue = file.alt_text || '';
                    this.editorMode = 'alttext';
                    this.resetEffects();
                    this.cropBox = null;
                    this.cropRatio = null;
                    this.isDirty = false;
                    this.imageEditorOpen = true;
                },

                closeImageEditor() {
                    this.imageEditorOpen = false;
                    this.editFile = null;
                },

                onEditorImageLoad(e) {
                    const img = e.target;
                    this.naturalWidth = img.naturalWidth || 0;
                    this.naturalHeight = img.naturalHeight || 0;
                },

                toggleCropMode() {
                    if (this.editorMode === 'crop') {
                        this.editorMode = 'alttext';
                        this.cropBox = null;
                    } else {
                        this.editorMode = 'crop';
                        this.initCropBox();
                    }
                },

                initCropBox() {
                    const cont = this.$refs.cropContainer;
                    const img = this.$refs.editorImg;
                    if (!cont || !img) return;

                    const contRect = cont.getBoundingClientRect();
                    const imgRect = img.getBoundingClientRect();
                    const offsetX = imgRect.left - contRect.left;
                    const offsetY = imgRect.top - contRect.top;

                    const width = imgRect.width * 0.75;
                    const height = imgRect.height * 0.75;

                    this.cropBox = {
                        x: offsetX + (imgRect.width - width) / 2,
                        y: offsetY + (imgRect.height - height) / 2,
                        width: width,
                        height: height
                    };
                    this.isDirty = true;
                },

                applyRatioCrop(ratio) {
                    this.cropRatio = ratio;
                    if (!this.cropBox) this.initCropBox();
                    if (ratio && this.cropBox) {
                        this.cropBox.height = this.cropBox.width / ratio;
                        this.isDirty = true;
                    }
                },

                cropBoxStyle() {
                    if (!this.cropBox) return '';
                    return `left: ${this.cropBox.x}px; top: ${this.cropBox.y}px; width: ${this.cropBox.width}px; height: ${this.cropBox.height}px;`;
                },

                startCropDrag(e, handle) {
                    e.preventDefault();
                    e.stopPropagation();
                    const startX = e.clientX;
                    const startY = e.clientY;
                    const origBox = { ...this.cropBox };
                    const cont = this.$refs.cropContainer;
                    const img = this.$refs.editorImg;
                    if (!cont || !img) return;

                    const contRect = cont.getBoundingClientRect();
                    const imgRect = img.getBoundingClientRect();
                    const offsetX = imgRect.left - contRect.left;
                    const offsetY = imgRect.top - contRect.top;

                    const onMouseMove = (moveEvent) => {
                        const dx = moveEvent.clientX - startX;
                        const dy = moveEvent.clientY - startY;
                        const newBox = { ...origBox };

                        if (handle === 'move') {
                            newBox.x = Math.max(offsetX, Math.min(origBox.x + dx, offsetX + imgRect.width - newBox.width));
                            newBox.y = Math.max(offsetY, Math.min(origBox.y + dy, offsetY + imgRect.height - newBox.height));
                        } else {
                            if (handle.includes('e')) newBox.width = Math.max(30, origBox.width + dx);
                            if (handle.includes('s')) newBox.height = Math.max(30, origBox.height + dy);
                            if (handle.includes('w')) {
                                newBox.x = Math.max(offsetX, origBox.x + dx);
                                newBox.width = Math.max(30, origBox.width - dx);
                            }
                            if (handle.includes('n')) {
                                newBox.y = Math.max(offsetY, origBox.y + dy);
                                newBox.height = Math.max(30, origBox.height - dy);
                            }
                        }
                        this.cropBox = newBox;
                        this.isDirty = true;
                    };

                    const onMouseUp = () => {
                        window.removeEventListener('mousemove', onMouseMove);
                        window.removeEventListener('mouseup', onMouseUp);
                    };

                    window.addEventListener('mousemove', onMouseMove);
                    window.addEventListener('mouseup', onMouseUp);
                },

                resetEffects() {
                    this.effects = { brightness: 100, contrast: 100, saturate: 100, sepia: 0, grayscale: 0, blur: 0 };
                },

                computedEffectsFilterStyle() {
                    const e = this.effects;
                    return `filter: brightness(${e.brightness}%) contrast(${e.contrast}%) saturate(${e.saturate}%) sepia(${e.sepia}%) grayscale(${e.grayscale}%) blur(${e.blur}px);`;
                },

                async saveImageEdit(asCopy) {
                    if (!this.editFile || this.isSaving) return;
                    this.isSaving = true;

                    try {
                        let base64Image = null;
                        const img = this.$refs.editorImg;

                        // If user edited effects or crop, render canvas
                        const hasEffects = (this.effects.brightness !== 100 || this.effects.contrast !== 100 || this.effects.saturate !== 100 || this.effects.sepia !== 0 || this.effects.grayscale !== 0 || this.effects.blur !== 0);
                        const hasCrop = !!this.cropBox;

                        if (hasEffects || hasCrop) {
                            const canvas = document.createElement('canvas');
                            const ctx = canvas.getContext('2d');

                            const naturalW = img.naturalWidth;
                            const naturalH = img.naturalHeight;

                            if (hasCrop) {
                                const cont = this.$refs.cropContainer;
                                const contRect = cont.getBoundingClientRect();
                                const imgRect = img.getBoundingClientRect();
                                const scaleX = naturalW / imgRect.width;
                                const scaleY = naturalH / imgRect.height;
                                const cropX = (this.cropBox.x - (imgRect.left - contRect.left)) * scaleX;
                                const cropY = (this.cropBox.y - (imgRect.top - contRect.top)) * scaleY;
                                const cropW = this.cropBox.width * scaleX;
                                const cropH = this.cropBox.height * scaleY;

                                canvas.width = cropW;
                                canvas.height = cropH;
                                ctx.filter = `brightness(${this.effects.brightness}%) contrast(${this.effects.contrast}%) saturate(${this.effects.saturate}%) sepia(${this.effects.sepia}%) grayscale(${this.effects.grayscale}%) blur(${this.effects.blur * scaleX}px)`;
                                ctx.drawImage(img, cropX, cropY, cropW, cropH, 0, 0, cropW, cropH);
                            } else {
                                canvas.width = naturalW;
                                canvas.height = naturalH;
                                ctx.filter = `brightness(${this.effects.brightness}%) contrast(${this.effects.contrast}%) saturate(${this.effects.saturate}%) sepia(${this.effects.sepia}%) grayscale(${this.effects.grayscale}%) blur(${this.effects.blur}px)`;
                                ctx.drawImage(img, 0, 0, naturalW, naturalH);
                            }

                            base64Image = canvas.toDataURL(this.editFile.mime_type === 'image/png' ? 'image/png' : 'image/jpeg', 0.92);
                        }

                        const payload = {
                            alt_text: this.altTextValue,
                            as_copy: asCopy,
                        };
                        if (base64Image) {
                            payload.image = base64Image;
                        }

                        const id = this.editFile.uuid || this.editFile.id;
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await window.http.raw(this.mediaUrl(`${id}/edit-image`), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify(payload)
                        });

                        if (res.ok) {
                            this.closeImageEditor();
                            if (window.$toast) window.$toast.success('Imagem salva com sucesso!');
                            this.reload();
                        } else {
                            const err = await res.json();
                            if (window.$toast) window.$toast.error(err.message || 'Falha ao salvar edição');
                        }
                    } catch (e) {
                        if (window.$toast) window.$toast.error('Erro de conexão ao salvar imagem');
                    } finally {
                        this.isSaving = false;
                    }
                },

                // Style Helpers
                folderGridColsClass() {
                    switch (this.gridSize) {
                        case 1: return 'grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10';
                        case 2: return 'grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8';
                        case 3: return 'grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5';
                        case 4: return 'grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4';
                        case 5: return 'grid grid-cols-1 gap-6 sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3';
                        default: return 'grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5';
                    }
                },

                folderCardClass(folder) {
                    const sel = this.isItemSelected(folder, 'folder');
                    const dragOver = (this.dragOverFolderId === folder.id);
                    let padding = 'p-3 gap-3 text-sm';
                    if (this.gridSize === 1) padding = 'p-2 gap-2 text-xs';
                    if (this.gridSize === 2) padding = 'p-2.5 gap-2.5 text-xs';
                    if (this.gridSize === 4) padding = 'p-4 gap-4 text-base';
                    if (this.gridSize === 5) padding = 'p-5 gap-5 text-lg';

                    return [
                        padding,
                        sel ? 'border-primary bg-accent/50 ring-2 ring-primary shadow-sm cursor-grab active:cursor-grabbing' : '',
                        dragOver ? 'border-amber-400 bg-amber-500/10 shadow-[0_0_15px_rgba(245,158,11,0.2)] scale-[1.02] ring-1 ring-amber-400' : ''
                    ].join(' ');
                },

                folderIconSizeClass() {
                    switch (this.gridSize) {
                        case 1: return 'h-5 w-5';
                        case 2: return 'h-6 w-6';
                        case 3: return 'h-7 w-7';
                        case 4: return 'h-8 w-8';
                        case 5: return 'h-10 w-10';
                        default: return 'h-7 w-7';
                    }
                },

                fileGridColsClass() {
                    switch (this.gridSize) {
                        case 1: return 'grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10';
                        case 2: return 'grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8';
                        case 3: return 'grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6';
                        case 4: return 'grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5';
                        case 5: return 'grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4';
                        default: return 'grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6';
                    }
                },

                fileCardClass(file) {
                    const sel = this.isItemSelected(file, 'file');
                    const isDetailActive = this.selectedDetailFile && this.selectedDetailFile.id === file.id;
                    let padding = 'p-3 gap-3';
                    if (this.gridSize === 1) padding = 'p-2 gap-1.5';
                    if (this.gridSize === 2) padding = 'p-2.5 gap-2';
                    if (this.gridSize === 4) padding = 'p-4 gap-4';
                    if (this.gridSize === 5) padding = 'p-5 gap-5';

                    return [
                        padding,
                        sel ? 'border-primary bg-accent ring-2 ring-primary shadow-sm cursor-grab active:cursor-grabbing' : '',
                        isDetailActive && !sel ? 'ring-2 ring-primary' : ''
                    ].join(' ');
                },

                fileImageContainerClass() {
                    switch (this.gridSize) {
                        case 1: return 'aspect-square w-full rounded bg-muted/50';
                        case 2: return 'aspect-square w-full rounded-md bg-muted/50';
                        default: return 'aspect-square w-full rounded-lg bg-muted/50';
                    }
                },

                fileTitleClass() {
                    switch (this.gridSize) {
                        case 1: return 'truncate text-xs font-medium leading-tight';
                        case 2: return 'truncate text-xs font-semibold leading-tight';
                        case 3: return 'truncate text-sm font-semibold leading-tight';
                        case 4: return 'truncate text-base font-semibold leading-snug';
                        case 5: return 'truncate text-lg font-bold leading-normal';
                        default: return 'truncate text-sm font-semibold leading-tight';
                    }
                },

                fileSizeClass() {
                    switch (this.gridSize) {
                        case 1: return 'text-[10px] text-muted-foreground';
                        case 2: return 'text-[11px] text-muted-foreground';
                        case 3: return 'text-xs text-muted-foreground';
                        case 4: return 'text-sm text-muted-foreground';
                        case 5: return 'text-base text-muted-foreground';
                        default: return 'text-xs text-muted-foreground';
                    }
                },

                folderListRowClass(folder) {
                    const sel = this.isItemSelected(folder, 'folder');
                    const dragOver = (this.dragOverFolderId === folder.id);
                    return [
                        sel ? 'border-primary bg-accent/60 ring-2 ring-primary shadow-sm' : '',
                        dragOver ? 'border-amber-400 bg-amber-500/10 shadow-[0_0_15px_rgba(245,158,11,0.2)] scale-[1.01] ring-1 ring-amber-400' : ''
                    ].join(' ');
                },

                fileListRowClass(file) {
                    const sel = this.isItemSelected(file, 'file');
                    const isDetailActive = this.selectedDetailFile && this.selectedDetailFile.id === file.id;
                    return (isDetailActive || sel) ? 'border-primary bg-accent/60 ring-2 ring-primary shadow-sm' : '';
                },

                formatFileSize(bytes) {
                    if (!bytes || bytes === 0) return '0 Bytes';
                    const k = 1024;
                    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
                },

                formatDate(dateStr) {
                    if (!dateStr) return '';
                    return new Date(dateStr).toLocaleDateString();
                }
            };
        }
    </script>
