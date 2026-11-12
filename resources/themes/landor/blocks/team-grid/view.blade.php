@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
@endphp

<section class="tp-team-area tp-team-spacing tp-team-spacing-4 fix">
    <div class="container">
        <div class="row tp-justify-center">
            @foreach($items as $item)
                @php
                    $image = Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/team/team-member-1.jpg');
                    $links = array_values(array_filter([
                        ['icon' => 'linkedin', 'url' => preg_match('#^https://#i', (string) ($item['linkedin'] ?? '')) ? $item['linkedin'] : '', 'label' => 'LinkedIn', 'svg' => true],
                        ['icon' => 'instagram', 'url' => preg_match('#^https://#i', (string) ($item['instagram'] ?? '')) ? $item['instagram'] : '', 'label' => 'Instagram', 'svg' => true],
                        ['icon' => 'mail', 'url' => filter_var($item['email'] ?? '', FILTER_VALIDATE_EMAIL) ? 'mailto:'.$item['email'] : '', 'label' => 'E-mail', 'svg' => false],
                        ['icon' => 'phone', 'url' => trim((string) ($item['phone'] ?? '')) !== '' ? Landor::tel($item['phone']) : '', 'label' => __('landor::theme.phone'), 'svg' => false],
                    ], fn (array $link): bool => $link['url'] !== ''));
                @endphp
                <div class="col-lg-4 col-md-6 tp_fade_anim" data-duration=".9" data-delay=".{{ ($loop->index % 3) + 3 }}">
                    <div class="tpexperts br-20 p-relative mb-30 fix">
                        <div class="tpexperts__thumb-wrap tp-flex tp-justify-between mb-55">
                            <button type="button" class="tpexperts__btn z-index-1 team-open" aria-label="{{ __('landor::theme.show_photo') }}"></button>
                            <div class="tpexperts__thumb br-20">
                                <img src="{{ $image }}" alt="{{ $item['name'] ?? '' }}">
                            </div>
                        </div>
                        <div class="tpexperts__content-wrap">
                            <div class="tpexperts__content">
                                <h3 class="tpexperts__title tp-fs-24">{{ $item['name'] ?? '' }}</h3>
                                @if(! empty($item['text']))
                                    <p class="tp-text-black mb-15">{{ Landor::lines($item['text']) }}</p>
                                @endif
                            </div>
                            @if($links)
                                <div class="tpexperts__social">
                                    @foreach($links as $link)
                                        <a href="{{ $link['url'] }}" @if($link['svg']) target="_blank" rel="noopener" @endif aria-label="{{ $link['label'] }}">
                                            {!! $link['svg'] ? Landor::social($link['icon'], 14) : Landor::icon($link['icon'], 15) !!}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="tpexperts__shape">
                            <img src="{{ $image }}" alt="">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
