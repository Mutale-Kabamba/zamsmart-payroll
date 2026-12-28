{{-- Minimal, flat, Light/Dark-aware app preloader (shown cleanly on app open & login) --}}
<div id="zs-preloader" aria-hidden="true"
     style="position:fixed;inset:0;z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:#f8fafc;transition:opacity 280ms ease,visibility 280ms ease;">
    <div style="height:42px;width:42px;border-radius:12px;background:#05214f;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:17px;letter-spacing:-0.02em;">Z</div>
    <div style="width:100px;height:3px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
        <div id="zs-preloader-bar" style="width:40%;height:100%;border-radius:999px;background:#4aa8ff;animation:zs-slide 900ms ease-in-out infinite;"></div>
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
    var hidden = false;
    function hide() {
        if (hidden) return;
        hidden = true;
        var el = document.getElementById('zs-preloader');
        if (!el) return;
        el.classList.add('zs-done');
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 320);
    }
    if (document.readyState === 'complete') {
        setTimeout(hide, 320);
    } else {
        window.addEventListener('load', function () { setTimeout(hide, 280); }, { once: true });
        document.addEventListener('DOMContentLoaded', function () { setTimeout(hide, 420); }, { once: true });
        setTimeout(hide, 1800); // hard safety fallback
    }
})();
</script>
