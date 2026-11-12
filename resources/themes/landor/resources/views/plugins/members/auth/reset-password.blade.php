@extends('theme::plugins.members.layout', [
    'title' => __('members.auth.reset_password_title'),
    'subtitle' => __('members.auth.reset_password_subtitle'),
])

@section('member')
    <section class="tp-contect-area tp-contect-spacing-2 fix">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    @include('theme::plugins.members.partials.auth-intro', ['heading' => __('landor::theme.members.reset_heading')])
                </div>
                <div class="col-lg-6">
                    <div class="tp-contect-box tp-contect-box-inner mb-30 tp_fade_anim" data-delay=".4" data-fade-from="right">
                        <div class="tp-contect-box-content mb-25">
                            <h3 class="tp-contect-box-title">{{ __('members.auth.reset_password_title') }}</h3>
                        </div>
                        @include('theme::plugins.members.partials.feedback')
                        <form method="POST" action="{{ route('member.password.update') }}" novalidate>
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-email">{{ __('members.fields.email') }} *</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email', $email ?? '') }}" autocomplete="email" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-password">{{ __('members.fields.new_password') }} * ({{ __('views.shared.at_least_8_characters') }})</label>
                                <input id="member-password" type="password" name="password" autocomplete="new-password" required autofocus>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'password'])
                            </div>
                            <div class="tp-contect-box-input mb-20">
                                <label for="member-password-confirmation">{{ __('views.shared.repeat_the_new_password') }} *</label>
                                <input id="member-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'password_confirmation'])
                            </div>
                            <div class="tp-contect-box-input">
                                <button class="tp-btn-submit" type="submit">{{ __('members.auth.reset_password_button') }}</button>
                            </div>
                            <p class="landor-form-footer">
                                <a href="{{ route('member.login') }}">{{ __('members.auth.back_to_login') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
