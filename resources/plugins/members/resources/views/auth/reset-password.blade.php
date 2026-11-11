@props([
    'token',
    'email' => '',
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => [],
])

<x-members::layouts.member
    :title="__('members.auth.reset_password_title')"
    :subtitle="__('members.auth.reset_password_subtitle')"
    :menu-items="$menuItems"
    :footer-menu-items="$footerMenuItems"
    :theme="$theme"
>
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-3xl p-8 sm:p-10 shadow-xl border border-[var(--member-primary)]/8 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-[var(--member-accent)]/20 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none"></div>

            <form method="POST" action="{{ route('member.password.update') }}" class="space-y-4" noValidate>
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="email">
                        {{ __('members.fields.email') }}
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        class="w-full px-4 py-3 rounded-2xl border @error('email') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        required
                        autofocus />
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="password">
                        {{ __('members.fields.new_password') }}
                    </label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="w-full px-4 py-3 rounded-2xl border @error('password') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="{{ __('views.shared.at_least_8_characters') }}"
                        required />
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="password_confirmation">
                        {{ __('members.fields.password_confirmation') }}
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="w-full px-4 py-3 rounded-2xl border @error('password_confirmation') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="{{ __('views.shared.repeat_the_new_password') }}"
                        required />
                    @error('password_confirmation')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full bg-[var(--member-primary)] hover:bg-[var(--member-primary)]/90 text-white py-3.5 px-6 rounded-2xl font-bold text-sm shadow-md hover:shadow-lg transition active:scale-[0.99] flex items-center justify-center gap-2 mt-4 cursor-pointer"
                >
                    <span>{{ __('members.auth.reset_password_button') }}</span>
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-[var(--member-primary)]/10 text-center">
                <a
                    href="{{ route('member.login') }}"
                    class="text-sm font-bold text-[var(--member-primary)] hover:underline decoration-[var(--member-accent)] decoration-2"
                >
                    {{ __('members.auth.back_to_login') }}
                </a>
            </div>
        </div>
    </div>
</x-members::layouts.member>
