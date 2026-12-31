<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Launching 4 March 2027 — ZamSmart Payroll</title>
    <meta name="description" content="Counting down to the full public launch of ZamSmart Payroll on 4 March 2027. Meet our contributors and add your expertise to shape the build.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Titillium Web', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        .zs-hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #031533 0%, #05214f 55%, #0d3b7d 100%);
            color: #ffffff;
            min-height: 78vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 72px 24px 64px;
            text-align: center;
        }
        .zs-glow-1 {
            position: absolute; right: -120px; top: -120px;
            width: 420px; height: 420px; border-radius: 50%;
            background: radial-gradient(circle, rgba(74,168,255,0.22) 0%, transparent 70%);
            pointer-events: none;
        }
        .zs-glow-2 {
            position: absolute; left: -120px; bottom: -100px;
            width: 380px; height: 380px; border-radius: 50%;
            background: radial-gradient(circle, rgba(56,189,248,0.14) 0%, transparent 70%);
            pointer-events: none;
        }
        .zs-hero-inner { position: relative; max-width: 820px; width: 100%; margin: 0 auto; }
        .zs-brand {
            display: inline-flex; align-items: center; gap: 10px;
            font-size: 20px; font-weight: 700; color: #fff; margin-bottom: 28px; letter-spacing: -0.01em;
        }
        .zs-brand-mark { width: 24px; height: 24px; background: #4aa8ff; display: inline-block; }
        .zs-brand span.accent { color: #4aa8ff; font-weight: 600; }
        .zs-pill {
            display: inline-flex; align-items: center; gap: 8px;
            border: 1px solid rgba(74,168,255,0.45);
            background: rgba(74,168,255,0.12);
            color: #7cc4ff;
            border-radius: 999px;
            padding: 6px 16px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 0.16em; text-transform: uppercase;
        }
        .zs-dot {
            width: 8px; height: 8px; border-radius: 50%; background: #4aa8ff;
            animation: zsPulse 2s infinite;
        }
        @keyframes zsPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.35; } }
        .zs-title {
            margin: 22px 0 0;
            font-size: clamp(32px, 5.5vw, 58px);
            font-weight: 700;
            line-height: 1.08;
            letter-spacing: -0.02em;
            color: #ffffff;
        }
        .zs-title .accent { color: #4aa8ff; font-weight: 300; }
        .zs-subtitle {
            margin: 18px auto 0;
            max-width: 600px;
            font-size: 17px;
            line-height: 1.55;
            color: rgba(255,255,255,0.78);
        }
        .zs-alert {
            margin: 22px auto 0; max-width: 540px;
            padding: 12px 18px; border-radius: 10px;
            border: 1px solid rgba(52,211,153,0.45);
            background: rgba(16,185,129,0.16);
            color: #d1fae5; font-size: 14px; font-weight: 600;
        }
        .zs-grid {
            margin: 40px auto 0;
            max-width: 680px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }
        @media (max-width: 560px) { .zs-grid { grid-template-columns: repeat(2, 1fr); } }
        .zs-card {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.16);
            border-radius: 16px;
            padding: 22px 12px;
            backdrop-filter: blur(8px);
        }
        .zs-card.sec {
            background: rgba(74,168,255,0.13);
            border-color: rgba(74,168,255,0.45);
        }
        .zs-num {
            font-size: clamp(32px, 5vw, 48px);
            font-weight: 700; line-height: 1;
            font-variant-numeric: tabular-nums;
            color: #ffffff;
        }
        .zs-card.sec .zs-num { color: #7cc4ff; }
        .zs-lbl {
            margin-top: 8px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 0.16em; text-transform: uppercase;
            color: rgba(255,255,255,0.62);
        }
        .zs-card.sec .zs-lbl { color: rgba(124,196,255,0.85); }
        .zs-actions {
            margin-top: 40px;
            display: flex; flex-wrap: wrap;
            align-items: center; justify-content: center; gap: 14px;
        }
        .zs-btn-primary {
            appearance: none; border: none; cursor: pointer;
            background: #4aa8ff; color: #031533;
            font-family: inherit; font-size: 14px; font-weight: 700;
            padding: 13px 26px; border-radius: 10px;
            box-shadow: 0 10px 25px rgba(74,168,255,0.28);
            transition: background 0.18s ease, transform 0.18s ease;
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
        }
        .zs-btn-primary:hover { background: #74beff; transform: translateY(-1px); }
        .zs-btn-ghost {
            border: 1px solid rgba(255,255,255,0.32);
            color: #ffffff; font-size: 14px; font-weight: 600;
            padding: 12px 22px; border-radius: 10px;
            text-decoration: none; transition: border-color 0.18s ease;
        }
        .zs-btn-ghost:hover { border-color: #ffffff; }

        /* Contributors Slider */
        .zs-slider-section {
            padding: 56px 24px 72px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        .zs-slider-wrap { max-width: 780px; margin: 0 auto; }
        .zs-slider-head {
            display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 24px;
        }
        .zs-eyebrow {
            font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #2b8be6; margin: 0;
        }
        .zs-section-title { margin: 4px 0 0; font-size: 26px; font-weight: 700; color: #05214f; }
        .zs-arrows { display: flex; gap: 8px; flex-shrink: 0; }
        .zs-arrow {
            width: 36px; height: 36px; border-radius: 50%;
            border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;
            font-size: 16px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;
            transition: border-color 0.15s ease;
        }
        .zs-arrow:hover { border-color: #05214f; }
        .zs-slide {
            display: none;
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px;
            padding: 26px 28px;
            box-shadow: 0 2px 10px rgba(15,23,42,0.04);
        }
        .zs-slide.active { display: flex; gap: 18px; align-items: flex-start; }
        @media (max-width: 560px) { .zs-slide.active { flex-direction: column; } }
        .zs-avatar {
            width: 60px; height: 60px; border-radius: 50%; flex-shrink: 0;
            background: #05214f; color: #ffffff; font-weight: 700; font-size: 18px;
            display: flex; align-items: center; justify-content: center;
            object-fit: cover; border: 2px solid #4aa8ff;
        }
        .zs-c-name {
            margin: 0; font-size: 18px; font-weight: 700; color: #0f172a;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .zs-c-meta { margin: 2px 0 0; font-size: 12px; color: #64748b; font-weight: 600; }
        .zs-c-bio { margin: 10px 0 0; font-size: 14px; color: #475569; line-height: 1.55; }
        .zs-dots { margin-top: 18px; display: flex; justify-content: center; gap: 8px; }
        .zs-dot-btn {
            height: 8px; width: 8px; border-radius: 999px; border: none;
            background: #cbd5e1; cursor: pointer; padding: 0; transition: all 0.25s ease;
        }
        .zs-dot-btn.active { width: 24px; background: #05214f; }
        .zs-bottom-cta { margin-top: 32px; text-align: center; }
        .zs-btn-navy {
            appearance: none; border: none; cursor: pointer;
            background: #05214f; color: #ffffff;
            font-family: inherit; font-size: 14px; font-weight: 600;
            padding: 12px 24px; border-radius: 10px;
            transition: background 0.18s ease;
        }
        .zs-btn-navy:hover { background: #0b2e69; }

        /* Modal */
        .zs-modal {
            display: none; position: fixed; inset: 0; z-index: 999;
            align-items: center; justify-content: center; padding: 16px;
            background: rgba(3,21,51,0.75); backdrop-filter: blur(4px);
        }
        .zs-modal.open { display: flex; }
        .zs-modal-panel {
            position: relative; width: 100%; max-width: 500px;
            background: #ffffff; border-radius: 16px; padding: 28px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.35);
            max-height: 92vh; overflow-y: auto;
        }
        .zs-close {
            position: absolute; top: 14px; right: 16px;
            border: none; background: transparent; cursor: pointer;
            font-size: 24px; line-height: 1; color: #94a3b8;
            width: 32px; height: 32px; border-radius: 50%;
        }
        .zs-close:hover { background: #f1f5f9; color: #0f172a; }
        .zs-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        @media (max-width: 520px) { .zs-form-row { grid-template-columns: 1fr; } }
        .zs-field { margin-bottom: 12px; }
        .zs-field label { display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px; }
        .zs-field input, .zs-field textarea {
            width: 100%; font-family: inherit; font-size: 14px;
            border: 1px solid #cbd5e1; border-radius: 8px; padding: 9px 12px; color: #0f172a;
        }
        .zs-field input:focus, .zs-field textarea:focus {
            outline: none; border-color: #4aa8ff; box-shadow: 0 0 0 3px rgba(74,168,255,0.2);
        }
        .zs-err {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: 8px; padding: 8px 12px; font-size: 12px; margin-bottom: 12px;
        }
        .hidden { display: none !important; }
    </style>
</head>
<body>

<section class="zs-hero">
    <div class="zs-glow-1"></div>
    <div class="zs-glow-2"></div>
    <div class="zs-hero-inner">
        <div class="zs-brand">
            <span class="zs-brand-mark"></span>
            <span>ZamSmart <span class="accent">Payroll</span></span>
        </div><br>

        <span class="zs-pill"><span class="zs-dot"></span> Launching 4 March 2027</span>

        <h1 class="zs-title">
            Building Zambia's Smartest<br>
            <span class="accent">Payroll &amp; HR Platform.</span>
        </h1>
        <p class="zs-subtitle">
            Crafted with real Zambian HR leaders, chartered accountants, and payroll practitioners. We go fully live on <strong style="color:#fff;">4 March 2027</strong>.
        </p>

        @if(session('success'))
            <div class="zs-alert">{{ session('success') }}</div>
        @endif

        <div id="zs-cd-grid" class="zs-grid">
            <div class="zs-card"><div id="zs-cd-days" class="zs-num">--</div><div class="zs-lbl">Days</div></div>
            <div class="zs-card"><div id="zs-cd-hours" class="zs-num">--</div><div class="zs-lbl">Hours</div></div>
            <div class="zs-card"><div id="zs-cd-minutes" class="zs-num">--</div><div class="zs-lbl">Minutes</div></div>
            <div class="zs-card sec"><div id="zs-cd-seconds" class="zs-num">--</div><div class="zs-lbl">Seconds</div></div>
        </div>

        <div id="zs-cd-live" class="hidden zs-alert" style="font-size:22px; padding:18px 28px;">
            ZamSmart Payroll is Live!
        </div>

        <div class="zs-actions">
            <button type="button" data-open-build-modal class="zs-btn-primary">+ Add to the Build</button>
            <a href="{{ route('contributors.index') }}" class="zs-btn-ghost">View All Contributors &rarr;</a>
        </div>
    </div>
</section>

@if($contributors->isNotEmpty())
<section class="zs-slider-section">
    <div class="zs-slider-wrap">
        <div class="zs-slider-head">
            <div>
                <p class="zs-eyebrow">Built With Practitioners</p>
                <h2 class="zs-section-title">Professionals Shaping ZamSmart</h2>
            </div>
            @if($contributors->count() > 1)
                <div class="zs-arrows">
                    <button type="button" id="zs-prev-slide" class="zs-arrow" aria-label="Previous">&larr;</button>
                    <button type="button" id="zs-next-slide" class="zs-arrow" aria-label="Next">&rarr;</button>
                </div>
            @endif
        </div>

        @foreach($contributors as $idx => $c)
            <div data-zs-slide="{{ $idx }}" class="zs-slide {{ $idx === 0 ? 'active' : '' }}">
                @if($avatar = $c->avatarUrl())
                    <img src="{{ $avatar }}" alt="{{ $c->name }}" class="zs-avatar">
                @else
                    <div class="zs-avatar">{{ $c->initials() }}</div>
                @endif
                <div style="min-width:0; flex:1;">
                    <h3 class="zs-c-name">
                        {{ $c->name }}
                        @if($c->is_featured)
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="#4aa8ff" aria-hidden="true"><path d="M12 2l2.4 2.1 3.2-.3 1.2 3 2.9 1.5-.8 3.1 1.6 2.8-2.2 2.3.1 3.2-3.1.8-1.6 2.8-3-1.2-3 1.2-1.6-2.8-3.1-.8.1-3.2-2.2-2.3 1.6-2.8-.8-3.1 2.9-1.5 1.2-3 3.2.3L12 2zm-1.1 13.7l5.3-5.3-1.4-1.4-3.9 3.9-1.8-1.8-1.4 1.4 3.2 3.2z"/></svg>
                        @endif
                    </h3>
                    <p class="zs-c-meta">{{ $c->role_title }}@if($c->organization) <span style="color:#cbd5e1; margin:0 4px;">|</span> {{ $c->organization }}@endif</p>
                    <p class="zs-c-bio">{{ $c->contribution ?: 'Contributing expertise to make Zambian payroll simple, accurate, and compliant.' }}</p>
                </div>
            </div>
        @endforeach

        @if($contributors->count() > 1)
            <div class="zs-dots">
                @foreach($contributors as $idx => $c)
                    <button type="button" data-zs-dot="{{ $idx }}" class="zs-dot-btn {{ $idx === 0 ? 'active' : '' }}" aria-label="Go to {{ $c->name }}"></button>
                @endforeach
            </div>
        @endif

        <div class="zs-bottom-cta">
            <button type="button" data-open-build-modal class="zs-btn-navy">
                Are you in HR, Finance, Tax or Tech? Add to the Build &rarr;
            </button>
        </div>
    </div>
</section>
@endif

<div id="zs-build-modal" class="zs-modal {{ $errors->any() ? 'open' : '' }}">
    <div id="zs-build-modal-panel" class="zs-modal-panel">
        <button type="button" data-close-build-modal class="zs-close" aria-label="Close">&times;</button>
        <p class="zs-eyebrow" style="margin-bottom:4px;">Shape ZamSmart</p>
        <h2 style="margin:0; font-size:24px; color:#05214f;">Add to the Build</h2>
        <p style="margin:6px 0 18px; font-size:13px; color:#64748b;">Share a compliance tip, workflow challenge, feature idea, or offer to review before our 4 March 2027 launch.</p>

        @if($errors->any())
            <div class="zs-err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('countdown.contribute') }}">
            @csrf
            <div class="zs-form-row">
                <div class="zs-field">
                    <label>Full Name *</label>
                    <input name="name" value="{{ old('name') }}" required placeholder="e.g. Chanda Mulenga">
                </div>
                <div class="zs-field">
                    <label>Email *</label>
                    <input name="email" type="email" value="{{ old('email') }}" required placeholder="you@company.co.zm">
                </div>
            </div>
            <div class="zs-form-row">
                <div class="zs-field">
                    <label>Phone / WhatsApp</label>
                    <input name="phone" value="{{ old('phone') }}" placeholder="+260 977 000 000">
                </div>
                <div class="zs-field">
                    <label>Role / Organization</label>
                    <input name="company" value="{{ old('company') }}" placeholder="e.g. HR Manager | Acme Ltd">
                </div>
            </div>
            <div class="zs-field">
                <label>Your Contribution / Feedback *</label>
                <textarea name="message" rows="4" required placeholder="Tell us what workflow, rule, report, or feature would make ZamSmart even better for Zambia…">{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="zs-btn-navy" style="width:100%; padding:12px;">Submit Contribution &rarr;</button>
        </form>
    </div>
</div>

<script>
(function () {
    const target = new Date('2027-03-04T00:00:00+02:00').getTime();
    const elD = document.getElementById('zs-cd-days');
    const elH = document.getElementById('zs-cd-hours');
    const elM = document.getElementById('zs-cd-minutes');
    const elS = document.getElementById('zs-cd-seconds');
    const elGrid = document.getElementById('zs-cd-grid');
    const elLive = document.getElementById('zs-cd-live');
    const pad = (n) => String(n).padStart(2, '0');

    function tick() {
        const diff = target - Date.now();
        if (diff <= 0) {
            elGrid?.classList.add('hidden');
            elLive?.classList.remove('hidden');
            return;
        }
        if (elD) elD.textContent = String(Math.floor(diff / 86400000));
        if (elH) elH.textContent = pad(Math.floor((diff % 86400000) / 3600000));
        if (elM) elM.textContent = pad(Math.floor((diff % 3600000) / 60000));
        if (elS) elS.textContent = pad(Math.floor((diff % 60000) / 1000));
    }
    tick();
    setInterval(tick, 1000);

    const slides = Array.from(document.querySelectorAll('[data-zs-slide]'));
    const dots = Array.from(document.querySelectorAll('[data-zs-dot]'));
    let current = 0;

    function showSlide(idx) {
        if (!slides.length) return;
        current = (idx + slides.length) % slides.length;
        slides.forEach((el, i) => el.classList.toggle('active', i === current));
        dots.forEach((dot, i) => dot.classList.toggle('active', i === current));
    }
    document.getElementById('zs-prev-slide')?.addEventListener('click', () => showSlide(current - 1));
    document.getElementById('zs-next-slide')?.addEventListener('click', () => showSlide(current + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => showSlide(i)));
    if (slides.length > 1) setInterval(() => showSlide(current + 1), 5000);

    const modal = document.getElementById('zs-build-modal');
    const panel = document.getElementById('zs-build-modal-panel');
    const openModal = () => { modal?.classList.add('open'); document.body.style.overflow = 'hidden'; };
    const closeModal = () => { modal?.classList.remove('open'); document.body.style.overflow = ''; };

    document.querySelectorAll('[data-open-build-modal]').forEach((b) => b.addEventListener('click', openModal));
    document.querySelectorAll('[data-close-build-modal]').forEach((b) => b.addEventListener('click', closeModal));
    modal?.addEventListener('click', (e) => { if (panel && !panel.contains(e.target)) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
})();
</script>
</body>
</html>
