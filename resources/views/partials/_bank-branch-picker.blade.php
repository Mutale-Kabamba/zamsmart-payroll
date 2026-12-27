<script>
(function () {
    const BRANCH_API = @json(route('lookup.banks.branches'));
    const cache = new Map();

    async function fetchBankData(bank, q) {
        const key = (bank || '').toLowerCase() + '::' + (q || '').toLowerCase();
        if (cache.has(key)) return cache.get(key);
        const url = BRANCH_API + '?meta=1&bank=' + encodeURIComponent(bank || '') + '&q=' + encodeURIComponent(q || '');
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!res.ok) return { bank: null, branches: [] };
        const data = await res.json();
        cache.set(key, data);
        return data;
    }

    function setField(form, name, val) {
        const el = form.querySelector('[name="' + name + '"]:not([disabled])') || form.querySelector('[name="' + name + '"]');
        if (!el || val === undefined || val === null) return;
        el.value = String(val);
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function applyBankMeta(form, bankMeta, clearSortIfNone) {
        if (!bankMeta) return;
        setField(form, 'bank_code', bankMeta.bank_code || '');
        setField(form, 'bank_swift_code', bankMeta.swift_code || '');
        if (bankMeta.default_sort_code) {
            setField(form, 'bank_sort_code', bankMeta.default_sort_code);
        } else if (clearSortIfNone) {
            const sortEl = form.querySelector('[name="bank_sort_code"]');
            if (sortEl && !sortEl.dataset.zsUserEdited) sortEl.value = '';
        }

        // Show quiet clearing note (e.g. Natsave via Citibank clearing: 030007)
        let note = form.querySelector('[data-zs-bank-note]');
        if (bankMeta.notes && bankMeta.notes.toLowerCase().includes('clearing')) {
            if (!note) {
                const target = form.querySelector('[name="bank_sort_code"]') || form.querySelector('[name="bank_branch"]');
                if (target) {
                    note = document.createElement('p');
                    note.setAttribute('data-zs-bank-note', '1');
                    note.className = 'mt-1 text-[11px] font-medium text-sky-700';
                    target.insertAdjacentElement('afterend', note);
                }
            }
            if (note) { note.textContent = bankMeta.notes; note.style.display = ''; }
        } else if (note) {
            note.textContent = '';
            note.style.display = 'none';
        }
    }

    function enhanceBranchInput(branchInput) {
        if (branchInput.dataset.zsBranchBound) return;
        branchInput.dataset.zsBranchBound = '1';

        const form = branchInput.closest('form');
        const getBankInput = () => form ? (form.querySelector('[name="bank_name"]:not([disabled])') || form.querySelector('[name="bank_name"]')) : null;
        if (!form) return;

        // Track manual sort code edits so switching bank doesn't clobber intentional overrides
        const sortEl = form.querySelector('[name="bank_sort_code"]');
        if (sortEl) {
            sortEl.addEventListener('input', function (e) {
                if (e.isTrusted) sortEl.dataset.zsUserEdited = '1';
            });
        }

        // Wrap branch input for clean dropdown positioning
        const wrap = document.createElement('div');
        wrap.className = 'relative w-full';
        branchInput.parentNode.insertBefore(wrap, branchInput);
        wrap.appendChild(branchInput);
        branchInput.setAttribute('autocomplete', 'off');

        const menu = document.createElement('div');
        menu.className = 'hidden absolute left-0 right-0 top-full mt-1 z-40 max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 text-xs shadow-sm';
        wrap.appendChild(menu);

        let timer = null;
        let lastQuery = 0;

        async function refresh(autoFillBankOnly) {
            const bankInput = getBankInput();
            const bank = bankInput ? (bankInput.value || '').trim() : '';
            if (!bank) {
                menu.classList.add('hidden');
                return;
            }
            const reqId = ++lastQuery;
            const q = autoFillBankOnly ? '' : (branchInput.value || '').trim();
            const payload = await fetchBankData(bank, q);
            if (reqId !== lastQuery) return;

            applyBankMeta(form, payload.bank, !!autoFillBankOnly);
            if (autoFillBankOnly && document.activeElement !== branchInput) {
                menu.classList.add('hidden');
                return;
            }

            const items = payload.branches || [];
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
                right.className = 'text-[10px] font-mono text-slate-500 shrink-0';
                right.textContent = item.sort_code || (item.province || '').replace(' Province', '');
                btn.appendChild(left);
                btn.appendChild(right);
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    branchInput.value = item.name + (item.town ? ' (' + item.town + ')' : '');
                    branchInput.dispatchEvent(new Event('input', { bubbles: true }));
                    if (item.sort_code) {
                        const s = form.querySelector('[name="bank_sort_code"]');
                        if (s) delete s.dataset.zsUserEdited;
                        setField(form, 'bank_sort_code', item.sort_code);
                    } else if (payload.bank && payload.bank.default_sort_code) {
                        setField(form, 'bank_sort_code', payload.bank.default_sort_code);
                    }
                    menu.classList.add('hidden');
                });
                menu.appendChild(btn);
            });
            menu.classList.remove('hidden');
        }

        branchInput.addEventListener('focus', function () { refresh(false); });
        branchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { refresh(false); }, 150);
        });
        branchInput.addEventListener('blur', function () {
            setTimeout(function () { menu.classList.add('hidden'); }, 140);
        });
        form.addEventListener('change', function (e) {
            if (e.target && e.target.name === 'bank_name') {
                const s = form.querySelector('[name="bank_sort_code"]');
                if (s) delete s.dataset.zsUserEdited;
                refresh(true);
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
