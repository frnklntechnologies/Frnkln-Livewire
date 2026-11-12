@use('Themes\Landor\Support\Landor')

@php
    $formAction = Route::has('contacts.public.submit') ? route('contacts.public.submit') : null;
    $background = Landor::background($props['image'] ?? '', '/vendor/themes/landor/img/hero/hero-gallery-3.jpg');
    $subjects = Landor::list($props['subjects'] ?? '');
@endphp

<section id="contato" class="tp-contect-area mb-30">
    <div class="container-wide">
        <div class="tp-contect-spacing br-20 tp-linear-bg-3 jarallax p-relative fix" data-background="{{ $background }}" style="background-image: url('{{ $background }}');">
            <div class="tp-contect-shape p-absolute d-none d-md-block">
                <img src="{{ Landor::asset('img/contect/contect-shape.png') }}" alt="">
            </div>
            <div class="container">
                <div class="tp-contect-main tp-bg-secoundery br-20 pt-70 pb-70 p-relative fix">
                    <div class="tp-contect-shape-inner p-absolute">
                        <img src="{{ Landor::asset('img/contect/contect-shape-2.png') }}" alt="">
                    </div>
                    <div class="row tp-justify-center z-index-1">
                        <div class="col-xl-8 col-lg-10 col-md-10">
                            <div class="tp-section-title-wrap tp-contect-heading tp-text-center mb-65">
                                @if(! empty($props['tag']))
                                    <span class="tp-section-sub-title mb-12">{{ $props['tag'] }}</span>
                                @endif
                                <h2 class="tp-section-title">{{ Landor::title($props['heading'] ?? '') }}</h2>
                            </div>
                            @if($formAction)
                                <div class="tp-contect">
                                    @include('theme::partials.form-feedback')
                                    <form action="{{ $formAction }}" method="post">
                                        @csrf
                                        <input type="text" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                                        <div class="row gx-20">
                                            <div class="col-lg-6">
                                                <div class="tp-contect-input mb-20">
                                                    <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="255" placeholder="{{ __('landor::theme.form.name') }}" aria-label="{{ __('landor::theme.form.name') }}" autocomplete="name">
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="tp-contect-input mb-20">
                                                    <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" placeholder="{{ __('landor::theme.form.email') }}" aria-label="{{ __('landor::theme.form.email') }}" autocomplete="email">
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="tp-contect-input mb-20">
                                                    <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" placeholder="{{ __('landor::theme.form.phone') }}" aria-label="{{ __('landor::theme.form.phone') }}" autocomplete="tel">
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="tp-contect-input mb-20">
                                                    @if($subjects)
                                                        <select name="subject" required aria-label="{{ __('landor::theme.form.subject') }}">
                                                            @foreach($subjects as $subject)
                                                                <option value="{{ $subject }}" @selected(old('subject') === $subject)>{{ $subject }}</option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        <input type="text" name="subject" value="{{ old('subject') }}" required minlength="3" maxlength="255" placeholder="{{ __('landor::theme.form.subject') }}" aria-label="{{ __('landor::theme.form.subject') }}">
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="tp-contect-input">
                                                    <textarea name="content" required minlength="5" placeholder="{{ __('landor::theme.form.message_placeholder') }}" aria-label="{{ __('landor::theme.form.message') }}">{{ old('content') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row tp-align-center pt-25">
                                            <div class="col-md-6">
                                                <div class="tp-contect-input">
                                                    @if(! empty($props['note']))
                                                        <p class="margin-0 tp-text-black">{{ Landor::lines($props['note']) }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="tp-contect-input tp-flex tp-justify-end">
                                                    <button class="tp-btn tp-btn-black" type="submit">{{ Landor::buttonInner(($props['buttonText'] ?? '') ?: __('landor::theme.form.submit')) }}</button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
