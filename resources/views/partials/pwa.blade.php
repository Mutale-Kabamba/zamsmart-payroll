{{-- Installable app + offline portal. The service worker only keeps the employee portal and recent payslips. --}}
<script>
    window.zsClearPrivate = function () {
        if ('caches' in window) {
            caches.keys().then((keys) => keys.filter((k) => k.startsWith('zs-private')).forEach((k) => caches.delete(k)));
        }
    };
    @if(! auth()->user()->isEmployerStaff() && ! auth()->user()->isSuperAdmin())
        if ('serviceWorker' in navigator && window.isSecureContext) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
        }
    @endif
</script>
