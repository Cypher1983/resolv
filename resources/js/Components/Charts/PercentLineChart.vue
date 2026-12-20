<script setup>
import { computed, ref } from 'vue';

/**
 * Single-series percentage line on a fixed 0-100% axis. Null values leave a gap.
 * rows: [{ label, value: number|null, detail?: string }]
 */
const props = defineProps({
    rows: { type: Array, required: true },
    color: { type: String, default: 'var(--chart-1)' },
    height: { type: Number, default: 200 },
    ariaLabel: { type: String, default: 'Line chart' },
    emptyLabel: { type: String, default: 'No data' },
});

const WIDTH = 640;
const PAD = { top: 12, right: 16, bottom: 28, left: 40 };
const TICKS = [0, 25, 50, 75, 100];

const plotWidth = WIDTH - PAD.left - PAD.right;
const plotHeight = computed(() => props.height - PAD.top - PAD.bottom);

const x = (index) => PAD.left + (props.rows.length <= 1 ? plotWidth / 2 : (plotWidth * index) / (props.rows.length - 1));
const y = (value) => PAD.top + plotHeight.value - (value / 100) * plotHeight.value;

// Split into runs of consecutive non-null points so missing weeks show as gaps.
const segments = computed(() => {
    const runs = [];
    let current = [];
    props.rows.forEach((row, index) => {
        if (row.value === null || row.value === undefined) {
            if (current.length) runs.push(current);
            current = [];
        } else {
            current.push(`${x(index)},${y(row.value)}`);
        }
    });
    if (current.length) runs.push(current);
    return runs.map((points) => points.join(' '));
});

const active = ref(null);
const svg = ref(null);

const onMove = (event) => {
    const rect = svg.value.getBoundingClientRect();
    const svgX = ((event.clientX - rect.left) / rect.width) * WIDTH;
    let nearest = 0;
    props.rows.forEach((_, index) => {
        if (Math.abs(x(index) - svgX) < Math.abs(x(nearest) - svgX)) nearest = index;
    });
    active.value = nearest;
};

const onKey = (event) => {
    if (!props.rows.length) return;
    if (event.key === 'ArrowRight') active.value = Math.min(props.rows.length - 1, (active.value ?? -1) + 1);
    if (event.key === 'ArrowLeft') active.value = Math.max(0, (active.value ?? 1) - 1);
};

const labelEvery = computed(() => Math.ceil(props.rows.length / 8));
const tooltipLeft = computed(() => (active.value === null ? 0 : (x(active.value) / WIDTH) * 100));
const hasData = computed(() => props.rows.some((row) => row.value !== null && row.value !== undefined));
</script>

<template>
    <div class="relative">
        <svg
            ref="svg"
            :viewBox="`0 0 ${WIDTH} ${height}`"
            class="w-full outline-hidden"
            role="img"
            :aria-label="ariaLabel"
            tabindex="0"
            @mousemove="onMove"
            @mouseleave="active = null"
            @keydown="onKey"
            @blur="active = null"
        >
            <template v-for="tick in TICKS" :key="tick">
                <line :x1="PAD.left" :x2="WIDTH - PAD.right" :y1="y(tick)" :y2="y(tick)" class="stroke-line" stroke-width="1" />
                <text :x="PAD.left - 6" :y="y(tick) + 4" text-anchor="end" class="fill-muted" font-size="11">{{ tick }}%</text>
            </template>

            <line
                v-if="active !== null"
                :x1="x(active)" :x2="x(active)" :y1="PAD.top" :y2="PAD.top + plotHeight"
                class="stroke-line-strong" stroke-width="1" stroke-dasharray="3 3"
            />

            <polyline v-for="(points, i) in segments" :key="i" :points="points" fill="none" :style="{ stroke: color }" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />

            <template v-for="(row, index) in rows" :key="row.label">
                <circle
                    v-if="row.value !== null && row.value !== undefined"
                    :cx="x(index)" :cy="y(row.value)" :r="active === index ? 5 : 4"
                    class="stroke-surface" :style="{ fill: color }" stroke-width="2"
                />
                <text
                    v-if="index % labelEvery === 0"
                    :x="x(index)" :y="height - 8"
                    text-anchor="middle" class="fill-muted" font-size="11"
                >{{ row.label }}</text>
            </template>

            <text v-if="!hasData" :x="WIDTH / 2" :y="PAD.top + plotHeight / 2" text-anchor="middle" class="fill-muted" font-size="13">{{ emptyLabel }}</text>
        </svg>

        <div
            v-if="active !== null"
            class="pointer-events-none absolute top-2 z-10 -translate-x-1/2 rounded-lg border border-line bg-surface px-3 py-2 text-xs shadow-md"
            :style="{ left: `${tooltipLeft}%` }"
            role="status"
        >
            <p class="mb-1 font-medium text-ink">{{ rows[active].label }}</p>
            <p class="text-body">
                <strong class="text-ink">{{ rows[active].value === null || rows[active].value === undefined ? '—' : `${rows[active].value}%` }}</strong>
                <span v-if="rows[active].detail"> · {{ rows[active].detail }}</span>
            </p>
        </div>
    </div>
</template>
