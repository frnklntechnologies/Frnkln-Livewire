import {
    Editor,
    Node,
    mergeAttributes,
    StarterKit,
    Link,
    Image,
    Table,
    TableRow,
    TableCell,
    TableHeader,
    TextAlign,
    Underline,
    Placeholder,
    TextStyle,
    Color,
    Highlight,
} from 'tiptap';

export const UiBlockEmbed = Node.create({
    name: 'uiBlockEmbed',
    group: 'block',
    content: 'inline*',
    defining: true,
    addAttributes() {
        return {
            'data-block-id': {
                default: null,
            },
            'data-label': {
                default: null,
            },
        };
    },
    parseHTML() {
        return [
            {
                tag: 'div.ui-block-embed',
                getAttrs: (element) => ({
                    'data-block-id': element.getAttribute('data-block-id'),
                    'data-label': element.getAttribute('data-label'),
                }),
            },
            {
                tag: 'div.ck-ui-block',
                getAttrs: (element) => ({
                    'data-block-id': element.getAttribute('data-block-id'),
                    'data-label': element.getAttribute('data-label'),
                }),
            },
        ];
    },
    renderHTML({ HTMLAttributes }) {
        return ['div', mergeAttributes(HTMLAttributes, { class: 'ui-block-embed ck-ui-block' }), 0];
    },
});

const VIDEO_EMBED_URLS = {
    youtube: (id) => `https://www.youtube.com/embed/${id}`,
    vimeo: (id) => `https://player.vimeo.com/video/${id}`,
    dailymotion: (id) => `https://www.dailymotion.com/embed/video/${id}`,
};

export const VideoEmbed = Node.create({
    name: 'videoEmbed',
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,
    addAttributes() {
        return {
            provider: { default: 'youtube' },
            id: { default: null },
        };
    },
    parseHTML() {
        return [
            {
                tag: 'div[data-video-provider]',
                getAttrs: (element) => {
                    const provider = element.getAttribute('data-video-provider');
                    const id = element.getAttribute('data-video-id');
                    return VIDEO_EMBED_URLS[provider] && id ? { provider, id } : false;
                },
            },
        ];
    },
    renderHTML({ node }) {
        const build = VIDEO_EMBED_URLS[node.attrs.provider];
        return [
            'div',
            {
                class: 'video-embed my-4 aspect-video w-full overflow-hidden rounded-lg bg-black',
                'data-video-provider': node.attrs.provider,
                'data-video-id': node.attrs.id,
                contenteditable: 'false',
            },
            ['iframe', {
                src: build ? build(node.attrs.id) : '',
                class: 'h-full w-full border-0',
                allowfullscreen: 'true',
                title: 'Video',
            }],
        ];
    },
    addCommands() {
        return {
            setVideoEmbed: (attrs) => ({ commands }) => commands.insertContent({ type: this.name, attrs }),
        };
    },
});

export function createRichEditor(element, options = {}) {
    const {
        content = '',
        placeholder = 'Digite aqui...',
        editable = true,
        onChange = () => {},
        onSelectionUpdate = () => {},
        onFocus = () => {},
    } = options;

    const editor = new Editor({
        element,
        editable,
        content,
        extensions: [
            StarterKit.configure({
                heading: {
                    levels: [1, 2, 3, 4, 5, 6],
                },
            }),
            Underline,
            TextStyle,
            Color,
            Highlight.configure({
                multicolor: true,
            }),
            UiBlockEmbed,
            VideoEmbed,
            Link.configure({
                openOnClick: false,
                HTMLAttributes: {
                    class: 'text-primary underline underline-offset-2',
                },
            }),
            Image.configure({
                HTMLAttributes: {
                    class: 'rounded-lg max-w-full h-auto my-4',
                },
            }),
            Table.configure({
                resizable: true,
                HTMLAttributes: {
                    class: 'border-collapse table-auto w-full my-4 border border-border',
                },
            }),
            TableRow,
            TableHeader.configure({
                HTMLAttributes: {
                    class: 'border border-border bg-muted/50 px-3 py-2 font-semibold text-left',
                },
            }),
            TableCell.configure({
                HTMLAttributes: {
                    class: 'border border-border px-3 py-2',
                },
            }),
            TextAlign.configure({
                types: ['heading', 'paragraph'],
            }),
            Placeholder.configure({
                placeholder,
            }),
        ],
        editorProps: {
            attributes: {
                class: 'prose dark:prose-invert max-w-none focus:outline-none min-h-[320px] px-6 py-4 text-foreground text-sm',
            },
        },
        onUpdate: ({ editor }) => {
            onChange(editor.getHTML(), editor.getText());
            onSelectionUpdate(editor);
        },
        onSelectionUpdate: ({ editor }) => {
            onSelectionUpdate(editor);
        },
        onFocus: () => {
            onFocus();
        },
    });

    // Alpine wraps data in Vue reactive proxies, which breaks ProseMirror state/transactions.
    Object.defineProperty(editor, '__v_skip', { value: true });

    return editor;
}

