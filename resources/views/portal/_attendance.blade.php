{{-- Clock in / out with location, my shifts, and swaps. Location is read only when the button is pressed. --}}
<section id="attendance" class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 mb-6"
         x-data="clockCard(@js([
            'in' => route('portal.attendance.clock-in'),
            'out' => route('portal.attendance.clock-out'),
            'ping' => route('portal.attendance.ping'),
            'pushSubscribe' => route('portal.push.subscribe'),
            'vapidPublicKey' => $attendance['vapidPublicKey'] ?? null,
            'pushSubscribed' => (bool) ($attendance['pushSubscribed'] ?? false),
         ]), @js((bool) $attendance['open']))">
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1 text-center sm:text-left">
            <h2 class="text-base font-bold text-slate-900">Attendance</h2>
            @php
                $todayTemplate = $attendance['current']?->template ?? ($attendance['eligibility']['template'] ?? null);
                $lunchLabel = $todayTemplate?->lunchLabel();
            @endphp
            @if($attendance['open'])
                <p class="text-sm text-emerald-700 font-semibold mt-1">
                    Clocked in since {{ \App\Services\AttendanceService::local($attendance['open']->clock_in_at)->format('H:i') }}
                    @if($attendance['open']->away_since_at)
                        <span class="text-amber-700 font-normal">· Left site at {{ \App\Services\AttendanceService::local($attendance['open']->away_since_at)->format('H:i') }}</span>
                    @endif
                </p>
            @elseif($todayTemplate)
                <p class="text-sm text-slate-600 mt-1">
                    Today: {{ $todayTemplate->name }} {{ $todayTemplate->timesLabel() }}@if($lunchLabel) · Lunch {{ $lunchLabel }}@endif{{ $attendance['current']?->site ? ' at '.$attendance['current']->site->name : '' }}
                </p>
            @elseif(! empty($attendance['eligibility']['reason']) && in_array($attendance['eligibility']['reason'], ['holiday', 'leave', 'apology'], true))
                <p class="text-sm text-sky-700 mt-1">
                    {{ match($attendance['eligibility']['reason']) { 'holiday' => 'Public holiday today — no clock-in needed.', 'leave' => 'Approved leave today.', 'apology' => 'Approved apology for today.', default => 'No shift today.' } }}
                </p>
            @else
                <p class="text-sm text-slate-500 mt-1">No shift on the rota today.</p>
            @endif
            <p class="text-xs text-slate-500 mt-1">This month: {{ $attendance['month']['days_worked'] }} {{ Str::plural('day', $attendance['month']['days_worked']) }}, {{ number_format($attendance['month']['hours'], 1) }} h
                @if($attendance['month']['ot_normal'] + $attendance['month']['ot_holiday'] > 0) · overtime {{ number_format($attendance['month']['ot_normal'] + $attendance['month']['ot_holiday'], 2) }} h @endif</p>
            @if($pattern = $employee->schedule())
                <p class="text-xs text-slate-500 mt-1">Your working pattern: <strong class="text-slate-700">{{ $pattern->name }}</strong> ({{ $pattern->summary() }})</p>
            @endif
            <div class="mt-2 flex flex-wrap items-center justify-center sm:justify-start gap-2">
                <button type="button" x-show="canPush && !pushSubscribed" x-cloak @click="enablePush()"
                        class="text-[11px] font-semibold px-2.5 py-1 rounded-full border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100">
                    Enable shift alerts
                </button>
                <span x-show="pushSubscribed" x-cloak class="text-[11px] font-semibold text-emerald-700">✓ Shift alerts on</span>
                <span x-show="pingStatus" x-cloak class="text-[11px] text-slate-500" x-text="pingStatus"></span>
            </div>
        </div>
        <div class="text-center">
            <button type="button" @click="punch()" :disabled="busy"
                    class="min-w-40 px-6 py-3 rounded-xl text-white text-base font-bold disabled:opacity-60"
                    :class="clockedIn ? 'bg-rose-600 hover:bg-rose-700' : 'bg-teal-600 hover:bg-teal-700'"
                    x-text="busy ? 'Getting location…' : (clockedIn ? 'Clock out' : 'Clock in')"></button>
            <p class="text-[11px] text-slate-400 mt-1.5 max-w-52 mx-auto">Clock-in requires your workplace location. Away 20 min past shift end auto-clocks out.</p>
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

    <div class="mt-5 border-t border-slate-100 pt-4">
        <details class="text-sm">
            <summary class="cursor-pointer font-semibold text-slate-700 hover:text-navy">Send an apology or offsite / remote request</summary>
            <form method="POST" action="{{ route('portal.attendance.apologies.store') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                @csrf
                <label class="text-xs font-semibold text-slate-700">Date
                    <input type="date" name="work_date" required value="{{ \App\Services\AttendanceService::local(now())->toDateString() }}" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm font-normal">
                </label>
                <label class="text-xs font-semibold text-slate-700">Type
                    <select name="type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm font-normal">
                        @foreach(\App\Models\AttendanceApology::TYPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-700 sm:col-span-1">Reason
                    <input name="reason" required minlength="4" maxlength="500" placeholder="e.g. Client visit in Ndola" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm font-normal">
                </label>
                <button class="sm:col-span-3 sm:w-auto sm:justify-self-end px-4 py-2 rounded-lg bg-navy text-white text-xs font-semibold">Send to HR</button>
            </form>
        </details>
        @if(($attendance['apologies'] ?? collect())->isNotEmpty())
            <ul class="mt-3 space-y-1.5 text-xs">
                @foreach($attendance['apologies']->take(3) as $ap)
                    <li class="flex flex-wrap items-center gap-2 text-slate-600">
                        <span class="font-semibold text-slate-800">{{ $ap->work_date->format('D d M') }}</span>
                        <span>{{ $ap->typeLabel() }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ match($ap->status) { 'approved' => 'bg-emerald-100 text-emerald-700', 'declined' => 'bg-rose-100 text-rose-700', default => 'bg-amber-100 text-amber-800' } }}">{{ ucfirst($ap->status) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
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
            pushSubscribed: Boolean(urls.pushSubscribed),
            canPush: Boolean(urls.vapidPublicKey && 'serviceWorker' in navigator && 'PushManager' in window),
            pingStatus: '',
            pingTimer: null,
            async init() {
                if ('indexedDB' in window) {
                    const queued = await zsPunchQueue.all().catch(() => []);
                    this.pending = queued.length;
                    if (queued.length) this.clockedIn = queued[queued.length - 1].direction === 'in';
                    window.addEventListener('online', () => this.flush());
                    if (navigator.onLine) this.flush();
                }

                // Foreground location heartbeat every 2 minutes when online.
                if (navigator.geolocation && navigator.onLine) {
                    this.sendPing();
                    this.pingTimer = setInterval(() => {
                        if (document.visibilityState === 'visible' && navigator.onLine) this.sendPing();
                    }, 120000);
                }

                // Handle push notification deep links (?action=clock-in / ?action=clock-out).
                const params = new URLSearchParams(window.location.search);
                const action = params.get('action');
                if ((action === 'clock-in' && !this.clockedIn) || (action === 'clock-out' && this.clockedIn)) {
                    this.punch();
                }
            },
            urlBase64ToUint8Array(base64String) {
                const padding = '='.repeat((4 - base64String.length % 4) % 4);
                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                const rawData = window.atob(base64);
                return Uint8Array.from([...rawData].map((c) => c.charCodeAt(0)));
            },
            async enablePush() {
                if (!this.canPush) return;
                try {
                    const perm = await Notification.requestPermission();
                    if (perm !== 'granted') { this.ok = false; this.message = 'Notifications were blocked in your browser.'; return; }
                    const reg = await navigator.serviceWorker.ready;
                    const sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.urlBase64ToUint8Array(urls.vapidPublicKey),
                    });
                    const res = await this.post(urls.pushSubscribe, sub.toJSON());
                    if (res.ok) { this.pushSubscribed = true; this.ok = true; this.message = 'Shift alerts enabled on this device.'; }
                } catch (e) {
                    this.ok = false; this.message = 'Could not enable shift alerts on this device.';
                }
            },
            sendPing() {
                navigator.geolocation.getCurrentPosition(async (p) => {
                    try {
                        const res = await this.post(urls.ping, {
                            latitude: p.coords.latitude,
                            longitude: p.coords.longitude,
                            accuracy: p.coords.accuracy,
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.action === 'prompt_clock_in' && !this.clockedIn) {
                            this.pingStatus = 'At ' + (data.site || 'work') + ' — ready to clock in';
                        } else if (data.action === 'away_timer_started' || data.action === 'away_counting') {
                            this.pingStatus = 'Away from site — auto clock-out in ~' + data.auto_out_in_minutes + ' min';
                        } else if (data.action === 'counting') {
                            this.pingStatus = 'On site — still counting';
                        } else if (data.action === 'auto_clocked_out') {
                            this.clockedIn = false;
                            this.ok = true;
                            this.message = 'Auto-clocked out at ' + data.clock_out_at + '.';
                            setTimeout(() => window.location.reload(), 1800);
                        }
                    } catch (e) { /* offline: ignore ping */ }
                }, () => {}, { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 });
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
