<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import { useWeight } from "../../Composables/useWeight";

// One line: the weight at the end of every month. `months` is [{ month: "2026-12", weight: 60 }].
const props = defineProps({
    months: { type: Array, required: true },
    unit: { type: String, required: true },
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

const label = (month, year = false) => {
    const [y, m] = month.split("-").map(Number);
    if (year) return `${t(`months.${m - 1}`)} ${y}`;
    return new Date(y, m - 1, 1).toLocaleDateString(locale.value, { month: "short" }).replace(".", "");
};

/** Round steps around the lowest and highest weight, so small gains stay visible. */
const ticks = computed(() => {
    const values = props.months.map(({ weight }) => weight);
    const low = Math.min(...values);
    const high = Math.max(...values);
    const rough = Math.max((high - low) / 3, 2.5);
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
const gap = computed(() => (width.value - left.value - RIGHT) / Math.max(props.months.length - 1, 1));
const points = computed(() =>
    props.months.map(({ month, weight }, i) => ({
        month,
        weight,
        x: props.months.length === 1 ? (left.value + width.value - RIGHT) / 2 : left.value + 8 + i * (gap.value - 8 / (props.months.length - 1)),
        y: y(weight),
    })),
);
const line = computed(() => points.value.map(({ x, y }) => `${x},${y}`).join(" "));

// Month names that fit, counted back from the current month.
const every = computed(() => Math.max(1, Math.ceil(38 / gap.value)));
const named = computed(() => points.value.filter((_, i) => (points.value.length - 1 - i) % every.value === 0));

const shown = computed(() => points.value[picked.value] ?? points.value.at(-1));
const shownX = computed(() => Math.min(Math.max(shown.value.x, 76), width.value - 76));

const pick = (event) => {
    const x = event.clientX - box.value.getBoundingClientRect().left;
    const distances = points.value.map((point) => Math.abs(point.x - x));
    picked.value = distances.indexOf(Math.min(...distances));
};
const step = (by) => {
    const last = points.value.length - 1;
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
            :aria-label="$t('exercise.progress')"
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
                <text v-for="point in named" :key="point.month" :x="point.x" :y="HEIGHT - 6" text-anchor="middle" font-size="15" fill="var(--color-dim)">
                    {{ label(point.month) }}
                </text>
                <line v-if="picked !== null" :x1="shown.x" :x2="shown.x" :y1="TOP" :y2="HEIGHT - BOTTOM" stroke="var(--color-edge)" />
                <polyline :points="line" fill="none" stroke="var(--color-steel)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                <template v-for="point in points" :key="point.month">
                    <g v-if="point === shown || gap >= 18">
                        <circle :cx="point.x" :cy="point.y" :r="point === shown ? 10 : 7" fill="var(--color-panel)" />
                        <circle :cx="point.x" :cy="point.y" :r="point === shown ? 8 : 5" fill="var(--color-plate-red)" />
                        <circle :cx="point.x" :cy="point.y" :r="point === shown ? 3 : 2" fill="var(--color-steel)" />
                    </g>
                </template>
                <text :x="shownX" y="16" text-anchor="middle" font-size="17" font-weight="700" fill="#fff">
                    {{ label(shown.month, true) }}: {{ format(shown.weight) }} kg
                </text>
            </svg>
        </div>

        <table class="sr-only">
            <caption>{{ $t("exercise.progress") }}</caption>
            <tbody>
                <tr v-for="{ month, weight } in months" :key="month">
                    <th scope="row">{{ label(month, true) }}</th>
                    <td>{{ format(weight) }} {{ unit }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
