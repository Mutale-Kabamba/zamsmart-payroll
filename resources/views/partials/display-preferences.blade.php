{{-- Instant Dark/Light Mode + Small/Medium/Large View Scale (zero-flash, localStorage persisted) --}}
<script>
(function () {
    try {
        var mode = localStorage.getItem('zs_mode') || 'light';
        var scale = localStorage.getItem('zs_scale') || 'md';
        document.documentElement.setAttribute('data-zs-mode', mode === 'dark' ? 'dark' : 'light');
        document.documentElement.setAttribute('data-zs-scale', ['sm', 'md', 'lg'].indexOf(scale) >= 0 ? scale : 'md');
    } catch (e) {}

    window.zsDisplay = {
        mode: function () { return document.documentElement.getAttribute('data-zs-mode') || 'light'; },
        scale: function () { return document.documentElement.getAttribute('data-zs-scale') || 'md'; },
        setMode: function (mode) {
            var next = mode === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-zs-mode', next);
            try { localStorage.setItem('zs_mode', next); } catch (e) {}
            window.dispatchEvent(new CustomEvent('zs-display-changed', { detail: { mode: next, scale: this.scale() } }));
        },
        setScale: function (scale) {
            var next = ['sm', 'md', 'lg'].indexOf(scale) >= 0 ? scale : 'md';
            document.documentElement.setAttribute('data-zs-scale', next);
            try { localStorage.setItem('zs_scale', next); } catch (e) {}
            window.dispatchEvent(new CustomEvent('zs-display-changed', { detail: { mode: this.mode(), scale: next } }));
        }
    };
})();
</script>
<style>
    /* Global View Size (Density / Scale) */
    html[data-zs-scale="sm"] { font-size: 14px; }
    html[data-zs-scale="md"] { font-size: 16px; }
    html[data-zs-scale="lg"] { font-size: 17.5px; }

    /* Global Dark Mode — beats default, curved, hub, and minimal custom portal themes */
    html[data-zs-mode="dark"],
    html[data-zs-mode="dark"] body,
    html[data-zs-mode="dark"] body[data-zs-theme],
    html[data-zs-mode="dark"] body[data-zs-theme="curved"],
    html[data-zs-mode="dark"] body[data-zs-theme="hub"],
    html[data-zs-mode="dark"] body[data-zs-theme="minimal"] {
        background-color: #0b1120 !important;
        color: #f1f5f9 !important;
        color-scheme: dark;
    }
    html[data-zs-mode="dark"] main .bg-white,
    html[data-zs-mode="dark"] body[data-zs-theme] main .bg-white.rounded-xl,
    html[data-zs-mode="dark"] body[data-zs-theme] main .bg-white.rounded-2xl,
    html[data-zs-mode="dark"] footer,
    html[data-zs-mode="dark"] header[data-zs-mobile-bar="light"],
    html[data-zs-mode="dark"] header[data-zs-mobile-bar="theme-light"] {
        background-color: #111827 !important;
        color: #f1f5f9 !important;
        border-color: #1f2937 !important;
    }
    /* Override pastel KPI tile colors on custom themes in Dark Mode */
    html[data-zs-mode="dark"] body[data-zs-theme] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)),
    html[data-zs-mode="dark"] body[data-zs-theme] main .grid[class*="lg:grid-cols-4"].gap-4 > a {
        background-color: #111827 !important;
        border: 1px solid #1f2937 !important;
        color: #f1f5f9 !important;
    }
    html[data-zs-mode="dark"] main .bg-slate-50,
    html[data-zs-mode="dark"] main .bg-slate-50\/40,
    html[data-zs-mode="dark"] main .bg-slate-50\/50,
    html[data-zs-mode="dark"] main .bg-slate-50\/60,
    html[data-zs-mode="dark"] main .bg-slate-50\/70,
    html[data-zs-mode="dark"] main .bg-slate-100,
    html[data-zs-mode="dark"] main .bg-sky-50,
    html[data-zs-mode="dark"] main .bg-teal-50,
    html[data-zs-mode="dark"] main .bg-emerald-50,
    html[data-zs-mode="dark"] main thead,
    html[data-zs-mode="dark"] body[data-zs-theme] main thead {
        background-color: #0f172a !important;
    }
    html[data-zs-mode="dark"] main .border-slate-100,
    html[data-zs-mode="dark"] main .border-slate-200,
    html[data-zs-mode="dark"] main .border-slate-200\/80,
    html[data-zs-mode="dark"] main .border-slate-300,
    html[data-zs-mode="dark"] main .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
        border-color: #1f2937 !important;
    }
    /* Crisp, high-contrast headings, body text & links (prevents dark-navy-on-dark-slate!) */
    html[data-zs-mode="dark"] main h1,
    html[data-zs-mode="dark"] main h2,
    html[data-zs-mode="dark"] main h3,
    html[data-zs-mode="dark"] body[data-zs-theme] main .bg-white.rounded-xl > h2,
    html[data-zs-mode="dark"] main .text-slate-900,
    html[data-zs-mode="dark"] main .text-slate-800,
    html[data-zs-mode="dark"] main .text-navy-900,
    html[data-zs-mode="dark"] main .text-navy-800,
    html[data-zs-mode="dark"] main .text-navy-700 {
        color: #f1f5f9 !important;
    }
    html[data-zs-mode="dark"] main .text-slate-700,
    html[data-zs-mode="dark"] main .text-slate-600 {
        color: #cbd5e1 !important;
    }
    html[data-zs-mode="dark"] main .text-slate-500,
    html[data-zs-mode="dark"] main .text-slate-400 {
        color: #94a3b8 !important;
    }
    html[data-zs-mode="dark"] main .text-teal-600,
    html[data-zs-mode="dark"] main .text-teal-700,
    html[data-zs-mode="dark"] main .text-teal-800,
    html[data-zs-mode="dark"] main .text-emerald-700,
    html[data-zs-mode="dark"] main .text-emerald-800,
    html[data-zs-mode="dark"] main a.text-teal-700,
    html[data-zs-mode="dark"] main a.text-navy-900 {
        color: #5eead4 !important;
    }
    html[data-zs-mode="dark"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]):not([type="file"]),
    html[data-zs-mode="dark"] main select,
    html[data-zs-mode="dark"] main textarea,
    html[data-zs-mode="dark"] body[data-zs-theme] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
    html[data-zs-mode="dark"] body[data-zs-theme] main select,
    html[data-zs-mode="dark"] body[data-zs-theme] main textarea {
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
        border-color: #334155 !important;
    }
    html[data-zs-mode="dark"] main input::placeholder,
    html[data-zs-mode="dark"] main textarea::placeholder {
        color: #64748b !important;
    }
    html[data-zs-mode="dark"] main tbody tr:hover {
        background-color: rgba(30, 41, 59, 0.55) !important;
    }
    html[data-zs-mode="dark"] [role="menu"],
    html[data-zs-mode="dark"] [role="dialog"] > .bg-white {
        background-color: #111827 !important;
        border-color: #1f2937 !important;
        color: #f1f5f9 !important;
    }
    html[data-zs-mode="dark"] [role="menuitem"] {
        color: #e2e8f0 !important;
    }
    html[data-zs-mode="dark"] [role="menuitem"]:hover {
        background-color: #1e293b !important;
    }
    html[data-zs-mode="dark"] main .bg-amber-50,
    html[data-zs-mode="dark"] main .bg-rose-50 {
        background-color: rgba(30, 41, 59, 0.85) !important;
        border-color: #334155 !important;
    }
</style>
