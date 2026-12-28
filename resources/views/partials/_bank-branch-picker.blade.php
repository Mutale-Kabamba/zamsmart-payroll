@php
    // Embedded lightweight fallback map so Bank Code, SWIFT/BIC & default Sort Code populate
    // instantaneously (0ms) on selection even before API fetch completes or if DB cache is cold.
    $__bozMeta = [
        'ab bank' => ['bank_code' => '21', 'swift_code' => 'ABBAZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'absa' => ['bank_code' => '02', 'swift_code' => 'BARCZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'barclays' => ['bank_code' => '02', 'swift_code' => 'BARCZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'access' => ['bank_code' => '11 / 35', 'swift_code' => 'AZAMZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank (legacy Atlas Mara / Access)'],
        'atlas mara' => ['bank_code' => '11 / 35', 'swift_code' => 'AZAMZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'boc' => ['bank_code' => '', 'swift_code' => 'BKCHZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'bank of china' => ['bank_code' => '', 'swift_code' => 'BKCHZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'citibank' => ['bank_code' => '03', 'swift_code' => 'CITIZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'ecobank' => ['bank_code' => '36', 'swift_code' => 'ECOCZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'fab' => ['bank_code' => '34', 'swift_code' => 'FALLZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'first alliance' => ['bank_code' => '34', 'swift_code' => 'FALLZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'fcb' => ['bank_code' => '28', 'swift_code' => 'FRCGZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'first capital' => ['bank_code' => '28', 'swift_code' => 'FRCGZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'fnb' => ['bank_code' => '26', 'swift_code' => 'FIRNZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'first national' => ['bank_code' => '26', 'swift_code' => 'FIRNZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'indo-zambia' => ['bank_code' => '09', 'swift_code' => 'INZAZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'indo zambia' => ['bank_code' => '09', 'swift_code' => 'INZAZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'stanbic' => ['bank_code' => '04', 'swift_code' => 'SBICZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'stanchart' => ['bank_code' => '06', 'swift_code' => 'SCBLZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'standard chartered' => ['bank_code' => '06', 'swift_code' => 'SCBLZMLX', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'uba' => ['bank_code' => '37', 'swift_code' => 'UNAFZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'united bank for africa' => ['bank_code' => '37', 'swift_code' => 'UNAFZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'zanaco' => ['bank_code' => '01', 'swift_code' => 'ZNCOZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'zicb' => ['bank_code' => '', 'swift_code' => 'ZICBZMLU', 'default_sort_code' => '', 'notes' => 'Commercial Bank'],
        'natsave' => ['bank_code' => '58', 'swift_code' => 'NSCBZML1', 'default_sort_code' => '030007', 'notes' => 'Via Citibank clearing: 030007'],
        'national savings' => ['bank_code' => '58', 'swift_code' => 'NSCBZML1', 'default_sort_code' => '030007', 'notes' => 'Via Citibank clearing: 030007'],
    ];

    $__bozSortCodes = [
        '02' => [
            'kafue house' => '020001', 'head office' => '020002', 'elunda' => '020002',
            'mutaba' => '020016', 'lusaka business' => '020016', 'longacres' => '020017',
            'prestige' => '020017', 'manda hill' => '020049', 'livingstone' => '021012',
            'kitwe' => '020209', 'ndola' => '020125',
        ],
        '26' => [
            'commercial' => '260001', 'industrial' => '260002', 'head office' => '260005',
            'manda hill' => '260014', 'chilenje' => '260046', 'kitwe' => '260212',
            'mukuba' => '260243', 'ndola' => '260103',
        ],
        '09' => [
            'head office' => '090000', 'lusaka main' => '090001', 'kamwala' => '090004',
            'livingstone' => '091010', 'kitwe' => '090208', 'ndola' => '090107',
        ],
        '04' => [
            'head office' => '040000', 'lusaka main' => '040002', 'industrial' => '040007',
            'mulungushi' => '040015', 'livingstone' => '041017', 'kitwe' => '040206',
            'ndola' => '040103',
        ],
        '06' => [
            'manda hill' => '060030', 'north end' => '060043', 'northend' => '060043',
            'livingstone' => '061018', 'kitwe' => '060228', 'zambia way' => '060228',
            'ndola' => '060171', 'buteko' => '060171',
        ],
        '01' => [
            'head office' => '010001', 'lusaka business' => '010003', 'cairo' => '010040',
            'acacia' => '010086', 'manda hill' => '010078', 'woodlands' => '010085',
            'livingstone' => '011044', 'kitwe' => '010245', 'obote' => '010245',
            'ndola' => '010142',
        ],
        '58' => ['' => '030007'],
    ];
@endphp
<script>
(function () {
    const BRANCH_API = @json(route('lookup.banks.branches'));
    const LOCAL_BANKS = @json($__bozMeta);
    const LOCAL_SORTS = @json($__bozSortCodes);
    const cache = new Map();

    function matchLocalBank(raw) {
        const clean = (raw || '').toLowerCase().trim();
        if (!clean) return null;
        for (const [needle, meta] of Object.entries(LOCAL_BANKS)) {
            if (clean.includes(needle)) return meta;
        }
        return null;
    }

    function matchLocalSort(bankMeta, branchName) {
        if (!bankMeta) return '';
        const code = (bankMeta.bank_code || '').trim();
        const table = LOCAL_SORTS[code];
        if (!table) return bankMeta.default_sort_code || '';
        const b = (branchName || '').toLowerCase().trim();
        if (!b) return bankMeta.default_sort_code || '';
        for (const [needle, sort] of Object.entries(table)) {
            if (needle === '' || b.includes(needle)) return sort;
        }
        return bankMeta.default_sort_code || '';
    }

    async function fetchBankData(bank, q) {
        const key = (bank || '').toLowerCase() + '::' + (q || '').toLowerCase();
        if (cache.has(key)) return cache.get(key);
        try {
            const url = BRANCH_API + '?meta=1&bank=' + encodeURIComponent(bank || '') + '&q=' + encodeURIComponent(q || '');
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) return { bank: null, branches: [] };
            const data = await res.json();
            cache.set(key, data);
            return data;
        } catch (e) {
            return { bank: null, branches: [] };
        }
    }

    function setField(form, name, val) {
        const el = form.querySelector('[name="' + name + '"]:not([disabled])') || form.querySelector('[name="' + name + '"]');
        if (!el || val === undefined || val === null) return;
        el.value = String(val);
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function applyBankMeta(form, bankMeta, clearSortIfNone) {
        if (!bankMeta) return;
        // NEVER overwrite a populated Bank Code / SWIFT with null or empty string from a cold/unseeded API row
        if (bankMeta.bank_code) {
            setField(form, 'bank_code', bankMeta.bank_code);
        }
        if (bankMeta.swift_code) {
            setField(form, 'bank_swift_code', bankMeta.swift_code);
        }
        if (bankMeta.default_sort_code) {
            setField(form, 'bank_sort_code', bankMeta.default_sort_code);
        } else if (clearSortIfNone) {
            const sortEl = form.querySelector('[name="bank_sort_code"]');
            if (sortEl && !sortEl.dataset.zsUserEdited) sortEl.value = '';
        }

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
        if (!form) return;
        const getBankInput = () => form.querySelector('[name="bank_name"]:not([disabled])') || form.querySelector('[name="bank_name"]');

        const sortEl = form.querySelector('[name="bank_sort_code"]');
        if (sortEl) {
            sortEl.addEventListener('input', function (e) {
                if (e.isTrusted) sortEl.dataset.zsUserEdited = '1';
            });
        }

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

        let lastBankVal = '';

        async function onBankChanged() {
            const bankInput = getBankInput();
            const bankVal = bankInput ? (bankInput.value || '').trim() : '';

            // When bank changes, clear stale branch & dropdown from the previous bank so ONLY this bank's branches show
            if (lastBankVal && bankVal.toLowerCase() !== lastBankVal.toLowerCase()) {
                branchInput.value = '';
                branchInput.dispatchEvent(new Event('input', { bubbles: true }));
                menu.innerHTML = '';
                menu.classList.add('hidden');
                setField(form, 'bank_code', '');
                setField(form, 'bank_swift_code', '');
                setField(form, 'bank_sort_code', '');
            }
            lastBankVal = bankVal;

            if (!bankVal) return;

            const s = form.querySelector('[name="bank_sort_code"]');
            if (s) delete s.dataset.zsUserEdited;

            // Instant 0ms local fill for Bank Code, SWIFT/BIC & default clearing Sort Code
            const localMeta = matchLocalBank(bankVal);
            if (localMeta) {
                applyBankMeta(form, localMeta, true);
                const localSort = matchLocalSort(localMeta, branchInput.value);
                if (localSort) setField(form, 'bank_sort_code', localSort);
            }

            // Then sync with live API (only fills non-empty values, never wipes local fill)
            const payload = await fetchBankData(bankVal, '');
            if (payload && payload.bank) {
                applyBankMeta(form, payload.bank, false);
            }
        }

        async function refresh() {
            const bankInput = getBankInput();
            const bank = bankInput ? (bankInput.value || '').trim() : '';
            if (!bank) {
                menu.classList.add('hidden');
                return;
            }
            const reqId = ++lastQuery;
            const q = (branchInput.value || '').trim();

            // Instant local sort-code fill if user types a known branch name directly
            const localMeta = matchLocalBank(bank);
            if (localMeta) {
                const localSort = matchLocalSort(localMeta, q);
                if (localSort) setField(form, 'bank_sort_code', localSort);
            }

            const payload = await fetchBankData(bank, q);
            if (reqId !== lastQuery) return;
            if (payload && payload.bank) applyBankMeta(form, payload.bank, false);

            const items = (payload && payload.branches) || [];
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
                const sortCode = item.sort_code || matchLocalSort(localMeta, item.name);
                const right = document.createElement('span');
                right.className = 'text-[10px] font-mono text-slate-500 shrink-0';
                right.textContent = sortCode || (item.province || '').replace(' Province', '');
                btn.appendChild(left);
                btn.appendChild(right);
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    branchInput.value = item.name + (item.town ? ' (' + item.town + ')' : '');
                    branchInput.dispatchEvent(new Event('input', { bubbles: true }));
                    const s = form.querySelector('[name="bank_sort_code"]');
                    if (s) delete s.dataset.zsUserEdited;
                    if (sortCode) setField(form, 'bank_sort_code', sortCode);
                    menu.classList.add('hidden');
                });
                menu.appendChild(btn);
            });
            menu.classList.remove('hidden');
        }

        branchInput.addEventListener('focus', refresh);
        branchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(refresh, 150);
        });
        branchInput.addEventListener('blur', function () {
            setTimeout(function () { menu.classList.add('hidden'); }, 140);
        });

        // Remember initial bank value so switching banks clears stale branches
        const initialBank = getBankInput();
        lastBankVal = initialBank ? (initialBank.value || '').trim() : '';

        // Listen to BOTH change AND input on bank_name (covers <select>, <datalist>, typing, and autofill)
        form.addEventListener('change', function (e) {
            if (e.target && e.target.name === 'bank_name') onBankChanged();
        });
        form.addEventListener('input', function (e) {
            if (e.target && e.target.name === 'bank_name') onBankChanged();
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
