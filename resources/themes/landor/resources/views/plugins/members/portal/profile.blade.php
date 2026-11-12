@php
    $m = is_array($member ?? null) ? $member : ($member?->toArray() ?? []);
    $name = $m['name'] ?? '';
    $email = $m['email'] ?? '';
    $phone = $m['phone'] ?? '';
    $avatar = $m['avatar'] ?? '';
    $initial = mb_strtoupper(mb_substr($name ?: 'M', 0, 1));
@endphp

@extends('theme::plugins.members.layout', [
    'title' => __('landor::theme.members.profile_heading'),
    'subtitle' => __('landor::theme.members.profile_subtitle'),
])

@section('member')
    <section class="tp-contect-area pt-120 pb-120 fix">
        <div class="container">
            <div class="landor-form-row mb-40">
                <a class="landor-link" href="{{ route('member.account') }}">← {{ __('members::views.portal_profile.back_to_dashboard') }}</a>
                <form method="POST" action="{{ route('member.logout') }}">
                    @csrf
                    <button class="tp-btn-submit landor-btn-inline" type="submit">{{ __('views.shared.sign_out') }}</button>
                </form>
            </div>

            @include('theme::plugins.members.partials.feedback')

            <div class="row">
                <div class="col-lg-6">
                    <div class="tp-contect-box tp-contect-box-inner mb-30" x-data="{ avatar: @js(old('avatar', $avatar)), name: @js(old('name', $name)), initial: @js($initial) }">
                        <div class="tp-contect-box-content mb-25">
                            <span class="d-inline-block landor-contect-tag">{{ __('members::views.portal_profile.personal_data') }}</span>
                            <h3 class="tp-contect-box-title">{{ __('members::views.portal_profile.profile_information') }}</h3>
                        </div>
                        <form method="POST" action="{{ route('member.profile.update') }}" novalidate>
                            @csrf
                            @method('PUT')
                            <div class="landor-member-hello mb-20">
                                <div class="landor-avatar">
                                    <template x-if="avatar"><img :src="avatar" alt="{{ __('views.shared.avatar') }}"></template>
                                    <template x-if="!avatar"><span x-text="name ? name.charAt(0).toUpperCase() : initial">{{ $initial }}</span></template>
                                </div>
                                <div class="tp-contect-box-input flex-grow-1">
                                    <label for="member-avatar">{{ __('members::views.portal_profile.profile_photo_url') }}</label>
                                    <input id="member-avatar" type="url" name="avatar" x-model="avatar" placeholder="https://…">
                                    @include('theme::plugins.members.partials.field-error', ['field' => 'avatar'])
                                </div>
                            </div>
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-name">{{ __('members::views.portal_profile.full_name') }} *</label>
                                <input id="member-name" type="text" name="name" x-model="name" autocomplete="name" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'name'])
                            </div>
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-email">{{ __('members::views.portal_profile.email') }} *</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <div class="tp-contect-box-input mb-20">
                                <label for="member-phone">{{ __('members::views.portal_profile.phone_whatsapp') }}</label>
                                <input id="member-phone" type="tel" name="phone" value="{{ old('phone', $phone) }}" autocomplete="tel">
                                @include('theme::plugins.members.partials.field-error', ['field' => 'phone'])
                            </div>
                            <div class="tp-contect-box-input">
                                <button class="tp-btn-submit" type="submit">{{ __('members::views.portal_profile.save_changes') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="tp-contect-box tp-contect-box-inner mb-30">
                        <div class="tp-contect-box-content mb-25">
                            <span class="d-inline-block landor-contect-tag">{{ __('members::views.portal_profile.security_password') }}</span>
                            <h3 class="tp-contect-box-title">{{ __('members::views.portal_profile.change_access_password') }}</h3>
                            <p class="mt-10">{{ __('members::views.portal_profile.for_your_security_enter_your_current') }}</p>
                        </div>
                        <form method="POST" action="{{ route('member.password.update_password') }}" novalidate>
                            @csrf
                            @method('PUT')
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-current-password">{{ __('members::views.portal_profile.current_password') }} *</label>
                                <input id="member-current-password" type="password" name="current_password" autocomplete="current-password" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'current_password'])
                            </div>
                            <div class="tp-contect-box-input mb-10">
                                <label for="member-new-password">{{ __('members::views.portal_profile.new_password') }} * ({{ __('views.shared.at_least_8_characters') }})</label>
                                <input id="member-new-password" type="password" name="password" autocomplete="new-password" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'password'])
                            </div>
                            <div class="tp-contect-box-input mb-20">
                                <label for="member-new-password-confirmation">{{ __('members::views.portal_profile.confirm_new_password') }} *</label>
                                <input id="member-new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                                @include('theme::plugins.members.partials.field-error', ['field' => 'password_confirmation'])
                            </div>
                            <div class="tp-contect-box-input">
                                <button class="tp-btn-submit" type="submit">{{ __('members::views.portal_profile.update_password') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
