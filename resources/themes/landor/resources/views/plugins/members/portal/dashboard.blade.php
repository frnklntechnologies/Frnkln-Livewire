@use('Themes\Landor\Support\Landor')

@php
    $m = is_array($member ?? null) ? $member : ($member?->toArray() ?? []);
    $name = $m['name'] ?? '';
    $email = $m['email'] ?? '';
    $avatar = $m['avatar'] ?? null;
    $createdAt = ! empty($m['created_at']) ? \Carbon\Carbon::parse($m['created_at'])->translatedFormat('d \d\e F \d\e Y') : '—';
    $lastLoginAt = ! empty($m['last_login_at']) ? \Carbon\Carbon::parse($m['last_login_at'])->translatedFormat('d/m/Y H:i') : '—';
    $lastLoginIp = $m['last_login_ip'] ?? null;

    $facts = [
        ['title' => __('members::views.portal_dashboard.regular_active'), 'label' => __('members::views.portal_dashboard.account_status'), 'text' => __('members::views.portal_dashboard.full_access_to_exclusive_content_and')],
        ['title' => $createdAt, 'label' => __('members::views.portal_dashboard.member_since'), 'text' => __('members::views.portal_dashboard.account_registered_and_verified_on_the')],
        ['title' => $lastLoginAt, 'label' => __('members::views.portal_dashboard.last_access'), 'text' => $lastLoginIp ? "IP: {$lastLoginIp}" : __('members::views.portal_dashboard.last_access')],
    ];
    $shortcuts = [
        ['icon' => 'users', 'title' => __('members::views.portal_dashboard.manage_profile_and_data'), 'text' => __('members::views.portal_dashboard.keep_your_contact_details_and_photo'), 'url' => route('member.profile')],
        ['icon' => 'document', 'title' => __('members::views.portal_dashboard.articles_and_analysis'), 'text' => __('members::views.portal_dashboard.access_exclusive_posts_market_insights_a'), 'url' => url('/blog')],
        ['icon' => 'chat', 'title' => __('landor::theme.get_in_touch'), 'text' => __('landor::theme.offcanvas_text'), 'url' => url('/contato')],
    ];
@endphp

@extends('theme::plugins.members.layout', [
    'title' => __('landor::theme.members.account_heading'),
    'subtitle' => $email,
])

@section('member')
    <section class="tp-about-area pt-120 pb-60">
        <div class="container">
            @include('theme::plugins.members.partials.feedback')
            <div class="row tp-align-center">
                <div class="col-lg-8">
                    <div class="landor-member-hello mb-30">
                        <div class="landor-avatar">
                            @if($avatar)
                                <img src="{{ Landor::media($avatar) }}" alt="{{ $name }}">
                            @else
                                <span>{{ mb_strtoupper(mb_substr($name ?: 'M', 0, 1)) }}</span>
                            @endif
                        </div>
                        <div class="tp-section-title-wrap">
                            <span class="tp-section-sub-title mb-12">{{ __('members::views.portal_dashboard.active_member') }}</span>
                            <h2 class="tp-section-title margin-0">{{ __('landor::theme.members.hello', ['name' => $name]) }}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="landor-member-actions mb-30">
                        <a class="tp-btn" href="{{ route('member.profile') }}">{{ Landor::buttonInner(__('members::views.portal_dashboard.edit_profile')) }}</a>
                        <form method="POST" action="{{ route('member.logout') }}">
                            @csrf
                            <button class="tp-btn tp-btn-border" type="submit">{{ Landor::buttonInner(__('views.shared.sign_out')) }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="tp-hero-area">
        <div class="container">
            <div class="row">
                @foreach($facts as $fact)
                    <div class="col-lg-4">
                        <div @class(['tpfeature tp-bg-gray mb-30', 'active' => $loop->first])>
                            <div class="tpfeature__wrap">
                                <span class="tpfeature__num">{{ Landor::number($loop->index) }}</span>
                                <div class="tpfeature__content">
                                    <span class="d-inline-block mb-5 fw-500">{{ $fact['label'] }}</span>
                                    <h4 class="tpfeature__title">{{ $fact['title'] }}</h4>
                                    <p class="tpfeature__deg">{{ $fact['text'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <section class="tp-services-area pt-90 pb-120 fix">
        <div class="container">
            <div class="row tp-justify-center">
                @foreach($shortcuts as $shortcut)
                    <div class="col-lg-4 col-md-6">
                        <div class="tpservices2 p-relative mb-30">
                            <div class="tpservices2__main">
                                <div class="tpservices2__icon mb-25">{!! Landor::icon($shortcut['icon'], 40) !!}</div>
                                <div class="tpservices2__content">
                                    <h3 class="tpservices2__title tp-fs-24 mb-10"><a href="{{ $shortcut['url'] }}">{{ $shortcut['title'] }}</a></h3>
                                    <p class="tp-text-black">{{ $shortcut['text'] }}</p>
                                </div>
                            </div>
                            <div class="tpservices2__link">
                                <a href="{{ $shortcut['url'] }}" class="tpservices2__btn" aria-label="{{ $shortcut['title'] }}">{{ Landor::arrow(22) }}</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
