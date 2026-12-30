<script setup>
import { computed, ref, watch } from "vue";
import { useI18n } from "vue-i18n";
import Icon from "../Common/Icon.vue";
import { useGym } from "../../Composables/useGym";
import { DAY_KEYS, dateKey, weekday } from "../../Composables/useDates";

const { t } = useI18n();
const { gymDays, loadedMonths, toggling, today, loadMonth, toggleDay, countMonth } = useGym();

const [startYear, startMonth] = today.value.split("-").map(Number);
const shown = ref(new Date(startYear, startMonth - 1, 1));

const year = computed(() => shown.value.getFullYear());
const month = computed(() => shown.value.getMonth());
const monthName = computed(() => t(`months.${month.value}`));
const loaded = computed(() => loadedMonths.has(dateKey(shown.value).slice(0, 7)));

const days = computed(() => {
    const length = new Date(year.value, month.value + 1, 0).getDate();
    return Array.from({ length }, (_, index) => ({
        day: index + 1,
        key: dateKey(new Date(year.value, month.value, index + 1)),
    }));
});

const step = (by) => {
    shown.value = new Date(year.value, month.value + by, 1);
};

watch(shown, () => loadMonth(year.value, month.value), { immediate: true });
</script>

<template>
    <div class="mx-auto flex w-full max-w-xl grow flex-col px-5 pt-6 pb-5">
        <div class="flex items-start gap-2">
            <h1 class="min-w-0 flex-1 text-[clamp(38px,11.8vw,46px)] first-letter:uppercase leading-[0.95] font-extrabold">
                {{ monthName }}
                <span class="block pt-1 text-xl font-normal text-dim">{{ year }}</span>
            </h1>
            <button type="button" class="icon-btn bg-panel" :aria-label="$t('calendar.previous')" @click="step(-1)">
                <Icon name="back" />
            </button>
            <button type="button" class="icon-btn bg-panel" :aria-label="$t('calendar.next')" @click="step(1)">
                <Icon name="forward" />
            </button>
        </div>

        <div aria-hidden="true" class="mt-5 grid grid-cols-7 gap-1.5 text-center text-base text-dim">
            <span v-for="name in DAY_KEYS" :key="name">{{ $t(`days.${name}`) }}</span>
        </div>

        <div class="mt-2.5 grid grid-cols-7 gap-x-1.5 gap-y-1.5 transition-opacity" :class="{ 'opacity-40': !loaded }">
            <button
                v-for="{ day, key } in days"
                :key="key"
                type="button"
                class="flex min-h-[62px] flex-col items-center gap-0.5"
                :style="day === 1 ? { gridColumnStart: weekday(shown) + 1 } : null"
                :aria-label="`${day} ${monthName}`"
                :aria-pressed="gymDays.has(key)"
                :aria-current="key === today ? 'date' : undefined"
                :disabled="!loaded || toggling.has(key)"
                @click="toggleDay(key)"
            >
                <span
                    class="flex aspect-square w-full max-w-11 items-center justify-center rounded-full text-[19px] font-bold transition-transform active:scale-90"
                    :class="[
                        gymDays.has(key) ? 'day-plate text-transparent' : key === today ? 'bg-panel text-white' : 'bg-panel text-dim',
                        key === today ? 'ring-2 ring-white' : '',
                    ]"
                    >{{ day }}</span
                >
                <span v-if="gymDays.has(key)" class="text-[15px] leading-[15px] font-semibold">{{ day }}</span>
            </button>
        </div>

        <div class="mt-auto flex items-end gap-3 pt-6">
            <strong class="text-[84px] leading-[0.8] font-extrabold">{{ loaded ? countMonth(dateKey(shown)) : "–" }}</strong>
            <p class="text-[19px] leading-tight text-steel">
                {{ $t("calendar.sessions", { month: monthName }) }}<br />{{ $t("calendar.hint") }}
            </p>
        </div>
    </div>
</template>
