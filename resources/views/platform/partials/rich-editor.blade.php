{{--
    Quill rich text editor bound to a hidden input. Expects: $name, $value, $form (form id).
    Optional: $id, $minHeight. Output is cleaned by App\Support\RichText on the server.
--}}
@php
    $editorId = $id ?? 'editor-'.\Illuminate\Support\Str::random(6);
    $minHeight = $minHeight ?? '22rem';
@endphp
<input type="hidden" name="{{ $name }}" id="{{ $editorId }}-input" value="{{ $value }}">
<div class="rich-editor overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:border-accent focus-within:ring-4 focus-within:ring-accent/15">
    <div id="{{ $editorId }}" style="--editor-min: {{ $minHeight }}">{{ new \Illuminate\Support\HtmlString(\App\Support\RichText::clean($value)) }}</div>
</div>

@once
    <link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
    <style>
        .rich-editor .ql-toolbar.ql-snow { border: 0; border-bottom: 1px solid #e2e8f0; background: #f8fafc; font-family: inherit; }
        .rich-editor .ql-container.ql-snow { border: 0; font-family: inherit; font-size: 1rem; }
        .rich-editor .ql-editor { min-height: var(--editor-min, 22rem); line-height: 1.7; color: #334155; }
        .rich-editor .ql-editor h2, .rich-editor .ql-editor h3, .rich-editor .ql-editor h4 { color: #05214f; font-weight: 700; }
        .rich-editor .ql-editor blockquote { border-left: 4px solid #4aa8ff; background: #f1f6fd; padding: .5em 1em; }
        .rich-editor .ql-editor a { color: #4aa8ff; }
        .rich-editor .ql-snow .ql-picker.ql-header .ql-picker-label:not([data-value])::before,
        .rich-editor .ql-snow .ql-picker.ql-header .ql-picker-item:not([data-value])::before { content: 'Paragraph'; }
    </style>
    <script>
        window.zsRichEditor = function (editorId, formId) {
            const el = document.getElementById(editorId);
            const quill = new Quill(el, {
                theme: 'snow',
                placeholder: 'Write here…',
                modules: {
                    toolbar: [
                        [{ header: [2, 3, 4, false] }],
                        [{ size: ['small', false, 'large', 'huge'] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ color: [] }, { background: [] }],
                        [{ script: 'sub' }, { script: 'super' }],
                        [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
                        [{ align: [] }],
                        ['blockquote', 'code-block', 'link'],
                        ['clean'],
                    ],
                },
            });
            document.getElementById(formId).addEventListener('submit', function () {
                document.getElementById(editorId + '-input').value = quill.getText().trim() === '' ? '' : quill.root.innerHTML;
            });
        };
    </script>
@endonce
<script>window.zsRichEditor(@js($editorId), @js($form));</script>
