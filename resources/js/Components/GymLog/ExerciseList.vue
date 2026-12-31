<script setup>
import { onMounted, ref } from "vue";
import ExerciseForm from "./ExerciseForm.vue";
import Icon from "../Common/Icon.vue";
import Sheet from "../Common/Sheet.vue";
import { useGym } from "../../Composables/useGym";
import { useWeight } from "../../Composables/useWeight";

const emit = defineEmits(["navigate"]);

const { schemesLoaded, daysOf, loadExercises, createExercise } = useGym();
const { format, unit } = useWeight();

const exercises = ref(null);
const creating = ref(false);
const busy = ref(false);

const load = async () => {
    exercises.value = (await loadExercises()) ?? exercises.value;
};

const create = async (values) => {
    if (busy.value) return;
    busy.value = true;
    if (await createExercise(values)) {
        creating.value = false;
        await load();
    }
    busy.value = false;
};

onMounted(load);
</script>

<template>
    <div class="mx-auto w-full max-w-xl px-5 pt-6 pb-5">
        <h1 class="mb-5 text-[46px] leading-[0.95] font-extrabold">{{ $t("nav.exercises") }}</h1>

        <button type="button" class="btn btn-red mb-4" @click="creating = true">
            <Icon name="plus" /><span>{{ $t("exercise.create") }}</span>
        </button>

        <p v-if="exercises === null" class="py-6 text-steel">{{ $t("common.loading") }}</p>
        <p v-else-if="!exercises.length" class="py-6 text-center text-[19px] text-steel">{{ $t("scheme.empty") }}</p>
        <ul v-else class="flex flex-col gap-2">
            <li v-for="exercise in exercises" :key="exercise.id">
                <a
                    :href="`/exercises/${exercise.id}`"
                    class="flex min-h-16 w-full items-center gap-3 rounded-[14px] bg-panel py-2.5 pr-2.5 pl-3.5 transition-transform active:scale-[0.98]"
                    @click.exact.prevent="emit('navigate', `/exercises/${exercise.id}`)"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block text-xl leading-tight font-semibold wrap-anywhere">{{ exercise.name }}</span>
                        <span v-if="schemesLoaded" class="block text-base leading-tight wrap-anywhere text-dim">{{
                            daysOf(exercise.id) || $t("exercise.no_day")
                        }}</span>
                    </span>
                    <span class="text-right text-xl leading-tight font-bold whitespace-nowrap">
                        {{ format(exercise.current_weight) }} kg
                        <span v-if="exercise.per_hand" class="block text-base leading-tight font-normal text-dim">{{ $t("exercise.per_hand_short") }}</span>
                    </span>
                    <Icon name="forward" class="text-dim" />
                </a>
            </li>
        </ul>

        <Sheet v-if="creating" :title="$t('exercise.create')" @close="creating = false">
            <ExerciseForm :submit-label="$t('common.save')" :busy="busy" @submit="create" />
        </Sheet>
    </div>
</template>
