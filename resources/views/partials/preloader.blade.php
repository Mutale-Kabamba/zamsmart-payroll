{{-- Minimal, flat, Light/Dark-aware app preloader (auto-dismisses cleanly on load) --}}
<div id="zs-preloader" aria-hidden="true"
     style="position:fixed;inset:0;z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:#f8fafc;transition:opacity 260ms ease,visibility 260ms ease;">
    <div style="height:40px;width:40px;border-radius:12px;background:#05214f;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:16px;letter-spacing:-0.02em;">Z</div>
    <div style="width:96px;height:3px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
        <div id="zs-preloader-bar" style="width:38%;height:100%;border-radius:999px;background:#4aa8ff;animation:zs-slide 950ms ease-in-out infinite;"></div>
    </div>
</div>
<style>
    html[data-zs-mode="dark"] #zs-preloader { background: #0b1120 !important; }
    html[data-zs-mode="dark"] #zs-preloader-bar { background: #4aa8ff !important; }
    @keyframes zs-slide {
        0%   { transform: translateX(-110%); }
        100% { transform: translateX(280%); }
    }
    #zs-preloader.zs-done { opacity: 0; visibility: hidden; pointer-events: none; }
</style>
<script>
(function () {
    // If launched as an installed PWA on the marketing landing page, go straight into the app.
    try {
        var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (isStandalone && window.location.pathname === '/') {
            window.location.replace('/dashboard?source=pwa');
            return;
        }
    } catch (e) {}

    // Show preloader ONLY once when opening the app (per tab/session), never on internal page clicks.
    var alreadyOpened = false;
    try {
        alreadyOpened = sessionStorage.getItem('zs_app_opened') === '1';
        if (!alreadyOpened) {
            sessionStorage.setItem('zs_app_opened', '1');
        }
    } catch (e) {}

    var hidden = false;
    function hide(immediate) {
        if (hidden) return;
        hidden = true;
        var el = document.getElementById('zs-preloader');
        if (!el) return;
        if (immediate) {
            if (el.parentNode) el.parentNode.removeChild(el);
            return;
        }
        el.classList.add('zs-done');
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 300);
    }

    if (alreadyOpened) {
        hide(true);
    } else if (document.readyState === 'complete') {
        hide(false);
    } else {
        window.addEventListener('load', function () { hide(false); }, { once: true });
        document.addEventListener('DOMContentLoaded', function () { setTimeout(function () { hide(false); }, 260); }, { once: true });
        setTimeout(function () { hide(false); }, 1800); // hard safety fallback
    }
})();
</script>
