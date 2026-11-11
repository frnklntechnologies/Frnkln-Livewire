<x-layouts.auth
    :title="''"
    :description="''"
>
    <div
        x-data="{
            showRecovery: false,
            isSubmitting: false,
            digits: ['', '', '', '', '', ''],
            code: '',

            toggleMode() {
                this.showRecovery = !this.showRecovery;
                this.digits = ['', '', '', '', '', ''];
                this.code = '';
                if (this.showRecovery) {
                    this.$nextTick(() => document.getElementById('recovery_code')?.focus());
                } else {
                    this.$nextTick(() => this.$refs.digit0?.focus());
                }
            },

            handleInput(e, index) {
                const val = e.target.value.replace(/\D/g, '');
                this.digits[index] = val ? val[val.length - 1] : '';
                this.updateCode();

                if (val && index < 5) {
                    this.$refs['digit' + (index + 1)]?.focus();
                }
            },
            handleKeyDown(e, index) {
                if (e.key === 'Backspace' && !this.digits[index] && index > 0) {
                    this.$refs['digit' + (index - 1)]?.focus();
                }
            },
            handlePaste(e) {
                e.preventDefault();
                const paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                for (let i = 0; i < 6; i++) {
                    this.digits[i] = paste[i] || '';
                }
                this.updateCode();
                const targetIndex = Math.min(paste.length, 5);
                this.$refs['digit' + targetIndex]?.focus();
            },
            updateCode() {
                this.code = this.digits.join('');
            }
        }"
        class="space-y-6"
    >
        <div class="flex flex-col items-center justify-center space-y-4">
            <div class="flex flex-col space-y-2 text-center">
                <h1 class="text-2xl font-semibold tracking-tight" x-text="showRecovery ? '{{ __('auth.recovery_code') }}' : '{{ __('auth.auth_code') }}'"></h1>
                <p class="text-sm text-muted-foreground" x-text="showRecovery ? '{{ __('auth.recovery_code_description') }}' : '{{ __('auth.auth_code_description') }}'"></p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('two-factor.login') }}"
            class="flex flex-col gap-6"
            @submit="isSubmitting = true"
            noValidate
        >
            @csrf

            {{-- Auth Code Mode --}}
            <div x-show="!showRecovery" class="space-y-4">
                <div class="grid gap-1.5 text-center">
                    <input type="hidden" name="code" :value="code" />

                    {{-- 6-Digit OTP Box Grid --}}
                    <div class="flex items-center justify-center gap-2" @paste="handlePaste($event)">
                        <template x-for="(d, i) in 6" :key="i">
                            <input
                                :x-ref="'digit' + i"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="1"
                                :value="digits[i]"
                                @input="handleInput($event, i)"
                                @keydown="handleKeyDown($event, i)"
                                class="size-12 md:size-14 text-center font-mono text-xl font-bold rounded-xl border border-input bg-background shadow-xs focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-foreground"
                                :autofocus="i === 0" />
                        </template>
                    </div>

                    @if(isset($errors) && $errors->has('code'))
                        <p class="text-xs text-destructive font-medium text-center mt-2">{{ $errors->first('code') }}</p>
                    @endif
                </div>
            </div>

            {{-- Recovery Code Mode --}}
            <div x-show="showRecovery" x-cloak class="space-y-4">
                <div class="grid gap-1.5">
                    <x-ui.input
                        id="recovery_code"
                        type="text"
                        name="recovery_code"
                        autocomplete="one-time-code"
                        placeholder="xxxxx-xxxxx"
                        class="font-mono text-sm h-10" />
                    @if(isset($errors) && $errors->has('recovery_code'))
                        <p class="text-xs text-destructive font-medium mt-1">{{ $errors->first('recovery_code') }}</p>
                    @endif
                </div>
            </div>

            <x-ui.button type="submit" class="w-full" ::disabled="isSubmitting">
                <template x-if="isSubmitting">
                    <span class="flex items-center justify-center gap-2">
                        <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ __('auth.verifying') }}</span>
                    </span>
                </template>
                <template x-if="!isSubmitting">
                    <span>{{ __('auth.continue') }}</span>
                </template>
            </x-ui.button>

            <div class="text-center">
                <button
                    type="button"
                    @click="toggleMode()"
                    class="text-xs font-medium text-muted-foreground hover:text-foreground underline underline-offset-4 cursor-pointer transition-colors"
                >
                    <span x-show="!showRecovery">{{ __('auth.login_with_recovery_code') }}</span>
                    <span x-show="showRecovery" x-cloak>{{ __('auth.login_with_auth_code') }}</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.auth>
