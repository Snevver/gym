<script setup>
import { computed, onMounted, ref } from "vue";
import ProgressChart from "./ProgressChart.vue";
import { useGym } from "../../Composables/useGym";
import { useWeight } from "../../Composables/useWeight";

const { loadBodyWeights, saveBodyWeight } = useGym();
const { format, parse } = useWeight();

const weights = ref(null);
const typed = ref("");
const busy = ref(false);
const latest = computed(() => weights.value?.at(-1));

const save = async () => {
    if (busy.value) return;
    busy.value = true;
    const saved = await saveBodyWeight(parse(typed.value));
    if (saved) {
        weights.value = saved;
        typed.value = "";
    }
    busy.value = false;
};

onMounted(async () => {
    const loaded = await loadBodyWeights();
    weights.value ??= loaded;
});
</script>

<template>
    <section class="rounded-[14px] bg-panel p-3.5">
        <h2 class="text-[22px] leading-none font-extrabold">{{ $t("body.title") }}</h2>
        <template v-if="latest">
            <p class="mt-2.5 mb-4 text-[56px] leading-none font-extrabold whitespace-nowrap">
                {{ format(latest.weight) }}<span class="pl-1.5 text-[19px] font-semibold text-dim">kg</span>
            </p>
            <ProgressChart :points="weights" unit="kg" :title="$t('body.title')" daily />
        </template>
        <p v-if="weights && weights.length < 2" class="mt-3 text-steel">{{ $t(latest ? "body.start" : "body.empty") }}</p>

        <form class="mt-4" @submit.prevent="save">
            <label for="body-weight" class="label">{{ $t("body.today") }}</label>
            <div class="flex gap-2.5">
                <input id="body-weight" v-model="typed" type="text" inputmode="decimal" autocomplete="off" required class="field min-w-0 flex-1" />
                <button type="submit" class="btn btn-white w-auto px-6" :disabled="busy">{{ $t("common.save") }}</button>
            </div>
        </form>
    </section>
</template>
