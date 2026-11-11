@use('Themes\Consora\Support\Consora')

@php
    $m = is_array($member ?? null) ? $member : ($member?->toArray() ?? []);
    $name = $m['name'] ?? '';
    $email = $m['email'] ?? '';
    $avatar = $m['avatar'] ?? null;
    $createdAt = ! empty($m['created_at']) ? \Carbon\Carbon::parse($m['created_at'])->translatedFormat('d \d\e F \d\e Y') : '—';
    $lastLoginAt = ! empty($m['last_login_at']) ? \Carbon\Carbon::parse($m['last_login_at'])->translatedFormat('d/m/Y H:i') : '—';
    $lastLoginIp = $m['last_login_ip'] ?? null;

    $facts = [
        ['icon' => 'badge-check', 'title' => __('members::views.portal_dashboard.regular_active'), 'label' => __('members::views.portal_dashboard.account_status'), 'text' => __('members::views.portal_dashboard.full_access_to_exclusive_content_and')],
        ['icon' => 'clock', 'title' => $createdAt, 'label' => __('members::views.portal_dashboard.member_since'), 'text' => __('members::views.portal_dashboard.account_registered_and_verified_on_the')],
        ['icon' => 'shield', 'title' => $lastLoginAt, 'label' => __('members::views.portal_dashboard.last_access'), 'text' => $lastLoginIp ? "IP: {$lastLoginIp}" : __('members::views.portal_dashboard.last_access')],
    ];
    $shortcuts = [
        ['icon' => 'users', 'title' => __('members::views.portal_dashboard.manage_profile_and_data'), 'text' => __('members::views.portal_dashboard.keep_your_contact_details_and_photo'), 'link' => __('members::views.portal_dashboard.access_profile_settings'), 'url' => route('member.profile')],
        ['icon' => 'document', 'title' => __('members::views.portal_dashboard.articles_and_analysis'), 'text' => __('members::views.portal_dashboard.access_exclusive_posts_market_insights_a'), 'link' => __('members::views.portal_dashboard.explore_latest_insights'), 'url' => url('/blog')],
    ];
@endphp

@extends('website::plugins.members.layout', [
    'title' => __('consora::theme.members.account_heading'),
    'subtitle' => $email,
])

@section('member')
    <div class="tp-about-ptb tp-sec-ptb pt-120 pb-60">
        <div class="container">
            @include('website::plugins.members.partials.feedback')
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="consora-member-hello mb-30">
                        <div class="consora-avatar">
                            @if($avatar)
                                <img src="{{ Consora::media($avatar) }}" alt="{{ $name }}">
                            @else
                                <span>{{ mb_strtoupper(mb_substr($name ?: 'M', 0, 1)) }}</span>
                            @endif
                        </div>
                        <div>
                            <span class="tp-section-sub">{{ __('members::views.portal_dashboard.active_member') }}</span>
                            <h2 class="tp-section-title">{{ __('consora::theme.members.hello', ['name' => $name]) }}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="consora-member-actions mb-30">
                        <a class="tp-btn tp-btn-switch-animation" href="{{ route('member.profile') }}">
                            {{ Consora::buttonInner(__('members::views.portal_dashboard.edit_profile')) }}
                        </a>
                        <form method="POST" action="{{ route('member.logout') }}">
                            @csrf
                            <button class="tp-btn tp-btn-border tp-btn-switch-animation" type="submit">
                                {{ Consora::buttonInner(__('views.shared.sign_out')) }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tp-about-vision-ptb pt-80 pb-50" data-bg-color="#F7F7F5" style="background-color: #F7F7F5;">
        <div class="container">
            <div class="row">
                @foreach($facts as $fact)
                    <div class="col-lg-4">
                        <div class="tp-about-vision-item consora-vision-stacked mb-30 tp-fade-anim" @if(! $loop->first) data-delay=".{{ 3 + $loop->index * 2 }}" @endif>
                            <div class="tp-about-vision-item-icon">
                                <span>{!! Consora::icon($fact['icon'], 30) !!}</span>
                            </div>
                            <div class="tp-about-vision-item-content">
                                <span class="tp-section-sub">{{ $fact['label'] }}</span>
                                <h4 class="tp-about-vision-item-title">{{ $fact['title'] }}</h4>
                                <p>{{ $fact['text'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="tp-cn-feature-ptb tp-sec-ptb pt-120 pb-90">
        <div class="container">
            <div class="row">
                @foreach($shortcuts as $shortcut)
                    <div class="col-lg-6">
                        <div class="tp-cn-feature-item p-relative mb-30 tp-fade-anim" @if(! $loop->first) data-delay=".5" @endif>
                            <div class="tp-cn-feature-item-shape" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="85" height="85" viewBox="0 0 85 85" fill="none">
                                    <path d="M45 0H85V40H45V0Z" fill="white" />
                                    <path d="M15 40H45V70H15V40Z" fill="white" />
                                    <path d="M0 70H15V85H0V70Z" fill="white" />
                                </svg>
                            </div>
                            <div class="tp-cn-feature-item-icon mb-40">
                                <span>{!! Consora::icon($shortcut['icon']) !!}</span>
                            </div>
                            <div class="tp-cn-feature-item-content">
                                <h3 class="tp-cn-feature-item-title">
                                    <a class="tp-line-anim" href="{{ $shortcut['url'] }}">{{ $shortcut['title'] }}</a>
                                </h3>
                                <p>{{ $shortcut['text'] }}</p>
                                <a class="tp-line-anim consora-member-link" href="{{ $shortcut['url'] }}">{{ $shortcut['link'] }} →</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
