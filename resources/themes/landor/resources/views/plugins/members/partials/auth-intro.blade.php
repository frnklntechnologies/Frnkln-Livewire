@use('Themes\Landor\Support\Landor')

{{-- Left column of the member auth pages, in the template's contact-section pattern. --}}
@php
    $benefits = [
        ['icon' => 'key', 'title' => __('landor::theme.members.benefit_content'), 'text' => __('landor::theme.members.benefit_content_text')],
        ['icon' => 'users', 'title' => __('landor::theme.members.benefit_profile'), 'text' => __('landor::theme.members.benefit_profile_text')],
        ['icon' => 'shield', 'title' => __('landor::theme.members.benefit_security'), 'text' => __('landor::theme.members.benefit_security_text')],
    ];
@endphp

<div class="tp-contect-heading mb-50 tp_fade_anim" data-delay=".2">
    <span class="tp-section-sub-title mb-12">{{ __('landor::theme.members.area') }}</span>
    <h2 class="tp-section-title">{{ Landor::title($heading) }}</h2>
    @if(! empty($text))
        <p class="mt-20">{{ $text }}</p>
    @endif
</div>
<div class="tp-contect-cta mb-30 tp_fade_anim" data-delay=".3">
    @foreach($benefits as $benefit)
        <div @class(['tp-contect-cta-item tp-flex-center', 'mb-20' => ! $loop->last])>
            <div class="tp-contect-cta-icon">{!! Landor::icon($benefit['icon'], 22) !!}</div>
            <div class="tp-contect-cta-info">
                <h3 class="tp-contect-cta-title margin-0">{{ $benefit['title'] }}</h3>
                <span class="d-inline-block">{{ $benefit['text'] }}</span>
            </div>
        </div>
    @endforeach
</div>
