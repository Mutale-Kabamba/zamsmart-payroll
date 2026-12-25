{{-- Live working-day count for leave forms; the server recounts on save (App\Support\LeaveCalendar). --}}
<script>
    window.leaveDays = window.leaveDays || function (holidays) {
        return {
            start: @js(old('start_date', '')),
            end: @js(old('end_date', '')),
            half: false,
            holidays: holidays || [],
            count() {
                if (!this.start || !this.end || this.end < this.start) return 0;
                let n = 0;
                const day = new Date(this.start + 'T00:00:00');
                const last = new Date(this.end + 'T00:00:00');
                while (day <= last) {
                    const iso = day.getFullYear() + '-' + String(day.getMonth() + 1).padStart(2, '0') + '-' + String(day.getDate()).padStart(2, '0');
                    const weekday = day.getDay();
                    if (weekday !== 0 && weekday !== 6 && !this.holidays.includes(iso)) n++;
                    day.setDate(day.getDate() + 1);
                }
                return (this.half && n === 1 && this.start === this.end) ? 0.5 : n;
            },
            label() {
                if (this.end < this.start) return 'The last day is before the first day';
                const n = this.count();
                return n === 0 ? 'No working days in these dates' : n + ' working ' + (n === 1 ? 'day' : 'days') + ' (weekends and public holidays not counted)';
            },
        };
    };
</script>
