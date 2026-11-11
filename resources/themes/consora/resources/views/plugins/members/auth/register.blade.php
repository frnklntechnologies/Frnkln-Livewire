@extends('website::plugins.members.layout', [
    'title' => __('members.auth.register_title'),
    'subtitle' => __('members.auth.register_subtitle'),
])

@section('member')
    <div class="tp-contact-ptb tp-sec-ptb pt-135 pb-95">
        <div class="container">
            <div class="row">
                <div class="col-lg-5">
                    @include('website::plugins.members.partials.auth-intro', ['heading' => __('consora::theme.members.register_heading')])
                </div>
                <div class="col-lg-7">
                    <div class="tp-contact-from mb-30 tp-fade-anim" data-delay=".5" data-fade-from="right">
                        @include('website::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.register.store') }}" novalidate>
                            @csrf
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-name">{{ __('members.fields.name') }}</label>
                                <input id="member-name" type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('members::views.auth_register.your_full_name') }}*" autocomplete="name" required autofocus>
                                @include('website::plugins.members.partials.field-error', ['field' => 'name'])
                            </div>
                            <div class="row gx-3">
                                <div class="col-md-6">
                                    <div class="tp-contact-input mb-15">
                                        <label class="visually-hidden" for="member-email">{{ __('members.fields.email') }}</label>
                                        <input id="member-email" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('members.fields.email') }}*" autocomplete="email" required>
                                        @include('website::plugins.members.partials.field-error', ['field' => 'email'])
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="tp-contact-input mb-15">
                                        <label class="visually-hidden" for="member-phone">{{ __('members.fields.phone') }}</label>
                                        <input id="member-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="{{ __('members.fields.phone') }}" autocomplete="tel">
                                        @include('website::plugins.members.partials.field-error', ['field' => 'phone'])
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="tp-contact-input mb-15">
                                        <label class="visually-hidden" for="member-password">{{ __('members.fields.password') }}</label>
                                        <input id="member-password" type="password" name="password" placeholder="{{ __('members.fields.password') }}* ({{ __('views.shared.at_least_8_characters') }})" autocomplete="new-password" required>
                                        @include('website::plugins.members.partials.field-error', ['field' => 'password'])
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="tp-contact-input mb-15">
                                        <label class="visually-hidden" for="member-password-confirmation">{{ __('members.fields.password_confirmation') }}</label>
                                        <input id="member-password-confirmation" type="password" name="password_confirmation" placeholder="{{ __('members::views.auth_register.repeat_the_password') }}*" autocomplete="new-password" required>
                                        @include('website::plugins.members.partials.field-error', ['field' => 'password_confirmation'])
                                    </div>
                                </div>
                            </div>
                            <x-captcha-widget toggle="members.enable_captcha_register" :default="true" action="member_register" class="mt-15" />
                            @include('website::plugins.members.partials.field-error', ['field' => 'captcha'])
                            <div class="tp-contact-input-btn mt-15">
                                <button class="tp-btn w-100" type="submit">{{ __('members.auth.register_button') }}</button>
                            </div>
                            <p class="consora-form-footer">
                                {{ __('members.auth.already_have_account') }}
                                <a class="tp-line-anim" href="{{ route('member.login') }}">{{ __('members.auth.login_now') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
