@extends('website::plugins.members.layout', [
    'title' => __('members.auth.login_title'),
    'subtitle' => __('members.auth.login_subtitle'),
])

@section('member')
    <div class="tp-contact-ptb tp-sec-ptb pt-135 pb-95">
        <div class="container">
            <div class="row">
                <div class="col-lg-5">
                    @include('website::plugins.members.partials.auth-intro', ['heading' => __('consora::theme.members.login_heading')])
                </div>
                <div class="col-lg-7">
                    <div class="tp-contact-from mb-30 tp-fade-anim" data-delay=".5" data-fade-from="right">
                        @include('website::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.login.store') }}" novalidate>
                            @csrf
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-email">{{ __('members.fields.email') }}</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('members.fields.email') }}*" autocomplete="email" required autofocus>
                                @include('website::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-password">{{ __('members.fields.password') }}</label>
                                <input id="member-password" type="password" name="password" placeholder="{{ __('members.fields.password') }}*" autocomplete="current-password" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'password'])
                            </div>
                            <div class="consora-form-row mb-30">
                                <label class="consora-check">
                                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                    <span>{{ __('members.auth.remember_me') }}</span>
                                </label>
                                <a class="tp-line-anim" href="{{ route('member.password.request') }}">{{ __('members.auth.forgot_password_link') }}</a>
                            </div>
                            <x-captcha-widget toggle="members.enable_captcha_login" :default="true" action="member_login" class="mb-15" />
                            @include('website::plugins.members.partials.field-error', ['field' => 'captcha'])
                            <div class="tp-contact-input-btn">
                                <button class="tp-btn w-100" type="submit">{{ __('members.auth.login_button') }}</button>
                            </div>
                            <p class="consora-form-footer">
                                {{ __('members.auth.dont_have_account') }}
                                <a class="tp-line-anim" href="{{ route('member.register') }}">{{ __('members.auth.register_free') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
