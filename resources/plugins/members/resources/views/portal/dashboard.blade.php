@props([
    'member' => [],
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => [],
])

@php
    $m = is_array($member) ? $member : $member->toArray();
    $name = $m['name'] ?? 'Membro';
    $email = $m['email'] ?? '';
    $avatar = $m['avatar'] ?? null;
    $initial = strtoupper(substr($name, 0, 1));
    $createdAt = !empty($m['created_at']) ? \Carbon\Carbon::parse($m['created_at'])->translatedFormat('d \d\e F \d\e Y') : 'Recentemente';
    $lastLoginAt = !empty($m['last_login_at']) ? \Carbon\Carbon::parse($m['last_login_at'])->translatedFormat('d/m/Y H:i') : 'Primeiro acesso';
    $lastLoginIp = $m['last_login_ip'] ?? null;
@endphp

<x-members::layouts.member
    :menu-items="$menuItems"
    :footer-menu-items="$footerMenuItems"
    :theme="$theme"
>
    <div class="space-y-8 max-w-5xl mx-auto">
        {{-- 1. Welcome Hero Banner --}}
        <div class="bg-[var(--member-primary)] text-white rounded-[2rem] p-6 sm:p-10 shadow-2xl relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="absolute top-0 right-0 w-80 h-80 bg-[var(--member-accent)]/15 rounded-full blur-3xl -mr-20 -mt-20 pointer-events-none"></div>

            <div class="flex items-center gap-5 relative z-10">
                {{-- Avatar --}}
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-[var(--member-accent)] text-[var(--member-primary)] flex items-center justify-center font-extrabold text-2xl sm:text-3xl shrink-0 shadow-lg overflow-hidden border-2 border-white/20">
                    @if($avatar)
                        <img src="{{ $avatar }}" alt="{{ $name }}" class="w-full h-full object-cover" />
                    @else
                        <span>{{ $initial }}</span>
                    @endif
                </div>

                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">
                            Olá, {{ $name }}!
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[var(--member-accent)] text-[var(--member-primary)]">
                            {{ __('members::views.portal_dashboard.active_member') }}
                        </span>
                    </div>
                    <p class="text-white/70 text-sm mt-1">{{ $email }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3 relative z-10 w-full sm:w-auto">
                <a
                    href="{{ route('member.profile') }}"
                    class="bg-white/10 hover:bg-white/20 text-white px-5 py-3 rounded-2xl text-sm font-semibold transition backdrop-blur-xs flex items-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>{{ __('members::views.portal_dashboard.edit_profile') }}</span>
                </a>
                <form method="POST" action="{{ route('member.logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="bg-[var(--member-accent)] hover:bg-[var(--member-accent)]/85 text-[var(--member-primary)] px-5 py-3 rounded-2xl text-sm font-bold transition shadow-md flex items-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>{{ __('views.shared.sign_out') }}</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- 2. Stat / Info Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            {{-- Status --}}
            <div class="bg-white rounded-3xl p-6 border border-[var(--member-primary)]/8 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-[#5A6B63]">{{ __('members::views.portal_dashboard.account_status') }}</span>
                <div class="flex items-center gap-2 mt-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-lg font-bold text-[var(--member-primary)]">{{ __('members::views.portal_dashboard.regular_active') }}</span>
                </div>
                <p class="text-xs text-[#5A6B63] mt-2">{{ __('members::views.portal_dashboard.full_access_to_exclusive_content_and') }}</p>
            </div>

            {{-- Member Since --}}
            <div class="bg-white rounded-3xl p-6 border border-[var(--member-primary)]/8 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-[#5A6B63]">{{ __('members::views.portal_dashboard.member_since') }}</span>
                <div class="text-lg font-bold text-[var(--member-primary)] mt-2">
                    {{ $createdAt }}
                </div>
                <p class="text-xs text-[#5A6B63] mt-2">{{ __('members::views.portal_dashboard.account_registered_and_verified_on_the') }}</p>
            </div>

            {{-- Last Access --}}
            <div class="bg-white rounded-3xl p-6 border border-[var(--member-primary)]/8 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-[#5A6B63]">{{ __('members::views.portal_dashboard.last_access') }}</span>
                <div class="text-lg font-bold text-[var(--member-primary)] mt-2">
                    {{ $lastLoginAt }}
                </div>
                <p class="text-xs text-[#5A6B63] mt-2">
                    {{ $lastLoginIp ? "IP: {$lastLoginIp}" : 'Conexão protegida' }}
                </p>
            </div>
        </div>

        {{-- 3. Quick Navigation & Shortcuts --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Profile & Security --}}
            <div class="bg-white rounded-3xl p-8 border border-[var(--member-primary)]/8 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#F4F5F0] text-[var(--member-primary)] flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-[var(--member-primary)]">{{ __('members::views.portal_dashboard.manage_profile_and_data') }}</h2>
                    <p class="text-[#5A6B63] text-sm mt-2 leading-relaxed">
                        {{ __('members::views.portal_dashboard.keep_your_contact_details_and_photo') }}
                    </p>
                </div>
                <div class="mt-6">
                    <a
                        href="{{ route('member.profile') }}"
                        class="inline-flex items-center gap-2 text-sm font-bold text-[var(--member-primary)] hover:underline decoration-[var(--member-accent)] decoration-2"
                    >
                        <span>{{ __('members::views.portal_dashboard.access_profile_settings') }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Explore Services & Insights --}}
            <div class="bg-white rounded-3xl p-8 border border-[var(--member-primary)]/8 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#F4F5F0] text-[var(--member-primary)] flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-[var(--member-primary)]">{{ __('members::views.portal_dashboard.articles_and_analysis') }}</h2>
                    <p class="text-[#5A6B63] text-sm mt-2 leading-relaxed">
                        {{ __('members::views.portal_dashboard.access_exclusive_posts_market_insights_a') }}
                    </p>
                </div>
                <div class="mt-6">
                    <a
                        href="/"
                        class="inline-flex items-center gap-2 text-sm font-bold text-[var(--member-primary)] hover:underline decoration-[var(--member-accent)] decoration-2"
                    >
                        <span>{{ __('members::views.portal_dashboard.explore_latest_insights') }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-members::layouts.member>
