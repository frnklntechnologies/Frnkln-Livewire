@use('Themes\Consora\Support\Consora')

@php
    $members = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-team-ptb tp-team-style pt-135 pb-110">
    <div class="container">
        @if(! empty($props['tag']) || ! empty($props['heading']))
            <div class="row">
                <div class="col-lg-12">
                    <div class="tp-team-heading text-center mb-60">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    </div>
                </div>
            </div>
        @endif
        <div class="row">
            @foreach($members as $member)
                @php
                    $links = array_filter([
                        'linkedin' => ! empty($member['linkedin']) ? Consora::url($member['linkedin']) : null,
                        'mail' => ! empty($member['email']) && filter_var($member['email'], FILTER_VALIDATE_EMAIL) ? 'mailto:'.$member['email'] : null,
                    ]);
                @endphp
                <div class="col-xl-3 col-lg-4 col-sm-6">
                    <div class="tp-cc-team-item mb-30 p-relative">
                        <div class="tp-cc-team-item-thumb">
                            <img class="radius-6" src="{{ Consora::media($member['image'] ?? '', '/vendor/themes/consora/img/finance/team/team-thumb-1.jpg') }}" alt="{{ $member['name'] ?? '' }}">
                            @if($links)
                                <div class="tp-cc-team-social">
                                    <span class="tp-cc-team-social-link" aria-hidden="true">
                                        <svg width="15" height="16" viewBox="0 0 15 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M7.08333 0.0644531L7.08333 15.0645M14.1667 7.98112L0 7.98112" stroke="currentcolor" stroke-width="1.5"></path>
                                        </svg>
                                    </span>
                                    <div class="tp-cc-team-social-icon">
                                        @foreach($links as $network => $href)
                                            <a href="{{ $href }}" @if($network === 'linkedin') target="_blank" rel="noopener" @endif aria-label="{{ $network === 'mail' ? __('consora::blocks.fields.email') : 'LinkedIn' }}">
                                                <span>{!! $network === 'mail' ? Consora::icon('mail', 16) : Consora::social('linkedin', 16) !!}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="tp-cc-team-item-content">
                            <h3 class="tp-cc-team-item-title">{{ $member['name'] ?? '' }}</h3>
                            <p>{{ $member['role'] ?? '' }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
