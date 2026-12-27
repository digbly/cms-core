import { openMediaPicker } from './media-picker';

const CKEDITOR_SCRIPT_ID = 'ckeditor-cdn-script';
const CKEDITOR_VERSION = '41.3.1';
const CKEDITOR_SCRIPT_SRC = `https://cdn.ckeditor.com/ckeditor5/${CKEDITOR_VERSION}/classic/ckeditor.js`;

let loaderPromise = null;

/**
 * Lazily load CKEditor 5 Classic from the CDN, sharing one promise between
 * every editor on the page.
 */
function loadCKEditor() {
    if (window.ClassicEditor) {
        return Promise.resolve(window.ClassicEditor);
    }

    if (loaderPromise !== null) {
        return loaderPromise;
    }

    loaderPromise = new Promise((resolve, reject) => {
        const fail = (error) => {
            loaderPromise = null;
            // Remove the failed script so a later retry can inject a fresh
            // tag instead of waiting forever on load/error events that have
            // already fired.
            document.getElementById(CKEDITOR_SCRIPT_ID)?.remove();
            reject(error);
        };
        const existing = document.getElementById(CKEDITOR_SCRIPT_ID);

        if (existing) {
            existing.addEventListener('load', () => resolve(window.ClassicEditor));
            existing.addEventListener('error', () => fail(new Error('Failed to load CKEditor.')));

            return;
        }

        const script = document.createElement('script');
        script.id = CKEDITOR_SCRIPT_ID;
        script.src = CKEDITOR_SCRIPT_SRC;
        script.async = true;
        script.onload = () => resolve(window.ClassicEditor);
        script.onerror = () => fail(new Error('Failed to load CKEditor.'));
        document.body.appendChild(script);
    });

    return loaderPromise;
}

function editorConfig(root) {
    return {
        placeholder: root.dataset.placeholder ?? '',
        heading: {
            options: [
                { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
                { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
            ],
        },
        toolbar: [
            // Only the features exposed by the CDN Classic build are listed;
            // unsupported items (underline, alignment, ...) make CKEditor log
            // toolbar-unavailable warnings and render dead slots.
            'heading',
            '|',
            'bold',
            'italic',
            '|',
            'link',
            '|',
            'bulletedList',
            'numberedList',
            '|',
            'blockQuote',
            '|',
            'undo',
            'redo',
        ],
    };
}

const MEDIA_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M6.5 8.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"></path><path d="M3 16h14a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1Zm1-1.5v-2.7l2.3-2.3 2.2 2.2 1.5-1.5 3.5 3.5v0.8H4Z"></path></svg>';

/**
 * Add an "insert from media library" button to the CKEditor toolbar. The CDN
 * Classic build does not expose its UI classes, so we borrow the ButtonView
 * constructor from an existing toolbar item and append it through the public
 * toolbar view collection API.
 */
function addMediaButton(editor, root) {
    const toolbar = editor.ui.view.toolbar;
    const items = toolbar?.items;

    if (!items) {
        return;
    }

    const current = Array.from(items);
    const label = root.dataset.richEditorMediaLabel || 'Insert image';

    if (current.some((item) => item.label === label)) {
        return;
    }

    const sample = current.find((item) => typeof item.icon === 'string' && typeof item.label === 'string');

    if (!sample) {
        return;
    }

    const ButtonView = sample.constructor;
    const button = new ButtonView(editor.locale);

    button.set({
        label,
        tooltip: label,
        withText: false,
        icon: MEDIA_ICON,
    });

    button.on('execute', () => {
        openMediaPicker((item) => insertImage(root, item.url, item.alt || item.title || ''));
    });

    const linkIndex = current.findIndex((item) => item.label === 'Link');

    if (linkIndex !== -1) {
        items.add(button, linkIndex + 1);
    } else {
        items.add(button);
    }
}

function initRoot(root) {
    if (root.dataset.richEditorReady === '1') {
        return;
    }

    const source = root.querySelector('[data-rich-editor-source]');
    const target = root.querySelector('[data-rich-editor-target]');

    if (!source || !target) {
        return;
    }

    root.dataset.richEditorReady = '1';

    loadCKEditor()
        .then((ClassicEditor) => {
            if (!ClassicEditor) {
                throw new Error('CKEditor failed to initialize.');
            }

            return ClassicEditor.create(target, editorConfig(root)).then((editor) => {
                root.__editor = editor;
                root.dataset.richEditorReady = '1';

                // Clear the plain-textarea fallback if a retry succeeded.
                source.classList.add('hidden');
                target.classList.remove('hidden');
                root.querySelector('[data-rich-editor-error]')?.remove();

                if (root.__pendingValue !== undefined) {
                    source.value = root.__pendingValue;
                    root.__pendingValue = undefined;
                }

                editor.setData(source.value || '');
                editor.model.document.on('change:data', () => {
                    source.value = editor.getData();
                    source.dispatchEvent(new Event('input', { bubbles: true }));
                });

                if (root.dataset.richEditorMedia === '1') {
                    addMediaButton(editor, root);
                }

                return editor;
            });
        })
        .catch((error) => {
            console.error('CKEditor initialization error:', error);
            root.dataset.richEditorReady = '0';
            showFallback(root, source);
        });
}

/**
 * When CKEditor cannot be loaded from the CDN, expose the underlying textarea
 * so the author can still edit and submit the raw HTML content.
 */
function showFallback(root, source) {
    if (!source) {
        return;
    }

    source.classList.remove('hidden');
    source.classList.add(
        'w-full',
        'rounded-xl',
        'border',
        'border-slate-200',
        'bg-white',
        'px-3.5',
        'py-2.5',
        'font-mono',
        'text-xs',
        'text-slate-900',
        'dark:border-white/[0.08]',
        'dark:bg-slate-900/60',
        'dark:text-white'
    );
    source.rows = 12;

    const target = root.querySelector('[data-rich-editor-target]');

    if (target) {
        target.classList.add('hidden');
    }

    if (root.querySelector('[data-rich-editor-error]')) {
        return;
    }

    const alert = document.createElement('p');
    alert.dataset.richEditorError = '';
    alert.className = 'mt-2 text-xs text-rose-500';
    alert.textContent = 'The rich text editor could not be loaded. You can still edit the HTML content below.';
    root.appendChild(alert);
}

/**
 * Initialize every rich text editor placeholder currently in the DOM.
 */
export function initRichEditors() {
    document.querySelectorAll('[data-rich-editor-root]').forEach(initRoot);
}

function resolveRoot(rootOrSelector) {
    if (typeof rootOrSelector === 'string') {
        return document.querySelector(rootOrSelector);
    }

    return rootOrSelector ?? null;
}

/**
 * Replace an editor's contents (used when a modal starts editing another
 * record). Works before and after CKEditor finishes loading.
 */
export function setRichEditorValue(rootOrSelector, value) {
    const root = resolveRoot(rootOrSelector);

    if (!root) {
        return;
    }

    const next = value ?? '';
    const source = root.querySelector('[data-rich-editor-source]');

    if (source) {
        source.value = next;
    }

    if (root.__editor) {
        if (root.__editor.getData() !== next) {
            root.__editor.setData(next);
        }
    } else {
        root.__pendingValue = next;
    }
}

/**
 * Read the current contents of an editor.
 */
export function getRichEditorValue(rootOrSelector) {
    const root = resolveRoot(rootOrSelector);

    if (!root) {
        return '';
    }

    if (root.__editor) {
        return root.__editor.getData();
    }

    return root.querySelector('[data-rich-editor-source]')?.value ?? '';
}

function insertImage(root, url, alt) {
    const editor = root?.__editor;

    if (!editor || !url) {
        return;
    }

    editor.editing.view.focus();
    editor.execute('insertImage', { source: url });

    if (!alt) {
        return;
    }

    const selected = editor.model.document.selection.getSelectedElement();

    if (selected && (selected.name === 'imageBlock' || selected.name === 'imageInline')) {
        editor.model.change((writer) => writer.setAttribute('alt', alt, selected));
    }
}

window.RichEditor = {
    init: initRichEditors,
    set: setRichEditorValue,
    get: getRichEditorValue,
};
