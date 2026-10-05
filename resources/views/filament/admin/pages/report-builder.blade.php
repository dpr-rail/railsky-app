<x-filament-panels::page>
    @vite('resources/js/reporting/chart.js')

    @php
        $card = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
        $input = 'block w-full rounded-lg border-0 bg-white py-1 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20';
        $btn = 'rounded-md px-1.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-gray-950/10 hover:bg-gray-50 dark:text-gray-300 dark:ring-white/20 dark:hover:bg-white/5';
        $datasets = $this->datasets();
        $initial = $this->initial();
        $templates = $this->templates();
        // x-model on a <select> whose options come from x-for shows the first option until re-evaluated.
        $sync = fn (string $expr) => 'x-effect="'.$expr.'; $nextTick(() => { if ($el.value !== String('.$expr.')) $el.value = '.$expr.' })"';
    @endphp

    @if (empty($datasets))
        <div class="{{ $card }} text-sm text-gray-600 dark:text-gray-300">{{ __('railsky.pages.report_builder.no_datasets') }}</div>
    @else
        {{-- Template gallery --}}
        @if ($templates->isNotEmpty())
            <section class="{{ $card }}" id="report-templates">
                <details @if (empty($initial)) open @endif>
                    <summary class="cursor-pointer text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('railsky.pages.report_builder.templates') }} ({{ $templates->count() }})
                    </summary>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('railsky.pages.report_builder.templates_hint') }}</p>

                    @foreach (\App\Reporting\ReportTemplates::CATEGORIES as $category)
                        @php($items = $templates->where('category', $category))
                        @if ($items->isNotEmpty())
                            <h4 class="mb-2 mt-4 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('railsky.pages.report_builder.template_category.'.$category) }}</h4>
                            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($items as $tpl)
                                    <article class="flex flex-col gap-2 rounded-lg p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                                        <div class="flex items-start justify-between gap-2">
                                            <h5 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $tpl['name'] }}</h5>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] uppercase ring-1 ring-gray-950/10 dark:ring-white/20">{{ __('railsky.pages.report_builder.template_mode.'.$tpl['mode']) }}</span>
                                        </div>
                                        <p class="flex-1 text-xs text-gray-600 dark:text-gray-300">{{ $tpl['description'] }}</p>
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-gray-500">{{ __('railsky.pages.report_builder.chart.'.$tpl['chart_type']) }}</span>
                                            <a href="{{ \App\Filament\Admin\Pages\ReportBuilder::getUrl(['template' => $tpl['key']]) }}"
                                               class="font-medium text-primary-600 hover:underline dark:text-primary-400">{{ __('railsky.pages.report_builder.use_template') }}</a>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </details>
            </section>
        @endif

        <div wire:ignore
             x-data="reportDesigner({ exportUrl: @js(route('report-builder.export')), datasets: @js($datasets), initial: @js($initial), t: @js(trans('railsky.pages.report_builder')), relative: @js(['fixed' => \App\Reporting\RelativeDateRange::FIXED, 'days' => \App\Reporting\RelativeDateRange::DAYS, 'months' => \App\Reporting\RelativeDateRange::MONTHS]) })"
             class="grid gap-4 lg:grid-cols-[18rem_minmax(0,1fr)]">

            {{-- Field list --}}
            <aside class="{{ $card }} space-y-3 lg:max-h-[80vh] lg:overflow-y-auto">
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="t.dataset"></label>
                <select x-model="datasetKey" class="{{ $input }}">
                    @foreach ($datasets as $d)
                        <option value="{{ $d['key'] }}">{{ $d['label'] }}</option>
                    @endforeach
                </select>
                <input type="search" x-model="search" :placeholder="t.search_fields" class="{{ $input }}">
                <p class="text-xs text-gray-500 dark:text-gray-400" x-text="t.drag_hint"></p>
                <ul class="space-y-1">
                    <template x-for="(f, i) in fields" :key="f.key">
                        <li class="list-none space-y-1">
                            <p x-show="f.group && (i === 0 || fields[i - 1].group !== f.group)" x-text="f.group"
                               class="pt-2 text-xs font-semibold text-gray-500 dark:text-gray-400"></p>
                            <div draggable="true" @dragstart="dragField($event, f.key)" @dragend="dragging = null"
                                 class="flex cursor-grab items-center gap-1 rounded-lg px-2 py-1 text-sm ring-1 ring-gray-950/5 hover:bg-gray-50 dark:ring-white/10 dark:hover:bg-white/5">
                                <span class="min-w-0 flex-1 truncate text-gray-950 dark:text-white" :title="f.label" x-text="f.group ? f.label.slice(f.group.length + 3) : f.label"></span>
                                <span class="shrink-0 text-[10px] uppercase text-gray-400" x-text="t.type[f.type]"></span>
                                {{-- one button per zone of the current mode --}}
                                <template x-for="z in modeZones" :key="z">
                                    <button type="button" class="{{ $btn }}" :title="t.zone_title[mode][z]" @click="add(z, f.key)" x-text="t.zone_title[mode][z].charAt(0)"></button>
                                </template>
                            </div>
                        </li>
                    </template>
                </ul>
            </aside>

            <div class="min-w-0 space-y-4">
                {{-- Mode --}}
                <div class="{{ $card }} space-y-2">
                    <div class="flex flex-wrap items-center gap-1" role="tablist" :aria-label="t.mode_label">
                        <template x-for="m in MODES" :key="m">
                            <button type="button" role="tab" :aria-selected="mode === m" @click="mode = m"
                                    class="rounded-lg px-3 py-1.5 text-sm font-medium ring-1 ring-gray-950/10 dark:ring-white/20"
                                    :class="mode === m ? 'bg-primary-600 text-white ring-primary-600' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5'"
                                    x-text="t.mode[m]"></button>
                        </template>
                        <button type="button" class="{{ $btn }} ms-auto" @click="preset('burn')" x-text="t.preset.button"></button>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="t.mode_hint[mode]"></p>
                </div>

                {{-- Drop zones (depend on the mode) --}}
                <div class="grid gap-3 sm:grid-cols-2">
                    <template x-for="z in modeZones" :key="mode + z">
                        <section class="{{ $card }} min-h-24" :class="dragging && 'ring-2 ring-primary-500/60'"
                                 @dragover.prevent @drop.prevent="drop(z)">
                            <header class="mb-2 flex items-center justify-between">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="t.zone_title[mode][z]"></h3>
                                <button type="button" class="{{ $btn }}" x-show="z === 'values' && mode === 'pivot'" @click="addCount()" x-text="'+ ' + t.agg.count"></button>
                                <button type="button" class="{{ $btn }}" x-show="z === 'series'" @click="addSeries()" x-text="'+ ' + t.series"></button>
                            </header>
                            <p x-show="!zones[z].length" class="text-xs text-gray-400" x-text="t.drop_here"></p>
                            <ul class="space-y-1">
                                <template x-for="(item, i) in zones[z]" :key="z + i + (item.field || item.date_field || '')">
                                    <li draggable="true" @dragstart="dragItem($event, z, i)" @dragend="dragging = null"
                                        class="flex flex-wrap items-center gap-1 rounded-lg px-2 py-1 text-sm ring-1 ring-gray-950/5 dark:ring-white/10">

                                        {{-- name / series label --}}
                                        <template x-if="z === 'series'">
                                            <input type="text" x-model="item.label" :placeholder="t.series_label" class="{{ $input }} !w-40">
                                        </template>
                                        <span x-show="z !== 'series'" class="min-w-0 flex-1 truncate text-gray-950 dark:text-white" x-text="item.field ? label(item.field) : t.records"></span>

                                        {{-- values: aggregation --}}
                                        <select x-show="z === 'values' && mode !== 'distribution'" x-model="item.agg" class="{{ $input }} !w-auto">
                                            @foreach (['count', 'count_distinct', 'sum', 'avg', 'min', 'max'] as $a)
                                                <option value="{{ $a }}" x-text="t.agg.{{ $a }}"
                                                        @if (in_array($a, ['sum', 'avg'])) :disabled="item.field && field(item.field)?.type !== 'measure'" @endif></option>
                                            @endforeach
                                        </select>

                                        {{-- series: aggregation, value field, date field, cumulative --}}
                                        <template x-if="z === 'series'">
                                            <div class="flex w-full flex-wrap items-center gap-1">
                                                <select x-model="item.agg" class="{{ $input }} !w-auto">
                                                    @foreach (['count', 'count_distinct', 'sum', 'avg', 'min', 'max'] as $a)
                                                        <option value="{{ $a }}" x-text="t.agg.{{ $a }}"></option>
                                                    @endforeach
                                                </select>
                                                <select x-show="item.agg !== 'count'" x-model="item.field" class="{{ $input }} !w-auto max-w-48" {!! $sync('item.field') !!}>
                                                    <template x-for="f in (['sum', 'avg'].includes(item.agg) ? numericFields : dataset.fields)" :key="f.key"><option :value="f.key" x-text="f.label"></option></template>
                                                </select>
                                                <span class="text-xs text-gray-500" x-text="t.over"></span>
                                                <select x-model="item.date_field" class="{{ $input }} !w-auto max-w-48" {!! $sync('item.date_field') !!}>
                                                    <template x-for="f in dateFields" :key="f.key"><option :value="f.key" x-text="f.label"></option></template>
                                                </select>
                                                <label class="flex items-center gap-1 text-xs" x-show="['count', 'sum'].includes(item.agg)">
                                                    <input type="checkbox" x-model="item.cumulative" class="rounded"> <span x-text="t.cumulative"></span>
                                                </label>
                                            </div>
                                        </template>

                                        {{-- rows/columns: date bucket (pivot only) --}}
                                        <select x-show="['rows', 'columns'].includes(z) && mode === 'pivot' && isDateField(item.field)" x-model="item.bucket" class="{{ $input }} !w-auto">
                                            @foreach (['day', 'week', 'month', 'year'] as $b)
                                                <option value="{{ $b }}" x-text="t.bucket.{{ $b }}"></option>
                                            @endforeach
                                        </select>

                                        {{-- filters: operators fitting the field type, then a value input fitting the operator --}}
                                        <template x-if="z === 'filters'">
                                            <div class="flex w-full flex-wrap items-center gap-1">
                                                @foreach (['dimension', 'measure', 'boolean', 'date'] as $type)
                                                    <template x-if="fieldType(item.field) === '{{ $type }}'">
                                                        <select x-model="item.op" @change="resetValue(item)" class="{{ $input }} !w-auto max-w-64">
                                                            @if ($type === 'date')
                                                                <optgroup :label="t.op_group.date">
                                                                    @foreach (['=', '!=', '<', '<=', '>', '>=', 'between', 'null', 'not_null'] as $o)
                                                                        <option value="{{ $o }}" x-text="(t.op_date['{{ $o }}'] || t.op['{{ $o }}'])"></option>
                                                                    @endforeach
                                                                </optgroup>
                                                                <optgroup :label="t.op_group.relative">
                                                                    @foreach (\App\Reporting\RelativeDateRange::operators() as $o)
                                                                        <option value="{{ $o }}" x-text="t.op['{{ $o }}']"></option>
                                                                    @endforeach
                                                                </optgroup>
                                                            @else
                                                                @foreach (\App\Reporting\ReportDefinitionValidator::operatorsFor($type) as $o)
                                                                    <option value="{{ $o }}" x-text="t.op['{{ $o }}']"></option>
                                                                @endforeach
                                                            @endif
                                                        </select>
                                                    </template>
                                                @endforeach

                                                <input type="text" x-model="item.value" x-show="valueKind(item) === 'text'" class="{{ $input }} !w-40"
                                                       :placeholder="item.op === 'in' ? t.in_hint : t.value">
                                                <input type="number" min="0" x-model="item.value" x-show="valueKind(item) === 'number'" class="{{ $input }} !w-24"
                                                       :placeholder="unit(item.op) === 'months' ? t.months : t.days">
                                                <input type="date" x-model="item.value" x-show="valueKind(item) === 'date'" class="{{ $input }} !w-40">
                                                <select x-model="item.value" x-show="valueKind(item) === 'boolean'" class="{{ $input }} !w-auto">
                                                    <option value="true" x-text="t.yes"></option>
                                                    <option value="false" x-text="t.no"></option>
                                                </select>
                                                {{-- value picker for category fields: choose from the values that exist --}}
                                                <div x-show="valueKind(item) === 'picker'" x-data="valuePicker(item, () => datasetKey, $wire)" @click.outside="close()" @keydown.escape="close()" class="relative">
                                                    <button type="button" @click="toggle()" :aria-expanded="open"
                                                            class="{{ $input }} !w-56 truncate text-start" :class="selected.length ? '' : 'text-gray-400'"
                                                            x-text="label || t.pick_values"></button>
                                                    <div x-show="open" x-cloak class="absolute left-0 z-30 mt-1 w-80 space-y-2 rounded-lg bg-white p-2 shadow-lg ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/20">
                                                        <input type="search" x-model="search" @input.debounce.300ms="load()" :placeholder="t.search_values" class="{{ $input }}">
                                                        <ul class="max-h-60 space-y-0.5 overflow-auto">
                                                            <template x-for="o in options" :key="o.v">
                                                                <li><label class="flex cursor-pointer items-center gap-2 rounded px-1 py-0.5 text-xs hover:bg-gray-50 dark:hover:bg-white/5">
                                                                    <input type="checkbox" class="rounded" :checked="isSelected(o.v)" @change="toggleValue(o.v)">
                                                                    <span class="min-w-0 flex-1 truncate" :title="o.v" x-text="o.v"></span>
                                                                    <span class="tabular-nums text-gray-400" x-text="o.n"></span>
                                                                </label></li>
                                                            </template>
                                                        </ul>
                                                        <p x-show="loading" class="text-xs text-gray-500" x-text="t.loading"></p>
                                                        <p x-show="!loading && !options.length" class="text-xs text-gray-500" x-text="t.no_values"></p>
                                                        <p x-show="more" class="text-xs text-gray-500" x-text="t.more_values"></p>
                                                        <p x-show="error" x-text="error" role="alert" class="text-xs text-danger-600"></p>
                                                        <div class="flex items-center justify-between text-xs">
                                                            <span class="text-gray-500" x-text="t.n_selected.replace(':n', selected.length)"></span>
                                                            <button type="button" class="text-primary-600 hover:underline dark:text-primary-400" @click="clear()" x-text="t.clear_selection"></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <template x-if="valueKind(item) === 'range'">
                                                    <span class="flex items-center gap-1">
                                                        <input type="date" x-model="item.from" class="{{ $input }} !w-36" :aria-label="t.from">
                                                        <span class="text-xs text-gray-500" x-text="t.and"></span>
                                                        <input type="date" x-model="item.to" class="{{ $input }} !w-36" :aria-label="t.to">
                                                    </span>
                                                </template>
                                            </div>
                                        </template>

                                        <span class="ms-auto flex gap-0.5">
                                            <button type="button" class="{{ $btn }}" @click="move(z, i, -1)" :aria-label="t.move_up">↑</button>
                                            <button type="button" class="{{ $btn }}" @click="move(z, i, 1)" :aria-label="t.move_down">↓</button>
                                            <button type="button" class="{{ $btn }}" @click="remove(z, i)" :aria-label="t.remove">✕</button>
                                        </span>
                                    </li>
                                </template>
                            </ul>
                        </section>
                    </template>
                </div>

                {{-- Mode options --}}
                <div class="{{ $card }} flex flex-wrap items-end gap-3 text-xs">
                    <template x-if="mode === 'pivot'">
                        <div class="flex flex-wrap items-end gap-3">
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.sort_by"></span>
                                <select x-model="opts.sort.by" class="{{ $input }} !w-auto">
                                    <option value="row" x-text="t.sort_row"></option>
                                    <option value="value" x-text="t.sort_value" :disabled="zones.columns.length > 0"></option>
                                </select></label>
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.sort_dir"></span>
                                <select x-model="opts.sort.dir" class="{{ $input }} !w-auto"><option value="asc" x-text="t.asc"></option><option value="desc" x-text="t.desc"></option></select></label>
                            <label class="space-y-1" x-show="!zones.columns.length"><span class="block text-gray-500" x-text="t.top_n"></span>
                                <input type="number" min="0" max="1000" x-model="opts.limit" class="{{ $input }} !w-24" :placeholder="t.all"></label>
                        </div>
                    </template>

                    <template x-if="mode === 'detail'">
                        <div class="flex flex-wrap items-end gap-3">
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.sort_by"></span>
                                <select x-model="opts.sort.field" class="{{ $input }} !w-auto max-w-56" {!! $sync('opts.sort.field') !!}>
                                    <option value="" x-text="t.sort_first"></option>
                                    <template x-for="f in dataset.fields" :key="f.key"><option :value="f.key" x-text="f.label"></option></template>
                                </select></label>
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.sort_dir"></span>
                                <select x-model="opts.sort.dir" class="{{ $input }} !w-auto"><option value="asc" x-text="t.asc"></option><option value="desc" x-text="t.desc"></option></select></label>
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.max_rows"></span>
                                <input type="number" min="1" max="1000" x-model="opts.detailLimit" class="{{ $input }} !w-24"></label>
                        </div>
                    </template>

                    <template x-if="mode === 'distribution'">
                        <div class="flex flex-wrap items-end gap-3">
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.shape_label"></span>
                                <select x-model="opts.shape" class="{{ $input }} !w-auto"><option value="histogram" x-text="t.shape.histogram"></option><option value="boxplot" x-text="t.shape.boxplot"></option></select></label>
                            <label class="space-y-1" x-show="opts.shape === 'histogram'"><span class="block text-gray-500" x-text="t.bins"></span>
                                <input type="number" min="2" max="50" x-model="opts.bins" class="{{ $input }} !w-24"></label>
                        </div>
                    </template>

                    <template x-if="mode === 'timeseries'">
                        <div class="flex w-full flex-wrap items-end gap-3">
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.bucket_label"></span>
                                <select x-model="opts.bucket" class="{{ $input }} !w-auto">
                                    @foreach (['day', 'week', 'month', 'year'] as $b)
                                        <option value="{{ $b }}" x-text="t.bucket.{{ $b }}"></option>
                                    @endforeach
                                </select></label>
                            <button type="button" class="{{ $btn }}" x-show="zones.series.length >= 2" @click="addDerived()" x-text="'+ ' + t.derived"></button>
                            <template x-for="(d, i) in opts.derived" :key="'d' + i">
                                <div class="flex flex-wrap items-center gap-1 rounded-lg px-2 py-1 ring-1 ring-gray-950/5 dark:ring-white/10">
                                    <input type="text" x-model="d.label" :placeholder="t.series_label" class="{{ $input }} !w-32">
                                    <span x-text="'='"></span>
                                    <select x-model.number="d.a" class="{{ $input }} !w-auto" {!! $sync('d.a') !!}>
                                        <template x-for="(s, si) in zones.series" :key="si"><option :value="si" x-text="s.label || t.series_n.replace(':n', si + 1)"></option></template>
                                    </select>
                                    <span>−</span>
                                    <select x-model.number="d.b" class="{{ $input }} !w-auto" {!! $sync('d.b') !!}>
                                        <template x-for="(s, si) in zones.series" :key="si"><option :value="si" x-text="s.label || t.series_n.replace(':n', si + 1)"></option></template>
                                    </select>
                                    <button type="button" class="{{ $btn }}" @click="opts.derived.splice(i, 1)" :aria-label="t.remove">✕</button>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="mode === 'kpi'">
                        <div class="flex flex-wrap items-end gap-3">
                            <label class="space-y-1"><span class="block text-gray-500" x-text="t.compare_by"></span>
                                <select x-model="opts.compare.date_field" class="{{ $input }} !w-auto max-w-56" {!! $sync('opts.compare.date_field') !!}>
                                    <option value="" x-text="t.compare_none"></option>
                                    <template x-for="f in dateFields" :key="f.key"><option :value="f.key" x-text="f.label"></option></template>
                                </select></label>
                            <label class="space-y-1" x-show="opts.compare.date_field"><span class="block text-gray-500" x-text="t.compare_period"></span>
                                <select x-model="opts.compare.period" class="{{ $input }} !w-auto">
                                    @foreach (['last_7_days', 'last_30_days', 'last_90_days', 'this_month', 'this_year'] as $p)
                                        <option value="{{ $p }}" x-text="t.period.{{ $p }}"></option>
                                    @endforeach
                                </select></label>
                        </div>
                    </template>
                </div>

                {{-- Preview --}}
                <section class="{{ $card }} space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <select x-model="chartType" class="{{ $input }} !w-auto" :aria-label="t.chart_type" {!! $sync('chartType') !!}>
                            <template x-for="c in chartTypes" :key="c"><option :value="c" x-text="t.chart[c]"></option></template>
                        </select>
                        <span class="ms-auto text-xs text-gray-500" x-show="loading || exporting" x-text="exporting ? t.exporting : t.loading"></span>
                        <div class="relative" @click.outside="exportOpen = false" @keydown.escape="exportOpen = false">
                            <button type="button" @click="exportOpen = !exportOpen" :disabled="!result || exporting" :aria-expanded="exportOpen"
                                    class="rounded-lg px-3 py-1.5 text-sm font-medium text-gray-700 ring-1 ring-gray-950/10 hover:bg-gray-50 disabled:opacity-40 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/5"
                                    x-text="t.export + ' ▾'"></button>
                            <div x-show="exportOpen" x-cloak class="absolute right-0 z-30 mt-1 w-48 overflow-hidden rounded-lg bg-white py-1 shadow-lg ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/20">
                                @foreach (['csv', 'xlsx', 'pdf'] as $format)
                                    <button type="button" class="block w-full px-3 py-1.5 text-start text-sm hover:bg-gray-50 dark:hover:bg-white/5" @click="exportReport('{{ $format }}')" x-text="t.export_{{ $format }}"></button>
                                @endforeach
                                <button type="button" x-show="chartType !== 'table' && result" class="block w-full px-3 py-1.5 text-start text-sm hover:bg-gray-50 dark:hover:bg-white/5" @click="exportReport('png')" x-text="t.export_png"></button>
                            </div>
                        </div>
                        <input x-ref="reportName" type="text" maxlength="255" value="{{ $initial['name'] ?? '' }}" :placeholder="t.report_name" class="{{ $input }} !w-56">
                        <button type="button" @click="save()" class="rounded-lg bg-primary-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-primary-500" x-text="t.save"></button>
                    </div>

                    <p x-show="error" x-text="error" role="alert" class="rounded-lg bg-danger-50 px-3 py-2 text-sm text-danger-700 dark:bg-danger-500/10 dark:text-danger-400"></p>
                    <p x-show="result && result.truncated" x-text="t.truncated" class="text-xs text-warning-600"></p>
                    <p x-show="hasSeriesOverflow" x-text="t.series_overflow.replace(':max', MAX_SERIES)" class="text-xs text-warning-600"></p>
                    <p x-show="!result && !error" class="py-10 text-center text-sm text-gray-400" x-text="t.empty_state"></p>

                    <div x-ref="chartHost" x-show="result && chartType !== 'table'">
                        <div x-data="reportChart({ result: null, chartType: 'bar', needs: @js(trans('railsky.pages.report_builder.needs')), vs: @js(__('railsky.pages.report_builder.vs')) })">
                            <div x-ref="canvas" class="h-96 w-full" role="img" :aria-label="t.chart_aria"></div>
                        </div>
                    </div>

                    {{-- Detail list --}}
                    <div x-show="result && result.kind === 'detail'" class="overflow-x-auto" x-cloak>
                        <details :open="chartType === 'table'">
                            <summary class="cursor-pointer text-xs text-gray-500 dark:text-gray-400" x-text="t.table_view + (result && result.kind === 'detail' ? ' (' + result.records.length + ')' : '')"></summary>
                            <table class="mt-2 w-full text-sm">
                                <thead class="bg-gray-50 text-gray-700 dark:bg-white/5 dark:text-gray-200">
                                    <tr><template x-for="(h, ci) in (result && result.kind === 'detail' ? result.headers : [])" :key="ci"><th class="px-2 py-1 text-start" x-text="h"></th></template></tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    <template x-for="(rec, ri) in (result && result.kind === 'detail' ? result.records : [])" :key="ri">
                                        <tr><template x-for="(v, ci) in rec" :key="ci"><td class="px-2 py-1" :class="result.types[ci] === 'measure' ? 'text-end tabular-nums' : ''" x-text="cell(v, result.types[ci])"></td></template></tr>
                                    </template>
                                </tbody>
                            </table>
                        </details>
                    </div>

                    {{-- Pivot-shaped table (also the accessible table view of every chart) --}}
                    <div x-show="result && result.kind !== 'detail'" class="overflow-x-auto" x-cloak>
                        <details :open="chartType === 'table'">
                            <summary class="cursor-pointer text-xs text-gray-500 dark:text-gray-400" x-text="t.table_view"></summary>
                            <table class="mt-2 w-full text-sm" x-show="result && result.kind !== 'detail'">
                                <thead class="bg-gray-50 text-start text-gray-700 dark:bg-white/5 dark:text-gray-200">
                                    <template x-if="result && result.kind !== 'detail' && result.columns.length">
                                        <tr>
                                            <th class="px-2 py-1 text-start" :colspan="result.row_headers.length"></th>
                                            <template x-for="c in result.columns" :key="c.join('|')">
                                                <th class="px-2 py-1 text-center" :colspan="result.value_labels.length" x-text="c.join(' / ')"></th>
                                            </template>
                                            <th class="px-2 py-1 text-center" :colspan="result.value_labels.length" x-text="t.total"></th>
                                        </tr>
                                    </template>
                                    <tr>
                                        <template x-for="h in (result && result.kind !== 'detail' ? result.row_headers : [])" :key="h"><th class="px-2 py-1 text-start" x-text="h"></th></template>
                                        <template x-for="n in (result && result.kind !== 'detail' ? (result.columns.length + 1) : 0)" :key="n">
                                            <template x-for="l in result.value_labels" :key="n + l"><th class="px-2 py-1 text-end" x-text="l"></th></template>
                                        </template>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    <template x-for="row in (result && result.kind !== 'detail' ? result.rows : [])" :key="row.keys.join('|')">
                                        <tr>
                                            <template x-for="k in row.keys" :key="k"><td class="px-2 py-1" x-text="k"></td></template>
                                            <template x-if="result.columns.length">
                                                <template x-for="cell in row.cells">
                                                    <template x-for="v in cell"><td class="px-2 py-1 text-end tabular-nums" x-text="fmt(v)"></td></template>
                                                </template>
                                            </template>
                                            <template x-for="v in row.total"><td class="px-2 py-1 text-end font-medium tabular-nums" x-text="fmt(v)"></td></template>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot class="font-semibold">
                                    <tr x-show="result && result.kind !== 'detail' && result.rows.length">
                                        <td class="px-2 py-1" :colspan="result && result.kind !== 'detail' ? result.row_headers.length : 1" x-text="t.total"></td>
                                        <template x-for="cell in (result && result.kind !== 'detail' ? result.column_totals : [])">
                                            <template x-for="v in cell"><td class="px-2 py-1 text-end tabular-nums" x-text="fmt(v)"></td></template>
                                        </template>
                                        <template x-for="v in (result && result.kind !== 'detail' ? result.grand_total : [])"><td class="px-2 py-1 text-end tabular-nums" x-text="fmt(v)"></td></template>
                                    </tr>
                                </tfoot>
                            </table>
                        </details>
                    </div>
                </section>
            </div>
        </div>

        {{-- Saved reports --}}
        @php($pins = $this->pinsByReport())
        @php($pinTargets = $this->pinTargets())
        @php($roleNames = $this->roles())
        <section class="{{ $card }}">
            <h3 class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">{{ __('railsky.pages.report_builder.saved_reports') }}</h3>
            @forelse ($this->reports() as $report)
                @php($own = $report->user_id === auth()->id())
                <div class="border-t border-gray-100 py-2 text-sm first:border-0 dark:border-white/5" wire:key="report-{{ $report->id }}"
                     x-data="{ open: false, pinOpen: false, vis: @js($report->visibility), roles: @js($report->shared_roles ?? []), pins: @js($pins[$report->id] ?? []), error: null, pinError: null }">
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ \App\Filament\Admin\Pages\ReportBuilder::getUrl(['report' => $report->id]) }}" class="min-w-0 flex-1 truncate font-medium text-primary-600 hover:underline dark:text-primary-400">{{ $report->name }}</a>
                        <span class="text-xs text-gray-500">{{ $own ? __('railsky.pages.report_builder.mine') : $report->user->name }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs ring-1 ring-gray-950/10 dark:ring-white/20">{{ __('railsky.pages.report_builder.visibility.'.$report->visibility) }}</span>
                        <span class="flex items-center gap-1 text-xs text-gray-500" aria-label="{{ __('railsky.pages.report_builder.export') }}">
                            @foreach (['csv', 'xlsx', 'pdf'] as $format)
                                <a href="{{ route('report-builder.export-saved', [$report, $format]) }}" class="hover:underline" download>{{ strtoupper($format) }}</a>
                            @endforeach
                        </span>
                        @if (\App\Filament\Admin\Resources\ReportScheduleResource::canCreate())
                            <a href="{{ \App\Filament\Admin\Resources\ReportScheduleResource::getUrl('create', ['report' => $report->id]) }}" class="text-xs text-gray-600 hover:underline dark:text-gray-300">{{ __('railsky.report_schedules.actions.plan') }}</a>
                        @endif
                        @php($pinnedOn = $pins[$report->id] ?? [])
                        <button type="button" @click="pinOpen = !pinOpen" :aria-expanded="pinOpen"
                                class="text-xs hover:underline {{ $pinnedOn ? 'font-semibold text-primary-600' : 'text-gray-600 dark:text-gray-300' }}">
                            {{ $pinnedOn ? __('railsky.pages.report_builder.pinned_on', ['count' => count($pinnedOn)]) : __('railsky.pages.report_builder.pin') }}
                        </button>
                        @if ($own)
                            <button type="button" @click="open = !open" class="text-xs text-gray-600 hover:underline dark:text-gray-300" :aria-expanded="open">{{ __('railsky.pages.report_builder.share') }}</button>
                            <button type="button" wire:click="deleteReport({{ $report->id }})" wire:confirm="{{ __('railsky.pages.report_builder.confirm_delete') }}"
                                    class="text-xs text-danger-600 hover:underline">{{ __('railsky.pages.report_builder.delete') }}</button>
                        @endif
                    </div>
                    <div x-show="pinOpen" x-cloak class="mt-2 space-y-2 rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                        <p class="text-xs font-medium text-gray-700 dark:text-gray-200">{{ __('railsky.pages.report_builder.pin_to') }}</p>
                        <div class="flex flex-wrap gap-3">
                            @forelse ($pinTargets as $target)
                                <label class="flex items-center gap-1 text-xs"><input type="checkbox" value="{{ $target }}" x-model="pins" class="rounded"> {{ __('railsky.navigation.modules.'.$target) }}</label>
                            @empty
                                <span class="text-xs text-gray-500">{{ __('railsky.pages.report_builder.pin_no_targets') }}</span>
                            @endforelse
                        </div>
                        <p x-show="pinError" x-text="pinError" role="alert" class="text-xs text-danger-600"></p>
                        <button type="button" class="rounded-lg bg-primary-600 px-3 py-1 text-xs font-semibold text-white hover:bg-primary-500"
                                @click="const r = await $wire.setPins({{ $report->id }}, pins); pinError = r.error || null; if (!r.error) pinOpen = false">{{ __('railsky.pages.report_builder.share_save') }}</button>
                    </div>
                    @if ($own)
                        <div x-show="open" x-cloak class="mt-2 space-y-2 rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                            <select x-model="vis" class="{{ $input }} !w-auto" aria-label="{{ __('railsky.pages.report_builder.share') }}">
                                @foreach (\App\Models\SavedReport::VISIBILITIES as $v)
                                    <option value="{{ $v }}">{{ __('railsky.pages.report_builder.visibility.'.$v) }}</option>
                                @endforeach
                            </select>
                            <div x-show="vis === 'roles'" class="flex flex-wrap gap-3">
                                @foreach ($roleNames as $role)
                                    <label class="flex items-center gap-1 text-xs"><input type="checkbox" value="{{ $role }}" x-model="roles" class="rounded"> {{ $role }}</label>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-500">{{ __('railsky.pages.report_builder.share_hint') }}</p>
                            <p x-show="error" x-text="error" role="alert" class="text-xs text-danger-600"></p>
                            <button type="button" class="rounded-lg bg-primary-600 px-3 py-1 text-xs font-semibold text-white hover:bg-primary-500"
                                    @click="const r = await $wire.shareReport({{ $report->id }}, vis, roles); error = r.error || null; if (!r.error) open = false">{{ __('railsky.pages.report_builder.share_save') }}</button>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('railsky.pages.report_builder.no_reports') }}</p>
            @endforelse
        </section>
    @endif
</x-filament-panels::page>
