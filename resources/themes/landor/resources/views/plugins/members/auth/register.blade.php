@extends('theme::plugins.members.layout', [
    'title' => __('members.auth.register_title'),
    'subtitle' => __('members.auth.register_subtitle'),
])

@section('member')
    <section class="tp-contect-area tp-contect-spacing-2 fix">
        <div class="container">
            <div class="row">
                <div class="col-lg-5">
                    @include('theme::plugins.members.partials.auth-intro', ['heading' => __('landor::theme.members.register_heading')])
                </div>
                <div class="col-lg-7">
                    <div class="tp-contect-box tp-contect-box-inner mb-30 tp_fade_anim" data-delay=".4" data-fade-from="right">
                        <div class="tp-contect-box-content mb-25">
                            <h3 class="tp-contect-box-title">{{ __('members.auth.register_title') }}</h3>
                        </div>
                        @include('theme::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.register.store') }}" novalidate>
                            @csrf
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-name">{{ __('members::views.auth_register.your_full_name') }} *</label>
                                <input id="member-name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'name'])
                            </div>
                            <div class="row gx-3">
                                <div class="col-md-6">
                                    <div class="tp-contect-box-input mb-10">
                                        <label for="member-email">{{ __('members.fields.email') }} *</label>
                                        <input id="member-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                                        @include('theme::plugins.members.partials.field-error', ['field' => 'email'])
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="tp-contect-box-input mb-10">
                                        <label for="member-phone">{{ __('members.fields.phone') }}</label>
                                        <input id="member-phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                                        @include('theme::plugins.members.partials.field-error', ['field' => 'phone'])
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="tp-contect-box-input mb-10">
                                        <label for="member-password">{{ __('members.fields.password') }} * ({{ __('views.shared.at_least_8_characters') }})</label>
                                        <input id="member-password" type="password" name="password" autocomplete="new-password" required>
                                        @include('theme::plugins.members.partials.field-error', ['field' => 'password'])
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="tp-contect-box-input mb-10">
                                        <label for="member-password-confirmation">{{ __('members::views.auth_register.repeat_the_password') }} *</label>
                                        <input id="member-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                                        @include('theme::plugins.members.partials.field-error', ['field' => 'password_confirmation'])
                                    </div>
                                </div>
                            </div>
                            <x-captcha-widget toggle="members.enable_captcha_register" :default="true" action="member_register" class="mt-10 mb-10" />
                            @include('theme::plugins.members.partials.field-error', ['field' => 'captcha'])
                            <div class="tp-contect-box-input mt-10">
                                <button class="tp-btn-submit" type="submit">{{ __('members.auth.register_button') }}</button>
                            </div>
                            <p class="landor-form-footer">
                                {{ __('members.auth.already_have_account') }}
                                <a href="{{ route('member.login') }}">{{ __('members.auth.login_now') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
