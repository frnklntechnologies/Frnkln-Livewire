@extends('theme::plugins.members.layout', [
    'title' => __('members.auth.forgot_password_title'),
    'subtitle' => __('members.auth.forgot_password_subtitle'),
])

@section('member')
    <section class="tp-contect-area tp-contect-spacing-2 fix">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    @include('theme::plugins.members.partials.auth-intro', [
                        'heading' => __('landor::theme.members.forgot_heading'),
                        'text' => __('landor::theme.members.reset_help'),
                    ])
                </div>
                <div class="col-lg-6">
                    <div class="tp-contect-box tp-contect-box-inner mb-30 tp_fade_anim" data-delay=".4" data-fade-from="right">
                        <div class="tp-contect-box-content mb-25">
                            <h3 class="tp-contect-box-title">{{ __('members.auth.forgot_password_title') }}</h3>
                        </div>
                        @include('theme::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.password.email') }}" novalidate>
                            @csrf
                            <div class="tp-contect-box-input mb-20">
                                <label for="member-email">{{ __('members.fields.email') }} *</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <x-captcha-widget toggle="members.enable_captcha_forgot_password" :default="true" action="member_forgot_password" class="mb-15" />
                            @include('theme::plugins.members.partials.field-error', ['field' => 'captcha'])
                            <div class="tp-contect-box-input">
                                <button class="tp-btn-submit" type="submit">{{ __('members.auth.send_reset_link') }}</button>
                            </div>
                            <p class="landor-form-footer">
                                {{ __('members.auth.remembered_password') }}
                                <a href="{{ route('member.login') }}">{{ __('members.auth.back_to_login') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
