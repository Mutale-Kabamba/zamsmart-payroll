{{-- Clock in / out with location, my shifts, and swaps. Location is read only when the button is pressed. --}}
<section id="attendance" class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 mb-6"
         x-data="clockCard(@js(['in' => route('portal.attendance.clock-in'), 'out' => route('portal.attendance.clock-out')]), @js((bool) $attendance['open']))">
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1 text-center sm:text-left">
            <h2 class="text-base font-bold text-slate-900">Attendance</h2>
            @if($attendance['open'])
                <p class="text-sm text-emerald-700 font-semibold mt-1">Clocked in since {{ \App\Services\AttendanceService::local($attendance['open']->clock_in_at)->format('H:i') }}</p>
            @elseif($attendance['current'])
                <p class="text-sm text-slate-600 mt-1">Today: {{ $attendance['current']->template->name }} {{ $attendance['current']->template->timesLabel() }}{{ $attendance['current']->site ? ' at '.$attendance['current']->site->name : '' }}</p>
            @else
                <p class="text-sm text-slate-500 mt-1">No shift on the rota today.</p>
            @endif
            <p class="text-xs text-slate-500 mt-1">This month: {{ $attendance['month']['days_worked'] }} {{ Str::plural('day', $attendance['month']['days_worked']) }}, {{ number_format($attendance['month']['hours'], 1) }} h
                @if($attendance['month']['ot_normal'] + $attendance['month']['ot_holiday'] > 0) · overtime {{ number_format($attendance['month']['ot_normal'] + $attendance['month']['ot_holiday'], 2) }} h @endif</p>
            @if($pattern = $employee->schedule())
                <p class="text-xs text-slate-500 mt-1">Your working pattern: <strong class="text-slate-700">{{ $pattern->name }}</strong> ({{ $pattern->summary() }})</p>
            @endif
        </div>
        <div class="text-center">
            <button type="button" @click="punch()" :disabled="busy"
                    class="min-w-40 px-6 py-3 rounded-xl text-white text-base font-bold disabled:opacity-60"
                    :class="clockedIn ? 'bg-rose-600 hover:bg-rose-700' : 'bg-teal-600 hover:bg-teal-700'"
                    x-text="busy ? 'Getting location…' : (clockedIn ? 'Clock out' : 'Clock in')"></button>
            <p class="text-[11px] text-slate-400 mt-1.5 max-w-52 mx-auto">Your location is checked once, when you press the button.</p>
            <p x-show="pending" x-cloak class="text-[11px] font-semibold text-amber-700 mt-1" x-text="pending + (pending === 1 ? ' punch' : ' punches') + ' waiting to send'"></p>
        </div>
    </div>
    <p x-show="message" x-cloak x-text="message" role="status" class="mt-3 rounded-lg px-3 py-2 text-sm" :class="ok ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-700'"></p>
    @error('attendance')<p class="mt-3 rounded-lg px-3 py-2 text-sm bg-rose-50 text-rose-700">{{ $message }}</p>@enderror
    @error('swap')<p class="mt-3 rounded-lg px-3 py-2 text-sm bg-rose-50 text-rose-700">{{ $message }}</p>@enderror

    @foreach($attendance['incoming'] as $swap)
        @php $mine = $swap->requesterAssignment; $theirs = $swap->colleagueAssignment; @endphp
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm flex flex-col sm:flex-row sm:items-center gap-2">
            <span class="flex-1 text-amber-900"><strong>{{ $mine->employee->first_name }}</strong> asks you to {{ $theirs ? 'swap' : 'cover' }} {{ $mine->work_date->format('D d M') }} ({{ $mine->template->name }}){{ $theirs ? ' for your '.$theirs->work_date->format('D d M').' shift' : '' }}.</span>
            <form method="POST" action="{{ route('portal.swaps.respond', $swap) }}" class="flex gap-2">@csrf
                <button name="accept" value="1" class="px-3 py-1.5 rounded-lg bg-teal-600 text-white text-xs font-semibold">Agree</button>
                <button name="accept" value="0" class="px-3 py-1.5 rounded-lg border border-amber-300 text-amber-900 text-xs font-semibold">Decline</button>
            </form>
        </div>
    @endforeach

    @if($attendance['upcoming']->isNotEmpty())
        <div class="mt-5 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-bold text-slate-800 mb-2">My next two weeks</h3>
            <ul class="grid gap-2 grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 text-xs">
                @foreach($attendance['upcoming'] as $a)
                    @php $swapState = $attendance['mine']->firstWhere('requester_assignment_id', $a->id)?->status; @endphp
                    <li class="rounded-lg px-2 py-1.5 {{ $a->template->is_night ? 'bg-navy text-white' : 'bg-accent/15 text-navy' }}">
                        <span class="block font-semibold">{{ $a->work_date->format('D d M') }}</span>{{ $a->template->name }} {{ $a->template->timesLabel() }}
                        @if($swapState)<span class="block text-[10px] opacity-80">Swap {{ $swapState === 'accepted' ? 'waiting for HR' : $swapState }}</span>@endif
                    </li>
                @endforeach
            </ul>

            <details class="mt-3 text-sm" x-data="{ colleague: '' }">
                <summary class="cursor-pointer font-semibold text-teal-700">Swap or give away a shift</summary>
                <form method="POST" action="{{ route('portal.swaps.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-xs font-semibold text-slate-700">My shift
                        <select name="assignment_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm font-normal">
                            @foreach($attendance['upcoming']->where('work_date', '>', today()) as $a)<option value="{{ $a->id }}">{{ $a->work_date->format('D d M') }} {{ $a->template->name }}</option>@endforeach
                        </select></label>
                    <label class="text-xs font-semibold text-slate-700">Colleague
                        <select name="colleague_id" x-model="colleague" required class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm font-normal">
                            <option value="">Choose…</option>
                            @foreach($attendance['colleagues'] as $c)<option value="{{ $c->id }}">{{ $c->first_name }} {{ $c->last_name }}</option>@endforeach
                        </select></label>
                    <label class="text-xs font-semibold text-slate-700">In return, I take their shift
                        <select name="colleague_assignment_id" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm font-normal">
                            <option value="">None — they cover mine</option>
                            <template x-for="s in (@js($attendance['colleagueShifts'])[colleague] || [])" :key="s.id"><option :value="s.id" x-text="s.label"></option></template>
                        </select></label>
                    <label class="text-xs font-semibold text-slate-700">Note <input name="note" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm font-normal"></label>
                    <button class="sm:col-span-2 px-4 py-2 rounded-lg bg-navy text-white text-sm font-semibold">Ask colleague</button>
                </form>
            </details>
        </div>
    @endif
</section>
<script>
    // Punches made without signal wait on the phone (IndexedDB) and are sent, in order, once back online.
    const zsPunchQueue = {
        db() {
            return new Promise((resolve, reject) => {
                const req = indexedDB.open('zamsmart', 1);
                req.onupgradeneeded = () => req.result.createObjectStore('punches', { keyPath: 'id', autoIncrement: true });
                req.onsuccess = () => resolve(req.result);
                req.onerror = () => reject(req.error);
            });
        },
        async run(mode, fn) {
            const db = await this.db();
            return new Promise((resolve, reject) => {
                const tx = db.transaction('punches', mode);
                const out = fn(tx.objectStore('punches'));
                tx.oncomplete = () => resolve(out && 'result' in out ? out.result : undefined);
                tx.onerror = () => reject(tx.error);
            });
        },
        add(punch) { return this.run('readwrite', (s) => s.add(punch)); },
        all() { return this.run('readonly', (s) => s.getAll()); },
        remove(id) { return this.run('readwrite', (s) => s.delete(id)); },
    };

    function clockCard(urls, clockedIn) {
        return {
            clockedIn, busy: false, message: '', ok: true, pending: 0,
            async init() {
                if (!('indexedDB' in window)) return;
                const queued = await zsPunchQueue.all().catch(() => []);
                this.pending = queued.length;
                if (queued.length) this.clockedIn = queued[queued.length - 1].direction === 'in';
                window.addEventListener('online', () => this.flush());
                if (navigator.onLine) this.flush();
            },
            punch() {
                this.busy = true; this.message = '';
                if (!navigator.geolocation) { this.send(null); return; }
                navigator.geolocation.getCurrentPosition((p) => this.send(p.coords), () => this.send(null), { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
            },
            payload(coords, extra = {}) {
                return { ...(coords ? { latitude: coords.latitude, longitude: coords.longitude, accuracy: coords.accuracy } : {}), ...extra };
            },
            post(url, body) {
                return fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify(body),
                });
            },
            async send(coords) {
                const direction = this.clockedIn ? 'out' : 'in';
                if (this.pending > 0 || !navigator.onLine) { await this.queue(direction, coords); return; }
                try {
                    const res = await this.post(urls[direction], this.payload(coords));
                    const data = await res.json();
                    this.ok = res.ok && data.within_geofence !== false;
                    this.message = data.message;
                    if (res.ok) { this.clockedIn = !this.clockedIn; setTimeout(() => window.location.reload(), 1800); }
                } catch (e) {
                    await this.queue(direction, coords); // no signal mid-request
                } finally { this.busy = false; }
            },
            async queue(direction, coords) {
                try {
                    await zsPunchQueue.add({ direction, client_time: new Date().toISOString(), ...this.payload(coords) });
                    this.pending++;
                    this.clockedIn = direction === 'in';
                    this.ok = true;
                    this.message = (direction === 'in' ? 'Clock-in' : 'Clock-out') + ' saved on this phone at ' + new Date().toTimeString().slice(0, 5) + '. It is sent when you are back online.';
                } catch (e) {
                    this.ok = false; this.message = 'No connection, and this phone could not save the clock-in. Try again when you have signal.';
                } finally { this.busy = false; }
            },
            async flush() {
                const queued = await zsPunchQueue.all().catch(() => []);
                for (const punch of queued) {
                    let res;
                    try {
                        const { id, direction, ...body } = punch;
                        res = await this.post(urls[direction], body);
                    } catch (e) { return; } // still offline
                    if (res.status === 419) { window.location.reload(); return; } // session token expired: reload, then retry
                    if (res.ok || res.status === 422) {
                        const data = await res.json().catch(() => ({}));
                        await zsPunchQueue.remove(punch.id);
                        this.pending = Math.max(0, this.pending - 1);
                        this.ok = res.ok; this.message = data.message || '';
                    } else { return; }
                }
                if (queued.length && this.pending === 0) setTimeout(() => window.location.reload(), 2000);
            },
        };
    }
</script>
