@props([
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => [],
])

<x-members::layouts.member
    :title="__('members.auth.register_title')"
    :subtitle="__('members.auth.register_subtitle')"
    :menu-items="$menuItems"
    :footer-menu-items="$footerMenuItems"
    :theme="$theme"
>
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-3xl p-8 sm:p-10 shadow-xl border border-[var(--member-primary)]/8 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-[var(--member-accent)]/20 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none"></div>

            <form method="POST" action="{{ route('member.register.store') }}" class="space-y-4" noValidate>
                @csrf

                {{-- Name --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="name">
                        {{ __('members.fields.name') }}
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="w-full px-4 py-3 rounded-2xl border @error('name') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="{{ __('members::views.auth_register.your_full_name') }}"
                        required
                        autofocus />
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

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
                        required />
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Phone --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="phone">
                        {{ __('members.fields.phone') }}
                    </label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone') }}"
                        class="w-full px-4 py-3 rounded-2xl border @error('phone') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="(11) 99999-9999" />
                    @error('phone')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="password">
                        {{ __('members.fields.password') }}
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

                {{-- Password Confirmation --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="password_confirmation">
                        {{ __('members.fields.password_confirmation') }}
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="w-full px-4 py-3 rounded-2xl border @error('password_confirmation') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="{{ __('members::views.auth_register.repeat_the_password') }}"
                        required />
                    @error('password_confirmation')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-captcha-widget toggle="members.enable_captcha_register" :default="true" action="member_register" />
                @error('captcha')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                {{-- Submit Button --}}
                <button
                    type="submit"
                    class="w-full bg-[var(--member-primary)] hover:bg-[var(--member-primary)]/90 text-white py-3.5 px-6 rounded-2xl font-bold text-sm shadow-md hover:shadow-lg transition active:scale-[0.99] flex items-center justify-center gap-2 mt-4 cursor-pointer"
                >
                    <span>{{ __('members.auth.register_button') }}</span>
                </button>
            </form>

            {{-- Footer link to login --}}
            <div class="mt-8 pt-6 border-t border-[var(--member-primary)]/10 text-center">
                <p class="text-sm text-[#5A6B63]">
                    {{ __('members.auth.already_have_account') }}
                    <a
                        href="{{ route('member.login') }}"
                        class="font-bold text-[var(--member-primary)] hover:underline decoration-[var(--member-accent)] decoration-2"
                    >
                        {{ __('members.auth.login_now') }}
                    </a>
                </p>
            </div>
        </div>
    </div>
</x-members::layouts.member>
