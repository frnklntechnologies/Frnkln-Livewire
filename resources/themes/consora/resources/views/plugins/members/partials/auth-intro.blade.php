@use('Themes\Consora\Support\Consora')

{{-- Left column of the member auth pages, in the template's contact-section pattern. --}}
@php
    $benefits = [
        ['icon' => 'lightbulb', 'title' => __('consora::theme.members.benefit_content'), 'text' => __('consora::theme.members.benefit_content_text')],
        ['icon' => 'users', 'title' => __('consora::theme.members.benefit_profile'), 'text' => __('consora::theme.members.benefit_profile_text')],
        ['icon' => 'shield', 'title' => __('consora::theme.members.benefit_security'), 'text' => __('consora::theme.members.benefit_security_text')],
    ];
@endphp

<div class="tp-contact-wrapper mb-30">
    <div class="tp-contact-heading mb-60">
        <span class="tp-section-sub tp-fade-anim">{{ __('consora::theme.members.area') }}</span>
        <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($heading) }}</h2>
        @if(! empty($text))
            <p class="mt-20">{{ $text }}</p>
        @endif
    </div>
    <div class="tp-contact-info tp-fade-anim" data-delay=".5">
        @foreach($benefits as $benefit)
            <div @class(['tp-contact-info-item', 'mb-30' => ! $loop->last])>
                <div class="tp-contact-info-icon">
                    <span>{!! Consora::icon($benefit['icon'], 22) !!}</span>
                </div>
                <div class="tp-contact-info-content">
                    <h3 class="tp-contact-info-title">{{ $benefit['title'] }}</h3>
                    <p>{{ $benefit['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
