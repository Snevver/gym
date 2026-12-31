<script setup>
import { computed, onMounted, ref } from "vue";
import ExerciseForm from "./ExerciseForm.vue";
import Icon from "../Common/Icon.vue";
import Sheet from "../Common/Sheet.vue";
import { useGym } from "../../Composables/useGym";
import { useWeight } from "../../Composables/useWeight";

const props = defineProps({ scheme: { type: Object, required: true } });
const emit = defineEmits(["close"]);

const { loadExercises, createExercise, addExercise } = useGym();
const { format, unit } = useWeight();

const all = ref(null);
const creating = ref(false);
const busy = ref(false);

// An exercise can be in a training day only once.
const available = computed(() => {
    const used = new Set(props.scheme.exercises.map((exercise) => exercise.id));
    return (all.value ?? []).filter((exercise) => !used.has(exercise.id));
});

const add = async (id) => {
    if (busy.value) return;
    busy.value = true;
    if (await addExercise(props.scheme.id, id)) emit("close");
    busy.value = false;
};

const create = async (values) => {
    busy.value = true;
    const exercise = await createExercise(values);
    busy.value = false;
    if (exercise) await add(exercise.id);
};

onMounted(async () => {
    all.value = (await loadExercises()) ?? [];
    creating.value = available.value.length === 0;
});
</script>

<template>
    <Sheet :title="$t(creating ? 'exercise.create' : 'exercise.add')" @close="emit('close')">
        <p v-if="all === null" class="py-6 text-steel">{{ $t("common.loading") }}</p>

        <ExerciseForm v-else-if="creating" :submit-label="$t('exercise.create')" :busy="busy" @submit="create" />

        <template v-else>
            <ul class="mb-4 divide-y divide-raised">
                <li v-for="exercise in available" :key="exercise.id">
                    <button type="button" class="flex min-h-14 w-full items-center gap-3 py-2 text-left" :disabled="busy" @click="add(exercise.id)">
                        <span class="min-w-0 flex-1 text-xl leading-tight font-semibold wrap-anywhere">{{ exercise.name }}</span>
                        <span class="whitespace-nowrap text-steel">{{ format(exercise.current_weight) }} {{ unit(exercise) }}</span>
                    </button>
                </li>
            </ul>
            <button type="button" class="btn btn-line" @click="creating = true">
                <Icon name="plus" /><span>{{ $t("exercise.create") }}</span>
            </button>
        </template>
    </Sheet>
</template>
