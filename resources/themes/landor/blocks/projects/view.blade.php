@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
@endphp

<section class="tp-project-area default-margin tp-project-spacing fix">
    <div class="container">
        <div class="row">
            @foreach($items as $item)
                @php($itemUrl = Landor::url($item['url'] ?? '', ''))
                <div class="col-lg-6 tp_fade_anim" data-duration=".9" data-delay=".{{ ($loop->index % 2) + 3 }}">
                    <div class="tpproject mb-60">
                        <div class="tpproject__content tp-flex-center tp-justify-between mb-10">
                            <h2 class="tpproject__title tp-fs-24 margin-0">
                                @if($itemUrl !== '')
                                    <a href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
                                @else
                                    {{ $item['title'] ?? '' }}
                                @endif
                            </h2>
                            @if(! empty($item['year']))
                                <span class="fw-500 d-inline-block">/{{ $item['year'] }}</span>
                            @endif
                        </div>
                        <div class="tpproject__thumb br-20 anim-zoomin-wrap p-relative fix">
                            <img class="anim-zoomin" src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/project/project-thumb.jpg') }}" alt="{{ $item['title'] ?? '' }}">
                            @php($tags = Landor::list($item['tags'] ?? ''))
                            @if($tags)
                                <div class="tp-project-meta tpproject__meta">
                                    @foreach($tags as $tag)
                                        <span>{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
