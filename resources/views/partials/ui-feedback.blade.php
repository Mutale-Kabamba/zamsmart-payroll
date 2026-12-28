{{--
    Global feedback layer (app + platform layouts):
      • Toasts   — session success/status/info/warning/error, and window.zsToast(message, tone) from JS.
      • Confirm  — branded dialog for any form or button with data-confirm="…", and await window.zsConfirm({...}).
      • Loading  — submit buttons lock and show a spinner so nothing is sent twice.
      • Errors   — validation messages appear under the field they belong to.
--}}
@php
    $__toasts = [];
    foreach (['success' => 'success', 'status' => 'success', 'info' => 'info', 'warning' => 'warning', 'error' => 'error'] as $__key => $__tone) {
        if (is_string(session($__key)) && session($__key) !== '') {
            $__toasts[] = ['message' => session($__key), 'tone' => $__tone];
        }
    }
    $__fieldErrors = isset($errors) ? $errors->getMessages() : [];
@endphp

{{-- Toasts --}}
<div x-data="{
        toasts: [],
        seq: 0,
        push(t) {
            const id = ++this.seq;
            this.toasts.push({ id, message: t.message, tone: t.tone || 'success', show: true });
            if ((t.tone || 'success') !== 'error') setTimeout(() => this.dismiss(id), t.timeout || 5000);
        },
        dismiss(id) {
            const t = this.toasts.find(x => x.id === id);
            if (t) { t.show = false; setTimeout(() => { this.toasts = this.toasts.filter(x => x.id !== id) }, 200); }
        }
     }"
     x-init="$el.querySelectorAll('[data-zs-flash]').forEach(f => { push({ message: f.textContent.trim(), tone: f.dataset.tone }); f.remove(); })"
     @zs-toast.window="push($event.detail)"
     aria-label="Notifications"
     class="pointer-events-none fixed inset-x-0 bottom-20 z-[80] flex flex-col items-center gap-2 px-4 sm:bottom-5 sm:right-5 sm:left-auto sm:items-end">
    @foreach($__toasts as $__toast)
        <p data-zs-flash data-tone="{{ $__toast['tone'] }}" hidden>{{ $__toast['message'] }}</p>
    @endforeach
    <template x-for="t in toasts" :key="t.id">
        <div x-show="t.show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :role="t.tone === 'error' ? 'alert' : 'status'"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-white px-4 py-3 shadow-lg shadow-slate-900/10"
             :class="{
                'border-emerald-200': t.tone === 'success',
                'border-sky-200': t.tone === 'info',
                'border-amber-200': t.tone === 'warning',
                'border-rose-200': t.tone === 'error',
             }">
            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                  aria-hidden="true"
                  :class="{
                    'bg-emerald-100 text-emerald-700': t.tone === 'success',
                    'bg-sky-100 text-sky-700': t.tone === 'info',
                    'bg-amber-100 text-amber-700': t.tone === 'warning',
                    'bg-rose-100 text-rose-700': t.tone === 'error',
                  }"
                  x-text="{ success: '✓', info: 'i', warning: '!', error: '!' }[t.tone] || '✓'"></span>
            <p class="flex-1 text-sm font-medium leading-snug text-slate-800" x-text="t.message"></p>
            <button type="button" @click="dismiss(t.id)" aria-label="Dismiss notification"
                    class="-mr-1 shrink-0 rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </template>
</div>

{{-- Confirm dialog (filled in by window.zsConfirm) --}}
<dialog id="zs-confirm" aria-labelledby="zs-confirm-title" aria-describedby="zs-confirm-message"
        class="zs-dialog w-[calc(100%-2rem)] sm:max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-left text-slate-900 shadow-2xl">
    <form method="dialog" class="p-5 sm:p-6" data-no-loading>
        <div class="flex items-start gap-4">
            <span data-confirm-icon class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-100 text-navy-900" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="zs-confirm-title" class="text-base font-bold text-slate-900">Are you sure?</h2>
                <p id="zs-confirm-message" class="mt-1.5 whitespace-pre-line text-sm text-slate-600"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="submit" value="cancel" data-confirm-cancel
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Cancel</button>
            <button type="submit" value="ok" data-confirm-ok
                    class="inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 bg-navy hover:bg-navy-800 focus-visible:outline-navy">Confirm</button>
        </div>
    </form>
</dialog>
{{-- Tone classes swapped in by script (listed so Tailwind keeps them): bg-rose-600 hover:bg-rose-700 focus-visible:outline-rose-600 bg-rose-100 text-rose-700 --}}

<script>
(function () {
    if (window.__zsFeedback) return;
    window.__zsFeedback = true;

    // ---- Toasts --------------------------------------------------------------
    window.zsToast = function (message, tone, timeout) {
        window.dispatchEvent(new CustomEvent('zs-toast', { detail: { message: String(message), tone: tone || 'success', timeout: timeout } }));
    };

    // ---- Confirm dialog -------------------------------------------------------
    var TONES = {
        danger: { ok: ['bg-rose-600', 'hover:bg-rose-700', 'focus-visible:outline-rose-600'], icon: ['bg-rose-100', 'text-rose-700'] },
        default: { ok: ['bg-navy', 'hover:bg-navy-800', 'focus-visible:outline-navy'], icon: ['bg-sky-100', 'text-navy-900'] }
    };
    var ALL_OK = TONES.danger.ok.concat(TONES.default.ok), ALL_ICON = TONES.danger.icon.concat(TONES.default.icon);
    var DANGER_WORDS = /\b(delete|remove|revert|reset|withdraw|cancel|void|deactivate|replace|permanently|cannot be undone|can't be undone)\b/i;

    window.zsConfirm = function (opts) {
        opts = typeof opts === 'string' ? { message: opts } : (opts || {});
        var dlg = document.getElementById('zs-confirm');
        if (!dlg || typeof dlg.showModal !== 'function') return Promise.resolve(window.confirm(opts.message || 'Are you sure?'));

        var tone = opts.tone || (DANGER_WORDS.test((opts.message || '') + ' ' + (opts.confirmText || '')) ? 'danger' : 'default');
        var t = TONES[tone] || TONES.default;
        dlg.querySelector('#zs-confirm-title').textContent = opts.title || (tone === 'danger' ? 'Please confirm' : 'Confirm');
        dlg.querySelector('#zs-confirm-message').textContent = opts.message || 'Are you sure?';
        var ok = dlg.querySelector('[data-confirm-ok]'), icon = dlg.querySelector('[data-confirm-icon]');
        ok.textContent = opts.confirmText || 'Confirm';
        ok.classList.remove.apply(ok.classList, ALL_OK); ok.classList.add.apply(ok.classList, t.ok);
        icon.classList.remove.apply(icon.classList, ALL_ICON); icon.classList.add.apply(icon.classList, t.icon);

        return new Promise(function (resolve) {
            dlg.returnValue = '';
            dlg.addEventListener('close', function onClose() {
                dlg.removeEventListener('close', onClose);
                resolve(dlg.returnValue === 'ok');
            });
            dlg.showModal();
            // Dangerous actions start on Cancel; everything else on the action button.
            (tone === 'danger' ? dlg.querySelector('[data-confirm-cancel]') : ok).focus();
        });
    };

    function labelOf(el) {
        if (!el) return '';
        var text = (el.value && el.tagName === 'INPUT') ? el.value : el.textContent;
        return (text || '').replace(/\s+/g, ' ').trim();
    }

    function confirmOptions(src, actionEl) {
        var label = labelOf(actionEl);
        return {
            message: src.dataset.confirm,
            title: src.dataset.confirmTitle || undefined,
            tone: src.dataset.confirmTone || undefined,
            confirmText: src.dataset.confirmButton || (label && label.length <= 40 ? label : 'Confirm')
        };
    }

    // Forms: data-confirm on the form or on the button that submitted it. Capture phase so it runs first.
    document.addEventListener('submit', function (e) {
        var form = e.target, submitter = e.submitter || null;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.zsConfirmed === '1') { delete form.dataset.zsConfirmed; return; }
        var src = (submitter && submitter.dataset && submitter.dataset.confirm !== undefined) ? submitter
            : (form.dataset.confirm !== undefined ? form : null);
        if (!src) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        var actionEl = submitter || form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
        window.zsConfirm(confirmOptions(src, actionEl)).then(function (ok) {
            if (!ok) return;
            form.dataset.zsConfirmed = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
            } else {
                if (submitter && submitter.name) {
                    var h = document.createElement('input');
                    h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value; form.appendChild(h);
                }
                form.submit();
            }
        });
    }, true);

    // Links (and non-submit buttons) with data-confirm.
    document.addEventListener('click', function (e) {
        var el = e.target.closest && e.target.closest('a[data-confirm], button[type="button"][data-confirm]');
        if (!el) return;
        if (el.dataset.zsConfirmed === '1') { delete el.dataset.zsConfirmed; return; }
        e.preventDefault();
        e.stopImmediatePropagation();
        window.zsConfirm(confirmOptions(el, el)).then(function (ok) {
            if (!ok) return;
            if (el.tagName === 'A') {
                if (el.target === '_blank') window.open(el.href, '_blank', 'noopener'); else window.location.href = el.href;
            } else {
                el.dataset.zsConfirmed = '1';
                el.click();
            }
        });
    }, true);

    // ---- Loading state / double-submit guard ---------------------------------
    var SPINNER = '<svg data-zs-spinner class="h-4 w-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"></circle><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path></svg>';

    function release(btn) {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        btn.classList.remove('cursor-wait');
        if (btn.dataset.zsOriginal !== undefined) { btn.innerHTML = btn.dataset.zsOriginal; delete btn.dataset.zsOriginal; }
        delete btn.dataset.zsBusy;
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.noLoading !== undefined) return;
        if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET' || form.target === '_blank') return;
        var submitter = e.submitter || null;

        // Wait a tick so Alpine handlers / preventDefault() can cancel first; the form data is already built.
        setTimeout(function () {
            if (e.defaultPrevented) return;
            var buttons = form.querySelectorAll('button[type="submit"]:not([disabled]), button:not([type]):not([disabled]), input[type="submit"]:not([disabled])');
            var main = submitter || buttons[0];
            buttons.forEach(function (btn) {
                btn.disabled = true;
                btn.dataset.zsBusy = '1';
                if (btn === main) {
                    btn.setAttribute('aria-busy', 'true');
                    btn.classList.add('cursor-wait');
                    if (btn.tagName === 'BUTTON') {
                        btn.dataset.zsOriginal = btn.innerHTML;
                        var text = btn.dataset.loadingText;
                        btn.innerHTML = SPINNER + (text ? '<span>' + text.replace(/[<>&]/g, '') + '</span>' : btn.innerHTML);
                        btn.classList.add('gap-2');
                    }
                }
            });
            // File downloads don't leave the page — give the buttons back once the file has started.
            if (form.dataset.download !== undefined) {
                setTimeout(function () { buttons.forEach(release); }, 4000);
            }
        }, 0);
    }, false);

    // Back/forward cache restores the page with buttons still locked.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) document.querySelectorAll('[data-zs-busy]').forEach(release);
    });

    // ---- Inline validation errors --------------------------------------------
    var FIELD_ERRORS = @json($__fieldErrors);
    function bracketName(key) {
        var parts = key.split('.');
        return parts.length === 1 ? key : parts[0] + parts.slice(1).map(function (p) { return '[' + p + ']'; }).join('');
    }
    function findField(key) {
        var base = key.replace(/\.\d+$/, '');
        var names = [key, bracketName(key), base + '[]', bracketName(base) + '[]'];
        for (var i = 0; i < names.length; i++) {
            var els = document.querySelectorAll('[name="' + names[i].replace(/"/g, '\\"') + '"]');
            for (var j = 0; j < els.length; j++) {
                if (els[j].type !== 'hidden' && els[j].offsetParent !== null) return els[j];
            }
        }
        return null;
    }
    function countIn(text, msg) { return text.split(msg).length - 1; }
    function shownElsewhere(msg) {
        var summary = document.querySelector('[data-error-summary]');
        // innerText skips <script> (where FIELD_ERRORS lives) and anything hidden.
        return countIn(document.body.innerText, msg) - (summary ? countIn(summary.innerText, msg) : 0) > 0;
    }
    function markErrors() {
        var first = null;
        Object.keys(FIELD_ERRORS).forEach(function (key) {
            var msg = (FIELD_ERRORS[key] || [])[0];
            var el = msg && findField(key);
            if (!el) return;
            el.setAttribute('aria-invalid', 'true');
            first = first || el;
            if (document.querySelector('[data-field-error="' + key.replace(/"/g, '') + '"]')) return;
            if (shownElsewhere(msg)) return; // the page already prints this message next to the form
            var p = document.createElement('p');
            p.className = 'mt-1 text-xs font-medium text-rose-600';
            p.dataset.fieldError = key;
            p.id = 'zs-err-' + key.replace(/[^\w-]/g, '-');
            p.textContent = msg;
            el.setAttribute('aria-describedby', ((el.getAttribute('aria-describedby') || '') + ' ' + p.id).trim());
            var label = el.closest('label');
            (label && (el.type === 'checkbox' || el.type === 'radio') ? label : el).insertAdjacentElement('afterend', p);
            el.addEventListener('input', function clear() {
                el.removeAttribute('aria-invalid'); p.remove(); el.removeEventListener('input', clear);
            });
        });
        if (first && !window.location.hash) {
            first.scrollIntoView({ block: 'center' });
            try { first.focus({ preventScroll: true }); } catch (err) {}
        }
    }
    if (Object.keys(FIELD_ERRORS).length) {
        // After Alpine has shown/hidden sections, so we only target visible fields.
        document.addEventListener('alpine:initialized', function () { setTimeout(markErrors, 0); });
        window.addEventListener('load', function () { if (!document.querySelector('[aria-invalid="true"]')) markErrors(); });
    }
})();
</script>
