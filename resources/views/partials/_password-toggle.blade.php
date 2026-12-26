<script>
(function () {
    const EYE_OPEN = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><circle cx="12" cy="12" r="3"/></svg>';
    const EYE_OFF = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2 2 0 002.828 2.826M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-2.063 3.473M6.228 6.228A9.96 9.96 0 002.458 12c1.274 4.057 5.064 7 9.542 7 1.61 0 3.13-.38 4.477-1.052"/></svg>';

    function enhancePasswordInputs(root) {
        (root || document).querySelectorAll('input[type="password"]').forEach(function (input) {
            if (input.dataset.zsPwToggle) return;
            input.dataset.zsPwToggle = '1';

            const wrapper = document.createElement('div');
            wrapper.className = 'relative w-full';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);
            input.classList.add('pr-10');

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('aria-label', 'Show password');
            btn.setAttribute('tabindex', '-1');
            btn.className = 'absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-navy-900 focus:outline-none transition';
            btn.innerHTML = EYE_OPEN;

            btn.addEventListener('click', function () {
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.innerHTML = showing ? EYE_OPEN : EYE_OFF;
                btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            });

            wrapper.appendChild(btn);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { enhancePasswordInputs(document); });
    } else {
        enhancePasswordInputs(document);
    }
})();
</script>
