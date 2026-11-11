@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $u = $profileUser ?? auth()->user();
    if ($u instanceof \Illuminate\Database\Eloquent\Model) {
        $u = $u->toArray();
    }
    $initials = collect(explode(' ', $u['name'] ?? __('client.user')))->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp

<x-layouts.app
    :title="__('profile.title')"
    :breadcrumbs="[
        ['title' => __('profile.title'), 'href' => '/' . $adminDir . '/account/profile'],
    ]"
>
    <x-layouts.account current="profile">
        <div class="space-y-6">
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="user"
                    title="{{ __('profile.information') }}"
                    description="{{ __('profile.information_description') }}" />
                <x-ui.card-content>
                    <form
                        method="POST"
                        action="/{{ $adminDir }}/account/profile"
                        class="space-y-6"
                        novalidate
                        x-data="{
                            submitting: false,
                            avatar: @js(old('avatar', $u['avatar'] ?? '')),
                            maskPhone(val) {
                                let v = (val || '').replace(/\D/g, '');
                                if (v.length > 11) v = v.substring(0, 11);
                                if (v.length > 10) return v.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
                                if (v.length > 6) return v.replace(/^(\d{2})(\d{4})(\d{0,4})$/, '($1) $2-$3');
                                if (v.length > 2) return v.replace(/^(\d{2})(\d{0,5})$/, '($1) $2');
                                return v;
                            }
                        }"
                        @submit="submitting = true"
                        @media-image-changed.window="if ($event.detail.name === 'avatar') avatar = $event.detail.url"
                    >
                        @csrf
                        @method('PATCH')

                        {{-- Avatar / Profile Photo --}}
                        <div class="grid gap-3">
                            <x-ui.label>{{ __('profile.avatar') }}</x-ui.label>
                            <input type="hidden" name="avatar" x-model="avatar" />

                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                <div class="h-20 w-20 rounded-full border shadow-xs overflow-hidden bg-muted flex items-center justify-center shrink-0">
                                    <template x-if="avatar">
                                        <img :src="avatar" alt="{{ $u['name'] ?? '' }}" class="h-full w-full object-cover" />
                                    </template>
                                    <template x-if="!avatar">
                                        <span class="text-lg font-semibold text-foreground select-none">
                                            {{ strtoupper($initials) }}
                                        </span>
                                    </template>
                                </div>

                                <div class="flex flex-col gap-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="$dispatch('open-media-picker', {
                                                multiple: false,
                                                types: ['image'],
                                                callback: (selected) => {
                                                    if (selected && selected.length > 0) {
                                                        avatar = selected[0].url;
                                                    }
                                                }
                                            })"
                                           
                                        >
                                            <template x-if="avatar">
                                                <span class="flex items-center">
                                                    <x-hugeicons-pencil-edit-01 class="mr-2 h-4 w-4" />
                                                    <span>{{ __('profile.change_avatar') }}</span>
                                                </span>
                                            </template>
                                            <template x-if="!avatar">
                                                <span class="flex items-center">
                                                    <x-hugeicons-upload-01 class="mr-2 h-4 w-4" />
                                                    <span>{{ __('profile.add_avatar') }}</span>
                                                </span>
                                            </template>
                                        </x-ui.button>

                                        <template x-if="avatar">
                                            <x-ui.button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="avatar = ''"
                                                class="text-destructive hover:text-destructive hover:bg-destructive/10"
                                            >
                                                <x-hugeicons-delete-02 class="h-4 w-4" />
                                            </x-ui.button>
                                        </template>
                                    </div>
                                    <p class="text-xs text-muted-foreground pt-1">
                                        {{ __('profile.avatar_description') }}
                                    </p>
                                </div>
                            </div>
                            @error('avatar') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Name --}}
                        <div class="grid gap-2">
                            <x-ui.label for="name">{{ __('profile.name') }}</x-ui.label>
                            <x-ui.input
                                id="name"
                                name="name"
                                class="mt-1 block w-full"
                                value="{{ old('name', $u['name'] ?? '') }}"
                                autocomplete="name"
                                placeholder="{{ __('profile.full_name') }}"
                                required />
                            @error('name') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Email --}}
                        <div class="grid gap-2">
                            <x-ui.label for="email">{{ __('profile.email') }}</x-ui.label>
                            <x-ui.input
                                id="email"
                                type="email"
                                name="email"
                                class="mt-1 block w-full"
                                value="{{ old('email', $u['email'] ?? '') }}"
                                autocomplete="username"
                                placeholder="{{ __('profile.email') }}"
                                required />
                            @error('email') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Phone --}}
                        <div class="grid gap-2">
                            <x-ui.label for="phone">{{ __('auth.phone') }}</x-ui.label>
                            <x-ui.input
                                id="phone"
                                type="text"
                                name="phone"
                                class="mt-1 block w-full"
                                value="{{ old('phone', $u['phone'] ?? '') }}"
                                autocomplete="tel"
                                placeholder="(00) 00000-0000"
                                @input="$el.value = maskPhone($el.value)" />
                            @error('phone') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Bio --}}
                        <div class="grid gap-2">
                            <x-ui.label for="bio">{{ __('profile.bio') }}</x-ui.label>
                            <x-ui.textarea
                                id="bio"
                                name="bio"
                                class="mt-1 block w-full"
                                rows="3"
                                placeholder="{{ __('profile.bio_placeholder') }}"
                            >{{ old('bio', $u['bio'] ?? '') }}</x-ui.textarea>
                            @error('bio') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Birthday --}}
                        <div class="grid gap-2">
                            <x-ui.label for="birthday">{{ __('profile.birthday') }}</x-ui.label>
                            <x-ui.date-picker
                                id="birthday"
                                name="birthday"
                                class="mt-1"
                                :value="old('birthday', $u['birthday'] ?? null)" />
                            @error('birthday') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- URLs Repeater --}}
                        <div
                            class="grid gap-2"
                            x-data="{
                                urls: @js(old('urls', is_array($u['urls'] ?? null) ? $u['urls'] : (!empty($u['urls']) ? json_decode($u['urls'], true) : []))),
                                addUrl() {
                                    if (this.urls.length < 5) {
                                        this.urls.push('');
                                    }
                                },
                                removeUrl(index) {
                                    this.urls.splice(index, 1);
                                }
                            }"
                        >
                            <div class="flex items-center justify-between">
                                <x-ui.label>{{ __('profile.urls') }}</x-ui.label>
                                <span class="text-xs text-muted-foreground font-mono" x-text="urls.length + '/5'"></span>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                {{ __('profile.urls_description') }}
                            </p>

                            <template x-for="(url, index) in urls" :key="index">
                                <div class="flex items-center gap-2">
                                    <x-ui.input type="text" name="urls[]" x-model="urls[index]" placeholder="https://example.com" class="w-full text-sm" />
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        @click="removeUrl(index)"
                                        class="shrink-0"
                                    >
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </x-ui.button>
                                </div>
                            </template>

                            <div x-show="urls.length < 5">
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="mt-2 w-fit"
                                    @click="addUrl()"
                                >
                                    <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                                    <span>{{ __('profile.add_url') }}</span>
                                </x-ui.button>
                            </div>

                            <div x-show="urls.length >= 5" x-cloak>
                                <p class="text-xs text-muted-foreground mt-1">
                                    {{ __('profile.urls_limit_notice') }}
                                </p>
                            </div>

                            @error('urls') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Email Verification Notice --}}
                        @if(($mustVerifyEmail ?? false) && empty($u['email_verified_at']))
                            <div>
                                <p class="-mt-4 text-sm text-muted-foreground">
                                    {{ __('profile.email_unverified') }}
                                    <x-ui.button variant="ghost" size="sm" class="text-foreground"
                                        type="submit"
                                        formaction="/{{ $adminDir }}/email/verification-notification">
                                        {{ __('profile.resend_verification') }}
                                    </x-ui.button>
                                </p>
                            </div>
                        @endif

                        {{-- Submit Button --}}
                        <div class="flex items-center gap-4">
                            <x-ui.button type="submit" data-test="update-profile-button" x-bind:loading="submitting" loadingText="Salvando...">
                                <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                                <span>{{ __('profile.save_changes') }}</span>
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.card-content>
            </x-ui.card>
        </div>
    </x-layouts.account>
</x-layouts.app>
