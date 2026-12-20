<script setup>
import { computed, ref } from 'vue';

/**
 * Grouped vertical bars with a shared y-axis (one scale only).
 * series: [{ key, label, color }], rows: [{ label, [key]: number }]
 */
const props = defineProps({
    rows: { type: Array, required: true },
    series: { type: Array, required: true },
    height: { type: Number, default: 220 },
    ariaLabel: { type: String, default: 'Bar chart' },
});

const WIDTH = 640;
const PAD = { top: 12, right: 8, bottom: 28, left: 36 };
const BAR_GAP = 2;

const plotWidth = WIDTH - PAD.left - PAD.right;
const plotHeight = computed(() => props.height - PAD.top - PAD.bottom);

const maxValue = computed(() => {
    const values = props.rows.flatMap((row) => props.series.map((s) => Number(row[s.key] ?? 0)));
    const max = Math.max(1, ...values);
    const step = max <= 5 ? 1 : Math.pow(10, Math.floor(Math.log10(max)));
    return Math.ceil(max / step) * step;
});

const ticks = computed(() => [0, 0.25, 0.5, 0.75, 1].map((f) => Math.round(maxValue.value * f)).filter((v, i, a) => a.indexOf(v) === i));

const band = computed(() => plotWidth / Math.max(1, props.rows.length));
const barWidth = computed(() => Math.min(28, (band.value * 0.7 - BAR_GAP * (props.series.length - 1)) / props.series.length));

const y = (value) => PAD.top + plotHeight.value - (value / maxValue.value) * plotHeight.value;
const groupX = (index) => PAD.left + band.value * index;
const barX = (index, seriesIndex) => {
    const groupWidth = barWidth.value * props.series.length + BAR_GAP * (props.series.length - 1);
    return groupX(index) + (band.value - groupWidth) / 2 + seriesIndex * (barWidth.value + BAR_GAP);
};

// Bar with a 4px rounded top and a square end on the baseline.
const barPath = (x, value) => {
    const top = y(value);
    const bottom = y(0);
    const w = barWidth.value;
    const r = Math.min(4, w / 2, bottom - top);
    if (bottom - top <= 0) return '';
    return `M${x},${bottom} V${top + r} Q${x},${top} ${x + r},${top} H${x + w - r} Q${x + w},${top} ${x + w},${top + r} V${bottom} Z`;
};

const active = ref(null);
const tooltipLeft = computed(() => (active.value === null ? 0 : ((groupX(active.value) + band.value / 2) / WIDTH) * 100));
const labelEvery = computed(() => Math.ceil(props.rows.length / 8));
</script>

<template>
    <div class="relative">
        <ul class="mb-2 flex flex-wrap gap-4 text-xs text-slate-600" aria-label="Legend">
            <li v-for="s in series" :key="s.key" class="flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-xs" :style="{ backgroundColor: s.color }"></span>
                {{ s.label }}
            </li>
        </ul>

        <svg :viewBox="`0 0 ${WIDTH} ${height}`" class="w-full" role="img" :aria-label="ariaLabel" @mouseleave="active = null">
            <g>
                <template v-for="tick in ticks" :key="tick">
                    <line :x1="PAD.left" :x2="WIDTH - PAD.right" :y1="y(tick)" :y2="y(tick)" stroke="#e2e8f0" stroke-width="1" />
                    <text :x="PAD.left - 6" :y="y(tick) + 4" text-anchor="end" class="fill-slate-500" font-size="11">{{ tick }}</text>
                </template>
            </g>

            <g v-for="(row, index) in rows" :key="row.label">
                <rect
                    :x="groupX(index)" :y="PAD.top" :width="band" :height="plotHeight"
                    :fill="active === index ? '#f1f5f9' : 'transparent'"
                    tabindex="0"
                    :aria-label="`${row.label}: ${series.map((s) => `${s.label} ${row[s.key] ?? 0}`).join(', ')}`"
                    @mouseenter="active = index" @focus="active = index" @blur="active = null"
                    class="outline-hidden"
                />
                <path
                    v-for="(s, seriesIndex) in series" :key="s.key"
                    :d="barPath(barX(index, seriesIndex), Number(row[s.key] ?? 0))"
                    :fill="s.color"
                    pointer-events="none"
                />
                <text
                    v-if="index % labelEvery === 0"
                    :x="groupX(index) + band / 2" :y="height - 8"
                    text-anchor="middle" class="fill-slate-500" font-size="11"
                >{{ row.label }}</text>
            </g>
        </svg>

        <div
            v-if="active !== null"
            class="pointer-events-none absolute top-6 z-10 -translate-x-1/2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-md"
            :style="{ left: `${tooltipLeft}%` }"
            role="status"
        >
            <p class="mb-1 font-medium text-slate-800">{{ rows[active].label }}</p>
            <p v-for="s in series" :key="s.key" class="flex items-center gap-2 text-slate-600">
                <span class="h-2 w-2 rounded-xs" :style="{ backgroundColor: s.color }"></span>
                <strong class="text-slate-900">{{ rows[active][s.key] ?? 0 }}</strong> {{ s.label }}
            </p>
        </div>
    </div>
</template>
