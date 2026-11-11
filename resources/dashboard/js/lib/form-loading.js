/**
 * Global form submit loading indicator for buttons.
 * Automatically adds a spinner and contextual loading text ("Salvando...", "Criando...", etc.)
 * to all submit buttons upon form submission.
 */

/**
 * @param {HTMLElement} btn
 * @returns {string}
 */
function getLoadingText(btn) {
    const customText = btn.getAttribute('data-loading-text');
    if (customText && customText.trim()) {
        return customText.trim();
    }

    const text = (btn.textContent || '').trim();

    if (/salvar|save/i.test(text)) return 'Salvando...';
    if (/criar|create/i.test(text)) return 'Criando...';
    if (/cadastrar/i.test(text)) return 'Cadastrando...';
    if (/atualizar|update/i.test(text)) return 'Atualizando...';
    if (/excluir|deletar|remover|delete/i.test(text)) return 'Excluindo...';
    if (/enviar|send/i.test(text)) return 'Enviando...';
    if (/entrar|login/i.test(text)) return 'Entrando...';
    if (/registrar/i.test(text)) return 'Registrando...';
    if (/processar|process/i.test(text)) return 'Processando...';
    if (/publicar|publish/i.test(text)) return 'Publicando...';
    if (/inserir|insert/i.test(text)) return 'Inserindo...';
    if (/importar|import/i.test(text)) return 'Importando...';
    if (/exportar|export/i.test(text)) return 'Exportando...';
    if (/confirmar|confirm/i.test(text)) return 'Confirmando...';

    return 'Carregando...';
}

/**
 * @param {HTMLElement} btn
 * @param {string} [customText]
 */
export function setButtonLoading(btn, customText) {
    if (!btn || btn.getAttribute('data-is-loading') === 'true') {
        return;
    }

    // Skip if button has Alpine binding for loading
    if (btn.hasAttribute(':loading') || btn.hasAttribute('x-bind:loading')) {
        return;
    }

    const loadingText = customText || getLoadingText(btn);

    // Save original state
    btn.dataset.originalHtml = btn.innerHTML;
    btn.dataset.isLoading = 'true';

    // Preserve button width so layout does not jitter
    const currentWidth = btn.getBoundingClientRect().width;
    if (currentWidth > 0 && !btn.style.minWidth) {
        btn.style.minWidth = `${Math.ceil(currentWidth)}px`;
    }

    // Prevent double submissions while still allowing browser to submit form
    btn.classList.add('pointer-events-none', 'opacity-85');
    btn.setAttribute('aria-busy', 'true');

    // Render animated spinner and loading text
    btn.innerHTML = `
        <svg class="h-4 w-4 mr-2 animate-spin shrink-0 inline-block text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="truncate">${loadingText}</span>
    `;
}

/**
 * @param {HTMLElement} btn
 */
export function resetButtonLoading(btn) {
    if (!btn || btn.getAttribute('data-is-loading') !== 'true') {
        return;
    }

    if (btn.dataset.originalHtml) {
        btn.innerHTML = btn.dataset.originalHtml;
        delete btn.dataset.originalHtml;
    }

    btn.removeAttribute('data-is-loading');
    btn.removeAttribute('aria-busy');
    btn.classList.remove('pointer-events-none', 'opacity-85');
    btn.style.minWidth = '';
}

export function resetAllLoadingButtons() {
    const loadingButtons = document.querySelectorAll('[data-is-loading="true"]');
    loadingButtons.forEach((btn) => resetButtonLoading(btn));
}

export function initFormSubmitLoading() {
    if (typeof window === 'undefined') return;

    // Track clicked submit button (needed because some browsers don't set e.submitter)
    /** @type {HTMLElement|null} */
    let lastClickedSubmitButton = null;

    document.addEventListener('click', (event) => {
        const btn = event.target?.closest('button[type="submit"], input[type="submit"]');
        if (btn) {
            lastClickedSubmitButton = btn;
        }
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form) return;

        // Skip forms marked to ignore loading
        if (form.hasAttribute('data-no-loading')) {
            return;
        }

        // Forms with noValidate submit regardless of validity, so only skip when the browser will block the submit
        if (!form.noValidate && typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        // Find the triggering submit button
        const submitBtn = event.submitter || lastClickedSubmitButton || form.querySelector('button[type="submit"], input[type="submit"]');
        if (!submitBtn || submitBtn.hasAttribute('data-no-loading')) {
            return;
        }

        // Delay microtask to check if JS (e.g. Alpine @submit.prevent) canceled the event
        setTimeout(() => {
            if (event.defaultPrevented) {
                return;
            }

            setButtonLoading(submitBtn);

            // If target is _blank, restore button after short delay
            if (form.target === '_blank') {
                setTimeout(() => resetButtonLoading(submitBtn), 2500);
            }
        }, 0);
    }, true);

    // Reset when page is restored from bfcache
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            resetAllLoadingButtons();
        }
    });

    // Reset on custom event
    window.addEventListener('form:reset-loading', () => {
        resetAllLoadingButtons();
    });

    // Reset on Livewire navigation
    document.addEventListener('livewire:navigated', () => {
        resetAllLoadingButtons();
    });
}

