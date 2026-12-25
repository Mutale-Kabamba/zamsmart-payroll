{{-- Ctrl/Cmd+K command palette: jump to people, runs and pages of this employer. --}}
<div x-data="commandPalette(@js(route('search')))" x-cloak
     @keydown.window="if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k')) { $event.preventDefault(); toggle() }"
     @open-palette.window="show()">
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-50 bg-navy-950/50" @click="close()" aria-hidden="true"></div>
    <div x-show="open" x-transition role="dialog" aria-modal="true" aria-label="Search"
         class="fixed inset-x-0 top-16 sm:top-24 z-50 mx-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200 overflow-hidden"
         @keydown.escape.prevent="close()">
        <div class="flex items-center gap-3 border-b border-slate-100 px-4">
            <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
            <input x-ref="input" x-model="q" @input.debounce.150ms="search()" type="search" autocomplete="off" spellcheck="false"
                   placeholder="Search employees, payroll runs or pages…" aria-label="Search" role="combobox" aria-autocomplete="list"
                   aria-controls="palette-results" :aria-expanded="results.length > 0" :aria-activedescendant="results.length ? 'palette-opt-' + active : null"
                   @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go(results[active])"
                   class="flex-1 border-0 py-4 text-base text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-0">
            <kbd class="hidden sm:inline rounded border border-slate-200 px-1.5 text-[10px] font-semibold text-slate-400">Esc</kbd>
        </div>
        <ul id="palette-results" role="listbox" class="max-h-[60vh] overflow-y-auto py-2" x-show="results.length">
            <template x-for="(r, i) in results" :key="r.url + r.label">
                <li>
                    <div x-show="i === 0 || results[i - 1].group !== r.group" class="px-4 pt-2 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400" x-text="r.group"></div>
                    <a :id="'palette-opt-' + i" role="option" :aria-selected="i === active" :href="r.url" @mouseenter="active = i"
                       :class="i === active ? 'bg-slate-100' : ''" class="mx-2 flex items-center gap-3 rounded-lg px-3 py-2">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900" x-text="r.label"></span>
                            <span class="block truncate text-xs text-slate-500" x-show="r.sub" x-text="r.sub"></span>
                        </span>
                        <span x-show="i === active" class="text-xs text-slate-400" aria-hidden="true">↵</span>
                    </a>
                </li>
            </template>
        </ul>
        <p x-show="!results.length && !loading" class="px-4 py-8 text-center text-sm text-slate-500" x-text="q.length < 2 ? 'Type a name, staff number, NRC or month.' : 'Nothing matches “' + q + '”.'"></p>
    </div>
</div>
<script>
    function commandPalette(url) {
        return {
            open: false, q: '', results: [], active: 0, loading: false, seq: 0,
            show() { this.open = true; this.$nextTick(() => this.$refs.input.focus()); if (!this.results.length) this.search(); },
            close() { this.open = false; },
            toggle() { this.open ? this.close() : this.show(); },
            move(step) { if (this.results.length) this.active = (this.active + step + this.results.length) % this.results.length; },
            go(r) { if (r) window.location.href = r.url; },
            async search() {
                const mine = ++this.seq;
                this.loading = true;
                try {
                    const res = await fetch(url + '?q=' + encodeURIComponent(this.q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!res.ok || mine !== this.seq) return;
                    this.results = (await res.json()).results;
                    this.active = 0;
                } catch (e) { /* offline: keep the last results */ } finally { if (mine === this.seq) this.loading = false; }
            },
        };
    }
</script>
