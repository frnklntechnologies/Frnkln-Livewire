@use('Themes\Consora\Support\Consora')

@php
    $m = is_array($member ?? null) ? $member : ($member?->toArray() ?? []);
    $name = $m['name'] ?? '';
    $email = $m['email'] ?? '';
    $phone = $m['phone'] ?? '';
    $avatar = $m['avatar'] ?? '';
    $initial = mb_strtoupper(mb_substr($name ?: 'M', 0, 1));
@endphp

@extends('website::plugins.members.layout', [
    'title' => __('consora::theme.members.profile_heading'),
    'subtitle' => __('consora::theme.members.profile_subtitle'),
])

@section('member')
    <div class="tp-contact-ptb tp-sec-ptb pt-120 pb-95">
        <div class="container">
            <div class="consora-form-row mb-40">
                <a class="tp-line-anim consora-member-link" href="{{ route('member.account') }}">← {{ __('members::views.portal_profile.back_to_dashboard') }}</a>
                <form method="POST" action="{{ route('member.logout') }}">
                    @csrf
                    <button class="tp-line-anim consora-member-link" type="submit">{{ __('views.shared.sign_out') }}</button>
                </form>
            </div>

            @include('website::plugins.members.partials.feedback')

            <div class="row">
                <div class="col-lg-6">
                    <div class="tp-contact-from mb-30" x-data="{ avatar: @js(old('avatar', $avatar)), name: @js(old('name', $name)), initial: @js($initial) }">
                        <span class="tp-section-sub">{{ __('members::views.portal_profile.personal_data') }}</span>
                        <h3 class="tp-section-title fs-32 mb-30">{{ __('members::views.portal_profile.profile_information') }}</h3>
                        <form method="POST" action="{{ route('member.profile.update') }}" novalidate>
                            @csrf
                            @method('PUT')
                            <div class="consora-member-hello mb-20">
                                <div class="consora-avatar">
                                    <template x-if="avatar"><img :src="avatar" alt="{{ __('views.shared.avatar') }}"></template>
                                    <template x-if="!avatar"><span x-text="name ? name.charAt(0).toUpperCase() : initial">{{ $initial }}</span></template>
                                </div>
                                <div class="tp-contact-input flex-grow-1">
                                    <label class="visually-hidden" for="member-avatar">{{ __('members::views.portal_profile.profile_photo_url') }}</label>
                                    <input id="member-avatar" type="url" name="avatar" x-model="avatar" placeholder="{{ __('members::views.portal_profile.profile_photo_url') }} (https://…)">
                                    @include('website::plugins.members.partials.field-error', ['field' => 'avatar'])
                                </div>
                            </div>
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-name">{{ __('members::views.portal_profile.full_name') }}</label>
                                <input id="member-name" type="text" name="name" x-model="name" placeholder="{{ __('members::views.portal_profile.full_name') }}*" autocomplete="name" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'name'])
                            </div>
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-email">{{ __('members::views.portal_profile.email') }}</label>
                                <input id="member-email" type="email" name="email" value="{{ old('email', $email) }}" placeholder="{{ __('members::views.portal_profile.email') }}*" autocomplete="email" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'email'])
                            </div>
                            <div class="tp-contact-input mb-30">
                                <label class="visually-hidden" for="member-phone">{{ __('members::views.portal_profile.phone_whatsapp') }}</label>
                                <input id="member-phone" type="tel" name="phone" value="{{ old('phone', $phone) }}" placeholder="{{ __('members::views.portal_profile.phone_whatsapp') }}" autocomplete="tel">
                                @include('website::plugins.members.partials.field-error', ['field' => 'phone'])
                            </div>
                            <div class="tp-contact-input-btn">
                                <button class="tp-btn w-100" type="submit">{{ __('members::views.portal_profile.save_changes') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="tp-contact-from mb-30">
                        <span class="tp-section-sub">{{ __('members::views.portal_profile.security_password') }}</span>
                        <h3 class="tp-section-title fs-32 mb-15">{{ __('members::views.portal_profile.change_access_password') }}</h3>
                        <p class="mb-30">{{ __('members::views.portal_profile.for_your_security_enter_your_current') }}</p>
                        <form method="POST" action="{{ route('member.password.update_password') }}" novalidate>
                            @csrf
                            @method('PUT')
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-current-password">{{ __('members::views.portal_profile.current_password') }}</label>
                                <input id="member-current-password" type="password" name="current_password" placeholder="{{ __('members::views.portal_profile.current_password') }}*" autocomplete="current-password" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'current_password'])
                            </div>
                            <div class="tp-contact-input mb-15">
                                <label class="visually-hidden" for="member-new-password">{{ __('members::views.portal_profile.new_password') }}</label>
                                <input id="member-new-password" type="password" name="password" placeholder="{{ __('members::views.portal_profile.new_password') }}* ({{ __('views.shared.at_least_8_characters') }})" autocomplete="new-password" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'password'])
                            </div>
                            <div class="tp-contact-input mb-30">
                                <label class="visually-hidden" for="member-new-password-confirmation">{{ __('members::views.portal_profile.confirm_new_password') }}</label>
                                <input id="member-new-password-confirmation" type="password" name="password_confirmation" placeholder="{{ __('views.shared.repeat_the_new_password') }}*" autocomplete="new-password" required>
                                @include('website::plugins.members.partials.field-error', ['field' => 'password_confirmation'])
                            </div>
                            <div class="tp-contact-input-btn">
                                <button class="tp-btn w-100" type="submit">{{ __('members::views.portal_profile.update_password') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
