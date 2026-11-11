@props([
    'token' => request()->route('token') ?? request()->get('token'),
    'email' => request()->get('email'),
])

<x-layouts.auth
    :title="__('auth.reset_password_title')"
    :description="__('auth.reset_password_description')"
>
    <div
        x-data="{
            showPassword: false,
            showConfirmPassword: false,
            isSubmitting: false,
        }"
    >
        <form
            method="POST"
            action="{{ route('password.update') }}"
            class="flex flex-col gap-6"
            @submit="isSubmitting = true"
            noValidate
        >
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div class="grid gap-6">
                {{-- Email --}}
                <div class="grid gap-1.5">
                    <label for="email" class="text-xs font-medium">{{ __('auth.email') }}</label>
                    <div class="relative">
                        <x-hugeicons-mail-01 class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="email"
                            type="email"
                            name="email"
                            :value="old('email', $email)"
                            required
                            readonly
                            autocomplete="email"
                            class="pl-9 h-9.5 text-sm bg-muted/40 cursor-not-allowed" />
                    </div>
                    @if(isset($errors) && $errors->has('email'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('email') }}</p>
                    @endif
                </div>

                {{-- Password --}}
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
                            autocomplete="new-password"
                            placeholder="{{ __('auth.password_label') }}"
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

                {{-- Password Confirmation --}}
                <div class="grid gap-1.5">
                    <label for="password_confirmation" class="text-xs font-medium">{{ __('auth.confirm_password') }}</label>
                    <div class="relative">
                        <x-hugeicons-shield-key class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="password_confirmation"
                            ::type="showConfirmPassword ? 'text' : 'password'"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="{{ __('auth.confirm_password') }}"
                            class="pl-9 pr-9 h-9.5 text-sm" />
                        <button
                            type="button"
                            @click="showConfirmPassword = !showConfirmPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                            tabindex="-1"
                        >
                            <template x-if="showConfirmPassword">
                                <x-hugeicons-view-off class="size-4" />
                            </template>
                            <template x-if="!showConfirmPassword">
                                <x-hugeicons-view class="size-4" />
                            </template>
                        </button>
                    </div>
                    @if(isset($errors) && $errors->has('password_confirmation'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('password_confirmation') }}</p>
                    @endif
                </div>

                <x-ui.button type="submit" class="w-full mt-2" ::disabled="isSubmitting">
                    <template x-if="isSubmitting">
                        <span class="flex items-center justify-center gap-2">
                            <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ __('auth.reset_password_loading') }}</span>
                        </span>
                    </template>
                    <template x-if="!isSubmitting">
                        <span>{{ __('auth.reset_password_button') }}</span>
                    </template>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.auth>
