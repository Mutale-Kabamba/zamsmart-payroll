{{-- Styling for rich text from the CMS editor (publications, legal pages). --}}
<style>
        .pub-body > * + * { margin-top: 1.25em; }
        .pub-body h2 { font-size: 1.75rem; font-weight: 700; color: #05214f; margin-top: 2em; line-height: 1.25; }
        .pub-body h3 { font-size: 1.35rem; font-weight: 700; color: #05214f; margin-top: 1.75em; }
        .pub-body a { color: #4aa8ff; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
        .pub-body a:hover { color: #05214f; }
        .pub-body strong { color: #05214f; }
        .pub-body ul { list-style: disc; padding-left: 1.5em; }
        .pub-body ol { list-style: decimal; padding-left: 1.5em; }
        .pub-body li + li { margin-top: .4em; }
        .pub-body blockquote { border-left: 4px solid #4aa8ff; background: #f1f6fd; padding: 1em 1.25em; color: #334155; }
        .pub-body code { background: #f1f5f9; padding: .1em .35em; font-size: .9em; }
        .pub-body table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .pub-body th, .pub-body td { border: 1px solid #e2e8f0; padding: .5em .75em; text-align: left; }
        .pub-body th { background: #f8fafc; color: #05214f; }
        .pub-body hr { border-color: #e2e8f0; }
        .pub-body h4 { font-size: 1.15rem; font-weight: 700; color: #05214f; margin-top: 1.5em; }
        .pub-body u { text-underline-offset: 3px; }
        .pub-body pre { background: #031634; color: #e2e8f0; padding: 1em 1.25em; overflow-x: auto; font-size: .9rem; white-space: pre-wrap; }
        .pub-body .ql-align-center { text-align: center; }
        .pub-body .ql-align-right { text-align: right; }
        .pub-body .ql-align-justify { text-align: justify; }
        .pub-body .ql-size-small { font-size: .8em; }
        .pub-body .ql-size-large { font-size: 1.4em; }
        .pub-body .ql-size-huge { font-size: 2.2em; line-height: 1.2; }
        .pub-body .ql-indent-1 { padding-left: 3em; } .pub-body .ql-indent-2 { padding-left: 6em; }
        .pub-body .ql-indent-3 { padding-left: 9em; } .pub-body .ql-indent-4 { padding-left: 12em; }
        .pub-body .ql-indent-5 { padding-left: 15em; } .pub-body .ql-indent-6 { padding-left: 18em; }
        .pub-body .ql-indent-7 { padding-left: 21em; } .pub-body .ql-indent-8 { padding-left: 24em; }
        .pub-body li.ql-indent-1 { margin-left: 1.5em; padding-left: 0; } .pub-body li.ql-indent-2 { margin-left: 3em; padding-left: 0; }
        .pub-body li.ql-indent-3 { margin-left: 4.5em; padding-left: 0; } .pub-body li.ql-indent-4 { margin-left: 6em; padding-left: 0; }
        /* Colour chosen in the editor wins over the default bold/link colours. */
        .pub-body [style^="color"] strong, .pub-body [style*="; color"] strong,
        .pub-body [style^="color"] a, .pub-body [style*="; color"] a,
        .pub-body [style^="color"] b, .pub-body [style*="; color"] b { color: inherit; }
        .pub-body p:empty, .pub-body p > br:only-child { min-height: 1em; }
</style>
