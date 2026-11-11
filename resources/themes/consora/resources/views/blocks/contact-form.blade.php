@use('Themes\Consora\Support\Consora')

@php
    $formAction = Route::has('contacts.public.submit') ? route('contacts.public.submit') : null;
    $video = trim((string) ($props['video'] ?? ''));
@endphp

<div id="contato" class="tp-cn-contact-ptb tp-cn-contact-bg z-index-1 tp-sec-ptb fix pt-140 pb-110" data-bg-color="#01373D" style="background-color: #01373D;">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-cn-contact-wrap">
                    @if(! empty($props['text']))
                        <div class="tp-cn-contact-text tp-fade-anim">
                            <p>{{ Consora::lines($props['text']) }}</p>
                        </div>
                    @endif
                    @if($video !== '')
                        <div class="tp-cn-contact-video">
                            <video loop muted autoplay playsinline preload="metadata">
                                <source src="{{ Consora::media($video) }}" type="video/mp4">
                            </video>
                        </div>
                    @endif
                    @if(! empty($props['personName']))
                        <div class="tp-cn-contact-user">
                            <span>{{ $props['personName'] }}</span>
                            <p>{{ $props['personRole'] ?? '' }}</p>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-cn-contact-wrapper">
                    <h2 class="tp-cn-contact-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    @if($formAction)
                        <div class="tp-cn-contact-input-box tp-fade-anim" data-fade-from="right">
                            @include('website::blocks.partials.form-feedback')
                            <form action="{{ $formAction }}" method="post">
                                @csrf
                                <input type="text" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                                <div class="row gx-16">
                                    <div class="col-lg-6">
                                        <div class="tp-cn-contact-form-input mb-15">
                                            <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="255" placeholder="{{ __('consora::theme.form.name') }}" aria-label="{{ __('consora::theme.form.name') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="tp-cn-contact-form-input mb-15">
                                            <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" placeholder="{{ __('consora::theme.form.email') }}" aria-label="{{ __('consora::theme.form.email') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="tp-cn-contact-form-input mb-15">
                                            <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" placeholder="{{ __('consora::theme.form.phone') }}" aria-label="{{ __('consora::theme.form.phone') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="tp-cn-contact-form-input mb-15">
                                            <input type="text" name="subject" value="{{ old('subject') }}" required minlength="3" maxlength="255" placeholder="{{ __('consora::theme.form.subject') }}" aria-label="{{ __('consora::theme.form.subject') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="tp-cn-contact-form-input mb-30">
                                            <textarea name="content" required minlength="5" placeholder="{{ __('consora::theme.form.message') }}" aria-label="{{ __('consora::theme.form.message') }}">{{ old('content') }}</textarea>
                                        </div>
                                    </div>
                                    <div class="col-xxl-7">
                                        @if(! empty($props['privacyText']))
                                            <div class="tp-cn-contact-form-text">
                                                <p>{{ $props['privacyText'] }}</p>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-xxl-5">
                                        <div class="tp-cn-contact-form-btn text-xxl-end">
                                            <button class="tp-btn theme-bg-color tp-btn-switch-animation" type="submit">
                                                {{ Consora::buttonInner(($props['buttonText'] ?? '') ?: __('consora::theme.form.submit')) }}
                                            </button>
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
