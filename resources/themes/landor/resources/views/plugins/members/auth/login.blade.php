@extends('theme::plugins.members.layout', [
    'title' => __('members.auth.login_title'),
    'subtitle' => __('members.auth.login_subtitle'),
])

@section('member')
    <section class="tp-contect-area tp-contect-spacing-2 fix">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    @include('theme::plugins.members.partials.auth-intro', ['heading' => __('landor::theme.members.login_heading')])
                </div>
                <div class="col-lg-6">
                    <div class="tp-contect-box tp-contect-box-inner mb-30 tp_fade_anim" data-delay=".4" data-fade-from="right">
                        <div class="tp-contect-box-content mb-25">
                            <h3 class="tp-contect-box-title">{{ __('members.auth.login_title') }}</h3>
                        </div>
                        @include('theme::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.login.store') }}" novalidate>
                            @csrf
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-email">{{ __('members.fields.email') }} *</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <div class="tp-contect-box-input mb-20">
                                <label for="member-password">{{ __('members.fields.password') }} *</label>
                                <input id="member-password" type="password" name="password" autocomplete="current-password" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'password'])
                            </div>
                            <div class="landor-form-row mb-20">
                                <label class="landor-check">
                                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                    <span>{{ __('members.auth.remember_me') }}</span>
                                </label>
                                <a class="landor-link" href="{{ route('member.password.request') }}">{{ __('members.auth.forgot_password_link') }}</a>
                            </div>
                            <x-captcha-widget toggle="members.enable_captcha_login" :default="true" action="member_login" class="mb-15" />
                            @include('theme::plugins.members.partials.field-error', ['field' => 'captcha'])
                            <div class="tp-contect-box-input">
                                <button class="tp-btn-submit" type="submit">{{ __('members.auth.login_button') }}</button>
                            </div>
                            <p class="landor-form-footer">
                                {{ __('members.auth.dont_have_account') }}
                                <a href="{{ route('member.register') }}">{{ __('members.auth.register_free') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
