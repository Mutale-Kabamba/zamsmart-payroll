{{-- Global auto-dismissing toast for session('success') + double-submit loading guard --}}
@if(session('success'))
    <div x-data="{ show: true }"
         x-init="setTimeout(() => show = false, 4500)"
         x-show="show"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         role="status"
         aria-live="polite"
         class="fixed bottom-5 right-5 z-[70] max-w-sm rounded-xl border border-teal-200 bg-white px-4 py-3 flex items-start gap-3">
        <span class="inline-flex h-5 w-5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 text-xs font-bold items-center justify-center shrink-0 mt-0.5">✓</span>
        <p class="text-sm font-medium text-slate-800 leading-snug">{{ session('success') }}</p>
        <button type="button" @click="show = false" aria-label="Dismiss notification"
                class="text-slate-400 hover:text-slate-700 text-sm leading-none ml-1 shrink-0">✕</button>
    </div>
@endif

<script>
(function () {
    // Prevent accidental double submits on standard POST/PUT/PATCH/DELETE forms.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.dataset.noLoading !== undefined) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        // Wait a tick so inline onsubmit confirm() or Alpine preventDefault() can cancel first.
        setTimeout(function () {
            if (e.defaultPrevented) return;
            const btn = form.querySelector('button[type="submit"]:not([disabled]), input[type="submit"]:not([disabled])');
            if (!btn) return;
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-wait');
        }, 0);
    }, false);
})();
</script>
