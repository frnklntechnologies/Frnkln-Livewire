@extends('website::plugins.members.layout', [
    'title' => __('members.auth.forgot_password_title'),
    'subtitle' => __('members.auth.forgot_password_subtitle'),
])

@section('member')
    <div class="tp-contact-ptb tp-sec-ptb pt-135 pb-95">
        <div class="container">
            <div class="row">
                <div class="col-lg-5">
                    @include('website::plugins.members.partials.auth-intro', [
                        'heading' => __('consora::theme.members.forgot_heading'),
                        'text' => __('consora::theme.members.reset_help'),
                    ])
                </div>
                <div class="col-lg-7">
                    <div class="tp-contact-from mb-30 tp-fade-anim" data-delay=".5" data-fade-from="right">
                        @include('website::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.password.email') }}" novalidate>
                            @csrf
                            <div class="tp-contact-input mb-30">
                                <label class="visually-hidden" for="member-email">{{ __('members.fields.email') }}</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('members.fields.email') }}*" autocomplete="email" required autofocus>
                                @include('website::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <x-captcha-widget toggle="members.enable_captcha_forgot_password" :default="true" action="member_forgot_password" class="mb-15" />
                            @include('website::plugins.members.partials.field-error', ['field' => 'captcha'])
                            <div class="tp-contact-input-btn">
                                <button class="tp-btn w-100" type="submit">{{ __('members.auth.send_reset_link') }}</button>
                            </div>
                            <p class="consora-form-footer">
                                {{ __('members.auth.remembered_password') }}
                                <a class="tp-line-anim" href="{{ route('member.login') }}">{{ __('members.auth.back_to_login') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
