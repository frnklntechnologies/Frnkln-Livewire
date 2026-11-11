@use('Themes\Consora\Support\Consora')

@php
    $formAction = Route::has('contacts.public.submit') ? route('contacts.public.submit') : null;
    $channels = array_values(array_filter([
        ! empty($props['phone']) ? ['icon' => 'phone', 'label' => $props['phoneLabel'] ?? '', 'text' => $props['phone'], 'href' => Consora::tel($props['phone'])] : null,
        ! empty($props['email']) ? ['icon' => 'mail', 'label' => $props['emailLabel'] ?? '', 'text' => $props['email'], 'href' => 'mailto:'.$props['email']] : null,
        ! empty($props['chatUrl']) ? ['icon' => 'chat', 'label' => '', 'text' => ($props['chatLabel'] ?? '') ?: $props['chatUrl'], 'href' => Consora::url($props['chatUrl'])] : null,
    ]));
@endphp

<div id="formulario" class="tp-contact-ptb tp-sec-ptb pt-135 pb-95">
    <div class="container">
        <div class="row">
            <div class="col-lg-5">
                <div class="tp-contact-wrapper mb-30">
                    <div class="tp-contact-heading mb-60">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    </div>
                    @if($channels !== [])
                        <div class="tp-contact-info tp-fade-anim" data-delay=".5">
                            @foreach($channels as $channel)
                                <div @class(['tp-contact-info-item', 'mb-30' => ! $loop->last])>
                                    <div class="tp-contact-info-icon">
                                        <span>{!! Consora::icon($channel['icon'], 22) !!}</span>
                                    </div>
                                    <div class="tp-contact-info-content">
                                        @if($channel['label'] !== '')
                                            <h3 class="tp-contact-info-title">{{ $channel['label'] }}</h3>
                                        @endif
                                        <p><a class="tp-line-anim" href="{{ $channel['href'] }}" @if($channel['icon'] === 'chat') target="_blank" rel="noopener" @endif>{{ $channel['text'] }}</a></p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            @if($formAction)
                <div class="col-lg-7">
                    <div class="tp-contact-from mb-30 tp-fade-anim" data-delay=".5" data-fade-from="right">
                        @include('website::blocks.partials.form-feedback')
                        <form action="{{ $formAction }}" method="post">
                            @csrf
                            <input type="text" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                            <div class="row">
                                <div class="col-12">
                                    <div class="tp-contact-input mb-15">
                                        <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="255" placeholder="{{ __('consora::theme.form.name') }}" aria-label="{{ __('consora::theme.form.name') }}">
                                    </div>
                                    <div class="tp-contact-input mb-15">
                                        <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" placeholder="{{ __('consora::theme.form.email') }}" aria-label="{{ __('consora::theme.form.email') }}">
                                    </div>
                                    <div class="tp-contact-input mb-15">
                                        <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" placeholder="{{ __('consora::theme.form.phone') }}" aria-label="{{ __('consora::theme.form.phone') }}">
                                    </div>
                                    <div class="tp-contact-input mb-15">
                                        <input type="text" name="subject" value="{{ old('subject') }}" required minlength="3" maxlength="255" placeholder="{{ __('consora::theme.form.subject') }}" aria-label="{{ __('consora::theme.form.subject') }}">
                                    </div>
                                    <div class="tp-contact-input mb-15">
                                        <textarea name="content" required minlength="5" placeholder="{{ __('consora::theme.form.message') }}" aria-label="{{ __('consora::theme.form.message') }}">{{ old('content') }}</textarea>
                                    </div>
                                    <div class="tp-contact-input-btn">
                                        <button class="tp-btn w-100" type="submit">{{ __('consora::theme.form.submit') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
