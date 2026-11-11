@props([
    'name',
    'value' => null,
    'label' => null,
    'description' => null,
    'placeholder' => null,
    'disabled' => false,
    'multiple' => false,
    'triggerText' => null,
    'defaultValue' => null,
    'defaultButtonText' => null,
    'class' => '',
])

@php
    $isMultiple = (bool) $multiple;
    $initialRaw = old($name, $value ?? ($isMultiple ? [] : ''));
    if ($isMultiple) {
        $initialValues = is_array($initialRaw) ? array_values(array_filter($initialRaw)) : (empty($initialRaw) ? [] : [$initialRaw]);
        $initialValue = $initialValues[0] ?? '';
    } else {
        $initialValues = [];
        $initialValue = is_array($initialRaw) ? ($initialRaw[0] ?? '') : $initialRaw;
    }
    $uniqueId = 'media_input_' . md5($name . uniqid());
@endphp

<div
    x-data="{
        isMultiple: {{ $isMultiple ? 'true' : 'false' }},
        url: @js($initialValue),
        urls: @js($initialValues),
        isDragging: false,
        isUploading: false,
        uploadingName: '',

        init() {
            // Escuta seleção global caso direcionada a este input
            window.addEventListener('media-selected', (e) => {
                if (e.detail && e.detail.targetId === '{{ $uniqueId }}') {
                    if (this.isMultiple) {
                        const newItems = Array.isArray(e.detail.urls) ? e.detail.urls : (e.detail.url ? [e.detail.url] : []);
                        newItems.forEach(u => {
                            const str = typeof u === 'string' ? u : (u?.url || '');
                            if (str && !this.urls.includes(str)) this.urls.push(str);
                        });
                    } else {
                        this.url = e.detail.url || (Array.isArray(e.detail.urls) ? e.detail.urls[0] : '');
                    }
                }
            });

            if (this.isMultiple) {
                this.$watch('urls', (val) => {
                    this.$dispatch('media-image-changed', { name: '{{ $name }}', urls: val });
                });
            } else {
                this.$watch('url', (val) => {
                    this.$dispatch('media-image-changed', { name: '{{ $name }}', url: val });
                    const el = document.getElementById('{{ $uniqueId }}');
                    if (el) {
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
            }
        },

        openPicker() {
            if (this.disabled) return;
            window.dispatchEvent(new CustomEvent('open-media-picker', {
                detail: {
                    type: 'image',
                    multiple: this.isMultiple,
                    onSelect: (selectedUrls, item) => {
                        if (this.isMultiple) {
                            const items = Array.isArray(selectedUrls) ? selectedUrls : [selectedUrls];
                            items.forEach(u => {
                                const str = typeof u === 'string' ? u : (u?.url || '');
                                if (str && !this.urls.includes(str)) {
                                    this.urls.push(str);
                                }
                            });
                        } else {
                            const first = Array.isArray(selectedUrls) ? selectedUrls[0] : selectedUrls;
                            this.url = typeof first === 'string' ? first : (first?.url || '');
                        }
                    }
                }
            }));
        },

        removeMedia(index = null) {
            if (this.isMultiple) {
                if (index !== null) {
                    this.urls.splice(index, 1);
                }
            } else {
                this.url = '';
            }
        },

        getFilename(u) {
            if (!u) return '';
            try {
                const clean = u.split('?')[0].split('#')[0];
                const parts = clean.split('/');
                return decodeURIComponent(parts[parts.length - 1]) || 'imagem';
            } catch (e) {
                return 'imagem';
            }
        },

        get filename() {
            return this.getFilename(this.url);
        },

        async uploadFiles(fileList) {
            if (!fileList || fileList.length === 0 || this.disabled) return;
            this.isUploading = true;

            const notify = (msg, type = 'success') => {
                if (window.$toast && typeof window.$toast[type] === 'function') {
                    window.$toast[type](msg);
                } else {
                    window.dispatchEvent(new CustomEvent('toast-notify', { detail: { message: msg, type: type === 'error' ? 'destructive' : type } }));
                }
            };

            for (let i = 0; i < fileList.length; i++) {
                const file = fileList[i];
                this.uploadingName = file.name;

                const formData = new FormData();
                formData.append('file', file);
                formData.append('files[]', file);
                formData.append('_token', '{{ csrf_token() }}');

                try {
                    const res = await window.http.raw('{{ route('media.store', [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    if (res.ok) {
                        const data = await res.json();
                        let uploadedUrl = data.url || (data.files && data.files.length > 0 ? (data.files[0].url || ('/storage/' + data.files[0].path)) : '');
                        if (uploadedUrl) {
                            if (this.isMultiple) {
                                if (!this.urls.includes(uploadedUrl)) this.urls.push(uploadedUrl);
                            } else {
                                this.url = uploadedUrl;
                                break;
                            }
                        }
                    } else {
                        const err = await res.json().catch(() => ({}));
                        notify(err.message || 'Falha ao enviar arquivo.', 'error');
                    }
                } catch (err) {
                    console.error(err);
                    notify(@js(__('client.connection_error_upload_image')), 'error');
                }
            }

            this.isUploading = false;
            this.uploadingName = '';
            notify('Arquivo(s) processado(s) com sucesso!', 'success');
        }
    }"
    class="@container w-full space-y-2 {{ $class }}"
>
    {{-- Field Label --}}
    @if($label)
        <label class="text-sm font-medium leading-none text-foreground block">
            {{ $label }}
        </label>
    @endif

    {{-- Hidden Inputs for form submission --}}
    @if($isMultiple)
        <template x-for="(u, idx) in urls" :key="idx">
            <input type="hidden" name="{{ $name }}[]" :value="u">
        </template>
    @else
        <input type="hidden" name="{{ $name }}" :value="url" value="{{ $initialValue }}" id="{{ $uniqueId }}">
    @endif

    {{-- Main Container with Drag & Drop --}}
    <div
        @dragenter.prevent="if(!disabled) isDragging = true"
        @dragover.prevent="if(!disabled) isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="isDragging = false; uploadFiles($event.dataTransfer.files)"
        class="rounded-xl border bg-card/40 p-3 sm:p-3.5 transition-all duration-150"
        :class="isDragging
            ? 'border-primary bg-primary/5 ring-2 ring-primary/20 shadow-xs'
            : 'border-border/80 hover:border-border'"
    >
        {{-- Top Bar: Action Buttons & Drag Text --}}
        <div class="flex flex-col @[440px]:flex-row @[440px]:items-center justify-between gap-2.5 @[440px]:gap-3">
            {{-- Button + Mobile Badge --}}
            <div class="flex items-center justify-between @[440px]:justify-start gap-2.5">
                <button
                    type="button"
                    :disabled="{{ $disabled ? 'true' : 'false' }}"
                    @click="openPicker()"
                    class="h-9 px-3 rounded-lg border border-border/90 bg-background hover:bg-muted/70 text-foreground text-xs sm:text-sm font-medium shadow-2xs cursor-pointer flex items-center justify-center gap-2 shrink-0 transition"
                >
                    <x-hugeicons-folder-01 class="h-4 w-4 mr-1 text-foreground/80 shrink-0" />
                    <span>{{ $triggerText ?: 'Navegar na Biblioteca' }}</span>
                </button>

                @if($defaultValue)
                    <button
                        type="button"
                        x-show="url && url !== @js($defaultValue)"
                        @click="url = @js($defaultValue)"
                        class="h-9 px-3 rounded-lg border border-border/80 bg-background hover:bg-muted/70 text-xs font-medium text-muted-foreground hover:text-foreground cursor-pointer transition shadow-2xs"
                    >
                        {{ $defaultButtonText ?: __('settings.use_default_logo') }}
                    </button>
                @endif

                {{-- Counter Badge (mobile) --}}
                <div class="@[440px]:hidden shrink-0">
                    <x-ui.badge variant="neutral" class="font-mono" x-text="isMultiple ? (urls.length + ' ' + (urls.length === 1 ? 'item' : 'itens')) : (url ? '1/1' : '0/1')"></x-ui.badge>
                </div>
            </div>

            {{-- Drag & Drop Hint --}}
            <div class="flex items-center justify-start gap-1.5 text-xs text-muted-foreground select-none flex-wrap pt-0.5 @[440px]:pt-0">
                <x-hugeicons-cloud-upload class="h-3.5 w-3.5 text-muted-foreground/80 shrink-0" />
                <span>{{ __('views.ui_media_image_input.drag_and_drop_here_or') }}</span>
                <label class="text-foreground underline underline-offset-2 hover:text-primary font-medium cursor-pointer transition-colors">
                    {{ __('views.ui_media_image_input.choose_a_file') }}
                    <input
                        type="file"
                        accept="image/*"
                        class="hidden"
                        :disabled="{{ $disabled ? 'true' : 'false' }}"
                        @change="uploadFiles($event.target.files); $event.target.value = ''" />
                </label>
            </div>

            {{-- Counter Badge (desktop) --}}
            <div class="hidden @[440px]:flex shrink-0 ml-auto">
                <x-ui.badge variant="neutral" class="font-mono" x-text="isMultiple ? (urls.length + ' ' + (urls.length === 1 ? 'item' : 'itens')) : (url ? '1/1' : '0/1')"></x-ui.badge>
            </div>
        </div>

        {{-- Uploading Progress --}}
        <div
            x-show="isUploading"
            x-cloak
            class="mt-2.5 flex items-center gap-2 p-2 rounded-lg border border-primary/30 bg-primary/5 text-xs text-primary font-medium animate-pulse"
        >
            <div class="w-3.5 h-3.5 border-2 border-primary border-t-transparent rounded-full animate-spin shrink-0"></div>
            <span>{{ __('views.ui_media_image_input.uploading_file') }} <strong x-text="uploadingName"></strong>...</span>
        </div>

        {{-- Multiple Images Preview Grid --}}
        <template x-if="isMultiple && urls.length > 0">
            <div class="mt-3 flex flex-wrap gap-2.5">
                <template x-for="(itemUrl, index) in urls" :key="index">
                    <div class="w-28 sm:w-32 rounded-lg border border-border/80 bg-background shadow-2xs overflow-hidden flex flex-col group relative transition-all hover:border-border hover:shadow-xs">
                        {{-- Thumbnail with hover remove --}}
                        <div class="h-18 sm:h-20 w-full bg-muted/40 relative overflow-hidden flex items-center justify-center p-1.5">
                            <img
                                :src="itemUrl"
                                :alt="getFilename(itemUrl)"
                                class="max-h-full max-w-full object-contain"
                                loading="lazy"
                                x-on:error="$el.style.display='none'" />
                            <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity duration-150 hidden sm:flex items-center justify-center p-1">
                                <button
                                    type="button"
                                    @click="removeMedia(index)"
                                    data-tooltip="{{ __('views.ui_media_image_input.remove_image') }}" aria-label="{{ __('views.ui_media_image_input.remove_image') }}"
                                    class="h-7 w-7 rounded-md bg-destructive text-white hover:bg-destructive/90 flex items-center justify-center cursor-pointer shadow-xs transition"
                                >
                                    <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>

                        {{-- File label & mobile remove button --}}
                        <div class="p-1 px-1.5 bg-card/60 flex items-center justify-between gap-1 border-t border-border/70 text-xs">
                            <span class="truncate text-[11px] font-normal text-muted-foreground flex-1" :title="getFilename(itemUrl)" x-text="getFilename(itemUrl)"></span>
                            <button
                                type="button"
                                @click="removeMedia(index)"
                                class="sm:hidden text-muted-foreground hover:text-destructive p-0.5 rounded transition"
                                data-tooltip="{{ __('views.ui_media_image_input.remove_image') }}" aria-label="{{ __('views.ui_media_image_input.remove_image') }}"
                            >
                                <x-hugeicons-delete-02 class="h-3 w-3" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- Single Image Preview Card --}}
        <template x-if="!isMultiple && url">
            <div class="mt-3 flex flex-wrap gap-2.5">
                <div class="w-28 sm:w-32 rounded-lg border border-border/80 bg-background shadow-2xs overflow-hidden flex flex-col group relative transition-all hover:border-border hover:shadow-xs">
                    {{-- Thumbnail with hover remove --}}
                    <div class="h-18 sm:h-20 w-full bg-muted/40 relative overflow-hidden flex items-center justify-center p-1.5">
                        <img
                            :src="url"
                            :alt="filename"
                            class="max-h-full max-w-full object-contain"
                            loading="lazy"
                            x-on:error="$el.style.display='none'" />
                        <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity duration-150 hidden sm:flex items-center justify-center p-1">
                            <button
                                type="button"
                                @click="removeMedia()"
                                data-tooltip="{{ __('views.ui_media_image_input.remove_image') }}" aria-label="{{ __('views.ui_media_image_input.remove_image') }}"
                                class="h-7 w-7 rounded-md bg-destructive text-white hover:bg-destructive/90 flex items-center justify-center cursor-pointer shadow-xs transition"
                            >
                                <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    {{-- File label & mobile remove button --}}
                    <div class="p-1 px-1.5 bg-card/60 flex items-center justify-between gap-1 border-t border-border/70 text-xs">
                        <span class="truncate text-[11px] font-normal text-muted-foreground flex-1" :title="filename" x-text="filename"></span>
                        <button
                            type="button"
                            @click="removeMedia()"
                            class="sm:hidden text-white hover:bg-destructive/10 p-0.5 rounded transition"
                            data-tooltip="{{ __('views.ui_media_image_input.remove_image') }}" aria-label="{{ __('views.ui_media_image_input.remove_image') }}"
                        >
                            <x-hugeicons-delete-02 class="h-3 w-3" />
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @if($description)
        <p class="text-xs text-muted-foreground">{{ $description }}</p>
    @endif
</div>
