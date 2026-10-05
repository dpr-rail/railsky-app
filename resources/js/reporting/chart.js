import * as echarts from 'echarts/core';
import {
    BarChart, LineChart, PieChart, HeatmapChart, ScatterChart, RadarChart, FunnelChart,
    GaugeChart, TreemapChart, SunburstChart, SankeyChart, ParallelChart, BoxplotChart,
} from 'echarts/charts';
import {
    GridComponent, TooltipComponent, LegendComponent, VisualMapComponent, RadarComponent,
    CalendarComponent, ParallelComponent, TitleComponent,
} from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

echarts.use([
    BarChart, LineChart, PieChart, HeatmapChart, ScatterChart, RadarChart, FunnelChart, GaugeChart,
    TreemapChart, SunburstChart, SankeyChart, ParallelChart, BoxplotChart,
    GridComponent, TooltipComponent, LegendComponent, VisualMapComponent, RadarComponent,
    CalendarComponent, ParallelComponent, TitleComponent, CanvasRenderer,
]);

// Validated categorical palette (fixed order, never cycled) and blue sequential ramp.
const SERIES = {
    light: ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#4a3aa7', '#e34948'],
    dark: ['#3987e5', '#d95926', '#199e70', '#c98500', '#d55181', '#008300', '#9085e9', '#e66767'],
};
// Entities beyond the 8th slot are never given a new hue: they fall back to neutral grays.
const OVERFLOW = { light: ['#8c8b86', '#a9a8a3', '#c3c2bd'], dark: ['#8c8b86', '#6f6e6a', '#a9a8a3'] };
const SEQUENTIAL = ['#cde2fb', '#86b6ef', '#3987e5', '#1c5cab', '#0d366b'];
const INK = {
    light: { text: '#0b0b0b', muted: '#52514e', grid: '#e4e3df', surface: '#fcfcfb' },
    dark: { text: '#ffffff', muted: '#c3c2b7', grid: '#383835', surface: '#1a1a19' },
};
export const MAX_SERIES = SERIES.light.length;

const isDark = () => document.documentElement.classList.contains('dark');

const NEEDS_DEFAULT = {
    scatter_detail: 'Needs at least two numeric fields (x and y; an optional third sets the size).',
    boxplot: 'Needs a distribution with the box plot shape.',
    scatter: 'Needs at least two values (x and y; an optional third sets the size).',
    radar: 'Needs at least three rows.',
    parallel: 'Needs at least two values.',
    sankey: 'Needs at least one row field and one column field.',
    calendar: 'Needs a date row field grouped by day.',
};

// Which pivot shapes each chart type can show; returns the message key, or null when it fits.
function needs(type, result) {
    if (result.kind === 'detail') {
        return type === 'scatter' && result.types.filter((t) => t === 'measure').length < 2 ? 'scatter_detail' : null;
    }
    if (type === 'boxplot') {
        return result.boxplot ? null : 'boxplot';
    }
    const rows = result.rows.length;
    const cols = result.columns.length;
    const values = result.value_labels.length;
    const dayKeys = rows > 0 && result.rows.every((r) => /^\d{4}-\d{2}-\d{2}$/.test(r.keys[0] || ''));
    return {
        scatter: values < 2 || rows < 1,
        radar: rows < 3,
        parallel: values < 2 || rows < 1,
        sankey: cols < 1 || rows < 1,
        calendar: !dayKeys,
    }[type] ? type : null;
}

export function buildOption(result, chartType, labels = {}) {
    const mode = isDark() ? 'dark' : 'light';
    const ink = INK[mode];
    const colors = SERIES[mode];
    const color = (i) => (i < colors.length ? colors[i] : OVERFLOW[mode][(i - colors.length) % 3]);
    const base = {
        color: colors,
        backgroundColor: 'transparent',
        textStyle: { color: ink.muted },
        animationDuration: 250,
    };
    const axisCommon = {
        axisLine: { lineStyle: { color: ink.grid } },
        axisTick: { show: false },
        axisLabel: { color: ink.muted },
        splitLine: { lineStyle: { color: ink.grid, width: 1 } },
    };
    const tooltip = {
        confine: true,
        backgroundColor: ink.surface,
        borderColor: ink.grid,
        textStyle: { color: ink.text },
    };
    const segment = { borderColor: ink.surface, borderWidth: 2, borderRadius: 4 };
    const rowLabel = (r) => r.keys.join(' / ');
    const legend = { bottom: 0, textStyle: { color: ink.muted }, type: 'scroll' };

    const missing = needs(chartType, result);
    if (missing) {
        return {
            ...base,
            title: {
                text: (labels.needs && labels.needs[missing]) || NEEDS_DEFAULT[missing],
                left: 'center', top: 'middle', textStyle: { color: ink.muted, fontWeight: 'normal', fontSize: 14 },
            },
        };
    }

    // Raw records as points (detail mode): first two numeric columns are x and y, a third sizes the bubbles.
    if (result.kind === 'detail') {
        const idx = result.types.map((t, i) => (t === 'measure' ? i : -1)).filter((i) => i >= 0);
        const nameIdx = result.types.findIndex((t) => t !== 'measure');
        const pts = result.records
            .filter((r) => r[idx[0]] !== null && r[idx[1]] !== null)
            .map((r) => ({ name: nameIdx >= 0 ? String(r[nameIdx]) : '', value: [r[idx[0]], r[idx[1]], idx[2] !== undefined ? r[idx[2]] : null] }));
        const maxSize = Math.max(1, ...pts.map((p) => p.value[2] ?? 0));
        return {
            ...base,
            tooltip: { ...tooltip, trigger: 'item', formatter: (p) => `${p.name}<br>${result.headers[idx[0]]}: ${p.value[0]}<br>${result.headers[idx[1]]}: ${p.value[1]}` },
            grid: { left: 8, right: 16, top: 16, bottom: 8, containLabel: true },
            xAxis: { type: 'value', name: result.headers[idx[0]], nameLocation: 'middle', nameGap: 28, nameTextStyle: { color: ink.muted }, ...axisCommon },
            yAxis: { type: 'value', name: result.headers[idx[1]], nameTextStyle: { color: ink.muted }, ...axisCommon },
            series: [{
                type: 'scatter', data: pts,
                symbolSize: (v) => (idx[2] !== undefined ? 8 + 28 * Math.sqrt((v[2] ?? 0) / maxSize) : 10),
                itemStyle: { color: colors[0], opacity: 0.75, borderColor: ink.surface, borderWidth: 1 },
            }],
        };
    }

    // One series per entity, in fixed order; extra series are not repainted with new hues.
    const all = result.series.series;
    const series = all.slice(0, MAX_SERIES);
    const cats = result.series.categories;

    // Hierarchy of the row fields for treemap / sunburst; leaves carry the first value.
    const tree = () => {
        const root = { children: [] };
        result.rows.forEach((row) => {
            let node = root;
            row.keys.forEach((key, depth) => {
                let child = node.children.find((c) => c.name === key);
                if (!child) {
                    child = { name: key, children: [] };
                    node.children.push(child);
                }
                node = child;
                if (depth === row.keys.length - 1) node.value = Math.max(row.total[0] ?? 0, 0);
            });
        });
        const finish = (n) => {
            if (n.children.length) n.children.forEach(finish); else delete n.children;
            return n;
        };
        return root.children.map((n, i) => ({ ...finish(n), itemStyle: { color: color(i) } }));
    };

    switch (chartType) {
        case 'kpi': {
            const k = result.kpi || { label: result.value_labels[0], value: result.grand_total[0], previous: null, delta: null, delta_pct: null };
            const fmt = (v) => (v === null || v === undefined ? '–' : new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 2 }).format(v));
            const arrow = k.delta === null ? '' : (k.delta > 0 ? '▲ ' : (k.delta < 0 ? '▼ ' : '■ '));
            const change = k.delta === null ? '' : `\n${arrow}${k.delta > 0 ? '+' : ''}${fmt(k.delta)}${k.delta_pct !== null ? ` (${k.delta_pct > 0 ? '+' : ''}${fmt(k.delta_pct)} %)` : ''}  ·  ${labels.vs || 'vs'} ${fmt(k.previous)}`;
            return {
                ...base,
                title: {
                    text: fmt(k.value), subtext: `${k.label}${change}`, left: 'center', top: 'center',
                    textStyle: { color: ink.text, fontSize: 56, fontWeight: 600 }, subtextStyle: { color: ink.muted, fontSize: 14, lineHeight: 22 },
                },
            };
        }

        case 'boxplot': {
            // series are Min, Q1, Median, Q3, Max (in that order), one value per group
            const stats = result.series.series.map((s) => s.data);
            const data = cats.map((_, i) => stats.map((s) => s[i]));
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                grid: { left: 8, right: 16, top: 16, bottom: 8, containLabel: true },
                xAxis: { type: 'category', data: cats, ...axisCommon, splitLine: { show: false } },
                yAxis: { type: 'value', ...axisCommon },
                series: [{
                    type: 'boxplot', data, boxWidth: [12, 48],
                    itemStyle: { color: 'transparent', borderColor: colors[0], borderWidth: 2 },
                    emphasis: { itemStyle: { borderColor: ink.text } },
                }],
            };
        }

        case 'heatmap': {
            const xs = result.columns.length ? result.columns.map((c) => c.join(' / ')) : result.value_labels;
            const ys = result.rows.map(rowLabel);
            const data = [];
            let max = 0;
            result.rows.forEach((row, y) => {
                const cells = result.columns.length ? row.cells.map((c) => c[0]) : row.total;
                cells.forEach((v, x) => {
                    if (v !== null) {
                        data.push([x, y, v]);
                        max = Math.max(max, v);
                    }
                });
            });
            return {
                ...base,
                tooltip: { ...tooltip, position: 'top' },
                grid: { left: 8, right: 16, top: 8, bottom: 56, containLabel: true },
                xAxis: { type: 'category', data: xs, splitArea: { show: false }, ...axisCommon },
                yAxis: { type: 'category', data: ys, inverse: true, ...axisCommon },
                visualMap: {
                    min: 0, max: max || 1, calculable: false, orient: 'horizontal', left: 'center', bottom: 0,
                    inRange: { color: mode === 'dark' ? [...SEQUENTIAL].reverse() : SEQUENTIAL },
                    textStyle: { color: ink.muted },
                },
                series: [{
                    type: 'heatmap', data,
                    itemStyle: { borderColor: ink.surface, borderWidth: 2, borderRadius: 2 },
                    emphasis: { itemStyle: { borderColor: ink.text } },
                }],
            };
        }

        case 'pie': {
            const first = series[0] || { data: [] };
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                legend,
                series: [{
                    type: 'pie', radius: ['40%', '70%'], name: first.name,
                    data: cats.map((c, i) => ({ name: c, value: first.data[i], itemStyle: { color: color(i) } })).filter((d) => d.value !== null),
                    itemStyle: segment,
                    label: { color: ink.muted },
                }],
            };
        }

        case 'funnel': {
            const first = series[0] || { data: [] };
            const data = cats.map((c, i) => ({ name: c, value: first.data[i], itemStyle: { color: color(i) } }))
                .filter((d) => d.value !== null && d.value > 0).sort((a, b) => b.value - a.value);
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                legend,
                series: [{ type: 'funnel', name: first.name, left: '10%', width: '80%', top: 8, bottom: 40, sort: 'descending', data, itemStyle: { borderColor: ink.surface, borderWidth: 2 }, label: { color: ink.text } }],
            };
        }

        case 'gauge': {
            const v = result.grand_total[0] ?? 0;
            const mag = Math.pow(10, Math.floor(Math.log10(Math.max(v, 1))));
            const max = [1, 2, 5, 10].map((m) => m * mag).find((m) => m >= v) || mag * 10;
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                series: [{
                    type: 'gauge', min: 0, max, progress: { show: true, itemStyle: { color: colors[0] } },
                    axisLine: { lineStyle: { width: 12, color: [[1, ink.grid]] } },
                    axisLabel: { color: ink.muted }, axisTick: { show: false }, splitLine: { show: false },
                    pointer: { itemStyle: { color: colors[0] } },
                    detail: { valueAnimation: true, color: ink.text, fontSize: 28, formatter: (x) => new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 2 }).format(x) },
                    title: { color: ink.muted },
                    data: [{ value: v, name: result.value_labels[0] }],
                }],
            };
        }

        case 'treemap':
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                series: [{
                    type: 'treemap', roam: false, nodeClick: false, breadcrumb: { show: false },
                    left: 8, right: 8, top: 8, bottom: 8,
                    label: { color: '#fff', overflow: 'truncate' },
                    upperLabel: { show: false },
                    levels: [{ itemStyle: { borderColor: ink.surface, borderWidth: 2, gapWidth: 2 } }, { colorSaturation: [0.4, 0.7], itemStyle: { borderColor: ink.surface, borderWidth: 1, gapWidth: 1 } }],
                    data: tree(),
                }],
            };

        case 'sunburst':
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                series: [{
                    type: 'sunburst', radius: ['12%', '90%'], sort: undefined,
                    itemStyle: { borderColor: ink.surface, borderWidth: 2 },
                    label: { color: '#fff', minAngle: 12 },
                    data: tree(),
                }],
            };

        case 'sankey': {
            const rowNames = result.rows.map(rowLabel);
            const colNames = result.columns.map((c) => c.join(' / '));
            // Node names must be unique: a label that appears on both sides gets an invisible suffix.
            const colNodes = colNames.map((n) => (rowNames.includes(n) ? `${n}​` : n));
            const nodes = [...rowNames, ...colNodes].map((name, i) => ({ name, itemStyle: { color: color(i) } }));
            const links = [];
            result.rows.forEach((row, r) => row.cells.forEach((cell, c) => {
                if (cell[0] !== null && cell[0] > 0) links.push({ source: rowNames[r], target: colNodes[c], value: cell[0] });
            }));
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                series: [{
                    type: 'sankey', data: nodes, links, left: 8, right: 90, top: 8, bottom: 8,
                    lineStyle: { color: 'gradient', opacity: 0.35 },
                    label: { color: ink.text },
                    emphasis: { focus: 'adjacency' },
                }],
            };
        }

        case 'radar': {
            const indicators = cats.slice(0, 12);
            const max = Math.max(1, ...series.flatMap((s) => s.data.slice(0, 12).map((v) => v ?? 0))) * 1.1;
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                legend: series.length > 1 ? legend : { show: false },
                radar: {
                    indicator: indicators.map((name) => ({ name, max })),
                    axisName: { color: ink.muted }, axisLine: { lineStyle: { color: ink.grid } },
                    splitLine: { lineStyle: { color: ink.grid } }, splitArea: { show: false },
                },
                series: [{
                    type: 'radar',
                    data: series.map((s, i) => ({
                        name: s.name, value: s.data.slice(0, 12).map((v) => v ?? 0),
                        itemStyle: { color: colors[i] }, lineStyle: { width: 2, color: colors[i] }, areaStyle: { opacity: 0.12, color: colors[i] },
                    })),
                }],
            };
        }

        case 'scatter': {
            const sized = result.value_labels.length >= 3;
            const pts = result.rows.map((r) => ({ name: rowLabel(r), value: [r.total[0], r.total[1], r.total[2] ?? null] }))
                .filter((d) => d.value[0] !== null && d.value[1] !== null);
            const maxSize = Math.max(1, ...pts.map((p) => p.value[2] ?? 0));
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item', formatter: (p) => `${p.name}<br>${result.value_labels[0]}: ${p.value[0]}<br>${result.value_labels[1]}: ${p.value[1]}` + (sized ? `<br>${result.value_labels[2]}: ${p.value[2]}` : '') },
                grid: { left: 8, right: 16, top: 16, bottom: 8, containLabel: true },
                xAxis: { type: 'value', name: result.value_labels[0], nameLocation: 'middle', nameGap: 28, nameTextStyle: { color: ink.muted }, ...axisCommon },
                yAxis: { type: 'value', name: result.value_labels[1], nameTextStyle: { color: ink.muted }, ...axisCommon },
                series: [{
                    type: 'scatter', data: pts,
                    symbolSize: (v) => (sized ? 8 + 28 * Math.sqrt((v[2] ?? 0) / maxSize) : 12),
                    itemStyle: { color: colors[0], opacity: 0.8, borderColor: ink.surface, borderWidth: 2 },
                    emphasis: { focus: 'self' },
                }],
            };
        }

        case 'parallel': {
            const dims = result.value_labels;
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                parallel: { left: 40, right: 60, top: 24, bottom: 16, parallelAxisDefault: { type: 'value', axisLine: { lineStyle: { color: ink.grid } }, axisLabel: { color: ink.muted }, nameTextStyle: { color: ink.muted } } },
                parallelAxis: dims.map((name, dim) => ({ dim, name })),
                series: [{
                    type: 'parallel', lineStyle: { width: 2, opacity: 0.55, color: colors[0] },
                    emphasis: { lineStyle: { width: 3, opacity: 1 } },
                    data: result.rows.map((r) => r.total.map((v) => v ?? 0)),
                }],
            };
        }

        case 'calendar': {
            const data = result.rows.map((r) => [r.keys[0], r.total[0] ?? 0]);
            const dates = data.map((d) => d[0]).sort();
            const end = dates[dates.length - 1];
            const startMin = new Date(end); startMin.setDate(startMin.getDate() - 364);
            const start = dates[0] > startMin.toISOString().slice(0, 10) ? dates[0] : startMin.toISOString().slice(0, 10);
            const max = Math.max(1, ...data.map((d) => d[1]));
            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'item' },
                visualMap: { min: 0, max, calculable: false, orient: 'horizontal', left: 'center', bottom: 0, inRange: { color: mode === 'dark' ? [...SEQUENTIAL].reverse() : SEQUENTIAL }, textStyle: { color: ink.muted } },
                calendar: {
                    range: [start, end], left: 40, right: 16, top: 36, cellSize: ['auto', 18],
                    itemStyle: { borderWidth: 2, borderColor: ink.surface, color: 'transparent' },
                    splitLine: { show: false }, yearLabel: { color: ink.muted }, monthLabel: { color: ink.muted }, dayLabel: { color: ink.muted },
                },
                series: [{ type: 'heatmap', coordinateSystem: 'calendar', data }],
            };
        }

        default: {
            // bar family, line, area
            const horizontal = chartType.endsWith('_horizontal');
            const stacked = chartType.startsWith('stacked_');
            const isBar = chartType.includes('bar');
            const isArea = chartType.includes('area');
            const catAxis = { type: 'category', data: cats, boundaryGap: isBar, inverse: horizontal, ...axisCommon, splitLine: { show: false } };
            // Whole-number steps when every value is an integer (e.g. record counts).
            const valAxis = { type: 'value', minInterval: series.every((s) => s.data.every((v) => v === null || Number.isInteger(v))) ? 1 : undefined, ...axisCommon };

            return {
                ...base,
                tooltip: { ...tooltip, trigger: 'axis', axisPointer: { type: isBar ? 'shadow' : 'line' } },
                legend: series.length > 1 ? legend : { show: false },
                grid: { left: 8, right: 16, top: 16, bottom: series.length > 1 ? 40 : 8, containLabel: true },
                xAxis: horizontal ? valAxis : catAxis,
                yAxis: horizontal ? catAxis : valAxis,
                series: series.map((s, i) => ({
                    name: s.name,
                    data: s.data,
                    type: isBar ? 'bar' : 'line',
                    stack: stacked ? 'total' : undefined,
                    smooth: false,
                    showSymbol: !isBar && cats.length <= 40,
                    symbolSize: 8,
                    lineStyle: { width: 2 },
                    areaStyle: isArea ? { opacity: 0.18 } : undefined,
                    itemStyle: isBar
                        ? { borderRadius: stacked ? 0 : (horizontal ? [0, 4, 4, 0] : [4, 4, 0, 0]), borderColor: ink.surface, borderWidth: stacked ? 2 : 0 }
                        : { borderColor: ink.surface, borderWidth: 2 },
                    barMaxWidth: 36,
                    emphasis: { focus: 'series' },
                    color: colors[i],
                })),
            };
        }
    }
}

const registerComponents = () => {
    // Multi-select of the values that exist for a category field (with record counts and search).
    window.Alpine.data('valuePicker', (item, datasetKey, wire) => ({
        open: false,
        search: '',
        options: [],
        loading: false,
        more: false,
        error: null,
        get selected() {
            return Array.isArray(item.value) ? item.value : [];
        },
        get label() {
            const s = this.selected;
            if (!s.length) return null;
            return s.length <= 2 ? s.join(', ') : `${s.slice(0, 2).join(', ')} +${s.length - 2}`;
        },
        toggle() {
            this.open = !this.open;
            if (this.open && !this.options.length) this.load();
        },
        close() {
            this.open = false;
        },
        async load() {
            this.loading = true;
            const res = await wire.fieldValues(datasetKey(), item.field, this.search);
            this.loading = false;
            this.options = res.values || [];
            this.more = !!res.more;
            this.error = res.error || null;
        },
        isSelected(v) {
            return this.selected.includes(v);
        },
        toggleValue(v) {
            const s = [...this.selected];
            const i = s.indexOf(v);
            if (i >= 0) s.splice(i, 1); else s.push(v);
            item.value = s;
        },
        clear() {
            item.value = [];
        },
    }));

    window.Alpine.data('reportChart', ({ result, chartType, needs: needsLabels = {}, vs = 'vs' }) => ({
        chart: null,
        observer: null,
        init() {
            this.chart = echarts.init(this.$refs.canvas, null, { renderer: 'canvas' });
            this.$refs.canvas.__chart = this.chart; // handle for browser tests / debugging
            this.draw();
            const resize = () => this.chart && this.chart.resize();
            window.addEventListener('resize', resize);
            this.observer = new MutationObserver(() => this.draw());
            this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            this.$el.addEventListener('report:update', (e) => {
                result = e.detail.result;
                chartType = e.detail.chartType;
                this.draw();
            });
            new ResizeObserver(resize).observe(this.$refs.canvas);
        },
        draw() {
            if (!this.chart || !result) return;
            this.chart.setOption(buildOption(result, chartType, { needs: needsLabels, vs }), true);
        },
        destroy() {
            this.observer && this.observer.disconnect();
            this.chart && this.chart.dispose();
        },
    }));

    window.Alpine.data('reportDesigner', (config) => ({
        t: config.t,
        relative: config.relative || { fixed: [], days: [], months: [] },
        datasets: config.datasets,
        templates: config.templates || [],
        datasetKey: config.initial.dataset || (config.datasets[0] ? config.datasets[0].key : null),
        mode: config.initial.definition?.mode || 'pivot',
        chartType: config.initial.chart_type || 'bar',
        zones: { rows: [], columns: [], values: [], filters: [], fields: [], series: [] },
        opts: {
            bucket: 'month', bins: 10, shape: 'histogram', limit: 0, detailLimit: 500,
            sort: { by: 'row', dir: 'asc', field: '' }, compare: { date_field: '', period: 'last_30_days' }, derived: [],
        },
        result: null,
        error: null,
        loading: false,
        exporting: false,
        exportOpen: false,
        search: '',
        timer: null,
        dragging: null,
        MODES: ['pivot', 'detail', 'distribution', 'timeseries', 'kpi'],
        AGGS: ['count', 'count_distinct', 'sum', 'avg', 'min', 'max'],
        BUCKETS: ['day', 'week', 'month', 'year'],
        PERIODS: ['last_7_days', 'last_30_days', 'last_90_days', 'this_month', 'this_year'],
        MAX_SERIES,
        ZONES: {
            pivot: ['rows', 'columns', 'values', 'filters'],
            detail: ['fields', 'filters'],
            distribution: ['values', 'rows', 'filters'],
            timeseries: ['series', 'rows', 'filters'],
            kpi: ['values', 'filters'],
        },
        CHARTS: {
            pivot: ['table', 'bar', 'stacked_bar', 'bar_horizontal', 'stacked_bar_horizontal', 'line', 'area', 'stacked_area', 'pie', 'funnel', 'gauge', 'scatter', 'radar', 'parallel', 'heatmap', 'calendar', 'treemap', 'sunburst', 'sankey'],
            detail: ['table', 'scatter'],
            distribution: ['table', 'bar', 'stacked_bar', 'line', 'area'],
            timeseries: ['table', 'line', 'area', 'stacked_area', 'bar', 'stacked_bar', 'heatmap', 'calendar'],
            kpi: ['kpi', 'gauge', 'table', 'bar'],
        },

        get dataset() {
            return this.datasets.find((d) => d.key === this.datasetKey);
        },
        get fields() {
            const q = this.search.trim().toLowerCase();
            return (this.dataset ? this.dataset.fields : []).filter((f) => !q || f.label.toLowerCase().includes(q));
        },
        get dateFields() {
            return (this.dataset ? this.dataset.fields : []).filter((f) => f.type === 'date');
        },
        get numericFields() {
            return (this.dataset ? this.dataset.fields : []).filter((f) => f.type === 'measure');
        },
        get modeZones() {
            return this.ZONES[this.mode];
        },
        get chartTypes() {
            if (this.mode === 'distribution' && this.opts.shape === 'boxplot') return ['table', 'boxplot'];
            return this.CHARTS[this.mode];
        },
        field(key) {
            return this.dataset?.fields.find((f) => f.key === key);
        },
        label(key) {
            return this.field(key)?.label || key;
        },
        clean(d) {
            return d.bucket ? { field: d.field, bucket: d.bucket } : { field: d.field };
        },
        filtersOut() {
            return this.zones.filters.map((f) => {
                let value = f.value;
                if (['in', 'not_in'].includes(f.op) && typeof value === 'string') value = value.split(',').map((x) => x.trim()).filter(Boolean);
                if (f.op === 'between') value = [f.from || '', f.to || ''];
                return { field: f.field, op: f.op, value };
            });
        },
        get definition() {
            const z = this.zones;
            const o = this.opts;
            switch (this.mode) {
                case 'detail':
                    return { mode: 'detail', fields: z.fields.map((f) => ({ field: f.field })), filters: this.filtersOut(), sort: { field: o.sort.field || null, dir: o.sort.dir }, limit: Number(o.detailLimit) || 500 };
                case 'distribution':
                    return { mode: 'distribution', field: z.values[0]?.field, group: z.rows[0] ? { field: z.rows[0].field } : null, shape: o.shape, bins: Number(o.bins) || 10, filters: this.filtersOut() };
                case 'timeseries':
                    return {
                        mode: 'timeseries', bucket: o.bucket,
                        series: z.series.map((s) => ({ label: s.label || undefined, agg: s.agg, field: s.agg === 'count' ? undefined : s.field, date_field: s.date_field, cumulative: !!s.cumulative })),
                        group: z.rows[0] ? { field: z.rows[0].field } : null,
                        derived: o.derived.map((d) => ({ label: d.label || undefined, minus: [Number(d.a), Number(d.b)] })),
                        filters: this.filtersOut(),
                    };
                case 'kpi':
                    return { mode: 'kpi', value: { agg: z.values[0]?.agg || 'count', field: z.values[0]?.field }, compare: o.compare.date_field ? { date_field: o.compare.date_field, period: o.compare.period } : null, filters: this.filtersOut() };
                default:
                    return {
                        rows: z.rows.map((d) => this.clean(d)), columns: z.columns.map((d) => this.clean(d)), values: z.values.map((v) => ({ ...v })),
                        filters: this.filtersOut(), sort: { by: o.sort.by, dir: o.sort.dir }, limit: Number(o.limit) || 0,
                    };
            }
        },
        get ready() {
            const z = this.zones;
            return {
                pivot: z.rows.length || z.columns.length || z.values.length,
                detail: z.fields.length > 0,
                distribution: z.values.length > 0,
                timeseries: z.series.length > 0,
                kpi: true,
            }[this.mode];
        },
        get hasSeriesOverflow() {
            return this.result && this.result.kind !== 'detail' && this.result.series.series.length > MAX_SERIES && !['table', 'heatmap', 'boxplot', 'kpi', 'gauge'].includes(this.chartType);
        },

        init() {
            this.load(config.initial.definition);
            this.$watch('datasetKey', (_, old) => {
                if (old) this.reset();
            });
            this.$watch('mode', () => this.onModeChange());
            ['zones', 'opts'].forEach((k) => this.$watch(k, () => this.schedule(true)));
            this.$watch('chartType', () => this.schedule(false));
            if (this.ready) this.run();
        },
        // Fill zones/options from a stored definition (of any mode).
        load(def) {
            if (!def) return;
            const z = this.zones;
            const o = this.opts;
            const withBucket = (d) => ({ ...d });
            if (def.mode === 'detail') {
                z.fields = (def.fields || []).map((f) => ({ field: f.field }));
                o.sort.field = def.sort?.field || '';
                o.sort.dir = def.sort?.dir || 'asc';
                o.detailLimit = def.limit || 500;
            } else if (def.mode === 'distribution') {
                z.values = [{ field: def.field, agg: 'count' }];
                z.rows = def.group ? [{ field: def.group.field }] : [];
                o.shape = def.shape || 'histogram';
                o.bins = def.bins || 10;
            } else if (def.mode === 'timeseries') {
                z.series = (def.series || []).map((s) => ({ label: s.label || '', agg: s.agg, field: s.field || '', date_field: s.date_field, cumulative: !!s.cumulative }));
                z.rows = def.group ? [{ field: def.group.field }] : [];
                o.bucket = def.bucket || 'month';
                o.derived = (def.derived || []).map((d) => ({ label: d.label || '', a: d.minus[0], b: d.minus[1] }));
            } else if (def.mode === 'kpi') {
                z.values = [{ field: def.value.field, agg: def.value.agg }];
                o.compare = def.compare ? { ...def.compare } : { date_field: '', period: 'last_30_days' };
            } else {
                z.rows = (def.rows || []).map(withBucket);
                z.columns = (def.columns || []).map(withBucket);
                z.values = (def.values || []).map(withBucket);
                o.sort.by = def.sort?.by || 'row';
                o.sort.dir = def.sort?.dir || 'asc';
                o.limit = def.limit || 0;
            }
            z.filters = (def.filters || []).map((f) => {
                const base = { field: f.field, op: f.op, from: '', to: '' };
                if (f.op === 'between' && Array.isArray(f.value)) return { ...base, value: '', from: f.value[0], to: f.value[1] };
                if (['in', 'not_in'].includes(f.op)) {
                    const list = Array.isArray(f.value) ? f.value : [];
                    return { ...base, value: this.fieldType(f.field) === 'dimension' ? [...list] : list.join(', ') };
                }
                return { ...base, value: typeof f.value === 'boolean' ? String(f.value) : f.value };
            });
        },
        reset() {
            this.zones = { rows: [], columns: [], values: [], filters: [], fields: [], series: [] };
            this.opts.derived = [];
            this.opts.compare = { date_field: '', period: 'last_30_days' };
            this.opts.sort.field = '';
            this.result = null;
            this.error = null;
        },
        onModeChange() {
            const first = this.chartTypes;
            if (!first.includes(this.chartType)) this.chartType = { detail: 'table', distribution: 'bar', timeseries: 'line', kpi: 'kpi' }[this.mode] || 'bar';
            this.result = null;
            this.error = null;
            // Zones that do not exist in the new mode keep their content (switching back restores them).
        },
        zoneLimit(zone) {
            return { pivot: {}, detail: {}, distribution: { values: 1, rows: 1 }, timeseries: { rows: 1 }, kpi: { values: 1 } }[this.mode][zone] || Infinity;
        },
        // Drag & drop (native) and click-to-add share add().
        add(zone, fieldKey) {
            const f = this.field(fieldKey);
            if (!f) return;
            const list = this.zones[zone];

            if (zone === 'filters') {
                const op = f.type === 'date' ? 'this_month' : (f.type === 'boolean' ? '=' : (f.type === 'measure' ? '>=' : 'like'));
                list.push({ field: f.key, op, value: f.type === 'boolean' ? 'true' : '', from: '', to: '' });
                return;
            }
            if (zone === 'values' && ['distribution'].includes(this.mode) && f.type !== 'measure') return;
            if (zone === 'rows' && ['distribution', 'timeseries'].includes(this.mode) && f.type === 'measure') return;

            let item;
            if (zone === 'values') {
                item = { field: f.key, agg: f.type === 'measure' ? 'sum' : 'count' };
            } else if (zone === 'series') {
                const date = f.type === 'date' ? f.key : (this.dateFields[0]?.key || '');
                item = f.type === 'date'
                    ? { label: '', agg: 'count', field: '', date_field: date, cumulative: false }
                    : { label: '', agg: f.type === 'measure' ? 'sum' : 'count', field: f.type === 'measure' ? f.key : '', date_field: date, cumulative: false };
            } else if (zone === 'fields') {
                if (list.some((d) => d.field === f.key)) return;
                item = { field: f.key };
            } else {
                if (list.some((d) => d.field === f.key)) return;
                item = f.type === 'date' ? { field: f.key, bucket: 'month' } : { field: f.key };
            }
            const limit = this.zoneLimit(zone);
            if (list.length >= limit) list.splice(0, list.length - limit + 1);
            list.push(item);
        },
        addCount() {
            this.zones.values.push({ agg: 'count' });
        },
        addSeries() {
            this.zones.series.push({ label: '', agg: 'count', field: '', date_field: this.dateFields[0]?.key || '', cumulative: false });
        },
        // Scope vs. done, both cumulative, plus the remaining work.
        preset(kind) {
            const dates = this.dateFields;
            const created = dates.find((d) => /(^|\.)created_at$|(^|\.)requested_at$|(^|\.)issue_date$|(^|\.)entry_date$|start_date$/.test(d.key)) || dates[0];
            const done = dates.find((d) => /resolved|completed|done|closed|confirmed|exit_date|end_date|lifted/.test(d.key) && d !== created) || dates.find((d) => d !== created) || created;
            if (!created) return;
            this.zones.series = [
                { label: this.t.preset.scope, agg: 'count', field: '', date_field: created.key, cumulative: true },
                { label: this.t.preset.done, agg: 'count', field: '', date_field: done.key, cumulative: true },
            ];
            this.opts.derived = [{ label: this.t.preset.remaining, a: 0, b: 1 }];
            this.mode = 'timeseries';
            this.chartType = 'line';
        },
        addDerived() {
            if (this.zones.series.length >= 2) this.opts.derived.push({ label: '', a: 0, b: 1 });
        },
        remove(zone, i) {
            this.zones[zone].splice(i, 1);
        },
        move(zone, i, delta) {
            const j = i + delta;
            const list = this.zones[zone];
            if (j < 0 || j >= list.length) return;
            [list[i], list[j]] = [list[j], list[i]];
        },
        dragField(e, key) {
            this.dragging = { type: 'field', key };
            e.dataTransfer.effectAllowed = 'copy';
            e.dataTransfer.setData('text/plain', key);
        },
        dragItem(e, zone, i) {
            this.dragging = { type: 'item', zone, i };
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', `${zone}:${i}`);
        },
        drop(zone) {
            const d = this.dragging;
            this.dragging = null;
            if (!d) return;
            if (d.type === 'field') {
                this.add(zone, d.key);
            } else if (d.zone === zone) {
                const list = this.zones[zone];
                list.push(list.splice(d.i, 1)[0]);
            } else if (['rows', 'columns'].includes(zone) && ['rows', 'columns'].includes(d.zone)) {
                this.zones[zone].push(this.zones[d.zone].splice(d.i, 1)[0]);
            }
        },
        isDateField(key) {
            return this.field(key)?.type === 'date';
        },
        // Relative date operators: "fixed" ones take no value, the others a number of days or months.
        needsValue(op) {
            return !['null', 'not_null', ...this.relative.fixed].includes(op);
        },
        fieldType(key) {
            return this.field(key)?.type || 'dimension';
        },
        // Which input a filter needs: none | text | number (days/months) | date | range (between two dates)
        valueKind(item) {
            if (!this.needsValue(item.op)) return 'none';
            if (this.unit(item.op)) return 'number';
            if (item.op === 'between') return 'range';
            const type = this.fieldType(item.field);
            // Category fields pick from the values that actually exist; yes/no fields from yes/no.
            if (['in', 'not_in'].includes(item.op) && type === 'dimension') return 'picker';
            if (type === 'boolean') return 'boolean';
            if (type === 'date') return 'date';
            return 'text';
        },
        resetValue(item) {
            const type = this.fieldType(item.field);
            item.value = ['in', 'not_in'].includes(item.op) && type === 'dimension' ? [] : (type === 'boolean' ? 'true' : '');
            item.from = '';
            item.to = '';
        },
        unit(op) {
            return this.relative.days.includes(op) ? 'days' : (this.relative.months.includes(op) ? 'months' : null);
        },
        schedule(run = true) {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (run ? this.run() : this.refresh()), 350);
        },
        async run() {
            if (!this.ready || !this.datasetKey) {
                this.result = null;
                return;
            }
            this.loading = true;
            const res = await this.$wire.run(this.datasetKey, this.definition);
            this.loading = false;
            this.error = res.error || null;
            if (res.result) this.result = res.result;
            else this.result = null;
            this.$nextTick(() => this.refresh());
        },
        refresh() {
            // chartHost wraps the nested reportChart component, which listens on its own root.
            const el = this.$refs.chartHost?.firstElementChild;
            if (el && this.result && this.chartType !== 'table') {
                el.dispatchEvent(new CustomEvent('report:update', { detail: { result: this.result, chartType: this.chartType } }));
            }
        },
        fmt(v) {
            if (v === null || v === undefined) return '';
            return new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 2 }).format(v);
        },
        cell(v, type) {
            if (v === null || v === undefined) return '';
            if (type === 'measure') return this.fmt(v);
            if (type === 'boolean') return v ? this.t.yes : this.t.no;
            return v;
        },
        // ── export ────────────────────────────────────────────────────────────────
        // Snapshot of the visible chart, in the colours currently shown (dark mode keeps its dark surface).
        chartPng() {
            const chart = this.$refs.chartHost?.querySelector('[x-ref=canvas]')?.__chart;
            if (!chart || !this.result || this.chartType === 'table') return null;
            const dark = document.documentElement.classList.contains('dark');
            return chart.getDataURL({ type: 'png', pixelRatio: 2, backgroundColor: dark ? INK.dark.surface : INK.light.surface });
        },
        saveBlob(blob, filename) {
            const url = URL.createObjectURL(blob);
            const a = Object.assign(document.createElement('a'), { href: url, download: filename });
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 5000);
        },
        async exportReport(format) {
            this.exportOpen = false;
            if (!this.result || this.exporting) return;
            this.error = null;

            if (format === 'png') {
                const url = this.chartPng();
                if (!url) return;
                const slug = (this.$refs.reportName.value || 'report').toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'report';
                this.saveBlob(await (await fetch(url)).blob(), `${slug}-${new Date().toISOString().slice(0, 10).replace(/-/g, '')}.png`);
                return;
            }

            const body = { format, dataset: this.datasetKey, definition: this.definition, name: this.$refs.reportName.value };
            if (format === 'pdf') {
                const png = this.chartPng();
                if (png) body.chart_png = png;
            }

            this.exporting = true;
            try {
                const res = await fetch(config.exportUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                    body: JSON.stringify(body),
                });

                if (!res.ok) {
                    const j = await res.json().catch(() => ({}));
                    this.error = j.error || (j.errors ? Object.values(j.errors).flat()[0] : null) || this.t.export_failed;
                    return;
                }

                const name = /filename="([^"]+)"/.exec(res.headers.get('Content-Disposition') || '')?.[1] || `report.${format}`;
                this.saveBlob(await res.blob(), name);
            } catch (e) {
                this.error = this.t.export_failed;
            } finally {
                this.exporting = false;
            }
        },
        async save() {
            const res = await this.$wire.saveReport({
                id: config.initial.id || null,
                name: this.$refs.reportName.value,
                dataset: this.datasetKey,
                definition: this.definition,
                chart_type: this.chartType,
            });
            if (res.id) config.initial.id = res.id;
            return res;
        },
    }));
};

if (window.Alpine) {
    registerComponents();
} else {
    document.addEventListener('alpine:init', registerComponents);
}
