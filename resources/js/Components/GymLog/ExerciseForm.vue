<script setup>
import { computed, ref } from "vue";
import { useWeight } from "../../Composables/useWeight";

const props = defineProps({
    exercise: { type: Object, default: null },
    submitLabel: { type: String, required: true },
    busy: { type: Boolean, default: false },
});
const emit = defineEmits(["submit"]);

const { format, parse } = useWeight();

const name = ref(props.exercise?.name ?? "");
const weight = ref(props.exercise ? format(props.exercise.current_weight) : "");
const perHand = ref(props.exercise?.per_hand ?? false);

const kg = computed(() => (weight.value.trim() === "" ? 0 : parse(weight.value)));
const valid = computed(() => name.value.trim() !== "" && kg.value !== null && kg.value <= 999999);
const changed = computed(
    () =>
        !props.exercise ||
        name.value.trim() !== props.exercise.name ||
        kg.value !== Number(props.exercise.current_weight ?? 0) ||
        perHand.value !== props.exercise.per_hand,
);

const submit = () => {
    if (!valid.value || !changed.value || props.busy) return;
    emit("submit", { name: name.value.trim(), current_weight: kg.value, per_hand: perHand.value });
};
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="submit">
        <div>
            <label class="label" for="exercise-name">{{ $t("exercise.name") }}</label>
            <input id="exercise-name" v-model="name" class="field" maxlength="255" autocomplete="off" :placeholder="$t('exercise.name_example')" />
        </div>
        <div>
            <label class="label" for="exercise-weight">{{ $t("exercise.weight") }}</label>
            <input id="exercise-weight" v-model="weight" class="field" inputmode="decimal" autocomplete="off" placeholder="0" />
        </div>
        <div role="group" :aria-label="$t('exercise.counts_as')" class="grid grid-cols-2 gap-1 rounded-[14px] bg-panel p-1">
            <button
                v-for="option in [false, true]"
                :key="String(option)"
                type="button"
                class="h-12 rounded-[10px] text-[19px] font-semibold"
                :class="perHand === option ? 'bg-white text-floor' : 'text-steel'"
                :aria-pressed="perHand === option"
                @click="perHand = option"
            >
                {{ $t(option ? "exercise.per_hand" : "exercise.total") }}
            </button>
        </div>
        <button type="submit" class="btn btn-white" :disabled="busy || !valid || !changed">{{ submitLabel }}</button>
    </form>
</template>
