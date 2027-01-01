<script setup>
import { computed, onMounted, ref } from "vue";
import GoalSheet from "./GoalSheet.vue";
import ProgressChart from "./ProgressChart.vue";
import { useGym } from "../../Composables/useGym";
import { useWeight } from "../../Composables/useWeight";

const { loadBodyWeights, saveBodyWeight, saveGoalWeight } = useGym();
const { format, parse } = useWeight();

// { weights: [{ date, weight }], goal, goal_from }; goal is null when there is none.
const body = ref(null);
const typed = ref("");
const busy = ref(false);
const editingGoal = ref(false);

const weights = computed(() => body.value?.weights ?? []);
const goal = computed(() => body.value?.goal ?? null);
const latest = computed(() => weights.value.at(-1));

/** Kilos left, whether the goal is to lose or to gain; 0 once it is reached. */
const left = computed(() => {
    const losing = body.value.goal_from >= goal.value;
    const kilos = losing ? latest.value.weight - goal.value : goal.value - latest.value.weight;
    return Math.max(0, Math.round(kilos * 100) / 100);
});

/** Returns whether it was saved. */
const store = async (request) => {
    if (busy.value) return false;
    busy.value = true;
    const saved = await request();
    if (saved) body.value = saved;
    busy.value = false;
    return Boolean(saved);
};

const save = async () => {
    if (await store(() => saveBodyWeight(parse(typed.value)))) typed.value = "";
};
const saveGoal = async (value) => {
    if (await store(() => saveGoalWeight(value))) editingGoal.value = false;
};

onMounted(async () => {
    const loaded = await loadBodyWeights();
    body.value ??= loaded;
});
</script>

<template>
    <section class="rounded-[14px] bg-panel p-3.5">
        <h2 class="text-[22px] leading-none font-extrabold">{{ $t("body.title") }}</h2>
        <template v-if="latest">
            <div class="mt-2.5 mb-4 flex flex-wrap items-baseline justify-between gap-x-4">
                <p class="text-[56px] leading-none font-extrabold whitespace-nowrap">
                    {{ format(latest.weight) }}<span class="pl-1.5 text-[19px] font-semibold text-dim">kg</span>
                </p>
                <p v-if="goal !== null" class="text-[22px] font-extrabold">
                    {{ left ? $t("body.to_go", { kilos: format(left) }) : $t("body.reached") }}
                </p>
            </div>
            <ProgressChart :points="weights" unit="kg" :title="$t('body.title')" :goal="goal" daily />
        </template>
        <p v-if="body && weights.length < 2" class="mt-3 text-steel">{{ $t(latest ? "body.start" : "body.empty") }}</p>

        <form class="mt-4" @submit.prevent="save">
            <label for="body-weight" class="label">{{ $t("body.today") }}</label>
            <div class="flex gap-2.5">
                <input id="body-weight" v-model="typed" type="text" inputmode="decimal" autocomplete="off" required class="field min-w-0 flex-1" />
                <button type="submit" class="btn btn-white w-auto px-6" :disabled="busy">{{ $t("common.save") }}</button>
            </div>
        </form>
        <button v-if="body" type="button" class="btn btn-line mt-2.5" @click="editingGoal = true">
            {{ goal === null ? $t("body.goal_set") : $t("body.goal_change", { kilos: format(goal) }) }}
        </button>

        <GoalSheet v-if="editingGoal" :goal="goal" :busy="busy" @submit="saveGoal" @close="editingGoal = false" />
    </section>
</template>
