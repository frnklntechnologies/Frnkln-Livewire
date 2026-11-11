import { EditorView, basicSetup, EditorState, Compartment, html, css, javascript, json, oneDark, keymap } from 'codemirror';

export function createCodeEditor(container, options = {}) {
    const {
        value = '',
        language = 'html',
        readOnly = false,
        height = '400px',
        onChange = () => {},
        onSave = () => {},
    } = options;

    const languageCompartment = new Compartment();
    const themeCompartment = new Compartment();
    const readOnlyCompartment = new Compartment();

    const getLanguageExtension = (lang) => {
        switch (lang) {
            case 'css':
                return css();
            case 'javascript':
            case 'js':
                return javascript();
            case 'json':
                return json();
            case 'html':
            default:
                return html();
        }
    };

    const isDarkMode = () => document.documentElement.classList.contains('dark');

    const saveKeymap = keymap.of([
        {
            key: 'Mod-s',
            run: () => {
                if (typeof onSave === 'function') {
                    onSave();
                    return true;
                }
                return false;
            },
        },
    ]);

    const state = EditorState.create({
        doc: value,
        extensions: [
            basicSetup,
            languageCompartment.of(getLanguageExtension(language)),
            themeCompartment.of(isDarkMode() ? oneDark : []),
            readOnlyCompartment.of(EditorState.readOnly.of(readOnly)),
            saveKeymap,
            EditorView.updateListener.of((update) => {
                if (update.docChanged) {
                    onChange(update.state.doc.toString());
                }
            }),
            EditorView.theme({
                '&': {
                    height: height || '400px',
                    fontSize: '13px',
                    fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
                    border: '1px solid var(--border)',
                    borderRadius: '0.5rem',
                    overflow: 'hidden',
                },
                '.cm-scroller': {
                    overflow: 'auto',
                    fontFamily: 'inherit',
                },
                '&.cm-focused': {
                    outline: 'none',
                    borderColor: 'var(--primary)',
                },
            }),
        ],
    });

    const view = new EditorView({
        state,
        parent: container,
    });

    // Theme observer for live dark/light mode switching
    const observer = new MutationObserver(() => {
        view.dispatch({
            effects: themeCompartment.reconfigure(isDarkMode() ? oneDark : []),
        });
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    return {
        view,
        getValue() {
            return view.state.doc.toString();
        },
        setValue(newValue) {
            if (this.getValue() !== newValue) {
                view.dispatch({
                    changes: { from: 0, to: view.state.doc.length, insert: newValue || '' },
                });
            }
        },
        setLanguage(newLang) {
            view.dispatch({
                effects: languageCompartment.reconfigure(getLanguageExtension(newLang)),
            });
        },
        insertAtCursor(text) {
            const range = view.state.selection.main;
            view.dispatch({
                changes: { from: range.from, to: range.to, insert: text },
                selection: { anchor: range.from + text.length },
            });
            view.focus();
        },
        destroy() {
            observer.disconnect();
            view.destroy();
        },
    };
}

