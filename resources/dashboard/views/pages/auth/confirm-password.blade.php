<x-layouts.auth
    :title="__('auth.confirm_password_title')"
    :description="__('auth.confirm_password_description')"
>
    <div
        x-data="{
            showPassword: false,
            isSubmitting: false,
        }"
    >
        <form
            method="POST"
            action="{{ route('password.confirm') }}"
            class="flex flex-col gap-6"
            @submit="isSubmitting = true"
            noValidate
        >
            @csrf

            <div class="grid gap-6">
                <div class="grid gap-1.5">
                    <label for="password" class="text-xs font-medium">{{ __('auth.password_label') }}</label>
                    <div class="relative">
                        <x-hugeicons-lock-key class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="password"
                            ::type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            autofocus
                            autocomplete="current-password"
                            placeholder="{{ __('auth.placeholders.password_login') }}"
                            class="pl-9 pr-9 h-9.5 text-sm" />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                            tabindex="-1"
                        >
                            <template x-if="showPassword">
                                <x-hugeicons-view-off class="size-4" />
                            </template>
                            <template x-if="!showPassword">
                                <x-hugeicons-view class="size-4" />
                            </template>
                        </button>
                    </div>
                    @if(isset($errors) && $errors->has('password'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('password') }}</p>
                    @endif
                </div>

                <x-ui.button type="submit" class="w-full" ::disabled="isSubmitting">
                    <template x-if="isSubmitting">
                        <span class="flex items-center justify-center gap-2">
                            <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ __('auth.confirming') }}</span>
                        </span>
                    </template>
                    <template x-if="!isSubmitting">
                        <span>{{ __('auth.confirm_password_button') }}</span>
                    </template>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.auth>
