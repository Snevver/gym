<script setup>
import { computed, watchEffect } from "vue";
import { useI18n } from "vue-i18n";
import { useGym } from "../../Composables/useGym";
import { DAY_KEYS, dateKey, weekday } from "../../Composables/useDates";

const { t } = useI18n();
const { gymDays, today, toggleDay, toggling, loadMonth } = useGym();

const days = computed(() => {
    const [year, month, day] = today.value.split("-").map(Number);
    const monday = day - weekday(new Date(year, month - 1, day));
    return DAY_KEYS.map((name, index) => {
        const date = new Date(year, month - 1, monday + index);
        return { name, date, key: dateKey(date) };
    });
});

// A week can span two months.
watchEffect(() => {
    for (const { date } of [days.value[0], days.value[6]]) loadMonth(date.getFullYear(), date.getMonth());
});
</script>

<template>
    <div class="grid grid-cols-7 gap-1.5">
        <button
            v-for="day in days"
            :key="day.key"
            type="button"
            class="flex flex-col items-center gap-1.5 rounded-xl py-1"
            :aria-label="`${t(`days.${day.name}`)} ${day.date.getDate()}`"
            :aria-pressed="gymDays.has(day.key)"
            :disabled="toggling.has(day.key)"
            @click="toggleDay(day.key)"
        >
            <span
                class="flex aspect-square w-full max-w-10 items-center justify-center rounded-full text-[17px] font-bold"
                :class="[
                    gymDays.has(day.key) ? 'day-plate text-transparent' : day.key === today ? 'bg-panel text-white' : 'bg-panel text-dim',
                    day.key === today ? 'ring-2 ring-white' : '',
                ]"
                >{{ day.date.getDate() }}</span
            >
            <span class="text-[15px]" :class="gymDays.has(day.key) ? 'text-white' : 'text-dim'">{{
                t(`days.${day.name}`)
            }}</span>
        </button>
    </div>
</template>
