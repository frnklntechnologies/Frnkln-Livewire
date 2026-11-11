@props([
    'name' => 'value',
    'value' => '',
    'language' => 'html',
    'height' => '450px',
    'readOnly' => false,
])

<div
    class="w-full rounded-xl overflow-hidden border border-border/80 bg-card shadow-2xs relative"
    x-data="{
        content: @js(old($name, $value) ?? ''),
        editor: null,

        init() {
            this.$nextTick(async () => {
                if (typeof window.createCodeEditor === 'function' && this.$refs.editorEl) {
                    this.editor = await window.createCodeEditor(this.$refs.editorEl, {
                        value: this.content,
                        language: @js($language),
                        height: @js($height),
                        readOnly: @js($readOnly),
                        onChange: (newVal) => {
                            this.content = newVal;
                        }
                    });
                }
            });
        },

        insertText(text) {
            if (this.editor) {
                const state = this.editor.state;
                const selection = state.selection.main;
                this.editor.dispatch({
                    changes: { from: selection.from, to: selection.to, insert: text },
                    selection: { anchor: selection.from + text.length },
                });
                this.editor.focus();
                this.content = this.editor.state.doc.toString();
            } else {
                this.content += text;
            }
        }
    }"
    @insert-code-editor.window="insertText($event.detail.text)"
>
    <input type="hidden" name="{{ $name }}" :value="content">
    <div x-ref="editorEl" class="w-full"></div>
</div>