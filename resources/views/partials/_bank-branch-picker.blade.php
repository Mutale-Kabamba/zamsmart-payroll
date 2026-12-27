<script>
(function () {
    const BRANCH_API = @json(route('lookup.banks.branches'));
    const cache = new Map();

    async function fetchBranches(bank, q) {
        const key = (bank || '').toLowerCase() + '::' + (q || '').toLowerCase();
        if (cache.has(key)) return cache.get(key);
        const url = BRANCH_API + '?bank=' + encodeURIComponent(bank || '') + '&q=' + encodeURIComponent(q || '');
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!res.ok) return [];
        const data = await res.json();
        cache.set(key, data);
        return data;
    }

    function enhanceBranchInput(branchInput) {
        if (branchInput.dataset.zsBranchBound) return;
        branchInput.dataset.zsBranchBound = '1';

        const form = branchInput.closest('form');
        const getBankInput = () => form ? (form.querySelector('[name="bank_name"]:not([disabled])') || form.querySelector('[name="bank_name"]')) : null;
        if (!form) return;

        // Wrap branch input for clean dropdown positioning
        const wrap = document.createElement('div');
        wrap.className = 'relative w-full';
        branchInput.parentNode.insertBefore(wrap, branchInput);
        wrap.appendChild(branchInput);
        branchInput.setAttribute('autocomplete', 'off');

        const menu = document.createElement('div');
        menu.className = 'hidden absolute left-0 right-0 top-full mt-1 z-40 max-h-56 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 text-xs shadow-sm';
        wrap.appendChild(menu);

        let timer = null;
        let lastQuery = 0;

        async function refresh() {
            const bankInput = getBankInput();
            const bank = bankInput ? (bankInput.value || '').trim() : '';
            if (!bank) {
                menu.classList.add('hidden');
                return;
            }
            const reqId = ++lastQuery;
            const q = (branchInput.value || '').trim();
            const items = await fetchBranches(bank, q);
            if (reqId !== lastQuery) return;

            menu.innerHTML = '';
            if (!items.length) {
                if (q) {
                    const note = document.createElement('div');
                    note.className = 'px-3 py-2 text-slate-400';
                    note.textContent = 'No match — keep typing to use "' + q + '"';
                    menu.appendChild(note);
                    menu.classList.remove('hidden');
                } else {
                    menu.classList.add('hidden');
                }
                return;
            }

            items.forEach(function (item) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full px-3 py-2 text-left hover:bg-slate-50 flex items-center justify-between gap-2';
                const left = document.createElement('span');
                left.className = 'font-medium text-slate-800 truncate';
                left.textContent = item.name + (item.town ? ' — ' + item.town : '');
                const right = document.createElement('span');
                right.className = 'text-[10px] text-slate-400 shrink-0';
                right.textContent = (item.province || '').replace(' Province', '');
                btn.appendChild(left);
                btn.appendChild(right);
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    branchInput.value = item.name + (item.town ? ' (' + item.town + ')' : '');
                    branchInput.dispatchEvent(new Event('input', { bubbles: true }));
                    menu.classList.add('hidden');
                });
                menu.appendChild(btn);
            });
            menu.classList.remove('hidden');
        }

        branchInput.addEventListener('focus', refresh);
        branchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(refresh, 160);
        });
        branchInput.addEventListener('blur', function () {
            setTimeout(function () { menu.classList.add('hidden'); }, 140);
        });
        form.addEventListener('change', function (e) {
            if (e.target && e.target.name === 'bank_name' && document.activeElement === branchInput) {
                refresh();
            }
        });
    }

    function boot() {
        document.querySelectorAll('input[name="bank_branch"]').forEach(enhanceBranchInput);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
