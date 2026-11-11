@props([
    'member' => [],
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => [],
])

@php
    $m = is_array($member) ? $member : $member->toArray();
    $name = $m['name'] ?? '';
    $email = $m['email'] ?? '';
    $phone = $m['phone'] ?? '';
    $avatar = $m['avatar'] ?? '';
    $initial = strtoupper(substr($name ?: 'M', 0, 1));
@endphp

<x-members::layouts.member
    :title="__('members.profile.settings_title')"
    :subtitle="__('members.profile.settings_subtitle')"
    :menu-items="$menuItems"
    :footer-menu-items="$footerMenuItems"
    :theme="$theme"
>
    <div
        class="max-w-4xl mx-auto space-y-8"
        x-data="{
            activeTab: 'profile',
            avatar: @js(old('avatar', $avatar)),
            name: @js(old('name', $name)),
            initial: @js($initial)
        }"
    >
        {{-- Back to dashboard and Navigation Tabs --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <a
                href="{{ route('member.account') }}"
                class="inline-flex items-center gap-2 text-sm font-bold text-[var(--member-primary)] hover:underline decoration-[var(--member-accent)] decoration-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>{{ __('members::views.portal_profile.back_to_dashboard') }}</span>
            </a>

            {{-- Tabs --}}
            <div class="flex bg-[#F4F5F0] p-1.5 rounded-2xl border border-[var(--member-primary)]/10 self-start sm:self-auto">
                <button
                    type="button"
                    @click="activeTab = 'profile'"
                    :class="activeTab === 'profile' ? 'bg-white text-[var(--member-primary)] shadow-xs' : 'text-[#5A6B63] hover:text-[var(--member-primary)]'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer"
                >
                    {{ __('members::views.portal_profile.personal_data') }}
                </button>
                <button
                    type="button"
                    @click="activeTab = 'security'"
                    :class="activeTab === 'security' ? 'bg-white text-[var(--member-primary)] shadow-xs' : 'text-[#5A6B63] hover:text-[var(--member-primary)]'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer"
                >
                    {{ __('members::views.portal_profile.security_password') }}
                </button>
            </div>
        </div>

        {{-- Tab 1: Profile Information --}}
        <div x-show="activeTab === 'profile'" class="bg-white rounded-3xl p-8 sm:p-10 shadow-lg border border-[var(--member-primary)]/8 transition-all">
            <h2 class="text-xl font-bold text-[var(--member-primary)] mb-6">{{ __('members::views.portal_profile.profile_information') }}</h2>

            <form method="POST" action="{{ route('member.profile.update') }}" class="space-y-6" noValidate>
                @csrf
                @method('PUT')

                {{-- Avatar Preview & URL --}}
                <div class="flex items-center gap-5 pb-6 border-b border-[var(--member-primary)]/10">
                    <div class="w-16 h-16 rounded-full bg-[var(--member-accent)] text-[var(--member-primary)] flex items-center justify-center font-extrabold text-2xl shrink-0 overflow-hidden border-2 border-[var(--member-primary)]/10">
                        <template x-if="avatar">
                            <img :src="avatar" alt="{{ __('views.shared.avatar') }}" class="w-full h-full object-cover" />
                        </template>
                        <template x-if="!avatar">
                            <span x-text="(name ? name.charAt(0).toUpperCase() : initial)"></span>
                        </template>
                    </div>
                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-[#5A6B63] mb-1" for="avatar">
                            {{ __('members::views.portal_profile.profile_photo_url') }}
                        </label>
                        <input
                            id="avatar"
                            name="avatar"
                            type="url"
                            x-model="avatar"
                            placeholder="https://..."
                            class="w-full px-3.5 py-2 rounded-xl border border-[var(--member-primary)]/15 bg-[#FBFBF9] focus:bg-white text-xs text-[var(--member-primary)]" />
                        @error('avatar')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    {{-- Name --}}
                    <div>
                        <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="name">
                            {{ __('members::views.portal_profile.full_name') }}
                        </label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            x-model="name"
                            class="w-full px-4 py-3 rounded-2xl border @error('name') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                            required />
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="email">
                            {{ __('members::views.portal_profile.email') }}
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $email) }}"
                            class="w-full px-4 py-3 rounded-2xl border @error('email') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                            required />
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Phone --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="phone">
                        {{ __('members::views.portal_profile.phone_whatsapp') }}
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone', $phone) }}"
                        class="w-full max-w-sm px-4 py-3 rounded-2xl border border-[var(--member-primary)]/15 bg-[#FBFBF9] focus:bg-white focus:ring-[var(--member-accent)]/50 focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="(11) 99999-9999" />
                    @error('phone')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 flex justify-end">
                    <button
                        type="submit"
                        class="bg-[var(--member-primary)] hover:bg-[var(--member-primary)]/90 text-white px-8 py-3.5 rounded-2xl font-bold text-sm shadow-md hover:shadow-lg transition active:scale-[0.99] cursor-pointer"
                    >
                        {{ __('members::views.portal_profile.save_changes') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Tab 2: Security & Password --}}
        <div x-show="activeTab === 'security'" class="bg-white rounded-3xl p-8 sm:p-10 shadow-lg border border-[var(--member-primary)]/8 transition-all" x-cloak>
            <h2 class="text-xl font-bold text-[var(--member-primary)] mb-2">{{ __('members::views.portal_profile.change_access_password') }}</h2>
            <p class="text-sm text-[#5A6B63] mb-6">
                {{ __('members::views.portal_profile.for_your_security_enter_your_current') }}
            </p>

            <form method="POST" action="{{ route('member.password.update_password') }}" class="space-y-5 max-w-lg" noValidate>
                @csrf
                @method('PUT')

                {{-- Current Password --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="current_password">
                        {{ __('members::views.portal_profile.current_password') }}
                    </label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        class="w-full px-4 py-3 rounded-2xl border @error('current_password') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        required />
                    @error('current_password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- New Password --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="new_password">
                        {{ __('members::views.portal_profile.new_password') }}
                    </label>
                    <input
                        id="new_password"
                        name="password"
                        type="password"
                        class="w-full px-4 py-3 rounded-2xl border @error('password') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="{{ __('views.shared.at_least_8_characters') }}"
                        required />
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Confirm Password --}}
                <div>
                    <label class="block text-sm font-semibold text-[var(--member-primary)] mb-1.5" for="password_confirmation">
                        {{ __('members::views.portal_profile.confirm_new_password') }}
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        class="w-full px-4 py-3 rounded-2xl border @error('password_confirmation') border-rose-400 focus:ring-rose-200 @else border-[var(--member-primary)]/15 focus:ring-[var(--member-accent)]/50 @enderror bg-[#FBFBF9] focus:bg-white focus:outline-none focus:ring-4 text-[var(--member-primary)] text-sm transition"
                        placeholder="{{ __('views.shared.repeat_the_new_password') }}"
                        required />
                    @error('password_confirmation')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4">
                    <button
                        type="submit"
                        class="bg-[var(--member-primary)] hover:bg-[var(--member-primary)]/90 text-white px-8 py-3.5 rounded-2xl font-bold text-sm shadow-md hover:shadow-lg transition active:scale-[0.99] cursor-pointer"
                    >
                        {{ __('members::views.portal_profile.update_password') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-members::layouts.member>
