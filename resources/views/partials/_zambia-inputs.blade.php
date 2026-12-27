<script>
(function () {
    const NETWORKS = {
        Airtel: ['97', '77', '57'],
        MTN: ['96', '76', '56'],
        Zamtel: ['95', '75', '55'],
    };
    const TYPO_DOMAINS = {
        'gmial.com': 'gmail.com',
        'gmai.com': 'gmail.com',
        'gmal.com': 'gmail.com',
        'gmail.con': 'gmail.com',
        'yaho.com': 'yahoo.com',
        'yahoo.con': 'yahoo.com',
        'hotmial.com': 'hotmail.com',
        'outlok.com': 'outlook.com',
    };

    function detectNetwork(val) {
        const d = (val || '').replace(/\D+/g, '');
        let p = '';
        if (d.startsWith('260') && d.length >= 5) p = d.slice(3, 5);
        else if (d.startsWith('0') && d.length >= 3) p = d.slice(1, 3);
        else if (d.length >= 2) p = d.slice(0, 2);
        for (const [net, prefs] of Object.entries(NETWORKS)) {
            if (prefs.includes(p)) return net;
        }
        return null;
    }

    function setHint(input, msg, tone) {
        let hint = input.parentNode.querySelector('[data-zs-hint]');
        if (!hint) {
            hint = document.createElement('p');
            hint.setAttribute('data-zs-hint', '1');
            hint.className = 'mt-1 text-[11px] font-medium';
            input.insertAdjacentElement('afterend', hint);
        }
        hint.textContent = msg || '';
        hint.className = 'mt-1 text-[11px] font-medium ' + (
            tone === 'ok' ? 'text-emerald-700' :
            tone === 'err' ? 'text-rose-600' :
            tone === 'warn' ? 'text-amber-700' : 'text-slate-500'
        );
        hint.style.display = msg ? '' : 'none';
    }

    function formatNrc(val) {
        const d = val.replace(/\D+/g, '').slice(0, 9);
        if (d.length <= 6) return d;
        if (d.length <= 8) return d.slice(0, 6) + '/' + d.slice(6);
        return d.slice(0, 6) + '/' + d.slice(6, 8) + '/' + d.slice(8, 9);
    }

    function attach(input) {
        if (input.dataset.zsValidated) return;
        input.dataset.zsValidated = '1';
        const kind = input.dataset.zsValidate;

        const update = function (onBlur) {
            const raw = (input.value || '').trim();
            if (!raw) { setHint(input, '', ''); return; }

            if (kind === 'nrc') {
                input.value = formatNrc(raw);
                const ok = /^\d{6}\/\d{2}\/[1-3]$/.test(input.value);
                setHint(input, ok ? '✓ Valid NRC format' : (onBlur ? 'Format: XXXXXX/XX/X (ends in 1, 2, or 3)' : 'Format: 123456/10/1'), ok ? 'ok' : (onBlur ? 'err' : 'muted'));
            } else if (kind === 'tpin') {
                input.value = raw.replace(/\D+/g, '').slice(0, 10);
                const ok = input.value.length === 10;
                setHint(input, ok ? '✓ Valid 10-digit TPIN' : (input.value.length + '/10 digits'), ok ? 'ok' : (onBlur ? 'err' : 'muted'));
            } else if (kind === 'ssn') {
                input.value = raw.replace(/[\s-]+/g, '').slice(0, 15);
                const ok = /^[A-Za-z0-9]{6,15}$/.test(input.value);
                setHint(input, ok ? '✓ Valid SSN' : (onBlur ? 'Use 6–15 letters or digits' : ''), ok ? 'ok' : (onBlur ? 'err' : 'muted'));
            } else if (kind === 'phone') {
                const digits = raw.replace(/\D+/g, '');
                let norm = raw;
                if (onBlur) {
                    if (digits.length === 10 && digits.startsWith('0')) norm = '+260' + digits.slice(1);
                    else if (digits.length === 9 && detectNetwork('260' + digits)) norm = '+260' + digits;
                    else if (digits.length === 12 && digits.startsWith('260')) norm = '+' + digits;
                    else if (!raw.startsWith('+') && digits.startsWith('00') && digits.length > 9) norm = '+' + digits.slice(2);
                    input.value = norm;
                }
                const zmOk = /^\+260(97|77|57|96|76|56|95|75|55)\d{7}$/.test(norm);
                const intlOk = !norm.startsWith('+260') && /^\+[1-9]\d{7,14}$/.test(norm);
                const net = detectNetwork(norm);
                if (zmOk) setHint(input, '✓ Valid Zambia (' + net + ')', 'ok');
                else if (intlOk) setHint(input, '✓ Valid international number', 'ok');
                else if (onBlur) setHint(input, 'Use Airtel 097/077/057, MTN 096/076/056, Zamtel 095/075/055, or +country code', 'err');
                else setHint(input, net ? ('Detected ' + net) : '', 'muted');
            } else if (kind === 'email') {
                const parts = raw.toLowerCase().split('@');
                if (parts.length === 2 && TYPO_DOMAINS[parts[1]]) {
                    setHint(input, 'Did you mean ' + parts[0] + '@' + TYPO_DOMAINS[parts[1]] + '?', 'warn');
                } else {
                    setHint(input, '', '');
                }
            }
        };

        input.addEventListener('input', function () { update(false); });
        input.addEventListener('blur', function () { update(true); });
    }

    function boot() {
        document.querySelectorAll('input[data-zs-validate]').forEach(attach);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
