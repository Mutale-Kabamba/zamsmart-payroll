{{-- Live working-day count for leave forms; the server recounts on save (App\Support\LeaveCalendar). --}}
<script>
    // pattern: one work schedule ({kind, values, anchor, offset}, WorkSchedule::forJs) or null for Monday to Friday.
    // byEmployee: {employeeId: pattern} when the form has an employee picker (x-model="employeeId").
    window.leaveDays = window.leaveDays || function (holidays, pattern, byEmployee) {
        return {
            start: @js(old('start_date', '')),
            end: @js(old('end_date', '')),
            half: false,
            employeeId: @js((string) old('employee_id', '')),
            holidays: holidays || [],
            pattern() {
                return byEmployee ? (byEmployee[this.employeeId] || pattern || null) : (pattern || null);
            },
            dayValue(day, p) {
                if (!p) return (day.getDay() === 0 || day.getDay() === 6) ? 0 : 1;
                const n = p.values.length;
                let pos;
                if (p.kind === 'rotating') {
                    const anchor = new Date((p.anchor || this.start) + 'T00:00:00');
                    const diff = Math.round((day - anchor) / 86400000) + (p.offset || 0);
                    pos = ((diff % n) + n) % n;
                } else {
                    pos = (day.getDay() + 6) % 7;
                }
                return Number(p.values[pos] || 0);
            },
            count() {
                if (!this.start || !this.end || this.end < this.start) return 0;
                let n = 0;
                const p = this.pattern();
                const day = new Date(this.start + 'T00:00:00');
                const last = new Date(this.end + 'T00:00:00');
                while (day <= last) {
                    const iso = day.getFullYear() + '-' + String(day.getMonth() + 1).padStart(2, '0') + '-' + String(day.getDate()).padStart(2, '0');
                    if (!this.holidays.includes(iso)) n += this.dayValue(day, p);
                    day.setDate(day.getDate() + 1);
                }
                return (this.half && n > 0 && this.start === this.end) ? 0.5 : n;
            },
            label() {
                if (this.end < this.start) return 'The last day is before the first day';
                const n = this.count();
                return n === 0 ? 'No working days in these dates' : n + ' working ' + (n === 1 ? 'day' : 'days') + ' (days off and public holidays not counted)';
            },
        };
    };
</script>
