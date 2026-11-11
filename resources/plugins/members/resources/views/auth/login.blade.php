@props([
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => [],
    'status' => null,
])

<x-members::layouts.member
    :title="__('members.auth.login_title')"
    :subtitle="__('members.auth.login_subtitle')"
    :menu-items="$menuItems"
    :footer-menu-items="$footerMenuItems"
    :theme="$theme"
>
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-3xl p-8 sm:p-10 shadow-xl border border-[var(--member-primary)]/8 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-[var(--member-accent)]/20 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none"></div>


            <form method="POST" action="{{ route('member.login.store') }}" class="space-y-5" noValidate>
                @csrf

                {{-- Email --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="email">
                        {{ __('members.fields.email') }}
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="w-full px-4 py-3 rounded-2xl border @error('email') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="seu@email.com"
                        required
                        autofocus />
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-[var(--member-primary)]" for="password">
                            {{ __('members.fields.password') }}
                        </label>
                        <a
                            href="{{ route('member.password.request') }}"
                            class="text-xs font-semibold text-[var(--member-primary)]/70 hover:text-[var(--member-primary)] hover:underline transition"
                        >
                            {{ __('members.auth.forgot_password_link') }}
                        </a>
                    </div>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="w-full px-4 py-3 rounded-2xl border @error('password') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="••••••••"
                        required />
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Remember me --}}
                <div class="flex items-center">
                    <label class="flex items-center gap-2 text-sm text-[#5A6B63] cursor-pointer">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            class="w-4 h-4 rounded text-[var(--member-primary)] focus:ring-[var(--member-accent)] border-[var(--member-primary)]/20 accent-[var(--member-primary)]"
                            @checked(old('remember'))
                        />
                        <span>{{ __('members.auth.remember_me') }}</span>
                    </label>
                </div>

                <x-captcha-widget toggle="members.enable_captcha_login" :default="true" action="member_login" />
                @error('captcha')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                {{-- Submit Button --}}
                <button
                    type="submit"
                    class="w-full bg-[var(--member-primary)] hover:bg-[var(--member-primary)]/90 text-white py-3.5 px-6 rounded-2xl font-bold text-sm shadow-md hover:shadow-lg transition active:scale-[0.99] flex items-center justify-center gap-2 mt-2 cursor-pointer"
                >
                    <span>{{ __('members.auth.login_button') }}</span>
                </button>
            </form>

            {{-- Footer link to register --}}
            <div class="mt-8 pt-6 border-t border-[var(--member-primary)]/10 text-center">
                <p class="text-sm text-[#5A6B63]">
                    {{ __('members.auth.dont_have_account') }}
                    <a
                        href="{{ route('member.register') }}"
                        class="font-bold text-[var(--member-primary)] hover:underline decoration-[var(--member-accent)] decoration-2"
                    >
                        {{ __('members.auth.register_free') }}
                    </a>
                </p>
            </div>
        </div>
    </div>
</x-members::layouts.member>
