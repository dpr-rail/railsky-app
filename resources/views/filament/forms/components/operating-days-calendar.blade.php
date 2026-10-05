@php
    use App\Models\InfTrainPath;
    use App\Models\InfTrainPathOperatingDay;
    use App\Services\InfLineAccessService;

    $calLine       = app(InfLineAccessService::class)->getActiveLine();
    $currentRecord = $getRecord();
    $currentId     = $currentRecord?->id;

    $conflictDates = [];
    if ($calLine) {
        $conflictDates = InfTrainPathOperatingDay::whereHas(
            'trainPath',
            fn ($q) => $q->where('line_id', $calLine->id)
                         ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
        )
        ->pluck('operating_date')
        ->map(fn ($d) => $d instanceof \Illuminate\Support\Carbon ? $d->format('Y-m-d') : (string) $d)
        ->unique()
        ->values()
        ->toArray();
    }
@endphp
<style>
.od-table { border-collapse: collapse; font-size: 9px; min-width: max-content; }
.od-table th, .od-table td { padding: 0; }
.od-th-month { min-width: 80px; padding: 2px 6px; font-size: 10px; font-weight: 600;
    background: #f3f4f6; border: 1px solid #d1d5db; text-align: left;
    position: sticky; left: 0; z-index: 1; white-space: nowrap; }
.od-th-wd { width: 18px; min-width: 18px; text-align: center; font-size: 8px; font-weight: 600;
    background: #f3f4f6; border: 1px solid #d1d5db; color: #6b7280; padding: 2px 0; }
.od-th-wd.od-weekend-hdr { color: #2563eb; background: #eff6ff; }
.od-td-month { padding: 2px 6px; font-size: 10px; font-weight: 600; color: #374151;
    background: #f9fafb; border: 1px solid #d1d5db;
    position: sticky; left: 0; z-index: 1; white-space: nowrap; }
.od-td-blank { width: 18px; min-width: 18px; border: 1px solid #e5e7eb; background: #f9fafb; }
.od-btn { width: 18px; height: 18px; display: flex; align-items: center; justify-content: center;
    font-size: 9px; border: 1px solid #d1d5db; cursor: pointer; background: #fff;
    border-radius: 2px; padding: 0; box-sizing: border-box; transition: background-color 0.1s;
    user-select: none; position: relative; }
.od-btn.od-conflict::after { content: '•'; position: absolute; bottom: 0; right: 1px;
    font-size: 8px; line-height: 1; color: #f59e0b; pointer-events: none; }
.od-btn.od-sel.od-conflict::after { color: #fde68a; }
.od-btn:hover { background: #e5e7eb; }
.od-btn.od-sel { background: #dc2626 !important; color: #fff !important; font-weight: bold; border-color: #b91c1c; }
.od-btn.od-holiday { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
.od-btn.od-holiday:hover { background: #fecaca; }
.od-btn.od-weekend { color: #1d4ed8; background: #eff6ff; border-color: #bfdbfe; font-weight: 600; }
.od-btn.od-weekend:hover { background: #dbeafe; }
.od-btn.od-past { opacity: 0.35; }
.od-btn:disabled { cursor: default; pointer-events: none; }
.od-td-day { width: 18px; min-width: 18px; padding: 1px; border: none; }

.od-toolbar { display: flex; flex-wrap: wrap; gap: 4px; padding: 6px 8px;
    background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 6px; align-items: center; }
.od-toolbar-btn { padding: 2px 8px; font-size: 11px; border: 1px solid #d1d5db;
    border-radius: 4px; background: #fff; cursor: pointer; color: #374151; }
.od-toolbar-btn:hover { background: #e0f2fe; border-color: #7dd3fc; }
.od-toolbar-btn.od-clear { color: #dc2626; }
.od-toolbar-btn.od-clear:hover { background: #fef2f2; border-color: #fca5a5; }
.od-count { margin-left: auto; font-size: 11px; font-weight: 600; color: #0369a1; }

.dark .od-th-month, .dark .od-td-month { background: #1f2937; border-color: #374151; color: #d1d5db; }
.dark .od-th-wd { background: #1f2937; border-color: #374151; color: #9ca3af; }
.dark .od-th-wd.od-weekend-hdr { background: #1e3a5f; color: #93c5fd; }
.dark .od-td-blank { background: #111827; border-color: #374151; }
.dark .od-btn { background: #1f2937; border-color: #374151; color: #d1d5db; }
.dark .od-btn:hover { background: #374151; }
.dark .od-btn.od-weekend { background: #1e3a5f; color: #93c5fd; border-color: #1d4ed8; }
.dark .od-toolbar { background: #1f2937; border-color: #374151; }
.dark .od-toolbar-btn { background: #374151; border-color: #4b5563; color: #d1d5db; }
</style>

<div x-data="operatingDaysPicker(@js($getState() ?: '[]'), @js(array_values($conflictDates)), @js(__('railsky.infrastructure.train_path.calendar.weekday_short')), @js(__('railsky.infrastructure.train_path.calendar.month_short')), @js(__('railsky.infrastructure.train_path.calendar.days_selected')), @js(__('railsky.infrastructure.train_path.calendar.conflict_tooltip')), @js($isDisabled()))" x-init="init()">

    {{-- Quick-select toolbar (hidden read-only: nothing to bulk-edit on a locked train path) --}}
    <div class="od-toolbar" x-show="!readOnly">
        <span style="font-size:11px;font-weight:600;color:#6b7280;margin-right:4px;">{{ __('railsky.infrastructure.train_path.calendar.quick_select_label') }}</span>
        <button type="button" class="od-toolbar-btn" @click="selectWeekdays()">{{ __('railsky.infrastructure.train_path.calendar.weekdays') }}</button>
        <button type="button" class="od-toolbar-btn" @click="selectSaturdays()">{{ __('railsky.infrastructure.train_path.calendar.saturdays') }}</button>
        <button type="button" class="od-toolbar-btn" @click="selectSundays()">{{ __('railsky.infrastructure.train_path.calendar.sundays') }}</button>
        <button type="button" class="od-toolbar-btn" @click="selectHolidays()">{{ __('railsky.infrastructure.train_path.calendar.holidays_by') }}</button>
        <button type="button" class="od-toolbar-btn od-clear" @click="clearAll()">{{ __('railsky.infrastructure.train_path.calendar.clear_all') }}</button>
        <span class="od-count" x-text="selectedDates.size + ' ' + daysSelectedLabel"></span>
    </div>
    <div class="od-count" style="margin-bottom:6px;" x-show="readOnly" x-text="selectedDates.size + ' ' + daysSelectedLabel"></div>

    {{-- Scrollable calendar table: one row per month --}}
    <div style="overflow-x:auto; border:1px solid #d1d5db; border-radius:6px;">
        <table class="od-table">
            <thead>
                <tr>
                    <th class="od-th-month" style="font-size:9px;">{{ __('railsky.infrastructure.train_path.calendar.month_header') }}</th>
                    <template x-for="i in 37" :key="'h'+i">
                        <th class="od-th-wd"
                            :class="(i-1) % 7 >= 5 ? 'od-weekend-hdr' : ''"
                            x-text="weekdayShort[(i-1) % 7]">
                        </th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <template x-for="month in months" :key="month.key">
                    <tr>
                        <td class="od-td-month" x-text="month.label"></td>

                        {{-- Leading blank cells --}}
                        <template x-for="n in month.leadingBlanks" :key="'lb-'+month.key+n">
                            <td class="od-td-blank"></td>
                        </template>

                        {{-- Day cells --}}
                        <template x-for="day in month.days" :key="day.iso">
                            <td class="od-td-day">
                                <button
                                    type="button"
                                    @click="!readOnly && toggleDay(day.iso)"
                                    :disabled="readOnly"
                                    :title="conflictDates.has(day.iso) ? conflictTooltip.replace(':date', day.iso) : day.iso"
                                    :class="dayClass(day)"
                                    class="od-btn"
                                    x-text="day.d"
                                ></button>
                            </td>
                        </template>

                        {{-- Trailing blank cells --}}
                        <template x-for="n in month.trailingBlanks" :key="'tb-'+month.key+n">
                            <td class="od-td-blank"></td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Hidden input synced to Filament form state --}}
    <input
        type="hidden"
        id="{{ $getId() }}"
        name="{{ $getName() }}"
        x-bind:value="JSON.stringify([...selectedDates].sort())"
        @change.stop
    />
</div>

<script>
function operatingDaysPicker(initialJson, conflictDatesArray, weekdayShort, monthShort, daysSelectedLabel, conflictTooltip, readOnly) {
    return {
        selectedDates: new Set(),
        conflictDates: new Set(conflictDatesArray || []),
        weekdayShort,
        monthShort,
        daysSelectedLabel,
        conflictTooltip,
        readOnly,
        months: [],

        init() {
            try {
                const initial = typeof initialJson === 'string' ? JSON.parse(initialJson) : (initialJson || []);
                this.selectedDates = new Set(initial);
            } catch(e) {
                this.selectedDates = new Set();
            }

            const now = new Date();
            now.setHours(0, 0, 0, 0);

            if (this.readOnly) {
                // Read-only view of an existing train path: no bulk-editing, no future
                // planning range — just the months actually covering its own operating
                // days (which may well lie in the past for a confirmed/historical order).
                this.months = this.buildReadOnlyMonths(now);
            } else {
                // Edit/Create: a rolling 18-month window starting at the current month —
                // only current/future months are ever relevant to plan.
                const months = [];
                for (let m = 0; m < 18; m++) {
                    const year = now.getFullYear() + Math.floor((now.getMonth() + m) / 12);
                    const month = (now.getMonth() + m) % 12;
                    months.push(this.buildMonth(year, month));
                }
                this.months = months;
            }

            this.$watch('selectedDates', () => {
                const json = JSON.stringify([...this.selectedDates].sort());
                this.$wire.set('data.operating_dates', json);
            });
        },

        // Builds just the month(s) spanning this train path's own operating days (min to
        // max), falling back to the current month if it has none at all.
        buildReadOnlyMonths(now) {
            let startYear = now.getFullYear();
            let startMonth = now.getMonth();
            let endYear = startYear;
            let endMonth = startMonth;
            let first = true;

            this.selectedDates.forEach((iso) => {
                const [y, mo] = iso.split('-').map(Number);
                const m = mo - 1;
                if (first || y < startYear || (y === startYear && m < startMonth)) {
                    startYear = y;
                    startMonth = m;
                }
                if (first || y > endYear || (y === endYear && m > endMonth)) {
                    endYear = y;
                    endMonth = m;
                }
                first = false;
            });

            const totalMonths = (endYear - startYear) * 12 + (endMonth - startMonth) + 1;
            const months = [];
            for (let m = 0; m < totalMonths; m++) {
                const year = startYear + Math.floor((startMonth + m) / 12);
                const month = (startMonth + m) % 12;
                months.push(this.buildMonth(year, month));
            }

            return months;
        },

        buildMonth(year, month) {
            const holidays = this.getGermanHolidays(year);
            const firstDay = new Date(year, month, 1);
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const leadingBlanks = (firstDay.getDay() + 6) % 7; // 0=Mo..6=So
            const trailingBlanks = Math.max(0, 37 - leadingBlanks - daysInMonth);

            const monthNames = this.monthShort;
            const today = new Date(); today.setHours(0,0,0,0);

            const days = [];
            for (let d = 1; d <= daysInMonth; d++) {
                const date = new Date(year, month, d);
                const iso = `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                const dow = (date.getDay() + 6) % 7;
                days.push({ d, iso, dow, isHoliday: holidays.has(iso), isPast: date < today });
            }

            return {
                key: `${year}-${month}`,
                label: `${monthNames[month]} ${year}`,
                leadingBlanks: Array.from({length: leadingBlanks}, (_, i) => i),
                days,
                trailingBlanks: Array.from({length: trailingBlanks}, (_, i) => i),
            };
        },

        dayClass(day) {
            const cls = [];
            if (this.selectedDates.has(day.iso)) {
                cls.push('od-sel');
            } else if (day.isHoliday) {
                cls.push('od-holiday');
            } else if (day.dow === 5 || day.dow === 6) {
                cls.push('od-weekend');
            }
            if (day.isPast) cls.push('od-past');
            if (this.conflictDates.has(day.iso)) cls.push('od-conflict');
            return cls.join(' ');
        },

        toggleDay(iso) {
            const next = new Set(this.selectedDates);
            if (next.has(iso)) next.delete(iso); else next.add(iso);
            this.selectedDates = next;
        },
        selectWeekdays() {
            const next = new Set(this.selectedDates);
            this.months.forEach(m => m.days.forEach(d => { if (d.dow <= 4) next.add(d.iso); }));
            this.selectedDates = next;
        },
        selectSaturdays() {
            const next = new Set(this.selectedDates);
            this.months.forEach(m => m.days.forEach(d => { if (d.dow === 5) next.add(d.iso); }));
            this.selectedDates = next;
        },
        selectSundays() {
            const next = new Set(this.selectedDates);
            this.months.forEach(m => m.days.forEach(d => { if (d.dow === 6) next.add(d.iso); }));
            this.selectedDates = next;
        },
        selectHolidays() {
            const next = new Set(this.selectedDates);
            this.months.forEach(m => m.days.forEach(d => { if (d.isHoliday) next.add(d.iso); }));
            this.selectedDates = next;
        },
        clearAll() { this.selectedDates = new Set(); },

        getGermanHolidays(year) {
            const a = year%19, b = Math.floor(year/100), c = year%100;
            const d = Math.floor(b/4), e = b%4, f = Math.floor((b+8)/25);
            const g = Math.floor((b-f+1)/3), h = (19*a+b-d-g+15)%30;
            const i = Math.floor(c/4), k = c%4, l = (32+2*e+2*i-h-k)%7;
            const m2 = Math.floor((a+11*h+22*l)/451);
            const mo = Math.floor((h+l-7*m2+114)/31);
            const dy = ((h+l-7*m2+114)%31)+1;
            const easter = new Date(year, mo-1, dy);
            const add = (dt, n) => { const x=new Date(dt); x.setDate(x.getDate()+n); return x; };
            const fmt = dt => `${dt.getFullYear()}-${String(dt.getMonth()+1).padStart(2,'0')}-${String(dt.getDate()).padStart(2,'0')}`;
            return new Set([
                `${year}-01-01`, `${year}-01-06`,
                fmt(add(easter,-2)), fmt(add(easter,1)),
                `${year}-05-01`,
                fmt(add(easter,39)), fmt(add(easter,50)), fmt(add(easter,60)),
                `${year}-08-15`, `${year}-10-03`, `${year}-11-01`,
                `${year}-12-25`, `${year}-12-26`,
            ]);
        },
    };
}
</script>
