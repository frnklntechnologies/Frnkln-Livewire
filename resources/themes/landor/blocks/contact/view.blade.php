@use('Themes\Landor\Support\Landor')

@php
    $theme = app(\App\Services\ThemeContextService::class)->getThemeSettingsMap();
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $email = trim((string) ($theme['contact_email'] ?? ''));
    $chatUrl = Landor::url($props['chatUrl'] ?? '', '');
    $offices = Landor::items($props['offices'] ?? []);
    $tabsId = Landor::uid('offices', $props);
    $address = trim((string) ($props['mapAddress'] ?? '')) ?: trim((string) ($theme['contact_address'] ?? ''));
    $mapUrl = $address !== '' ? 'https://www.google.com/maps?q='.urlencode($address).'&output=embed' : null;
    $formAction = Route::has('contacts.public.submit') ? route('contacts.public.submit') : null;
    $ctaItems = array_values(array_filter([
        ['icon' => 'phone', 'label' => $props['phoneLabel'] ?? '', 'text' => $phone, 'url' => $phone !== '' ? Landor::tel($phone) : ''],
        ['icon' => 'mail', 'label' => $props['emailLabel'] ?? '', 'text' => $email, 'url' => $email !== '' ? 'mailto:'.$email : ''],
        ['icon' => 'chat', 'label' => '', 'text' => $props['chatText'] ?? '', 'url' => $chatUrl],
    ], fn (array $item): bool => trim((string) $item['text']) !== '' && $item['url'] !== ''));
@endphp

<section class="tp-contect-area tp-contect-spacing-2 fix">
    <div class="container">
        <div class="tp-contect-nav">
            <div class="tp-contect-top mb-30">
                <div class="row">
                    <div class="col-lg-9 col-md-8 tp_fade_anim" data-delay=".2">
                        <div class="tp-contect-heading mb-70">
                            @if(! empty($props['tag']))
                                <span class="tp-section-sub-title mb-12">{{ $props['tag'] }}</span>
                            @endif
                            <h2 class="tp-section-title">{{ Landor::title($props['heading'] ?? '') }}</h2>
                        </div>
                        @if(count($offices) > 1)
                            <div class="tp-contect-tabs-main">
                                <ul class="nav tp-project-gallery-tabs tp-contect-tabs" role="tablist">
                                    @foreach($offices as $office)
                                        <li class="nav-item" role="presentation">
                                            <button @class(['nav-link', 'active' => $loop->first]) id="{{ $tabsId }}-{{ $loop->iteration }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $tabsId }}-{{ $loop->iteration }}" type="button" role="tab" aria-controls="{{ $tabsId }}-{{ $loop->iteration }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $office['name'] ?? '' }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                    @if($ctaItems)
                        <div class="col-lg-3 col-md-4 tp_fade_anim" data-delay=".3">
                            <div class="tp-contect-cta">
                                @foreach($ctaItems as $item)
                                    <div @class(['tp-contect-cta-item tp-flex-center', 'mb-20' => ! $loop->last])>
                                        <div class="tp-contect-cta-icon">{!! Landor::icon($item['icon'], 22) !!}</div>
                                        <div class="tp-contect-cta-info">
                                            @if(trim((string) $item['label']) !== '')
                                                <span class="fw-500 d-inline-block lh-1">{{ $item['label'] }}</span>
                                            @endif
                                            <h3 class="tp-contect-cta-title margin-0"><a href="{{ $item['url'] }}" @if($item['icon'] === 'chat') target="_blank" rel="noopener" @endif>{{ $item['text'] }}</a></h3>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            @if($offices)
                <div class="tab-content tp_fade_anim" data-delay=".4">
                    @foreach($offices as $office)
                        @php($officeBackground = Landor::background($office['image'] ?? '', '/vendor/themes/landor/img/hero/hero-gallery-1.jpg'))
                        <div @class(['tab-pane fade', 'show active' => $loop->first]) id="{{ $tabsId }}-{{ $loop->iteration }}" role="tabpanel" aria-labelledby="{{ $tabsId }}-{{ $loop->iteration }}-tab" tabindex="0">
                            <div class="tp-contect-slider">
                                <div class="tp-contect-slider-item tp-bg br-20 fix tp-linear-bg-7" data-background="{{ $officeBackground }}" style="background-image: url('{{ $officeBackground }}');">
                                    <div class="row tp-justify-end tp-contect-slider-main">
                                        <div class="col-xl-4 col-lg-5 col-md-6">
                                            <div class="tp-contect-slider-info-wrap pb-60">
                                                <div class="tp-contect-slider-info mb-15">
                                                    <h3 class="tp-contect-slider-title tp-text-white">{{ Landor::lines($office['address'] ?? '') }}</h3>
                                                    @if(! empty($office['hours']))
                                                        <p>{{ $office['hours'] }}</p>
                                                    @endif
                                                </div>
                                                @if(filter_var($office['email'] ?? '', FILTER_VALIDATE_EMAIL))
                                                    <div class="tp-contect-slider-mail">
                                                        <a href="mailto:{{ $office['email'] }}">{{ $office['email'] }}</a>
                                                        <a href="mailto:{{ $office['email'] }}" aria-label="{{ $office['email'] }}">{{ Landor::arrow(14) }}</a>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="tp-contect-map-main">
            <div class="row">
                <div class="col-lg-6">
                    <div class="tp-contect-map-wrap mr-80">
                        @if(! empty($props['mapHeading']))
                            <h2 class="tp-section-title">{{ Landor::title($props['mapHeading']) }}</h2>
                        @endif
                        @if($mapUrl)
                            <div class="tp-contect-map pt-50">
                                <iframe src="{{ $mapUrl }}" width="600" height="450" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ $address }}"></iframe>
                            </div>
                        @endif
                    </div>
                </div>
                @if($formAction)
                    <div class="col-lg-6">
                        <div class="tp-contect-box tp-contect-box-inner mt-10">
                            <div class="tp-contect-box-content mb-25">
                                @if(! empty($props['formTag']))
                                    <span class="d-inline-block landor-contect-tag">{{ $props['formTag'] }}</span>
                                @endif
                                <h3 class="tp-contect-box-title">{{ $props['formHeading'] ?? '' }}</h3>
                            </div>
                            @include('theme::partials.form-feedback')
                            <form action="{{ $formAction }}" method="post">
                                @csrf
                                <input type="text" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                                <input type="hidden" name="subject" value="{{ old('subject', __('landor::theme.form.default_subject')) }}">
                                <div class="tp-contect-box-input mb-10">
                                    <label for="contact-name">{{ __('landor::theme.form.name') }}</label>
                                    <input id="contact-name" type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="255" autocomplete="name">
                                </div>
                                <div class="tp-contect-box-input mb-10">
                                    <label for="contact-email">{{ __('landor::theme.form.email') }}</label>
                                    <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
                                </div>
                                <div class="tp-contect-box-input mb-10">
                                    <label for="contact-phone">{{ __('landor::theme.form.phone') }}</label>
                                    <input id="contact-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" autocomplete="tel">
                                </div>
                                <div class="tp-contect-box-input mb-20">
                                    <label for="contact-message">{{ __('landor::theme.form.message') }}</label>
                                    <textarea id="contact-message" name="content" required minlength="5">{{ old('content') }}</textarea>
                                </div>
                                <div class="tp-contect-box-input mb-10">
                                    <button class="tp-btn-submit" type="submit">{{ ($props['buttonText'] ?? '') ?: __('landor::theme.form.submit') }}</button>
                                </div>
                                @if(! empty($props['privacyText']))
                                    <div class="tp-contect-box-input tp-text-center">
                                        <p class="margin-0">{{ $props['privacyText'] }}</p>
                                    </div>
                                @endif
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
