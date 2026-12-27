@extends('layouts.app')

@section('title', 'Custom Branding — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
        <h1 class="text-2xl font-bold text-slate-900">Adaptive Branding</h1>
        <p class="text-sm text-slate-500">Colors automatically adapt text contrast, buttons, sidebar, employee portal, PDFs, and all 8 email templates in real time.</p>
    </div>
    <div class="flex items-center gap-2 text-xs font-semibold">
        @if($brand['allowed'])
            <form method="POST" action="{{ route('settings.branding.reset') }}" onsubmit="return confirm('Reset all branding settings back to ZamSmart defaults?');">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Reset to Defaults</button>
            </form>
        @endif
        <a href="{{ route('settings.billing.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Plan &amp; Billing →</a>
    </div>
</div>

@if(! $brand['allowed'])
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-amber-900">Enterprise &amp; Custom / Bureau Feature</h2>
            <p class="text-xs text-amber-800 mt-1">
                Your current plan displays the standard ZamSmart dark-blue footer strip below on all PDF documents and emails. Upgrade to <strong>Enterprise</strong> or <strong>Custom / Bureau</strong> to unlock adaptive colors, contrast engine, sidebar themes, 8 email templates, and custom footers.
            </p>
        </div>
        <a href="{{ route('settings.billing.index') }}" class="shrink-0 px-4 py-2 rounded-lg bg-navy-900 text-white text-xs font-semibold hover:bg-navy-700">Upgrade Plan</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4 max-w-3xl">
        <h3 class="text-sm font-bold text-slate-900">Current Document Footer Strip (All PDFs)</h3>
        <div class="rounded-lg overflow-hidden border border-slate-200">
            <div class="bg-white px-6 py-8 text-center text-xs text-slate-400">Payslip / P9 / Contract / Wage Bill content</div>
            <div class="px-5 py-2.5 flex items-center justify-between" style="background:#05214f;color:#ffffff;">
                @if($zamLogo)
                    <img src="{{ $zamLogo }}" alt="ZamSmart Payroll" class="h-5">
                @else
                    <span class="font-bold text-xs">ZamSmart Payroll</span>
                @endif
                <span class="text-xs text-sky-100">{{ $brand['slogan'] }}</span>
            </div>
        </div>
    </div>
@else
    <form method="POST" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data"
          x-data="brandStudio({
              primary: @js($brand['primary']),
              accent: @js($brand['accent']),
              sidebarMode: @js($brand['sidebar_mode']),
              portalTheme: @js($brand['portal_theme']),
              brandSlug: @js($brand['slug'] ?? \Illuminate\Support\Str::slug($company->name)),
              radius: @js($brand['radius_key']),
              font: @js($brand['font_key']),
              template: @js($brand['email_template']),
              hideFooter: @js(! $brand['show_zamsmart_footer']),
              footerText: @js($brand['footer_text'] ?? ''),
              supportEmail: @js($brand['support_email'] ?? ''),
              portalGreeting: @js($brand['portal_greeting'] ?? ''),
              companyName: @js($company->name),
              basePreviewUrl: @js(url('/settings/branding/email-preview')),
              baseLoginPreviewUrl: @js(url('/settings/branding/login-preview')),
              radii: @js($radii),
              fonts: @js($fonts),
          })"
          class="space-y-6">
        @csrf

        {{-- Live Adaptive Mini-Preview Strip --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Live Adaptive Workspace Preview</h2>
                    <p class="text-xs text-slate-500">Updates instantly as you change colors, sidebar theme, corners, or font.</p>
                </div>
                <div class="flex items-center gap-2 text-[11px] font-semibold">
                    <span class="px-2.5 py-1 rounded-full border"
                          :class="primaryRatio >= 4.5 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                          x-text="'Primary ' + primaryRatio.toFixed(1) + ':1 ' + (primaryRatio >= 4.5 ? 'AA' : 'Low')"></span>
                    <span class="px-2.5 py-1 rounded-full border"
                          :class="accentRatio >= 4.5 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                          x-text="'Accent ' + accentRatio.toFixed(1) + ':1 ' + (accentRatio >= 4.5 ? 'AA' : 'Low')"></span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 border border-slate-200 overflow-hidden" :style="'border-radius:' + currentRadius.card + '; font-family:' + currentFont.css">
                {{-- Mini Sidebar (adapts live to selected portalTheme!) --}}
                <div class="md:col-span-3 p-4 flex flex-col justify-between gap-3 border-b md:border-b-0 md:border-r"
                     :style="previewSidebarStyle">
                    <div class="space-y-2">
                        <div class="font-bold text-sm truncate" x-text="companyName"></div>
                        <div class="px-2.5 py-1.5 text-xs font-semibold flex items-center justify-between transition"
                             :style="previewActiveItemStyle">
                            <span>Payroll Runs</span>
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full" :style="'background:' + accent + '; color:' + onAccent">2</span>
                        </div>
                        <div class="px-2.5 py-1 text-xs" :style="'color:' + previewSidebarMuted">Employees</div>
                        <div class="px-2.5 py-1 text-xs" :style="'color:' + previewSidebarMuted">Reports</div>
                    </div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider opacity-60" x-text="'Theme: ' + portalTheme"></div>
                </div>
                {{-- Mini Content Canvas (adapts live to selected portalTheme!) --}}
                <div class="md:col-span-9 p-4 flex flex-col justify-between gap-3 transition" :style="previewCanvasStyle">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-widest" :style="'color:' + primary">Employee Portal</div>
                            <div class="text-sm font-bold text-slate-900" x-text="portalGreeting || ('Welcome to ' + companyName)"></div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="px-3 py-1.5 text-xs font-semibold transition" :style="previewPrimaryBtnStyle">Primary</span>
                            <span class="px-3 py-1.5 text-xs font-semibold transition" :style="previewAccentBtnStyle">Accent</span>
                        </div>
                    </div>
                    {{-- Mini KPI Tiles showing theme style --}}
                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <div class="p-2.5 text-xs" :style="previewKpiStyle(0)">
                            <div class="text-[10px] opacity-75">Employees</div>
                            <div class="font-bold text-sm">24</div>
                        </div>
                        <div class="p-2.5 text-xs" :style="previewKpiStyle(1)">
                            <div class="text-[10px] opacity-75">Net Pay</div>
                            <div class="font-bold text-sm">K 84,500</div>
                        </div>
                        <div class="p-2.5 text-xs" :style="previewKpiStyle(2)">
                            <div class="text-[10px] opacity-75">Status</div>
                            <div class="font-bold text-sm">Ready</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Full Portal & Login Page UI Theme Picker --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Full Portal &amp; Login Page UI Theme</h2>
                    <p class="text-xs text-slate-500">Pick how both your workspace (Admin + Employee Portal) and your dedicated branded login page look.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-500 font-semibold">Live Login URL:</span>
                    <code class="px-2 py-1 rounded bg-slate-100 border border-slate-200 text-navy-900" x-text="'/login/' + (brandSlug || 'your-company')"></code>
                    @if($company->brand_slug && $brand['allowed'])
                        <a href="{{ route('login.branded', $company->brand_slug) }}" target="_blank"
                           class="px-2.5 py-1 rounded border border-navy-900 text-navy-900 font-semibold hover:bg-navy-900 hover:text-white transition">
                            Open Live Login ↗
                        </a>
                        <button type="button"
                                @click="navigator.clipboard.writeText('{{ route('login.branded', $company->brand_slug) }}'); $el.textContent = 'Copied!'; setTimeout(() => $el.textContent = 'Copy URL', 1500)"
                                class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 font-semibold hover:bg-slate-100 transition">
                            Copy URL
                        </button>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                @foreach($portalThemes as $tKey => $tMeta)
                    <label @click="portalTheme = '{{ $tKey }}'"
                           :class="portalTheme === '{{ $tKey }}' ? 'border-navy-900 bg-sky-50/70 ring-1 ring-navy-900' : 'border-slate-200 hover:border-accent'"
                           class="rounded-xl border p-4 cursor-pointer transition flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 font-bold text-slate-900">
                                <input type="radio" name="brand_portal_theme" value="{{ $tKey }}" x-model="portalTheme">
                                {{ $tMeta['name'] }}
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-semibold text-slate-500">{{ $tMeta['tag'] }}</span>
                        </div>
                        <p class="text-[11px] text-slate-500 flex-1">{{ $tMeta['desc'] }}</p>
                        @if($tKey !== 'default')
                            <a :href="baseLoginPreviewUrl + '/{{ $tKey }}?primary=' + encodeURIComponent(primary) + '&accent=' + encodeURIComponent(accent)"
                               target="_blank"
                               @click.stop
                               class="text-[11px] font-semibold text-accent hover:text-navy-900 hover:underline">
                                Preview Login Page ↗
                            </a>
                        @endif
                    </label>
                @endforeach
            </div>

            <div class="flex flex-wrap items-end justify-between gap-4 pt-3 border-t border-slate-100">
                <div class="max-w-sm flex-1 text-xs">
                    <label class="block font-semibold text-slate-700 mb-1">Custom Login URL Slug (lowercase, hyphens)</label>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">/login/</span>
                        <input name="brand_slug" x-model="brandSlug" pattern="[a-z0-9-]+" placeholder="acme-zambia"
                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-xs">
                    </div>
                </div>
                <button type="submit" class="px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold transition">
                    Save Theme &amp; Colors
                </button>
            </div>
        </div>

        {{-- 1-Click Brand Palettes --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">1-Click Brand Palettes</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($palettes as $key => $pal)
                    <button type="button" @click="applyPalette('{{ $pal['primary'] }}', '{{ $pal['accent'] }}')"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-slate-400 text-xs font-semibold text-slate-700 transition">
                        <span class="inline-flex overflow-hidden rounded-full border border-slate-200">
                            <span class="h-3.5 w-3.5" style="background:{{ $pal['primary'] }}"></span>
                            <span class="h-3.5 w-3.5" style="background:{{ $pal['accent'] }}"></span>
                        </span>
                        {{ $pal['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Colors, Theme, Shape & Font --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Colors, Theme &amp; Shape</h2>
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Primary Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="brand_primary_color" x-model="primary" class="h-10 w-14 rounded border border-slate-300 cursor-pointer">
                            <input type="text" x-model="primary" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Accent Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="brand_accent_color" x-model="accent" class="h-10 w-14 rounded border border-slate-300 cursor-pointer">
                            <input type="text" x-model="accent" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs uppercase">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-2 border-t border-slate-100">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Sidebar Mode</label>
                        <select name="brand_sidebar_mode" x-model="sidebarMode" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                            @foreach($sidebarModes as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Corner Style</label>
                        <select name="brand_radius" x-model="radius" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                            @foreach($radii as $k => $r)
                                <option value="{{ $k }}">{{ $r['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Typography</label>
                        <select name="brand_font" x-model="font" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                            @foreach($fonts as $k => $f)
                                <option value="{{ $k }}">{{ $f['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Logos, Support & Footer --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4 text-xs">
                <h2 class="text-base font-bold text-slate-900">Logos, Portal Note &amp; PDF Footer</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Primary Logo (Light / Main)</label>
                        @if($company->brand_logo_path)
                            <div class="mb-1.5 flex items-center gap-2 p-1.5 rounded bg-slate-50 border border-slate-200">
                                <img src="{{ route('settings.branding.logo', 'light') }}" alt="Logo" class="h-7 object-contain">
                                <label class="inline-flex items-center gap-1 text-rose-600 font-semibold"><input type="checkbox" name="remove_logo" value="1"> Remove</label>
                            </div>
                        @endif
                        <input type="file" name="brand_logo" accept="image/*" class="w-full text-[11px]">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Dark Logo Variant (White PDFs)</label>
                        @if($company->brand_logo_dark_path)
                            <div class="mb-1.5 flex items-center gap-2 p-1.5 rounded bg-slate-50 border border-slate-200">
                                <img src="{{ route('settings.branding.logo', 'dark') }}" alt="Dark Logo" class="h-7 object-contain">
                                <label class="inline-flex items-center gap-1 text-rose-600 font-semibold"><input type="checkbox" name="remove_logo_dark" value="1"> Remove</label>
                            </div>
                        @endif
                        <input type="file" name="brand_logo_dark" accept="image/*" class="w-full text-[11px]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Employee Portal Welcome</label>
                        <input type="text" name="brand_portal_greeting" x-model="portalGreeting" maxlength="255" placeholder="e.g. Welcome to Acme HR Portal"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">HR Support Email</label>
                        <input type="email" name="brand_support_email" x-model="supportEmail" maxlength="150" placeholder="hr@company.co.zm"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                    <input type="checkbox" name="brand_hide_zamsmart_footer" value="1" x-model="hideFooter" class="rounded border-slate-300">
                    Replace the ZamSmart footer strip with my custom footer
                </label>
                <input type="text" name="brand_footer_text" x-model="footerText" maxlength="255" placeholder="e.g. Confidential · Acme Zambia Ltd · www.acme.co.zm"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
        </div>

        {{-- 8 Email Templates Gallery + Live Preview --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Email Template Style (Choose 1 of 8)</h2>
                <p class="text-xs text-slate-500">Click any style below to preview it live with your adaptive brand colors.</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2">
                    @foreach($templates as $key => $meta)
                        <label @click="template = '{{ $key }}'"
                               :class="template === '{{ $key }}' ? 'border-navy-900 bg-sky-50/70 ring-1 ring-navy-900' : 'border-slate-200 hover:border-accent'"
                               class="flex items-start gap-3 rounded-lg border p-3 cursor-pointer transition text-xs">
                            <input type="radio" name="brand_email_template" value="{{ $key }}" x-model="template" class="mt-0.5">
                            <div>
                                <span class="font-bold text-slate-900 block">{{ $meta['name'] }}</span>
                                <span class="text-slate-500 text-[11px]">{{ $meta['desc'] }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
                <div class="lg:col-span-7">
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-100">
                        <div class="px-3 py-2 bg-slate-200/70 text-[11px] font-semibold text-slate-600 flex items-center justify-between">
                            <span>Live Email Preview</span>
                            <a :href="previewUrl" target="_blank" class="text-navy-900 hover:underline">Open full tab ↗</a>
                        </div>
                        <iframe :src="previewUrl" title="Email Template Preview" class="w-full h-[460px] bg-white border-0"></iframe>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold">
                Save Adaptive Branding
            </button>
        </div>
    </form>

    <script>
    function brandStudio(cfg) {
        function hexToRgb(hex) {
            hex = (hex || '#05214f').replace('#', '');
            if (hex.length !== 6) return [5, 33, 79];
            return [parseInt(hex.slice(0,2),16), parseInt(hex.slice(2,4),16), parseInt(hex.slice(4,6),16)];
        }
        function luminance(hex) {
            const [r,g,b] = hexToRgb(hex).map(v => {
                v /= 255;
                return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            });
            return 0.2126*r + 0.7152*g + 0.0722*b;
        }
        function contrastRatio(a, b) {
            const l1 = luminance(a), l2 = luminance(b);
            return (Math.max(l1,l2) + 0.05) / (Math.min(l1,l2) + 0.05);
        }
        function contrastText(hex) {
            return contrastRatio(hex, '#ffffff') >= contrastRatio(hex, '#0f172a') ? '#ffffff' : '#0f172a';
        }
        function mixWhite(hex, w) {
            const [r,g,b] = hexToRgb(hex);
            const c = v => Math.round(v*(1-w) + 255*w);
            return '#' + [c(r),c(g),c(b)].map(v => v.toString(16).padStart(2,'0')).join('');
        }
        return {
            primary: cfg.primary,
            accent: cfg.accent,
            sidebarMode: cfg.sidebarMode,
            portalTheme: cfg.portalTheme,
            brandSlug: cfg.brandSlug,
            baseLoginPreviewUrl: cfg.baseLoginPreviewUrl,
            radius: cfg.radius,
            font: cfg.font,
            template: cfg.template,
            hideFooter: cfg.hideFooter,
            footerText: cfg.footerText,
            supportEmail: cfg.supportEmail,
            portalGreeting: cfg.portalGreeting,
            companyName: cfg.companyName,
            radii: cfg.radii,
            fonts: cfg.fonts,
            applyPalette(p, a) { this.primary = p; this.accent = a; },
            get onPrimary() { return contrastText(this.primary); },
            get onAccent() { return contrastText(this.accent); },
            get primaryRatio() { return contrastRatio(this.primary, this.onPrimary); },
            get accentRatio() { return contrastRatio(this.accent, this.onAccent); },
            get primarySoft() { return mixWhite(this.primary, 0.90); },
            get primaryBorder() { return mixWhite(this.primary, 0.70); },
            get sidebarBg() { return this.sidebarMode === 'dark' ? '#0f172a' : (this.sidebarMode === 'light' ? '#ffffff' : this.primary); },
            get sidebarText() { return contrastText(this.sidebarBg); },
            get sidebarMuted() { return this.sidebarText === '#0f172a' ? '#475569' : 'rgba(255,255,255,0.70)'; },
            get sidebarBorder() { return this.sidebarText === '#0f172a' ? '#e2e8f0' : 'rgba(255,255,255,0.12)'; },
            get sidebarActiveBg() { return this.sidebarText === '#0f172a' ? mixWhite(this.primary, 0.90) : 'rgba(255,255,255,0.15)'; },
            get currentRadius() { return this.radii[this.radius] || this.radii.balanced; },
            get currentFont() { return this.fonts[this.font] || this.fonts.titillium; },
            get previewUrl() {
                return cfg.basePreviewUrl + '/' + this.template + '?primary=' + encodeURIComponent(this.primary) + '&accent=' + encodeURIComponent(this.accent);
            },
            get previewSidebarStyle() {
                if (this.portalTheme === 'hub' || this.portalTheme === 'minimal') {
                    return 'background:#ffffff;color:#0f172a;border-color:#e2e8f0';
                }
                if (this.portalTheme === 'curved') {
                    return 'background:' + this.primary + ';color:' + this.onPrimary + ';border-color:transparent';
                }
                return 'background:' + this.sidebarBg + ';color:' + this.sidebarText + ';border-color:' + this.sidebarBorder;
            },
            get previewSidebarMuted() {
                if (this.portalTheme === 'hub' || this.portalTheme === 'minimal') return '#64748b';
                return this.sidebarMuted;
            },
            get previewActiveItemStyle() {
                if (this.portalTheme === 'curved') {
                    return 'background:#f4f7fb;color:' + this.primary + ';border-radius:999px 0 0 999px;margin-right:-16px';
                }
                if (this.portalTheme === 'minimal') {
                    return 'background:' + this.accent + ';color:' + this.onAccent + ';border-radius:12px';
                }
                if (this.portalTheme === 'hub') {
                    return 'background:' + this.primarySoft + ';color:' + this.primary + ';border-left:3px solid ' + this.primary + ';border-radius:4px';
                }
                return 'background:' + this.sidebarActiveBg + ';border-radius:' + this.currentRadius.btn;
            },
            get previewCanvasStyle() {
                if (this.portalTheme === 'curved') return 'background:#f4f7fb';
                if (this.portalTheme === 'hub') return 'background:#f5f7fb';
                if (this.portalTheme === 'minimal') return 'background:#f6f7f9';
                return 'background:#f8fafc';
            },
            get previewPrimaryBtnStyle() {
                if (this.portalTheme === 'curved') return 'background:' + this.primary + ';color:' + this.onPrimary + ';border-radius:999px';
                if (this.portalTheme === 'minimal') return 'background:' + this.accent + ';color:' + this.onAccent + ';border-radius:999px';
                if (this.portalTheme === 'hub') return 'background:' + this.primary + ';color:' + this.onPrimary + ';border-radius:6px';
                return 'background:' + this.primary + ';color:' + this.onPrimary + ';border-radius:' + this.currentRadius.btn;
            },
            get previewAccentBtnStyle() {
                if (this.portalTheme === 'hub') return 'background:' + this.accent + ';color:' + this.onAccent + ';border-radius:6px';
                return 'background:' + this.accent + ';color:' + this.onAccent + ';border-radius:999px';
            },
            previewKpiStyle(idx) {
                if (this.portalTheme === 'hub') {
                    const colors = [this.primary, this.accent, '#0f766e'];
                    const texts = [this.onPrimary, this.onAccent, '#ffffff'];
                    return 'background:' + colors[idx] + ';color:' + texts[idx] + ';border-radius:12px';
                }
                const softs = [this.primarySoft, mixWhite(this.accent, 0.86), '#dcfce7'];
                const rad = this.portalTheme === 'minimal' ? '16px' : (this.portalTheme === 'curved' ? '14px' : this.currentRadius.card);
                return 'background:' + softs[idx] + ';color:#0f172a;border-radius:' + rad;
            },
        };
    }
    </script>
@endif
@endsection
