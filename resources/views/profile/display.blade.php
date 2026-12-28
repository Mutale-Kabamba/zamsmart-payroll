@extends(auth()->user()?->isSuperAdmin() ? 'layouts.platform' : 'layouts.app')
@section('title', 'Display Settings — ZamSmart Payroll')

@section('content')
<div class="max-w-2xl mx-auto space-y-6"
     x-data="{
         mode: window.zsDisplay ? window.zsDisplay.mode() : 'light',
         scale: window.zsDisplay ? window.zsDisplay.scale() : 'md',
         pickMode(m) { this.mode = m; window.zsDisplay && window.zsDisplay.setMode(m); },
         pickScale(s) { this.scale = s; window.zsDisplay && window.zsDisplay.setScale(s); }
     }">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Display</h1>
        <p class="text-sm text-slate-500 mt-1">Customize your theme and text size — changes apply immediately and save on this browser.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
        <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Theme Mode</h2>
                <p class="text-xs text-slate-500 mt-0.5">Choose between a crisp light workspace or easy-on-the-eyes dark mode.</p>
            </div>
            <div class="grid grid-cols-2 rounded-lg border border-slate-200 bg-slate-50 p-1 gap-1 sm:w-52 shrink-0">
                <button type="button" @click="pickMode('light')"
                        :class="mode === 'light' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 rounded-md text-xs font-semibold transition-colors">Light</button>
                <button type="button" @click="pickMode('dark')"
                        :class="mode === 'dark' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 rounded-md text-xs font-semibold transition-colors">Dark</button>
            </div>
        </div>

        <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">View Size</h2>
                <p class="text-xs text-slate-500 mt-0.5">Scale text, buttons, and table density to match your screen.</p>
            </div>
            <div class="grid grid-cols-3 rounded-lg border border-slate-200 bg-slate-50 p-1 gap-1 sm:w-64 shrink-0">
                <button type="button" @click="pickScale('sm')"
                        :class="scale === 'sm' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 rounded-md text-xs font-semibold transition-colors">Small</button>
                <button type="button" @click="pickScale('md')"
                        :class="scale === 'md' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 rounded-md text-xs font-semibold transition-colors">Medium</button>
                <button type="button" @click="pickScale('lg')"
                        :class="scale === 'lg' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 rounded-md text-xs font-semibold transition-colors">Large</button>
            </div>
        </div>
    </div>
</div>
@endsection
