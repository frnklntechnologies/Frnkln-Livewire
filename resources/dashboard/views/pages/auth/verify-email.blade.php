<x-layouts.auth
    :title="__('auth.verify_email_title')"
    :description="__('auth.verify_email_description')"
>
    @if(session('status') == 'verification-link-sent')
        <x-ui.alert variant="success" class="mb-4">
            <x-hugeicons-checkmark-badge-01 class="h-4 w-4" />
            <x-ui.alert-description>
                {{ __('auth.verification_link_sent') }}
            </x-ui.alert-description>
        </x-ui.alert>
    @endif

    <div
        x-data="{ isSubmitting: false }"
        class="space-y-6 text-center"
    >
        <form
            method="POST"
            action="{{ route('verification.send') }}"
            @submit="isSubmitting = true"
        >
            @csrf

            <x-ui.button type="submit" variant="secondary" class="w-full" ::disabled="isSubmitting">
                <template x-if="isSubmitting">
                    <span class="flex items-center justify-center gap-2">
                        <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ __('common.sending') }}</span>
                    </span>
                </template>
                <template x-if="!isSubmitting">
                    <span>{{ __('auth.resend_verification_email') }}</span>
                </template>
            </x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="mx-auto block text-sm text-muted-foreground hover:text-foreground underline underline-offset-4 cursor-pointer transition-colors"
            >
                {{ __('auth.logout') }}
            </button>
        </form>
    </div>
</x-layouts.auth>
