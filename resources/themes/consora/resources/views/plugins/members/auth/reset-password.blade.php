@extends('website::plugins.members.layout', [
    'title' => __('members.auth.reset_password_title'),
    'subtitle' => __('members.auth.reset_password_subtitle'),
])

@section('member')
    <div class="tp-contact-ptb tp-sec-ptb pt-135 pb-95">
        <div class="container">
            <div class="row">
                <div class="col-lg-5">
                    @include('website::plugins.members.partials.auth-intro', ['heading' => __('consora::theme.members.reset_heading')])
                </div>
                <div class="col-lg-7">
                    <div class="tp-contact-from mb-30 tp-fade-anim" data-delay=".5" data-fade-from="right">
                        @include('website::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.password.update') }}" novalidate>
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-email">{{ __('members.fields.email') }}</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email', $email ?? '') }}" placeholder="{{ __('members.fields.email') }}*" autocomplete="email" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-password">{{ __('members.fields.new_password') }}</label>
                                <input id="member-password" type="password" name="password" placeholder="{{ __('members.fields.new_password') }}* ({{ __('views.shared.at_least_8_characters') }})" autocomplete="new-password" required autofocus>
                                @include('website::plugins.members.partials.field-error', ['field' => 'password'])
                            </div>
                            <div class="tp-contact-input mb-30">
                                <label class="visually-hidden" for="member-password-confirmation">{{ __('members.fields.password_confirmation') }}</label>
                                <input id="member-password-confirmation" type="password" name="password_confirmation" placeholder="{{ __('views.shared.repeat_the_new_password') }}*" autocomplete="new-password" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'password_confirmation'])
                            </div>
                            <div class="tp-contact-input-btn">
                                <button class="tp-btn w-100" type="submit">{{ __('members.auth.reset_password_button') }}</button>
                            </div>
                            <p class="consora-form-footer">
                                <a class="tp-line-anim" href="{{ route('member.login') }}">{{ __('members.auth.back_to_login') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
