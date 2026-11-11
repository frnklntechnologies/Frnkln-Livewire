@use('Themes\Consora\Support\Consora')

@if(! empty($props['image']))
    <div class="tp-contact-banner-ptb pb-130">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="tp-contact-banner-thumb tp-fade-anim">
                        <img class="radius-6 w-100" src="{{ Consora::media($props['image']) }}" alt="{{ $props['alt'] ?? '' }}">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
