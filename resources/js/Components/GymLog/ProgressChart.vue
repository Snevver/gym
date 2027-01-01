<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import { useWeight } from "../../Composables/useWeight";

// One line of weights over time. `points` is [{ date: "2026-12-01", weight: 60 }], oldest first.
// A date stands for its whole month, or for that one day when `daily`.
const props = defineProps({
    points: { type: Array, required: true },
    unit: { type: String, required: true },
    title: { type: String, required: true },
    daily: { type: Boolean, default: false },
    goal: { type: Number, default: null },
});

const { t, locale } = useI18n();
const { format } = useWeight();

const HEIGHT = 220;
const TOP = 34;
const BOTTOM = 30;
const RIGHT = 22;

const box = ref(null);
const width = ref(340);
const picked = ref(null);

const label = (date, full = false) => {
    const [y, m, d] = date.split("-").map(Number);
    if (full) return `${props.daily ? `${d} ` : ""}${t(`months.${m - 1}`)} ${y}`;
    const month = new Date(y, m - 1, 1).toLocaleDateString(locale.value, { month: "short" }).replace(".", "");
    return props.daily ? `${d} ${month}` : month;
};

/** Round steps around the lowest and highest weight, so small gains stay visible. */
const ticks = computed(() => {
    const values = props.points.map(({ weight }) => weight);
    if (props.goal !== null) values.push(props.goal);
    const low = Math.min(...values);
    const high = Math.max(...values);
    const rough = Math.max((high - low) / 3, props.daily ? 1 : 2.5);
    const size = 10 ** Math.floor(Math.log10(rough));
    const step = [1, 2, 2.5, 5, 10].map((n) => n * size).find((n) => n >= rough);
    let from = Math.floor(low / step);
    let to = Math.ceil(high / step);
    if (from === to) to += 1;
    if (to - from < 2) from = Math.max(0, from - 1);
    return Array.from({ length: to - from + 1 }, (_, i) => Math.round((from + i) * step * 100) / 100);
});

const left = computed(() => 14 + 8 * Math.max(...ticks.value.map((tick) => format(tick).length)));
const y = (weight) => {
    const [low, high] = [ticks.value[0], ticks.value.at(-1)];
    return TOP + (1 - (weight - low) / (high - low)) * (HEIGHT - TOP - BOTTOM);
};
// Dates sit as far apart as the time between them, so a skipped week looks like a week.
const day = (date) => Date.parse(date) / 86400000;
const spots = computed(() => {
    const from = left.value + 8;
    const to = width.value - RIGHT;
    const first = day(props.points[0].date);
    const span = day(props.points.at(-1).date) - first;
    return props.points.map(({ date, weight }) => ({
        date,
        weight,
        x: span ? from + ((day(date) - first) / span) * (to - from) : (left.value + to) / 2,
        y: y(weight),
    }));
});
const line = computed(() => spots.value.map(({ x, y }) => `${x},${y}`).join(" "));
const roomy = computed(() => spots.value.every(({ x }, i) => !i || x - spots.value[i - 1].x >= 18));

// Date names that fit, counted back from the last one.
const named = computed(() => {
    const room = props.daily ? 56 : 38;
    return spots.value.reduceRight((fits, spot) => (!fits.length || fits.at(-1).x - spot.x >= room ? [...fits, spot] : fits), []);
});

const shown = computed(() => spots.value[picked.value] ?? spots.value.at(-1));
const shownX = computed(() => {
    const half = props.daily ? 100 : 76;
    return Math.min(Math.max(shown.value.x, half), width.value - half);
});

const pick = (event) => {
    const x = event.clientX - box.value.getBoundingClientRect().left;
    const distances = spots.value.map((point) => Math.abs(point.x - x));
    picked.value = distances.indexOf(Math.min(...distances));
};
const step = (by) => {
    const last = spots.value.length - 1;
    picked.value = Math.min(last, Math.max(0, (picked.value ?? last) + by));
};

let observer = null;
onMounted(() => {
    observer = new ResizeObserver(([entry]) => (width.value = entry.contentRect.width));
    observer.observe(box.value);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div>
        <div
            ref="box"
            class="touch-pan-y rounded-lg"
            tabindex="0"
            role="group"
            :aria-label="title"
            @pointermove="pick"
            @pointerdown="pick"
            @pointerleave="$event.pointerType === 'mouse' && (picked = null)"
            @keydown.left.prevent="step(-1)"
            @keydown.right.prevent="step(1)"
        >
            <svg aria-hidden="true" class="block w-full select-none" :height="HEIGHT" :viewBox="`0 0 ${width} ${HEIGHT}`">
                <g v-for="tick in ticks" :key="tick">
                    <line :x1="left" :x2="width" :y1="y(tick)" :y2="y(tick)" stroke="var(--color-raised)" />
                    <text :x="left - 8" :y="y(tick)" dy=".35em" text-anchor="end" font-size="15" fill="var(--color-dim)">{{ format(tick) }}</text>
                </g>
                <text v-for="point in named" :key="point.date" :x="point.x" :y="HEIGHT - 6" text-anchor="middle" font-size="15" fill="var(--color-dim)">
                    {{ label(point.date) }}
                </text>
                <g v-if="goal !== null">
                    <line :x1="left" :x2="width" :y1="y(goal)" :y2="y(goal)" stroke="var(--color-plate-green)" stroke-width="2" stroke-dasharray="6 5" />
                    <text :x="left + 2" :y="y(goal) - 7" font-size="15" font-weight="700" fill="#fff">{{ $t("body.goal") }} {{ format(goal) }}</text>
                </g>
                <line v-if="picked !== null" :x1="shown.x" :x2="shown.x" :y1="TOP" :y2="HEIGHT - BOTTOM" stroke="var(--color-edge)" />
                <polyline :points="line" fill="none" stroke="var(--color-steel)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                <template v-for="point in spots" :key="point.date">
                    <g v-if="point === shown || roomy">
                        <circle :cx="point.x" :cy="point.y" :r="point === shown ? 10 : 7" fill="var(--color-panel)" />
                        <circle :cx="point.x" :cy="point.y" :r="point === shown ? 8 : 5" fill="var(--color-plate-red)" />
                        <circle :cx="point.x" :cy="point.y" :r="point === shown ? 3 : 2" fill="var(--color-steel)" />
                    </g>
                </template>
                <text :x="shownX" y="16" text-anchor="middle" font-size="17" font-weight="700" fill="#fff">
                    {{ label(shown.date, true) }}: {{ format(shown.weight) }} kg
                </text>
            </svg>
        </div>

        <table class="sr-only">
            <caption>{{ title }}</caption>
            <tbody>
                <tr v-for="{ date, weight } in points" :key="date">
                    <th scope="row">{{ label(date, true) }}</th>
                    <td>{{ format(weight) }} {{ unit }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
