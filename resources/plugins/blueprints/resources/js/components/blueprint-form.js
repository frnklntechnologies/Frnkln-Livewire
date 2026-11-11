/**
 * Blueprint editor form (Alpine component), loaded on demand by the blueprint create/edit pages.
 *
 * @param {object} config Initial blueprint data rendered by Blade.
 */
export default function blueprintForm(config) {
    return {
        title: config.initialData.title || '',
        slug: config.initialData.slug || '',
        description: config.initialData.description || '',
        status: config.initialData.status || 'active',
        placement: config.initialData.placement || 'main',
        order: config.initialData.order || 0,
        rules: config.initialData.rules || [],
        sections: (config.initialData.sections || []).map(s => ({
            ...s,
            fields: (s.fields || []).map(f => ({
                ...f,
                options: {
                    width: '100',
                    choices: [],
                    min: 0,
                    max: 100,
                    step: 1,
                    ...(f.options || {}),
                },
                sub_fields: f.sub_fields || [],
            }))
        })),
        locationSchema: config.locationSchema || { subjects: {}, metadata: {} },
        fieldTypes: config.fieldTypes || {},
        defaultSubject: config.defaultSubject || 'model_name',
        defaultValue: config.defaultValue || '',

        // Section Settings Modal state
        sectionModalOpen: false,
        sectionModalMode: 'create', // 'create' | 'edit'
        sectionModalIndex: null,
        sectionModalData: {
            title: '',
            placement: 'main',
        },

        // Delete Section Modal state
        deleteSectionModalOpen: false,
        sectionToDeleteIndex: null,

        // Drawer state
        drawerOpen: false,
        drawerLoading: false,
        drawerStep: 'picker', // 'picker' | 'configure'
        drawerSearch: '',
        drawerTab: 'settings', // 'settings' | 'validation'
        activeSecIndex: 0,
        activeFieldIndex: null,
        choicesMode: 'visual', // 'visual' | 'bulk'
        choicesBulkText: '',
        currentField: {
            uuid: '',
            name: '',
            label: '',
            type: 'text',
            instructions: '',
            placeholder: '',
            default_value: '',
            options: { width: '100', choices: [], min: 0, max: 100, step: 1 },
            is_required: false,
            sub_fields: [],
            _customName: false,
        },

        get totalFieldsCount() {
            return this.sections.reduce((acc, s) => acc + (s.fields ? s.fields.length : 0), 0);
        },

        getWidthColSpan(width) {
            const w = String(width || '100');
            const map = {
                '100': 'col-span-12',
                '75': 'col-span-12 md:col-span-9',
                '66': 'col-span-12 md:col-span-8',
                '67': 'col-span-12 md:col-span-8',
                '50': 'col-span-12 md:col-span-6',
                '33': 'col-span-12 md:col-span-4',
                '25': 'col-span-12 md:col-span-3',
            };
            return map[w] || 'col-span-12';
        },

        setFieldWidth(secIndex, fieldIndex, width) {
            if (!this.sections[secIndex] || !this.sections[secIndex].fields[fieldIndex]) return;
            if (!this.sections[secIndex].fields[fieldIndex].options) {
                this.sections[secIndex].fields[fieldIndex].options = {};
            }
            this.sections[secIndex].fields[fieldIndex].options.width = width;
        },

        // Location Rules Helpers
        getSubjectLabel(val) {
            for (const cat in this.locationSchema.subjects) {
                const found = (this.locationSchema.subjects[cat] || []).find(s => s.value === val);
                if (found) return found.label;
            }
            return val;
        },

        filterSubjects(subs, search) {
            if (!search.trim()) return subs;
            const q = search.toLowerCase().trim();
            return subs.filter(s => s.label.toLowerCase().includes(q) || s.value.toLowerCase().includes(q));
        },

        getAvailableValues(subject) {
            return (this.locationSchema.metadata[subject] && this.locationSchema.metadata[subject].values) || [];
        },

        getValueLabel(subject, val) {
            const list = this.getAvailableValues(subject);
            const found = list.find(v => String(v.value) === String(val));
            return found ? found.label : val;
        },

        filterValues(vals, search) {
            if (!search.trim()) return vals;
            const q = search.toLowerCase().trim();
            return vals.filter(v => v.label.toLowerCase().includes(q) || String(v.value).toLowerCase().includes(q));
        },

        onSubjectChange(groupIdx, ruleIdx, newSubject) {
            const vals = this.getAvailableValues(newSubject);
            this.rules[groupIdx][ruleIdx].value = vals.length > 0 ? vals[0].value : '';
        },

        addRuleGroup() {
            const vals = this.getAvailableValues(this.defaultSubject);
            this.rules.push([
                {
                    subject: this.defaultSubject,
                    operator: '==',
                    value: vals.length > 0 ? vals[0].value : this.defaultValue,
                }
            ]);
        },

        removeGroup(groupIdx) {
            this.rules.splice(groupIdx, 1);
            if (this.rules.length === 0) {
                this.addRuleGroup();
            }
        },

        addRuleToGroup(groupIdx) {
            const vals = this.getAvailableValues(this.defaultSubject);
            this.rules[groupIdx].push({
                subject: this.defaultSubject,
                operator: '==',
                value: vals.length > 0 ? vals[0].value : this.defaultValue,
            });
        },

        removeRule(groupIdx, ruleIdx) {
            this.rules[groupIdx].splice(ruleIdx, 1);
            if (this.rules[groupIdx].length === 0) {
                this.removeGroup(groupIdx);
            }
        },

        // Section Modal Operations
        openCreateSection() {
            this.sectionModalMode = 'create';
            this.sectionModalIndex = null;
            this.sectionModalData = {
                title: '',
                placement: this.placement || 'main',
            };
            this.sectionModalOpen = true;
        },

        openEditSection(secIndex) {
            this.sectionModalMode = 'edit';
            this.sectionModalIndex = secIndex;
            const target = this.sections[secIndex];
            this.sectionModalData = {
                title: target ? target.title : '',
                placement: target ? target.placement : 'main',
            };
            this.sectionModalOpen = true;
        },

        generateUuid() {
            if (typeof crypto !== 'undefined' && crypto.randomUUID) {
                return crypto.randomUUID();
            }
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                const r = Math.random() * 16 | 0;
                const v = c === 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        },

        saveSectionModal() {
            const finalTitle = this.sectionModalData.title.trim() || 'Seção';
            const finalPlacement = this.sectionModalData.placement || 'main';

            if (this.sectionModalMode === 'create') {
                this.sections.push({
                    uuid: this.generateUuid(),
                    title: finalTitle,
                    placement: finalPlacement,
                    order: this.sections.length,
                    fields: []
                });
            } else if (this.sectionModalIndex !== null && this.sections[this.sectionModalIndex]) {
                this.sections[this.sectionModalIndex].title = finalTitle;
                this.sections[this.sectionModalIndex].placement = finalPlacement;
            }

            this.sectionModalOpen = false;
        },

        confirmDeleteSection(secIndex) {
            this.sectionToDeleteIndex = secIndex;
            this.deleteSectionModalOpen = true;
        },

        executeDeleteSection() {
            if (this.sectionToDeleteIndex !== null) {
                this.sections.splice(this.sectionToDeleteIndex, 1);
                this.sections.forEach((s, idx) => s.order = idx);
                this.sectionToDeleteIndex = null;
            }
            this.deleteSectionModalOpen = false;
        },

        // Field Duplication & Deletion
        duplicateField(secIndex, fieldIndex) {
            const sec = this.sections[secIndex];
            if (!sec || !sec.fields[fieldIndex]) return;

            const target = sec.fields[fieldIndex];
            const allNames = this.sections.flatMap(s => (s.fields || []).map(f => f.name));
            const baseName = target.name.replace(/_copy(_\d+)?$/, '');
            let newName = baseName + '_copy';
            let counter = 1;
            while (allNames.includes(newName)) {
                newName = baseName + '_copy_' + counter;
                counter++;
            }

            const cloned = JSON.parse(JSON.stringify(target));
            cloned.id = undefined;
            cloned.uuid = this.generateUuid();
            cloned.name = newName;
            cloned.label = (target.label || 'Campo') + ' (Cópia)';
            cloned.order = fieldIndex + 1;

            sec.fields.splice(fieldIndex + 1, 0, cloned);
            sec.fields.forEach((f, idx) => f.order = idx);
        },

        removeField(secIndex, fieldIndex) {
            if (this.sections[secIndex] && this.sections[secIndex].fields) {
                this.sections[secIndex].fields.splice(fieldIndex, 1);
                this.sections[secIndex].fields.forEach((f, idx) => f.order = idx);
            }
        },

        // Field Type Drawer Operations
        filteredGroupTypes(groupTypes) {
            if (!this.drawerSearch.trim()) return groupTypes;
            const q = this.drawerSearch.toLowerCase();
            return groupTypes.filter(t =>
                (t.label && t.label.toLowerCase().includes(q)) ||
                ((t.value || t.type) && (t.value || t.type).toLowerCase().includes(q))
            );
        },

        openCreateDrawer(secIndex) {
            this.activeSecIndex = secIndex;
            this.activeFieldIndex = null;
            this.drawerSearch = '';
            this.drawerTab = 'settings';
            this.choicesMode = 'visual';

            const count = (this.sections[secIndex].fields || []).length + 1;
            this.currentField = {
                uuid: this.generateUuid(),
                name: 'campo_' + count,
                label: 'Novo Campo ' + count,
                type: 'text',
                instructions: '',
                placeholder: '',
                default_value: '',
                options: { width: '100', choices: [], min: 0, max: 100, step: 1 },
                order: count,
                is_required: false,
                sub_fields: [],
                _customName: false,
            };

            this.drawerStep = 'picker';
            this.drawerOpen = true;
        },

        openEditDrawer(secIndex, fieldIndex) {
            this.activeSecIndex = secIndex;
            this.activeFieldIndex = fieldIndex;
            this.drawerSearch = '';
            this.drawerTab = 'settings';
            this.choicesMode = 'visual';

            const existing = this.sections[secIndex].fields[fieldIndex];
            this.currentField = JSON.parse(JSON.stringify(existing));
            if (!this.currentField.options) this.currentField.options = { width: '100', choices: [] };
            if (!this.currentField.options.choices) this.currentField.options.choices = [];
            if (!this.currentField.sub_fields) this.currentField.sub_fields = [];
            this.currentField._customName = true;

            this.syncToBulk();
            this.drawerStep = 'configure';
            this.drawerOpen = true;
        },

        selectDrawerType(type) {
            this.drawerLoading = true;
            this.currentField.type = type;

            const isMuse = type === 'rich_text';
            const translatedLabel = this.getFieldTypeLabel(type);

            if (!this.currentField._customName) {
                this.currentField.label = translatedLabel;
                this.currentField.name = isMuse ? 'muse' : type + '_field';
            }

            if (['select', 'radio', 'checkbox'].includes(type) && (!this.currentField.options.choices || this.currentField.options.choices.length === 0)) {
                this.currentField.options.choices = [{ value: 'opcao_1', label: 'Opção 1' }];
            }

            if (type === 'repeater' && (!this.currentField.sub_fields || this.currentField.sub_fields.length === 0)) {
                this.currentField.sub_fields = [{ name: 'titulo', label: 'Título', type: 'text' }];
            }

            this.syncToBulk();

            setTimeout(() => {
                this.drawerStep = 'configure';
                this.drawerLoading = false;
                if (this.$refs.drawerBody) {
                    this.$refs.drawerBody.scrollTop = 0;
                }
            }, 250);
        },

        onFieldLabelChange(val) {
            if (!this.currentField._customName) {
                this.currentField.name = this.slugify(val);
            }
        },

        addDrawerOption() {
            if (!this.currentField.options.choices) {
                this.currentField.options.choices = [];
            }
            const count = this.currentField.options.choices.length + 1;
            this.currentField.options.choices.push({
                value: 'opcao_' + count,
                label: 'Opção ' + count
            });
            this.syncToBulk();
        },

        removeDrawerOption(idx) {
            this.currentField.options.choices.splice(idx, 1);
            this.syncToBulk();
        },

        syncToBulk() {
            const list = this.currentField.options?.choices || [];
            this.choicesBulkText = list.map(c => (c.value || '') + ':' + (c.label || '')).join('\n');
        },

        syncFromBulk() {
            const lines = this.choicesBulkText.split('\n').filter(l => l.trim().length > 0);
            this.currentField.options.choices = lines.map(line => {
                const parts = line.split(':');
                if (parts.length > 1) {
                    return { value: parts[0].trim(), label: parts.slice(1).join(':').trim() };
                }
                return { value: line.trim(), label: line.trim() };
            });
        },

        addDrawerSubfield() {
            if (!this.currentField.sub_fields) {
                this.currentField.sub_fields = [];
            }
            const count = this.currentField.sub_fields.length + 1;
            this.currentField.sub_fields.push({
                name: 'sub_' + count,
                label: 'Subcampo ' + count,
                type: 'text'
            });
        },

        removeDrawerSubfield(idx) {
            this.currentField.sub_fields.splice(idx, 1);
        },

        saveDrawerField() {
            if (!this.currentField.name.trim()) {
                this.currentField.name = this.slugify(this.currentField.label || 'campo');
            }
            const sec = this.sections[this.activeSecIndex];
            if (!sec.fields) sec.fields = [];

            if (this.activeFieldIndex !== null) {
                sec.fields[this.activeFieldIndex] = JSON.parse(JSON.stringify(this.currentField));
            } else {
                sec.fields.push(JSON.parse(JSON.stringify(this.currentField)));
            }

            this.drawerOpen = false;
        },

        getFieldTypeLabel(type) {
            for (const cat in this.fieldTypes) {
                const found = (this.fieldTypes[cat] || []).find(t => (t.value || t.type) === type);
                if (found) return found.label;
            }
            return type;
        },

        changeFieldTypeInConfigure(type) {
            this.currentField.type = type;
            const isMuse = type === 'rich_text';
            const translatedLabel = this.getFieldTypeLabel(type);

            if (!this.currentField._customName) {
                this.currentField.label = translatedLabel;
                this.currentField.name = isMuse ? 'muse' : type + '_field';
            }

            if (['select', 'radio', 'checkbox'].includes(type) && (!this.currentField.options.choices || this.currentField.options.choices.length === 0)) {
                this.currentField.options.choices = [{ value: 'opcao_1', label: 'Opção 1' }];
            }

            if (type === 'repeater' && (!this.currentField.sub_fields || this.currentField.sub_fields.length === 0)) {
                this.currentField.sub_fields = [{ name: 'titulo', label: 'Título', type: 'text' }];
            }

            this.syncToBulk();
        },

        filterTypeOptions(groupTypes, search) {
            if (!search || !search.trim()) return groupTypes;
            const q = search.toLowerCase().trim();
            return groupTypes.filter(t =>
                (t.label && t.label.toLowerCase().includes(q)) ||
                ((t.value || t.type) && (t.value || t.type).toLowerCase().includes(q))
            );
        },

        slugify(text) {
            return text.toString().toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim()
                .replace(/[^a-z0-9_]+/g, '_')
                .replace(/^_+|_+$/g, '');
        },

        beforeSubmit(event) {
            // Flatten all fields to ensure order is updated
            this.sections.forEach((sec, sIdx) => {
                sec.order = sIdx;
                (sec.fields || []).forEach((f, fIdx) => {
                    f.order = fIdx;
                });
            });
        }
    };
}
