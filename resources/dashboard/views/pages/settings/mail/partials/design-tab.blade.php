{{-- ==================== TAB 2: DESIGN & IDENTIDADE ==================== --}}
<div x-show="activeTab === 'design'" x-cloak class="space-y-6">
    <form method="POST" action="/{{ $adminDir }}/settings/mail/config" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="driver" x-model="driver" />
        <input type="hidden" name="sender_name" value="{{ $senderName }}" />
        <input type="hidden" name="sender_email" value="{{ $senderEmail }}" />

        <x-ui.card>
            <x-ui.card-head
                icon="paint-board"
                title="{{ __('settings.email_design') }}"
                description="{{ __('settings.email_design_desc') }}" />
            <x-ui.card-content class="space-y-6">
                {{-- Logo Setting with MediaPicker --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <x-ui.label>{{ __('settings.logo') }}</x-ui.label>
                        @if(!$logo || $logo === $defaultMailLogo)
                            <x-ui.badge variant="neutral">
                                {{ __('settings.logo_default_badge') }}
                            </x-ui.badge>
                        @endif
                    </div>

                    <x-ui.media-image-input
                        name="logo"
                        :value="$logo"
                        :default-value="$defaultMailLogo"
                        :default-button-text="__('settings.use_default_logo')"
                        trigger-text="{{ __('settings.select_image') }}" />

                    <p class="text-[0.8rem] text-muted-foreground">
                        {{ __('settings.logo_help') }}
                    </p>
                </div>

                {{-- Logo Height Slider --}}
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <x-ui.label>
                            {{ __('settings.logo_height') }} (<span x-text="logoHeight + 'px'"></span>)
                        </x-ui.label>
                        <div class="w-16 px-2 py-1 text-sm font-mono text-center border rounded bg-background">
                            <span x-text="logoHeight + 'px'"></span>
                        </div>
                    </div>
                    <input
                        type="range"
                        min="20"
                        max="100"
                        step="1"
                        x-model="logoHeight"
                        name="logo_height[]"
                        class="w-full accent-primary cursor-pointer" />
                    <p class="text-[0.8rem] text-muted-foreground">
                        {{ __('settings.logo_height_help') }}
                    </p>
                </div>

                {{-- Social Links Repeater --}}
                <div class="space-y-2">
                    <x-social-links-repeater
                        name="social_links"
                        :value="$socialLinks" />
                </div>
            </x-ui.card-content>
        </x-ui.card>

        <div class="flex items-center gap-3 pt-2">
            <x-ui.button
                type="submit"
                ::loading="isSubmitting"
                loading-text="{{ __('settings.saving') }}"
            >
                <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                <span>{{ __('settings.save_changes') }}</span>
            </x-ui.button>

            @php
                $headerTemplate = null;
                foreach ($rawTemplates as $t) {
                    $slug = is_array($t) ? ($t['slug'] ?? '') : ($t->slug ?? '');
                    if ($slug === 'global-header') {
                        $headerTemplate = $t;
                        break;
                    }
                }
                if (!$headerTemplate && !empty($rawTemplates)) {
                    $headerTemplate = $rawTemplates[0];
                }
                $previewId = $headerTemplate ? (is_array($headerTemplate) ? $headerTemplate['id'] : $headerTemplate->id) : null;
            @endphp
            @if($previewId)
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="openPreview({{ $previewId }}, '{{ __('settings.email_design') }}')"
                >
                    <x-hugeicons-view class="mr-2 h-4 w-4 text-primary" />
                    <span>{{ __('settings.preview') }}</span>
                </x-ui.button>
            @endif
        </div>
    </form>
</div>

