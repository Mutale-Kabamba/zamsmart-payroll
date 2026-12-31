<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Launching 4 March 2027 — ZamSmart Payroll</title>
    <meta name="description" content="Counting down to the full public launch of ZamSmart Payroll on 4 March 2027. Meet our contributors and share your HR, finance, or payroll expertise.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0; padding: 0;
            width: 100%;
            overflow-x: hidden;
            overscroll-behavior-x: none;
            font-family: 'Titillium Web', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #031533;
            color: #ffffff;
            -webkit-font-smoothing: antialiased;
        }
        html.zs-modal-open,
        body.zs-modal-open {
            overflow: hidden !important;
            overscroll-behavior: none !important;
        }
        body.zs-modal-open {
            position: fixed !important;
            left: 0;
            right: 0;
            width: 100%;
        }
        .zs-shell {
            position: relative;
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
            min-height: 100dvh;
            min-height: 100svh;
            background: linear-gradient(135deg, #031533 0%, #05214f 55%, #0d3b7d 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 20px;
            text-align: center;
        }
        @media (min-width: 900px) and (min-height: 760px) {
            .zs-shell { height: 100dvh; padding: 20px 28px; }
        }
        .zs-mobile-hero {
            display: contents;
        }
        @media (max-width: 600px) {
            .zs-shell { padding: 0 16px 28px; justify-content: flex-start; min-height: auto; }
            .zs-inner { gap: 18px; }
            .zs-mobile-hero {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 13px;
                min-height: 100dvh;
                width: 100%;
                padding: 18px 0;
            }
            .zs-brand { font-size: 18px; }
            .zs-brand-mark { width: 20px; height: 20px; }
            .zs-early-note { margin: -6px 0 0; font-size: 11.5px; }
            .zs-title { font-size: 29px; line-height: 1.08; }
            .zs-subtitle { font-size: 14px; line-height: 1.45; }
            .zs-grid { gap: 9px; }
            .zs-card { padding: 13px 10px; border-radius: 13px; }
            .zs-num { font-size: 30px; }
            .zs-lbl { font-size: 9.5px; margin-top: 4px; }
            .zs-actions-row { gap: 9px; margin-top: 2px; }
            .zs-btn-primary, .zs-btn-secondary { width: 100%; max-width: 310px; padding: 12px 20px; font-size: 14.5px; }
            .zs-contrib-box { padding: 16px; border-radius: 14px; margin-top: 4px; }
            .zs-avatar { width: 46px; height: 46px; font-size: 15px; }
            .zs-c-name { font-size: 15.5px; }
            .zs-c-bio { font-size: 13px; -webkit-line-clamp: 4; }
            .zs-modal-panel { padding: 20px 18px; border-radius: 14px; }
        }
        .zs-credit {
            margin-top: 8px;
            font-size: 11.5px;
            letter-spacing: 0.06em;
            color: rgba(255,255,255,0.42);
        }
        .zs-credit strong { color: rgba(255,255,255,0.68); font-weight: 600; }
        .zs-glow-1 {
            position: absolute; right: -140px; top: -140px; width: 420px; height: 420px;
            border-radius: 50%; background: radial-gradient(circle, rgba(74,168,255,0.22) 0%, transparent 70%); pointer-events: none;
        }
        .zs-glow-2 {
            position: absolute; left: -140px; bottom: -140px; width: 400px; height: 400px;
            border-radius: 50%; background: radial-gradient(circle, rgba(56,189,248,0.14) 0%, transparent 70%); pointer-events: none;
        }
        .zs-inner {
            position: relative; width: 100%; max-width: 1020px; margin: 0 auto;
            display: flex; flex-direction: column; align-items: center; gap: 22px;
        }
        .zs-brand {
            display: inline-flex; align-items: center; gap: 10px;
            font-size: 21px; font-weight: 700; color: #fff;
        }
        .zs-brand-mark { width: 24px; height: 24px; background: #4aa8ff; display: inline-block; }
        .zs-brand .accent { color: #4aa8ff; font-weight: 600; }
        .zs-pill {
            display: inline-flex; align-items: center; gap: 8px;
            border: 1px solid rgba(74,168,255,0.45);
            background: rgba(74,168,255,0.12);
            color: #7cc4ff;
            border-radius: 999px;
            padding: 6px 18px;
            font-size: 11.5px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase;
        }
        .zs-dot { width: 8px; height: 8px; border-radius: 50%; background: #4aa8ff; animation: zsPulse 2s infinite; }
        @keyframes zsPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }
        .zs-title {
            margin: 0; font-size: clamp(34px, 5.2vw, 64px); font-weight: 700; line-height: 1.06; letter-spacing: -0.02em;
        }
        .zs-title .accent { color: #4aa8ff; font-weight: 300; }
        .zs-subtitle {
            margin: 0; max-width: 680px; font-size: clamp(15px, 1.5vw, 19px); line-height: 1.5; color: rgba(255,255,255,0.78);
        }
        .zs-alert {
            width: 100%; max-width: 600px; padding: 11px 18px; border-radius: 10px;
            border: 1px solid rgba(52,211,153,0.45); background: rgba(16,185,129,0.16);
            color: #d1fae5; font-size: 14px; font-weight: 600;
        }
        .zs-grid {
            width: 100%; max-width: 780px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px;
        }
        @media (max-width: 560px) { .zs-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } }
        .zs-card {
            background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.16);
            border-radius: 18px; padding: 24px 16px; backdrop-filter: blur(8px);
        }
        .zs-card.sec { background: rgba(74,168,255,0.14); border-color: rgba(74,168,255,0.45); }
        .zs-num { font-size: clamp(34px, 5vw, 56px); font-weight: 700; line-height: 1; font-variant-numeric: tabular-nums; }
        .zs-card.sec .zs-num { color: #7cc4ff; }
        .zs-lbl { margin-top: 8px; font-size: 11.5px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: rgba(255,255,255,0.62); }
        .zs-card.sec .zs-lbl { color: rgba(124,196,255,0.85); }

        .zs-btn-primary {
            appearance: none; border: none; cursor: pointer;
            background: #4aa8ff; color: #031533;
            font-family: inherit; font-size: 16px; font-weight: 700;
            padding: 14px 36px; border-radius: 12px;
            box-shadow: 0 10px 28px rgba(74,168,255,0.32);
            transition: background 0.18s ease, transform 0.18s ease;
        }
        .zs-btn-primary:hover { background: #74beff; transform: translateY(-1px); }

        .zs-actions-row {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 12px; width: 100%;
        }
        .zs-btn-secondary {
            appearance: none; cursor: pointer;
            background: rgba(255,255,255,0.08); color: #ffffff;
            border: 1px solid rgba(255,255,255,0.38);
            font-family: inherit; font-size: 15.5px; font-weight: 600;
            padding: 13px 28px; border-radius: 12px;
            backdrop-filter: blur(6px);
            transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
        }
        .zs-btn-secondary:hover { background: rgba(255,255,255,0.16); border-color: #ffffff; transform: translateY(-1px); }
        .zs-early-note {
            margin: -12px 0 0; font-size: 12.5px; font-weight: 600; color: rgba(124,196,255,0.9); letter-spacing: 0.04em;
        }
        /* Spacious Embedded Contributor Slider */
        .zs-contrib-box {
            width: 100%; max-width: 860px; margin-top: 10px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 18px;
            padding: 20px 26px;
            text-align: left;
            backdrop-filter: blur(8px);
        }
        .zs-cb-top {
            display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px;
        }
        .zs-cb-label {
            font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #7cc4ff;
        }
        .zs-arrows { display: flex; gap: 8px; }
        .zs-arrow {
            width: 32px; height: 32px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.28);
            background: rgba(255,255,255,0.06); color: #fff; font-size: 14px; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .zs-arrow:hover { border-color: #7cc4ff; color: #7cc4ff; }
        .zs-slides-stage {
            display: grid;
            grid-template-columns: 1fr;
            align-items: center;
        }
        .zs-slide {
            grid-area: 1 / 1;
            display: flex;
            gap: 18px;
            align-items: center;
            opacity: 0;
            visibility: hidden;
            transform: translateY(6px);
            transition: opacity 0.38s ease, transform 0.38s ease, visibility 0.38s ease;
            pointer-events: none;
        }
        .zs-slide.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
            pointer-events: auto;
        }
        @media (max-width: 560px) { .zs-slide { flex-direction: column; align-items: flex-start; gap: 10px; } }
        .zs-avatar {
            width: 58px; height: 58px; border-radius: 50%; flex-shrink: 0;
            background: #4aa8ff; color: #031533; font-weight: 700; font-size: 18px;
            display: flex; align-items: center; justify-content: center; object-fit: cover;
            border: 2px solid rgba(255,255,255,0.85);
        }
        .zs-c-name { margin: 0; font-size: 17.5px; font-weight: 700; color: #fff; display: inline-flex; align-items: center; gap: 6px; }
        .zs-c-meta { margin: 2px 0 0; font-size: 13px; color: rgba(255,255,255,0.68); }
        .zs-c-bio {
            margin: 6px 0 0; font-size: 14px; color: rgba(255,255,255,0.84); line-height: 1.48;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }
        .zs-dots { margin-top: 14px; display: flex; justify-content: center; gap: 7px; }
        .zs-dot-btn {
            height: 6px; width: 7px; border-radius: 999px; border: none;
            background: rgba(255,255,255,0.28); cursor: pointer; padding: 0; transition: all 0.25s ease;
        }
        .zs-dot-btn.active { width: 24px; background: #4aa8ff; }

        /* Progressive Modal */
        .zs-modal {
            display: none; position: fixed; inset: 0; z-index: 999;
            align-items: center; justify-content: center; padding: 14px;
            background: rgba(3,21,51,0.82); backdrop-filter: blur(5px);
            overscroll-behavior: contain;
            touch-action: none;
        }
        .zs-modal.open { display: flex; }
        .zs-modal-panel {
            position: relative; width: 100%; max-width: 580px;
            background: #ffffff; color: #0f172a; border-radius: 16px; padding: 24px 26px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.4);
            max-height: calc(100dvh - 28px);
            max-height: calc(100svh - 28px);
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-y;
            text-align: left;
        }
        @media (max-width: 600px) {
            .zs-modal { padding: 10px; }
            .zs-modal-panel {
                padding: 18px 16px;
                border-radius: 14px;
                max-height: calc(100dvh - 20px);
                max-height: calc(100svh - 20px);
            }
            .zs-field input, .zs-field select, .zs-field textarea {
                font-size: 16px !important;
            }
        }
        .zs-close {
            position: absolute; top: 12px; right: 14px;
            border: none; background: transparent; cursor: pointer;
            font-size: 24px; line-height: 1; color: #94a3b8;
            width: 32px; height: 32px; border-radius: 50%;
        }
        .zs-close:hover { background: #f1f5f9; color: #0f172a; }
        .zs-progress-track { height: 5px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin: 12px 0 18px; }
        .zs-progress-fill { height: 100%; background: #4aa8ff; width: 33.3%; transition: width 0.25s ease; }
        .zs-step-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; color: #2563eb; margin: 0; }
        .zs-modal-title { margin: 2px 0 0; font-size: 22px; font-weight: 700; color: #05214f; }
        .zs-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 11px; }
        @media (max-width: 520px) { .zs-form-row { grid-template-columns: 1fr; } }
        .zs-field { margin-bottom: 11px; }
        .zs-field label { display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px; line-height: 1.3; }
        .zs-field input, .zs-field select, .zs-field textarea {
            width: 100%; font-family: inherit; font-size: 13.5px;
            border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 11px; color: #0f172a; background: #fff;
        }
        .zs-field input:focus, .zs-field select:focus, .zs-field textarea:focus {
            outline: none; border-color: #4aa8ff; box-shadow: 0 0 0 3px rgba(74,168,255,0.2);
        }
        .zs-step { display: none; }
        .zs-step.active { display: block; }
        .zs-step-nav {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0;
        }
        .zs-btn-navy {
            appearance: none; border: none; cursor: pointer;
            background: #05214f; color: #ffffff;
            font-family: inherit; font-size: 13.5px; font-weight: 700;
            padding: 10px 20px; border-radius: 8px; transition: background 0.15s ease;
        }
        .zs-btn-navy:hover { background: #0b2e69; }
        .zs-btn-back {
            appearance: none; border: 1px solid #cbd5e1; cursor: pointer;
            background: #fff; color: #334155;
            font-family: inherit; font-size: 13px; font-weight: 600;
            padding: 9px 16px; border-radius: 8px;
        }
        .zs-btn-back:hover { background: #f8fafc; }
        .zs-err {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: 8px; padding: 8px 12px; font-size: 12px; margin-bottom: 10px;
        }
        .hidden { display: none !important; }
    </style>
</head>
<body>

<main class="zs-shell">
    <div class="zs-glow-1"></div>
    <div class="zs-glow-2"></div>

    <div class="zs-inner">
        <div class="zs-mobile-hero">
        <div class="zs-brand">
            <span class="zs-brand-mark"></span>
            <span>ZamSmart <span class="accent">Payroll</span></span>
        </div>

        <span class="zs-pill"><span class="zs-dot"></span> Launching 4 March 2027</span>
        <p class="zs-early-note">Open to Early Testers &bull; 1 Feb 2027</p>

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

        <div id="zs-cd-live" class="hidden zs-alert" style="font-size:20px; padding:14px 24px;">
            ZamSmart Payroll is Live!
        </div>

        <div class="zs-actions-row">
            <button type="button" data-open-build-modal class="zs-btn-primary">+ Add to the Build</button>
            <button type="button" data-open-early-modal class="zs-btn-secondary">Register Early Access</button>
        </div>
        </div>

        @if($contributors->isNotEmpty())
            <div class="zs-contrib-box">
                <div class="zs-cb-top">
                    <span class="zs-cb-label">Professionals Shaping ZamSmart</span>
                    @if($contributors->count() > 1)
                        <div class="zs-arrows">
                            <button type="button" id="zs-prev-slide" class="zs-arrow" aria-label="Previous">&larr;</button>
                            <button type="button" id="zs-next-slide" class="zs-arrow" aria-label="Next">&rarr;</button>
                        </div>
                    @endif
                </div>
                <div class="zs-slides-stage">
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
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="#4aa8ff" aria-hidden="true"><path d="M12 2l2.4 2.1 3.2-.3 1.2 3 2.9 1.5-.8 3.1 1.6 2.8-2.2 2.3.1 3.2-3.1.8-1.6 2.8-3-1.2-3 1.2-1.6-2.8-3.1-.8.1-3.2-2.2-2.3 1.6-2.8-.8-3.1 2.9-1.5 1.2-3 3.2.3L12 2zm-1.1 13.7l5.3-5.3-1.4-1.4-3.9 3.9-1.8-1.8-1.4 1.4 3.2 3.2z"/></svg>
                                @endif
                            </h3>
                            <p class="zs-c-meta">{{ $c->role_title }}@if($c->organization) <span style="opacity:0.45; margin:0 4px;">|</span> {{ $c->organization }}@endif</p>
                            <p class="zs-c-bio">{{ $c->contribution ?: 'Contributing expertise to make Zambian payroll simple, accurate, and compliant.' }}</p>
                        </div>
                    </div>
                @endforeach
                </div>
                @if($contributors->count() > 1)
                    <div class="zs-dots">
                        @foreach($contributors as $idx => $c)
                            <button type="button" data-zs-dot="{{ $idx }}" class="zs-dot-btn {{ $idx === 0 ? 'active' : '' }}" aria-label="Go to {{ $c->name }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <p class="zs-credit">by <strong>Ori Studio Limited</strong></p>
    </div>
</main>

@php
    $buildHasErrors = $errors->any() && old('form_type') !== 'early_access';
    $earlyHasErrors = $errors->any() && old('form_type') === 'early_access';
@endphp

{{-- Progressive 3-Step Modal Form (questions from Excel professional survey) --}}
<div id="zs-build-modal" class="zs-modal {{ $buildHasErrors ? 'open' : '' }}">
    <div id="zs-build-modal-panel" class="zs-modal-panel">
        <button type="button" data-close-build-modal class="zs-close" aria-label="Close">&times;</button>
        <p id="zs-step-indicator" class="zs-step-label">Step 1 of 3 &bull; Your Role &amp; Details</p>
        <h2 class="zs-modal-title">Add to the Build</h2>
        <div class="zs-progress-track"><div id="zs-progress-bar" class="zs-progress-fill"></div></div>

        @if($buildHasErrors)
            <div class="zs-err">{{ $errors->first() }}</div>
        @endif

        <form id="zs-build-form" method="POST" action="{{ route('countdown.contribute', [], false) }}">
            @csrf
            <input type="hidden" name="form_type" value="contribute">
            <input type="hidden" name="message" id="zs-compiled-message" value="{{ old('message') }}">

            {{-- STEP 1: Role & Profile --}}
            <div class="zs-step active" data-step="1">
                <div class="zs-field">
                    <label>Which role best describes your work? *</label>
                    <select id="zs-role-select" required>
                        <option value="hr">HR Officer / People Manager</option>
                        <option value="finance">Accountant / Finance Officer / Auditor</option>
                        <option value="director">Director / Manager / Business Founder</option>
                    </select>
                </div>
                <div class="zs-form-row">
                    <div class="zs-field">
                        <label>Full Name *</label>
                        <input id="zs-name" name="name" value="{{ old('name') }}" required placeholder="e.g. Chanda Mulenga">
                    </div>
                    <div class="zs-field">
                        <label>Email *</label>
                        <input id="zs-email" name="email" type="email" value="{{ old('email') }}" required placeholder="you@company.co.zm">
                    </div>
                </div>
                <div class="zs-form-row">
                    <div class="zs-field">
                        <label>Phone / WhatsApp</label>
                        <input name="phone" value="{{ old('phone') }}" placeholder="+260 977 000 000">
                    </div>
                    <div class="zs-field">
                        <label>Job Title &amp; Industry / Team Size</label>
                        <input name="company" value="{{ old('company') }}" placeholder="e.g. Accountant | Construction">
                    </div>
                </div>
                <div class="zs-field">
                    <label>Current HR / Payroll / Accounting Tool Used</label>
                    <input data-q="Current Tools Used" placeholder="e.g. Excel, QuickBooks, Sage, Flex Payroll, None">
                </div>
            </div>

            {{-- STEP 2: Role-Specific Questions (Part 1) --}}
            <div class="zs-step" data-step="2">
                <div id="zs-questions-step2"></div>
            </div>

            {{-- STEP 3: Role-Specific Questions (Part 2) & Submit --}}
            <div class="zs-step" data-step="3">
                <div id="zs-questions-step3"></div>
            </div>

            <div class="zs-step-nav">
                <button type="button" id="zs-step-back" class="zs-btn-back hidden">&larr; Back</button>
                <div style="flex:1;"></div>
                <button type="button" id="zs-step-next" class="zs-btn-navy">Next &rarr;</button>
                <button type="submit" id="zs-step-submit" class="zs-btn-navy hidden">Submit Contribution &rarr;</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 2: Register Early Access (Essential Company Information) --}}
<div id="zs-early-modal" class="zs-modal {{ $earlyHasErrors ? 'open' : '' }}">
    <div id="zs-early-modal-panel" class="zs-modal-panel">
        <button type="button" data-close-early-modal class="zs-close" aria-label="Close">&times;</button>
        <p class="zs-step-label">Early Testing &bull; Opens 1 Feb 2027</p>
        <h2 class="zs-modal-title">Register Early Access</h2>
        <p style="margin:4px 0 14px; font-size:13px; color:#64748b;">Reserve a spot for your company to test ZamSmart Payroll free ahead of our 4 March 2027 public launch.</p>

        @if($earlyHasErrors)
            <div class="zs-err">{{ $errors->first() }}</div>
        @endif

        <form id="zs-early-form" method="POST" action="{{ route('countdown.early-access', [], false) }}">
            @csrf
            <input type="hidden" name="form_type" value="early_access">
            <div class="zs-field">
                <label>Company / Organization Name *</label>
                <input name="company_name" value="{{ old('company_name') }}" required placeholder="e.g. Lusaka Logistics Ltd">
            </div>
            <div class="zs-form-row">
                <div class="zs-field">
                    <label>Contact Full Name *</label>
                    <input name="name" value="{{ old('name') }}" required placeholder="e.g. Chanda Mulenga">
                </div>
                <div class="zs-field">
                    <label>Work Email *</label>
                    <input name="email" type="email" value="{{ old('email') }}" required placeholder="hr@company.co.zm">
                </div>
            </div>
            <div class="zs-form-row">
                <div class="zs-field">
                    <label>Phone / WhatsApp *</label>
                    <input name="phone" value="{{ old('phone') }}" required placeholder="+260 977 000 000">
                </div>
                <div class="zs-field">
                    <label>Approx. Staff Size *</label>
                    <select name="staff_size" required>
                        <option value="1-10" @selected(old('staff_size') === '1-10')>1 – 10 employees</option>
                        <option value="11-50" @selected(old('staff_size', '11-50') === '11-50')>11 – 50 employees</option>
                        <option value="51-150" @selected(old('staff_size') === '51-150')>51 – 150 employees</option>
                        <option value="150+" @selected(old('staff_size') === '150+')>150+ employees</option>
                    </select>
                </div>
            </div>
            <div class="zs-form-row">
                <div class="zs-field">
                    <label>Industry / Sector</label>
                    <input name="industry" value="{{ old('industry') }}" placeholder="e.g. Construction, NGO, Retail">
                </div>
                <div class="zs-field">
                    <label>Current Payroll Method</label>
                    <select name="current_method">
                        <option value="Excel / Spreadsheets" @selected(old('current_method') === 'Excel / Spreadsheets')>Excel / Spreadsheets</option>
                        <option value="Manual / Paper" @selected(old('current_method') === 'Manual / Paper')>Manual / Paper</option>
                        <option value="Sage / QuickBooks" @selected(old('current_method') === 'Sage / QuickBooks')>Sage / QuickBooks</option>
                        <option value="Other Payroll Software" @selected(old('current_method') === 'Other Payroll Software')>Other Payroll Software</option>
                    </select>
                </div>
            </div>
            <div class="zs-field">
                <label>Notes / Needs (optional)</label>
                <textarea name="notes" rows="2" placeholder="Any specific workflows, branches, or payroll dates we should know about…">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" id="zs-early-submit" class="zs-btn-navy" style="width:100%; padding:11px;">Request Early Access &rarr;</button>
        </form>
    </div>
</div>

<script>
(function () {
    // 1. Live Countdown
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

    // 2. Contributor Slider
    const slides = Array.from(document.querySelectorAll('[data-zs-slide]'));
    const dots = Array.from(document.querySelectorAll('[data-zs-dot]'));
    let slideIdx = 0;
    function showSlide(i) {
        if (!slides.length) return;
        slideIdx = (i + slides.length) % slides.length;
        slides.forEach((el, k) => el.classList.toggle('active', k === slideIdx));
        dots.forEach((el, k) => el.classList.toggle('active', k === slideIdx));
    }
    document.getElementById('zs-prev-slide')?.addEventListener('click', () => showSlide(slideIdx - 1));
    document.getElementById('zs-next-slide')?.addEventListener('click', () => showSlide(slideIdx + 1));
    dots.forEach((d, k) => d.addEventListener('click', () => showSlide(k)));
    if (slides.length > 1) setInterval(() => showSlide(slideIdx + 1), 5000);

    // 3. Role-specific questions from Excel responses
    const questionSets = {
        hr: {
            step2: [
                '1. Onboarding documents you always chase staff for (NRC, TPIN, NAPSA, NHIMA, bank details, qualifications)?',
                '2. Milestones or expiries you want automatic reminders for (probation, contracts, permits, licences)?',
                '3. Trickiest monthly staff changes before payday (overtime, unpaid leave, acting allowances, discipline)?',
            ],
            step3: [
                '4. How do you manage leave, terminal benefits, and ECA s.68 loan consent?',
                '5. How do staff prefer receiving payslips (Email, WhatsApp, Portal) & should PDFs be locked?',
                '6. One magic-wand fix or must-have feature you would recommend to other HR pros?',
            ],
        },
        finance: {
            step2: [
                '1. Exact ZRA PAYE, NAPSA & NHIMA CSV formats or formatting headaches to avoid?',
                '2. Taxable vs non-taxable allowance grey areas & annual budget tax updates?',
                '3. Loan tracking preference & most-used bank / mobile money bulk-upload templates?',
            ],
            step3: [
                '4. Pre-signoff reconciliation checks (duplicate bank accounts, net variance, missing IDs)?',
                '5. How do you post payroll journals into QuickBooks / Sage / Xero / Excel?',
                '6. #1 statutory filing headache or must-have audit report to trust a payroll system?',
            ],
        },
        director: {
            step2: [
                '1. Headline numbers you want before payday (total cost, MoM change, statutory due, gratuity)?',
                '2. How helpful is payroll broken down by department, branch, or project?',
                '3. Ideal approval flow before salaries are paid (HR → Accountant → Director)?',
            ],
            step3: [
                '4. Biggest payroll risks or labour-law headaches that worry you most?',
                '5. How important are full audit trails & employee self-service portals?',
                '6. Single feature or guarantee that would make you say: "This pays for itself"?',
            ],
        },
    };

    const roleSelect = document.getElementById('zs-role-select');
    const step2Box = document.getElementById('zs-questions-step2');
    const step3Box = document.getElementById('zs-questions-step3');
    const roleAnswers = {};

    function renderRoleQuestions() {
        const role = roleSelect.value;
        const set = questionSets[role] || questionSets.hr;
        const makeFields = (arr) => arr.map((q) => {
            const val = (roleAnswers[q] || '').replace(/"/g, '&quot;');
            return `<div class="zs-field"><label>${q}</label><textarea rows="2" data-dyn-q="${q.replace(/"/g, '&quot;')}" placeholder="Your insight…">${val}</textarea></div>`;
        }).join('');
        step2Box.innerHTML = makeFields(set.step2);
        step3Box.innerHTML = makeFields(set.step3);
        document.querySelectorAll('[data-dyn-q]').forEach((el) => {
            el.addEventListener('input', () => { roleAnswers[el.dataset.dynQ] = el.value; });
        });
    }
    roleSelect?.addEventListener('change', renderRoleQuestions);
    renderRoleQuestions();

    // 4. Progressive Wizard Navigation
    let step = 1;
    const steps = Array.from(document.querySelectorAll('.zs-step'));
    const bar = document.getElementById('zs-progress-bar');
    const label = document.getElementById('zs-step-indicator');
    const btnBack = document.getElementById('zs-step-back');
    const btnNext = document.getElementById('zs-step-next');
    const btnSubmit = document.getElementById('zs-step-submit');
    const stepTitles = {
        1: 'Step 1 of 3 • Your Role & Details',
        2: 'Step 2 of 3 • Workflow Questions (1/2)',
        3: 'Step 3 of 3 • Workflow Questions (2/2)',
    };

    function goStep(n) {
        step = Math.max(1, Math.min(3, n));
        steps.forEach((el) => el.classList.toggle('active', Number(el.dataset.step) === step));
        bar.style.width = `${(step / 3) * 100}%`;
        label.textContent = stepTitles[step];
        btnBack.classList.toggle('hidden', step === 1);
        btnNext.classList.toggle('hidden', step === 3);
        btnSubmit.classList.toggle('hidden', step !== 3);
    }

    btnBack?.addEventListener('click', () => goStep(step - 1));
    btnNext?.addEventListener('click', () => {
        if (step === 1) {
            const name = document.getElementById('zs-name');
            const email = document.getElementById('zs-email');
            if (!name.checkValidity()) {
                name.reportValidity();
                return;
            }
            if (!email.checkValidity()) {
                email.reportValidity();
                return;
            }
        }
        goStep(step + 1);
    });

    function compileBuildMessage() {
        const lines = [];
        if (roleSelect && roleSelect.options[roleSelect.selectedIndex]) {
            lines.push(`Role: ${roleSelect.options[roleSelect.selectedIndex].text}`);
        }
        document.querySelectorAll('[data-q]').forEach((el) => {
            if (el.value.trim()) lines.push(`${el.dataset.q}: ${el.value.trim()}`);
        });
        document.querySelectorAll('[data-dyn-q]').forEach((el) => {
            if (el.value.trim()) lines.push(`\n${el.dataset.dynQ}\n→ ${el.value.trim()}`);
        });
        const compiled = document.getElementById('zs-compiled-message');
        if (compiled) compiled.value = lines.join('\n').trim() || 'Interested in contributing to ZamSmart Payroll.';
    }

    // Compile structured answers into message before submit
    btnSubmit?.addEventListener('click', () => {
        const name = document.getElementById('zs-name');
        const email = document.getElementById('zs-email');
        if (!name.checkValidity() || !email.checkValidity()) {
            goStep(1);
            if (!name.checkValidity()) name.reportValidity();
            else email.reportValidity();
            return;
        }
        compileBuildMessage();
    });
    document.getElementById('zs-build-form')?.addEventListener('submit', () => {
        compileBuildMessage();
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Sending…';
        }
    });
    document.getElementById('zs-early-form')?.addEventListener('submit', () => {
        const earlyBtn = document.getElementById('zs-early-submit');
        if (earlyBtn) {
            earlyBtn.disabled = true;
            earlyBtn.textContent = 'Sending…';
        }
    });

    // 5. Bulletproof Mobile Scroll Lock (prevents background jump/shift on iOS & Android)
    let lockedScrollY = 0;
    function lockPageScroll() {
        if (document.body.classList.contains('zs-modal-open')) return;
        lockedScrollY = window.scrollY || window.pageYOffset || 0;
        document.documentElement.classList.add('zs-modal-open');
        document.body.classList.add('zs-modal-open');
        document.body.style.top = `-${lockedScrollY}px`;
    }
    function unlockPageScroll() {
        if (!document.body.classList.contains('zs-modal-open')) return;
        document.documentElement.classList.remove('zs-modal-open');
        document.body.classList.remove('zs-modal-open');
        document.body.style.top = '';
        window.scrollTo(0, lockedScrollY);
    }

    // 6. Modal Open / Close
    const modal = document.getElementById('zs-build-modal');
    const panel = document.getElementById('zs-build-modal-panel');
    const openModal = () => { goStep(1); modal?.classList.add('open'); lockPageScroll(); };
    const closeModal = () => { modal?.classList.remove('open'); if (!earlyModal?.classList.contains('open')) unlockPageScroll(); };

    document.querySelectorAll('[data-open-build-modal]').forEach((b) => b.addEventListener('click', openModal));
    document.querySelectorAll('[data-close-build-modal]').forEach((b) => b.addEventListener('click', closeModal));
    modal?.addEventListener('click', (e) => { if (panel && !panel.contains(e.target)) closeModal(); });

    // 7. Early Access Modal Open / Close
    const earlyModal = document.getElementById('zs-early-modal');
    const earlyPanel = document.getElementById('zs-early-modal-panel');
    const openEarly = () => { earlyModal?.classList.add('open'); lockPageScroll(); };
    const closeEarly = () => { earlyModal?.classList.remove('open'); if (!modal?.classList.contains('open')) unlockPageScroll(); };

    document.querySelectorAll('[data-open-early-modal]').forEach((b) => b.addEventListener('click', openEarly));
    document.querySelectorAll('[data-close-early-modal]').forEach((b) => b.addEventListener('click', closeEarly));
    earlyModal?.addEventListener('click', (e) => { if (earlyPanel && !earlyPanel.contains(e.target)) closeEarly(); });

    // Lock background immediately if a modal opened server-side due to validation errors
    if (modal?.classList.contains('open') || earlyModal?.classList.contains('open')) {
        lockPageScroll();
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { closeModal(); closeEarly(); }
    });
})();
</script>
</body>
</html>
