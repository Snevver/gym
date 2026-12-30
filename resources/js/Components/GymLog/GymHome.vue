<script setup>
import { computed, onMounted } from "vue";
import { useI18n } from "vue-i18n";
import BumperPlate from "../Common/BumperPlate.vue";
import Icon from "../Common/Icon.vue";
import LogButton from "./LogButton.vue";
import WeekStrip from "./WeekStrip.vue";
import { useGym } from "../../Composables/useGym";

const emit = defineEmits(["navigate", "add-scheme"]);

const { t } = useI18n();
const { schemes, schemesLoaded, total, today, loadedMonths, countMonth, loadStats } = useGym();

const COLORS = ["var(--color-plate-red)", "var(--color-plate-blue)", "var(--color-plate-yellow)", "var(--color-plate-green)"];

const monthName = computed(() => t(`months.${Number(today.value.slice(5, 7)) - 1}`));
const thisMonth = computed(() => (loadedMonths.has(today.value.slice(0, 7)) ? countMonth(today.value) : "–"));

onMounted(() => {
    if (total.value === null) loadStats();
});
</script>

<template>
    <div class="flex grow flex-col md:gap-6 md:p-8 lg:grid lg:grid-cols-2 lg:items-start lg:gap-10">
        <div>
            <section class="relative h-[clamp(250px,76vw,330px)] overflow-hidden md:h-[420px] md:rounded-3xl md:bg-pit">
                <BumperPlate
                    :hub="thisMonth"
                    class="absolute top-[-22px] left-[31%] w-[104vw] md:top-1/2 md:left-[34%] md:w-[440px] md:-translate-y-1/2"
                />
                <h1 class="absolute top-6 left-5 w-[7.5rem] text-[clamp(24px,7.4vw,29px)] leading-none font-extrabold md:top-8 md:left-8">
                    {{ $t("home.sessions_in", { month: monthName }) }}
                </h1>
                <span class="sr-only">{{ thisMonth }}</span>
                <p class="absolute bottom-5 left-5 w-24 text-base leading-tight text-steel md:bottom-8 md:left-8">
                    <strong class="block text-[38px] leading-none font-extrabold text-white">{{ total ?? "–" }}</strong>
                    {{ $t("home.in_total") }}
                </p>
            </section>
            <section class="px-4 pt-3 md:px-0 md:pt-6">
                <WeekStrip />
            </section>
        </div>

        <div class="flex grow flex-col">
            <section class="grid grid-cols-2 gap-2.5 px-5 py-4 md:p-0">
                <a
                    v-for="(scheme, index) in schemes"
                    :key="scheme.id"
                    :href="`/scheme/${scheme.id}`"
                    class="relative min-h-28 overflow-hidden rounded-[14px] bg-panel px-3.5 py-3 transition-transform active:scale-[0.98]"
                    @click.exact.prevent="emit('navigate', `/scheme/${scheme.id}`)"
                >
                    <span
                        aria-hidden="true"
                        class="corner-plate absolute -right-7.5 -bottom-7.5 size-24 rounded-full"
                        :style="{ backgroundColor: COLORS[index % COLORS.length] }"
                    ></span>
                    <strong class="relative line-clamp-2 text-[29px] leading-none font-extrabold wrap-anywhere">{{
                        scheme.name
                    }}</strong>
                    <span class="relative mt-1 block text-base whitespace-nowrap text-steel">{{
                        $t("home.exercises", scheme.exercises.length)
                    }}</span>
                </a>
                <button
                    v-if="schemesLoaded"
                    type="button"
                    class="flex min-h-14 items-center justify-center gap-2 rounded-[14px] border-2 border-dashed border-edge px-3 text-[19px] font-semibold text-steel"
                    :class="{ 'col-span-2': schemes.length % 2 === 0 }"
                    @click="emit('add-scheme')"
                >
                    <Icon name="plus" />
                    <span>{{ $t("scheme.new") }}</span>
                </button>
                <p v-if="schemesLoaded && !schemes.length" class="col-span-2 text-center text-steel">
                    {{ $t("home.empty") }}
                </p>
            </section>
            <div class="sticky bottom-[calc(72px+env(safe-area-inset-bottom))] mt-auto bg-floor px-5 py-3 md:static md:mt-6 md:p-0">
                <LogButton />
            </div>
        </div>
    </div>
</template>

<style scoped>
.corner-plate {
    background-image: radial-gradient(circle, #17191b 0 12%, #c9ced2 13% 24%, transparent 25%);
    box-shadow: inset 0 0 0 7px rgb(0 0 0 / 0.18);
}
</style>
