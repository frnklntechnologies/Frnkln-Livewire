@use('Themes\Landor\Support\Landor')

@php
    $items = array_slice(Landor::items($props['items'] ?? []), 0, 5);
    // Visibility of each floating picture by breakpoint, as in the template.
    $visibility = ['d-none d-lg-block', '', 'd-none d-xl-block', '', 'd-none d-lg-block'];
@endphp

<section class="tp-floting-card-area">
    <div class="container">
        <div class="tp-floting-card-main p-relative">
            <div class="tp-floting-card-content reval-line">
                @if(! empty($props['heading']))
                    <h2 class="tp-floting-card-title mb-45">{{ $props['heading'] }}</h2>
                @endif
                @if(! empty($props['text']))
                    <p class="tp-text-black fw-500 margin-0">{{ Landor::lines($props['text'], 'd-none d-md-inline') }}</p>
                @endif
            </div>
            <div class="tp-floting-card-img">
                @foreach($items as $item)
                    <div class="tp-floting-card-img-item-{{ $loop->iteration }} br-10 p-absolute {{ $visibility[$loop->index] }}">
                        <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/floting/floting-img-'.$loop->iteration.'.jpg') }}" alt="{{ $item['label'] ?? '' }}">
                        @if(! empty($item['label']))
                            <h3 class="tp-floting-card-img-placeholder pt-10">{{ $item['label'] }}</h3>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
