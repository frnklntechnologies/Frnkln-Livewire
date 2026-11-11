/**
 * Kanban board (Alpine component), loaded on demand by the Kanban page.
 *
 * @param {object} config Values rendered by Blade (URLs, data and translated strings in config.i18n).
 */
export default function kanbanBoard(config) {
    const t = (key) => config.i18n?.[key] ?? key;

    return {
        adminDir: config.adminDir,
        viewMode: config.viewMode,
        search: config.search,
        priorityFilter: config.priorityFilter,
        assigneeFilter: config.assigneeFilter,

        // Popover States
        filterPopoverOpen: false,
        addDropdownOpen: false,

        // Delete Dialog States
        deleteColumnDialogOpen: false,
        colToDelete: null,
        isDeletingColumn: false,

        deleteTaskDialogOpen: false,
        taskToDelete: null,
        isDeletingTask: false,

        // Columns & Tasks Data
        columns: config.columns,
        users: config.users,

        // Modal & Drawer State
        taskModalOpen: false,
        editingTask: null,
        taskForm: {
            title: '',
            description: '',
            column_id: '',
            priority: 'medium',
            due_date: '',
            assignee_ids: []
        },

        columnModalOpen: false,
        editingColumn: null,
        columnName: '',
        columnColor: '#3b82f6',

        detailDrawerOpen: false,
        activeTask: null,
        newChecklistTitle: '',
        newCommentText: '',

        // Collapsed Columns
        collapsedColumns: {},

        get hasActiveFilters() {
            return (this.priorityFilter && this.priorityFilter !== 'all') ||
                   (this.assigneeFilter && this.assigneeFilter !== 'all') ||
                   (this.search && this.search.trim().length > 0);
        },

        init() {
            // Restore collapsed columns from localStorage
            this.columns.forEach(col => {
                const colKey = col.uuid || col.id;
                const saved = localStorage.getItem('kanban_collapsed_col_' + colKey);
                if (saved === 'true') {
                    this.collapsedColumns[colKey] = true;
                }
            });

            this.$watch('collapsedColumns', () => {
                this.$nextTick(() => {
                    this.initTaskSortables();
                    this.initColumnSortable();
                });
            });

            this.$nextTick(() => {
                this.initColumnSortable();
                this.initTaskSortables();

                // Auto-open task if navigated with ?task=UUID
                const params = new URLSearchParams(window.location.search);
                const taskUuid = params.get('task');
                if (taskUuid) {
                    for (const c of this.columns) {
                        const found = (c.tasks || []).find(t => String(t.uuid || t.id) === String(taskUuid));
                        if (found) {
                            this.openDetailDrawer(found);
                            break;
                        }
                    }
                }
            });
        },

        toggleColumnCollapse(colId) {
            this.collapsedColumns[colId] = !this.collapsedColumns[colId];
            localStorage.setItem('kanban_collapsed_col_' + colId, this.collapsedColumns[colId] ? 'true' : 'false');
            this.$nextTick(() => {
                this.initTaskSortables();
                this.initColumnSortable();
            });
        },

        initColumnSortable() {
            const el = this.$refs.boardContainer;
            if (el && window.Sortable) {
                if (el._sortable) {
                    try { el._sortable.destroy(); } catch(e) {}
                }
                el._sortable = new window.Sortable(el, {
                    handle: '.drag-handle-column',
                    animation: 200,
                    ghostClass: 'opacity-40',
                    onEnd: (evt) => {
                        if (evt.oldIndex === evt.newIndex) return;
                        const moved = this.columns.splice(evt.oldIndex, 1)[0];
                        this.columns.splice(evt.newIndex, 0, moved);
                        this.persistColumnOrder();
                    }
                });
            }
        },

        initTaskSortables() {
            if (!window.Sortable) return;
            document.querySelectorAll('.task-sortable-list').forEach(listEl => {
                if (listEl._sortable) {
                    try { listEl._sortable.destroy(); } catch(e) {}
                }
                listEl._sortable = new window.Sortable(listEl, {
                    group: 'kanban-tasks',
                    animation: 200,
                    ghostClass: 'opacity-30',
                    handle: '.task-card',
                    delay: 0,
                    delayOnTouchOnly: true,
                    touchStartThreshold: 5,
                    filter: 'button, a, input, select, textarea, [data-no-drag]',
                    preventOnFilter: false,
                    onStart: () => {
                        window.__kanbanIsDragging = true;
                    },
                    onEnd: (evt) => {
                        setTimeout(() => {
                            window.__kanbanIsDragging = false;
                        }, 50);

                        if (evt.from === evt.to && evt.oldIndex === evt.newIndex) {
                            return;
                        }

                        const fromColId = String(evt.from.dataset.columnId || '');
                        const toColId = String(evt.to.dataset.columnId || '');
                        const taskId = String(evt.item.dataset.taskId || '');

                        const fromCol = this.columns.find(c => String(c.uuid || c.id) === fromColId);
                        const toCol = this.columns.find(c => String(c.uuid || c.id) === toColId);

                        if (fromCol && toCol) {
                            const taskIndex = (fromCol.tasks || []).findIndex(t => String(t.uuid || t.id) === taskId);
                            if (taskIndex > -1) {
                                const [task] = fromCol.tasks.splice(taskIndex, 1);
                                task.column_id = toCol.id;
                                toCol.tasks = toCol.tasks || [];
                                toCol.tasks.splice(evt.newIndex, 0, task);

                                const isCrossColumn = fromCol !== toCol;
                                const toastMsg = isCrossColumn
                                    ? t('task_moved_success')
                                    : t('tasks_reordered_success');

                                this.persistTasksOrder(toCol, true, toastMsg);
                                if (isCrossColumn) {
                                    this.persistTasksOrder(fromCol, false);
                                }
                            }
                        }
                        this.$nextTick(() => {
                            this.initTaskSortables();
                        });
                    }
                });
            });
        },

        async persistColumnOrder() {
            const payload = this.columns.map((col, idx) => ({
                id: col.uuid || col.id,
                order: idx + 1
            }));
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/columns/reorder', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    },
                    body: JSON.stringify({ columns: payload })
                });
                if (res && (res.ok || res.status === 200)) {
                    if (window.showToast) {
                        window.showToast(t('columns_reordered_success'), 'success');
                    }
                } else {
                    if (window.showToast) {
                        window.showToast(t('column_reorder_error'), 'destructive');
                    }
                }
            } catch(e) {
                console.error('Error reordering columns', e);
                if (window.showToast) {
                    window.showToast(t('column_reorder_error'), 'destructive');
                }
            }
        },

        async persistTasksOrder(destCol, showFeedback = true, feedbackMessage = null) {
            const tasksPayload = (destCol.tasks || []).map((t, idx) => ({
                id: t.uuid || t.id,
                column_id: destCol.uuid || destCol.id,
                order: idx + 1
            }));
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/tasks/reorder', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    },
                    body: JSON.stringify({ tasks: tasksPayload })
                });
                if (showFeedback && res && (res.ok || res.status === 200)) {
                    if (window.showToast) {
                        window.showToast(feedbackMessage || t('task_moved_success'), 'success');
                    }
                } else if (showFeedback && (!res || !res.ok)) {
                    if (window.showToast) {
                        window.showToast(t('task_move_error'), 'destructive');
                    }
                }
            } catch(e) {
                console.error('Error reordering tasks', e);
                if (showFeedback && window.showToast) {
                    window.showToast(t('task_move_error'), 'destructive');
                }
            }
        },

        openCreateColumn() {
            this.editingColumn = null;
            this.columnName = '';
            this.columnColor = '#3b82f6';
            this.columnModalOpen = true;
            this.addDropdownOpen = false;
        },

        openEditColumn(col) {
            this.editingColumn = col;
            this.columnName = col.name;
            this.columnColor = col.color || '#3b82f6';
            this.columnModalOpen = true;
        },

        confirmDeleteColumn(col) {
            this.colToDelete = col;
            this.deleteColumnDialogOpen = true;
        },

        async executeDeleteColumn() {
            if (!this.colToDelete) return;
            this.isDeletingColumn = true;
            const col = this.colToDelete;
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/columns/' + (col.uuid || col.id), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    }
                });
                if (res.ok) {
                    this.columns = this.columns.filter(c => (c.uuid || c.id) !== (col.uuid || col.id));
                    this.deleteColumnDialogOpen = false;
                    this.colToDelete = null;
                    window.showToast(t('column_deleted_success'), 'success');
                }
            } catch(e) {
                window.showToast(t('column_delete_error'), 'destructive');
            } finally {
                this.isDeletingColumn = false;
            }
        },

        openCreateTask(columnId = null) {
            this.editingTask = null;
            const defaultCol = columnId || (this.columns[0] ? (this.columns[0].uuid || this.columns[0].id) : '');
            this.taskForm = {
                title: '',
                description: '',
                column_id: defaultCol,
                priority: 'medium',
                due_date: '',
                assignee_ids: []
            };
            this.taskModalOpen = true;
            this.addDropdownOpen = false;
        },

        openEditTask(task) {
            this.editingTask = task;
            this.taskForm = {
                title: task.title,
                description: task.description || '',
                column_id: task.column_id,
                priority: task.priority || 'medium',
                due_date: task.due_date ? task.due_date.slice(0, 10) : '',
                assignee_ids: (task.assignees || []).map(a => a.uuid || a.id)
            };
            this.detailDrawerOpen = false;
            this.taskModalOpen = true;
        },

        openDetailDrawer(task) {
            this.activeTask = task;
            this.newChecklistTitle = '';
            this.newCommentText = '';
            this.detailDrawerOpen = true;
        },

        confirmDeleteTask(task) {
            this.taskToDelete = task;
            this.deleteTaskDialogOpen = true;
        },

        async executeDeleteTask() {
            const task = this.taskToDelete || this.activeTask;
            if (!task) return;
            this.isDeletingTask = true;
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/tasks/' + (task.uuid || task.id), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    }
                });
                if (res.ok) {
                    this.columns.forEach(col => {
                        col.tasks = (col.tasks || []).filter(t => (t.uuid || t.id) !== (task.uuid || task.id));
                    });
                    this.deleteTaskDialogOpen = false;
                    this.taskToDelete = null;
                    this.detailDrawerOpen = false;
                    window.showToast(t('task_deleted_success'), 'success');
                }
            } catch(e) {
                window.showToast(t('task_delete_error'), 'destructive');
            } finally {
                this.isDeletingTask = false;
            }
        },

        getColumnName(colId) {
            const col = this.columns.find(c => String(c.id) === String(colId) || String(c.uuid) === String(colId));
            return col ? col.name : '';
        },

        formatDate(d) {
            if (!d) return '';
            const parts = d.slice(0, 10).split('-');
            return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : d;
        },

        isOverdue(d) {
            if (!d) return false;
            const dateVal = new Date(d.slice(0, 10));
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            return dateVal < today;
        },

        calculateProgress(task) {
            if (!task.checklists || task.checklists.length === 0) return task.progress || 0;
            const completed = task.checklists.filter(c => c.is_completed).length;
            return Math.round((completed / task.checklists.length) * 100);
        },

        getCompletedChecklistsCount(task) {
            if (!task.checklists) return 0;
            return task.checklists.filter(c => c.is_completed).length;
        },

        async toggleChecklist(item) {
            item.is_completed = !item.is_completed;
            try {
                await window.http.raw('/' + this.adminDir + '/kanban/checklists/' + (item.uuid || item.id) + '/toggle', {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    }
                });
            } catch(e) {
                item.is_completed = !item.is_completed;
            }
        },

        async addChecklist() {
            const title = (this.newChecklistTitle || '').trim();
            if (!title || !this.activeTask) return;
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/tasks/' + (this.activeTask.uuid || this.activeTask.id) + '/checklists', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    },
                    body: JSON.stringify({ title })
                });
                if (res.ok) {
                    const json = await res.json().catch(() => ({}));
                    if (!this.activeTask.checklists) this.activeTask.checklists = [];
                    this.activeTask.checklists.push(json.checklist || {
                        id: Date.now(),
                        uuid: 'chk-' + Date.now(),
                        title: title,
                        is_completed: false
                    });
                    this.newChecklistTitle = '';
                }
            } catch(e) {
                console.error('Error adding checklist', e);
            }
        },

        async deleteChecklist(item) {
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/checklists/' + (item.uuid || item.id), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    }
                });
                if (res.ok) {
                    this.activeTask.checklists = this.activeTask.checklists.filter(c => (c.uuid || c.id) !== (item.uuid || item.id));
                }
            } catch(e) {
                console.error('Error deleting checklist', e);
            }
        },

        async addComment() {
            const content = (this.newCommentText || '').trim();
            if (!content || !this.activeTask) return;
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/tasks/' + (this.activeTask.uuid || this.activeTask.id) + '/comments', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    },
                    body: JSON.stringify({ content })
                });
                if (res.ok) {
                    const json = await res.json().catch(() => ({}));
                    if (!this.activeTask.comments) this.activeTask.comments = [];
                    this.activeTask.comments.unshift(json.comment || {
                        id: Date.now(),
                        uuid: 'cmt-' + Date.now(),
                        content: content,
                        created_at: t('just_now'),
                        user: config.currentUser
                    });
                    this.newCommentText = '';
                }
            } catch(e) {
                console.error('Error adding comment', e);
            }
        },

        async deleteComment(comment) {
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/comments/' + (comment.uuid || comment.id), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    }
                });
                if (res.ok) {
                    this.activeTask.comments = this.activeTask.comments.filter(c => (c.uuid || c.id) !== (comment.uuid || comment.id));
                }
            } catch(e) {
                console.error('Error deleting comment', e);
            }
        },

        async uploadAttachment(e) {
            const file = e.target.files[0];
            if (!file || !this.activeTask) return;
            const formData = new FormData();
            formData.append('file', file);

            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/tasks/' + (this.activeTask.uuid || this.activeTask.id) + '/attachments', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    },
                    body: formData
                });
                if (res.ok) {
                    const json = await res.json().catch(() => ({}));
                    if (!this.activeTask.attachments) this.activeTask.attachments = [];
                    this.activeTask.attachments.push(json.attachment || {
                        id: Date.now(),
                        uuid: 'att-' + Date.now(),
                        file_name: file.name,
                        file_path: URL.createObjectURL(file)
                    });
                    window.showToast(t('attachment_uploaded'), 'success');
                }
            } catch(err) {
                window.showToast(t('attachment_error'), 'destructive');
            }
        },

        async deleteAttachment(file) {
            try {
                const res = await window.http.raw('/' + this.adminDir + '/kanban/attachments/' + (file.uuid || file.id), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    }
                });
                if (res.ok) {
                    this.activeTask.attachments = this.activeTask.attachments.filter(a => (a.uuid || a.id) !== (file.uuid || file.id));
                }
            } catch(e) {
                console.error('Error deleting attachment', e);
            }
        },

        clearFilters() {
            this.search = '';
            this.priorityFilter = 'all';
            this.assigneeFilter = 'all';
            this.updateFilter();
        },

        updateFilter() {
            const params = new URLSearchParams(window.location.search);
            if (this.search && this.search.trim()) params.set('search', this.search.trim()); else params.delete('search');
            if (this.priorityFilter && this.priorityFilter !== 'all') params.set('priority', this.priorityFilter); else params.delete('priority');
            if (this.assigneeFilter && this.assigneeFilter !== 'all') params.set('assignee_id', this.assigneeFilter); else params.delete('assignee_id');
            params.set('tab', this.viewMode);
            window.location.href = '?' + params.toString();
        },

        setView(mode) {
            this.viewMode = mode;
            const params = new URLSearchParams(window.location.search);
            params.set('tab', mode);
            const newUrl = window.location.pathname + '?' + params.toString();
            window.history.replaceState({}, '', newUrl);
        }
    };
}
