@php
    $storeRoute = Route::has('members.store') ? route('members.store') : url('/admin/members');
    $indexRoute = Route::has('members.index') ? route('members.index') : url('/admin/members');
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => trans_fb('members.title', 'Membros'), 'href' => $indexRoute],
        ['title' => trans_fb('members.create_member', 'Novo Membro'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <form
            method="POST"
            action="{{ $storeRoute }}"
            class="flex flex-col gap-6"
            noValidate
            x-data="{
                avatar: @js(old('avatar', '')),
                name: @js(old('name', '')),
                get initials() {
                    if (!this.name) return 'MB';
                    return this.name
                        .split(' ')
                        .filter(Boolean)
                        .map(n => n[0])
                        .slice(0, 2)
                        .join('')
                        .toUpperCase();
                },
                openPicker() {
                    window.dispatchEvent(new CustomEvent('open-media-picker', {
                        detail: {
                            type: 'image',
                            multiple: false,
                            onSelect: (selectedUrls) => {
                                const item = Array.isArray(selectedUrls) ? selectedUrls[0] : selectedUrls;
                                this.avatar = typeof item === 'string' ? item : (item?.url || '');
                            }
                        }
                    }));
                }
            }"
        >
            @csrf

            <div class="flex items-center justify-between">
                <x-heading
                    variant="small"
                    :title="trans_fb('members.create_member', 'Criar Novo Membro')"
                    :description="trans_fb('members.subtitle', 'Cadastre um novo usuário com acesso ao portal de membros.')"
                    no-margin />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {{-- Main Column --}}
                <div class="lg:col-span-3 space-y-6">
                    <x-ui.card>
                        <x-card-head
                            icon="user-profile"
                            :title="trans_fb('members.member_information', 'Informações do Membro')" />
                        <x-ui.card-content class="space-y-6">
                            {{-- Avatar Profile Photo --}}
                            <div class="grid gap-3">
                                <label class="text-sm font-medium">
                                    {{ trans_fb('members.fields.avatar', 'Foto de Perfil') }}
                                </label>
                                <input type="hidden" name="avatar" :value="avatar" />

                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                    <div class="h-20 w-20 rounded-full border shadow-xs overflow-hidden bg-muted flex items-center justify-center font-semibold text-lg text-foreground shrink-0">
                                        <template x-if="avatar">
                                            <img :src="avatar" alt="{{ __('views.shared.avatar') }}" class="h-full w-full object-cover" />
                                        </template>
                                        <template x-if="!avatar">
                                            <span x-text="initials"></span>
                                        </template>
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-ui.button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="openPicker()"
                                            >
                                                <template x-if="avatar">
                                                    <x-hugeicons-pencil-edit-01 class="mr-2 h-4 w-4" />
                                                </template>
                                                <template x-if="!avatar">
                                                    <x-hugeicons-upload-01 class="mr-2 h-4 w-4" />
                                                </template>
                                                <span x-text="avatar ? '{{ trans_fb('members.change_photo', 'Alterar Foto') }}' : '{{ trans_fb('members.add_photo', 'Adicionar Foto') }}'"></span>
                                            </x-ui.button>

                                            <template x-if="avatar">
                                                <x-ui.button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    class="text-destructive hover:text-destructive hover:bg-destructive/10"
                                                    @click="avatar = ''"
                                                >
                                                    <x-hugeicons-delete-02 class="h-4 w-4" />
                                                </x-ui.button>
                                            </template>
                                        </div>
                                        <p class="text-xs text-muted-foreground pt-1">
                                            {{ trans_fb('members.avatar_help', 'Clique para selecionar uma imagem para seu avatar ou remover a foto atual.') }}
                                        </p>
                                    </div>
                                </div>
                                @error('avatar')
                                    <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Nome --}}
                            <div class="grid gap-2">
                                <label for="name" class="text-sm font-medium">
                                    {{ trans_fb('members.fields.name', 'Nome') }}
                                    <span class="text-destructive">*</span>
                                </label>
                                <x-ui.input
                                    id="name"
                                    name="name"
                                    x-model="name"
                                    required
                                    placeholder="{{ trans_fb('members.name_placeholder', 'Nome completo') }}" />
                                @error('name')
                                    <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Endereço de e-mail --}}
                            <div class="grid gap-2">
                                <label for="email" class="text-sm font-medium">
                                    {{ trans_fb('members.fields.email', 'Endereço de e-mail') }}
                                    <span class="text-destructive">*</span>
                                </label>
                                <x-ui.input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    placeholder="{{ trans_fb('members.email_placeholder', 'email@exemplo.com') }}" />
                                @error('email')
                                    <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Senha e Confirmar Senha (50/50) --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="grid gap-2">
                                    <label for="password" class="text-sm font-medium">
                                        {{ trans_fb('members.fields.password', 'Senha') }}
                                        <span class="text-destructive">*</span>
                                    </label>
                                    <x-ui.input
                                        type="password"
                                        id="password"
                                        name="password"
                                        required
                                        placeholder="••••••••" />
                                    @error('password')
                                        <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid gap-2">
                                    <label for="password_confirmation" class="text-sm font-medium">
                                        {{ trans_fb('members.fields.password_confirmation', 'Confirmar Senha') }}
                                        <span class="text-destructive">*</span>
                                    </label>
                                    <x-ui.input
                                        type="password"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        placeholder="••••••••" />
                                    @error('password_confirmation')
                                        <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            {{-- Telefone --}}
                            <div class="grid gap-2">
                                <label for="phone" class="text-sm font-medium">
                                    {{ trans_fb('members.fields.phone', 'Telefone') }}
                                </label>
                                <x-ui.input
                                    id="phone"
                                    name="phone"
                                    type="text"
                                    value="{{ old('phone') }}"
                                    placeholder="(11) 99999-9999"
                                    @input="let v = $el.value.replace(/\D/g, '').slice(0, 11); if (v.length > 10) { v = v.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3'); } else if (v.length > 5) { v = v.replace(/^(\d{2})(\d{4})(\d{0,4})$/, '($1) $2-$3'); } else if (v.length > 2) { v = v.replace(/^(\d{2})(\d{0,5})$/, '($1) $2'); } $el.value = v;" />
                                @error('phone')
                                    <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Biografia --}}
                            <div class="grid gap-2">
                                <label for="bio" class="text-sm font-medium">
                                    {{ trans_fb('members.fields.bio', 'Biografia') }}
                                </label>
                                <x-ui.textarea
                                    id="bio"
                                    name="bio"
                                    rows="3"
                                    placeholder="{{ trans_fb('members.bio_placeholder', 'Escreva uma breve biografia sobre o membro...') }}"
                                >{{ old('bio') }}</x-ui.textarea>
                                @error('bio')
                                    <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Data de nascimento --}}
                            <div class="grid gap-2">
                                <label for="birthday" class="text-sm font-medium">
                                    {{ trans_fb('members.fields.birthday', 'Data de nascimento') }}
                                </label>
                                <x-ui.date-picker
                                    id="birthday"
                                    name="birthday"
                                    :value="old('birthday')" />
                                @error('birthday')
                                    <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                                @enderror
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints Custom Fields Slot (Main Form Bottom) --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'member']) !!}
                </div>

                {{-- Sidebar Column --}}
                <div class="lg:col-span-1 space-y-6">
                    {{-- Actions / Save (SEM ÍCONE NO HEADER DA SIDEBAR) --}}
                    <x-publish-card
                        :title="trans_fb('common.actions', 'Ações')"
                        :submit-label="trans_fb('members.save_member', 'Salvar Membro')"
                        :cancel-href="$indexRoute"
                        :cancel-label="trans_fb('common.cancel', 'Cancelar')" />

                    {{-- Status (SEM ÍCONE NO HEADER DA SIDEBAR) --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ trans_fb('members.fields.status', 'Status') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.native-select
                                id="is_active"
                                name="is_active"
                                class="w-full"
                            >
                                <option value="1" @selected(old('is_active', '1') == '1')>
                                    {{ trans_fb('members.statuses.active', 'Ativo') }}
                                </option>
                                <option value="0" @selected(old('is_active', '1') == '0')>
                                    {{ trans_fb('members.statuses.inactive', 'Inativo') }}
                                </option>
                            </x-ui.native-select>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints Custom Fields Slot (Sidebar Bottom) --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'member']) !!}
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
