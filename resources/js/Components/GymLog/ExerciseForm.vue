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

const kg = computed(() => (weight.value.trim() === "" ? 0 : parse(weight.value)));
const valid = computed(() => name.value.trim() !== "" && kg.value !== null && kg.value <= 999999);

const submit = () => {
    if (valid.value && !props.busy) emit("submit", { name: name.value.trim(), weight: kg.value });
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
        <button type="submit" class="btn btn-white" :disabled="busy || !valid">{{ submitLabel }}</button>
    </form>
</template>
