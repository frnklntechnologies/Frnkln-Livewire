@php
    $formId = 'contact-form-' . uniqid();
    $title = $title ?? '';
    $subtitle = $subtitle ?? '';
    $submitText = $submitText ?? __('contacts::contacts.actions.submit');
@endphp

<div class="frnkln-contact-wrapper" style="max-width: 760px; margin: 2rem auto; font-family: inherit;">
    @if(!empty($title) || !empty($subtitle))
        <div style="text-align: center; margin-bottom: 2rem;">
            @if(!empty($title))
                <h2 style="font-size: 1.875rem; font-weight: 700; color: inherit; margin: 0 0 0.5rem 0;">{{ $title }}</h2>
            @endif
            @if(!empty($subtitle))
                <p style="color: #64748b; font-size: 1rem; margin: 0;">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    {{-- Session Flash Feedback --}}
    @if(session('success'))
        <div class="frnkln-contact-alert frnkln-contact-alert-success" style="padding: 1rem 1.25rem; background-color: #ecfdf5; border: 1px solid #10b981; border-radius: 0.5rem; color: #065f46; margin-bottom: 1.5rem; font-size: 0.95rem;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="frnkln-contact-alert frnkln-contact-alert-error" style="padding: 1rem 1.25rem; background-color: #fef2f2; border: 1px solid #ef4444; border-radius: 0.5rem; color: #991b1b; margin-bottom: 1.5rem; font-size: 0.95rem;">
            {{ session('error') }}
        </div>
    @endif

    {{-- Dynamic Async Alert Box --}}
    <div id="{{ $formId }}-alert" hidden style="padding: 1rem 1.25rem; border-radius: 0.5rem; margin-bottom: 1.5rem; font-size: 0.95rem;"></div>

    <form id="{{ $formId }}" method="POST" action="{{ route('contacts.public.submit') }}" class="frnkln-contact-form" style="display: flex; flex-direction: column; gap: 1.25rem;">
        @csrf

        {{-- Anti-Spam Honeypot Field --}}
        <div style="position: absolute !important; left: -9999px !important; width: 1px !important; height: 1px !important; overflow: hidden !important;" aria-hidden="true">
            <label for="{{ $formId }}-hp">{{ __('contacts::views.shortcodes_contact_form.please_leave_this_field_empty') }}</label>
            <input type="text" id="{{ $formId }}-hp" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" />
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            {{-- Nome --}}
            <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                <label for="{{ $formId }}-name" style="font-size: 0.875rem; font-weight: 600; color: inherit;">
                    {{ __('contacts::contacts.fields.name') }} <span style="color: #ef4444;">*</span>
                </label>
                <input
                    type="text"
                    id="{{ $formId }}-name"
                    name="name"
                    required
                    placeholder="{{ __('contacts::contacts.form.name_placeholder') }}"
                    value="{{ old('name') }}"
                    style="width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; background-color: #ffffff; color: #0f172a; font-size: 0.95rem; box-sizing: border-box;" />
                <span class="field-error" data-error-for="name" hidden style="font-size: 0.8rem; color: #ef4444;"></span>
            </div>

            {{-- E-mail --}}
            <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                <label for="{{ $formId }}-email" style="font-size: 0.875rem; font-weight: 600; color: inherit;">
                    {{ __('contacts::contacts.fields.email') }} <span style="color: #ef4444;">*</span>
                </label>
                <input
                    type="email"
                    id="{{ $formId }}-email"
                    name="email"
                    required
                    placeholder="{{ __('contacts::contacts.form.email_placeholder') }}"
                    value="{{ old('email') }}"
                    style="width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; background-color: #ffffff; color: #0f172a; font-size: 0.95rem; box-sizing: border-box;" />
                <span class="field-error" data-error-for="email" hidden style="font-size: 0.8rem; color: #ef4444;"></span>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            {{-- Telefone --}}
            <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                <label for="{{ $formId }}-phone" style="font-size: 0.875rem; font-weight: 600; color: inherit;">
                    {{ __('contacts::contacts.fields.phone') }}
                </label>
                <input
                    type="tel"
                    id="{{ $formId }}-phone"
                    name="phone"
                    placeholder="{{ __('contacts::contacts.form.phone_placeholder') }}"
                    value="{{ old('phone') }}"
                    style="width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; background-color: #ffffff; color: #0f172a; font-size: 0.95rem; box-sizing: border-box;" />
                <span class="field-error" data-error-for="phone" hidden style="font-size: 0.8rem; color: #ef4444;"></span>
            </div>

            {{-- Endereço --}}
            <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                <label for="{{ $formId }}-address" style="font-size: 0.875rem; font-weight: 600; color: inherit;">
                    {{ __('contacts::contacts.fields.address') }}
                </label>
                <input
                    type="text"
                    id="{{ $formId }}-address"
                    name="address"
                    placeholder="{{ __('contacts::contacts.form.address_placeholder') }}"
                    value="{{ old('address') }}"
                    style="width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; background-color: #ffffff; color: #0f172a; font-size: 0.95rem; box-sizing: border-box;" />
                <span class="field-error" data-error-for="address" hidden style="font-size: 0.8rem; color: #ef4444;"></span>
            </div>
        </div>

        {{-- Assunto --}}
        <div style="display: flex; flex-direction: column; gap: 0.375rem;">
            <label for="{{ $formId }}-subject" style="font-size: 0.875rem; font-weight: 600; color: inherit;">
                {{ __('contacts::contacts.fields.subject') }} <span style="color: #ef4444;">*</span>
            </label>
            <input
                type="text"
                id="{{ $formId }}-subject"
                name="subject"
                required
                placeholder="{{ __('contacts::contacts.form.subject_placeholder') }}"
                value="{{ old('subject') }}"
                style="width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; background-color: #ffffff; color: #0f172a; font-size: 0.95rem; box-sizing: border-box;" />
            <span class="field-error" data-error-for="subject" hidden style="font-size: 0.8rem; color: #ef4444;"></span>
        </div>

        {{-- Conteúdo/Mensagem --}}
        <div style="display: flex; flex-direction: column; gap: 0.375rem;">
            <label for="{{ $formId }}-content" style="font-size: 0.875rem; font-weight: 600; color: inherit;">
                {{ __('contacts::contacts.fields.content') }} <span style="color: #ef4444;">*</span>
            </label>
            <textarea
                id="{{ $formId }}-content"
                name="content"
                required
                rows="5"
                placeholder="{{ __('contacts::contacts.form.content_placeholder') }}"
                style="width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; background-color: #ffffff; color: #0f172a; font-size: 0.95rem; resize: vertical; box-sizing: border-box;"
            >{{ old('content') }}</textarea>
            <span class="field-error" data-error-for="content" hidden style="font-size: 0.8rem; color: #ef4444;"></span>
        </div>

        {{-- Botão de Envio --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.5rem; flex-wrap: wrap; gap: 1rem;">
            <span style="font-size: 0.8rem; color: #64748b;">
                {{ __('contacts::contacts.form.required_fields_notice') }}
            </span>
            <button
                type="submit"
                id="{{ $formId }}-submit-btn"
                style="cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem 1.75rem; font-size: 0.95rem; font-weight: 600; border-radius: 0.375rem; background-color: #0f172a; color: #ffffff; border: none; transition: background-color 0.2s; min-width: 150px;"
            >
                <span class="btn-text">{{ $submitText }}</span>
                <span class="btn-spinner" hidden>⏳ {{ __('contacts::contacts.actions.sending') }}</span>
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    var form = document.getElementById('{{ $formId }}');
    if (!form) return;

    var alertBox = document.getElementById('{{ $formId }}-alert');
    var submitBtn = document.getElementById('{{ $formId }}-submit-btn');
    var btnText = submitBtn ? submitBtn.querySelector('.btn-text') : null;
    var btnSpinner = submitBtn ? submitBtn.querySelector('.btn-spinner') : null;

    form.addEventListener('submit', function(e) {
        if (window.fetch && window.FormData) {
            e.preventDefault();

            // Clear previous errors
            var errorSpans = form.querySelectorAll('.field-error');
            for (var i = 0; i < errorSpans.length; i++) {
                errorSpans[i].hidden = true;
                errorSpans[i].textContent = '';
            }
            if (alertBox) {
                alertBox.hidden = true;
                alertBox.textContent = '';
            }

            // Set loading state
            if (submitBtn) submitBtn.disabled = true;
            if (btnText) btnText.hidden = true;
            if (btnSpinner) btnSpinner.hidden = false;

            var formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) {
                return res.json().then(function(data) {
                    return { ok: res.ok, status: res.status, data: data };
                });
            })
            .then(function(result) {
                if (result.ok && result.data.success) {
                    if (alertBox) {
                        alertBox.hidden = false;
                        alertBox.style.backgroundColor = '#ecfdf5';
                        alertBox.style.border = '1px solid #10b981';
                        alertBox.style.color = '#065f46';
                        alertBox.textContent = result.data.message || 'Mensagem enviada com sucesso!';
                    }
                    form.reset();
                } else {
                    var errorMsg = result.data.message || 'Ocorreu um erro ao enviar sua mensagem.';
                    if (result.data.errors) {
                        var firstKey = Object.keys(result.data.errors)[0];
                        if (firstKey && result.data.errors[firstKey][0]) {
                            errorMsg = result.data.errors[firstKey][0];
                        }
                        for (var field in result.data.errors) {
                            var fieldErr = form.querySelector('[data-error-for="' + field + '"]');
                            if (fieldErr) {
                                fieldErr.hidden = false;
                                fieldErr.textContent = result.data.errors[field][0];
                            }
                        }
                    }
                    if (alertBox) {
                        alertBox.hidden = false;
                        alertBox.style.backgroundColor = '#fef2f2';
                        alertBox.style.border = '1px solid #ef4444';
                        alertBox.style.color = '#991b1b';
                        alertBox.textContent = errorMsg;
                    }
                }
            })
            .catch(function() {
                if (alertBox) {
                    alertBox.hidden = false;
                    alertBox.style.backgroundColor = '#fef2f2';
                    alertBox.style.border = '1px solid #ef4444';
                    alertBox.style.color = '#991b1b';
                    alertBox.textContent = 'Erro de conexão. Por favor, tente novamente.';
                }
            })
            .finally(function() {
                if (submitBtn) submitBtn.disabled = false;
                if (btnText) btnText.hidden = false;
                if (btnSpinner) btnSpinner.hidden = true;
            });
        }
    });
})();
</script>
