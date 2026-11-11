@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.app
    :title="__('profile.sidebar.delete_account')"
    :breadcrumbs="[
        ['title' => __('profile.sidebar.delete_account'), 'href' => '/' . $adminDir . '/account/delete'],
    ]"
>
    <x-layouts.account current="delete">
        <div
            class="space-y-6"
            x-data="{
                confirmDeleteOpen: {{ $errors->has('password') ? 'true' : 'false' }}
            }"
        >
            <x-ui.card class="gap-0 border-destructive/30">
                <x-ui.card-head
                    class="pb-3"
                    icon="alert-02"
                    title="{{ __('profile.sidebar.delete_account') }}"
                    description="{{ __('profile.delete_account.description') }}" />
                <x-ui.card-content class="space-y-6">
                    <x-ui.alert variant="destructive">
                        <x-hugeicons-alert-02 class="h-4 w-4" />
                        <x-ui.alert-title>{{ __('common.warning') }}</x-ui.alert-title>
                        <x-ui.alert-description>
                            {{ __('profile.delete_account.warning') }}
                        </x-ui.alert-description>
                    </x-ui.alert>

                    <div>
                        <x-ui.button
                            variant="destructive"
                            type="button"
                            data-test="delete-user-button"
                            @click="confirmDeleteOpen = true"
                           
                        >
                            {{ __('profile.delete_account.button') }}
                        </x-ui.button>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Confirm Delete Dialog --}}
            <x-ui.dialog x-model="confirmDeleteOpen">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <h3 class="text-lg font-semibold leading-none tracking-tight">
                            {{ __('profile.delete_account.confirm_title') }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ __('profile.delete_account.confirm_description') }}
                        </p>
                    </div>

                    <form method="POST" action="/{{ $adminDir }}/account/profile" class="space-y-6" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        @method('DELETE')

                        <div class="grid gap-2">
                            <x-ui.label for="password" class="sr-only">
                                {{ __('common.password') }}
                            </x-ui.label>

                            <x-ui.input
                                id="password"
                                type="password"
                                name="password"
                                placeholder="{{ __('common.password') }}"
                                autocomplete="current-password"
                                required />

                            @error('password')
                                <p class="text-xs text-destructive">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2">
                            <x-ui.button
                                variant="secondary"
                                type="button"
                                @click="confirmDeleteOpen = false"
                            >
                                {{ __('common.cancel') }}
                            </x-ui.button>

                            <x-ui.button
                                variant="destructive"
                                type="submit"
                                data-test="confirm-delete-user-button"
                                x-bind:loading="submitting"
                                loadingText="Excluindo..."
                            >
                                {{ __('profile.delete_account.button') }}
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </x-ui.dialog>
        </div>
    </x-layouts.account>
</x-layouts.app>
