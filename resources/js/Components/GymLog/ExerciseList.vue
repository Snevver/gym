<script setup>
import { computed, onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import ConfirmModal from "../Common/ConfirmModal.vue";
import ExerciseForm from "./ExerciseForm.vue";
import Icon from "../Common/Icon.vue";
import Sheet from "../Common/Sheet.vue";
import { useGym } from "../../Composables/useGym";
import { useWeight } from "../../Composables/useWeight";

const { t } = useI18n();
const { schemes, schemesLoaded, loadExercises, createExercise, updateExercise, deleteExercise } = useGym();
const { format } = useWeight();

const exercises = ref(null);
const busy = ref(false);
// Which sheet is open: "create", "edit" or "delete". The last two are about `selected`.
const sheet = ref(null);
const selected = ref(null);

const daysOf = (exercise) =>
    schemes.value
        .filter((scheme) => scheme.exercises.some(({ id }) => id === exercise.id))
        .map((scheme) => scheme.name)
        .join(", ");

const deleteMessage = computed(() => {
    const days = daysOf(selected.value);
    return days ? t("exercise.delete_message_days", { days }) : t("exercise.delete_message");
});

const load = async () => {
    exercises.value = (await loadExercises()) ?? exercises.value;
};

const open = (exercise) => {
    selected.value = exercise;
    sheet.value = "edit";
};

/** Runs one save at a time; the sheet stays open when it fails. */
const run = async (request) => {
    if (busy.value) return;
    busy.value = true;
    if (await request()) {
        sheet.value = null;
        await load();
    }
    busy.value = false;
};

const create = ({ name, weight }) => run(() => createExercise(name, weight));
const save = ({ name, weight }) => run(() => updateExercise(selected.value, name, weight));
const destroy = () => run(() => deleteExercise(selected.value.id));

onMounted(load);
</script>

<template>
    <div class="mx-auto w-full max-w-xl px-5 pt-6 pb-5">
        <h1 class="mb-5 text-[46px] leading-[0.95] font-extrabold">{{ $t("nav.exercises") }}</h1>

        <button type="button" class="btn btn-red mb-4" @click="sheet = 'create'">
            <Icon name="plus" /><span>{{ $t("exercise.create") }}</span>
        </button>

        <p v-if="exercises === null" class="py-6 text-steel">{{ $t("common.loading") }}</p>
        <p v-else-if="!exercises.length" class="py-6 text-center text-[19px] text-steel">{{ $t("scheme.empty") }}</p>
        <ul v-else class="flex flex-col gap-2">
            <li v-for="exercise in exercises" :key="exercise.id">
                <button
                    type="button"
                    class="flex min-h-16 w-full items-center gap-3 rounded-[14px] bg-panel py-2.5 pr-2.5 pl-3.5 text-left transition-transform active:scale-[0.98]"
                    @click="open(exercise)"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block text-xl leading-tight font-semibold wrap-anywhere">{{ exercise.name }}</span>
                        <span v-if="schemesLoaded" class="block text-base leading-tight wrap-anywhere text-dim">{{
                            daysOf(exercise) || $t("exercise.no_day")
                        }}</span>
                    </span>
                    <span class="text-xl font-bold whitespace-nowrap">{{ format(exercise.current_weight) }} kg</span>
                    <Icon name="forward" class="text-dim" />
                </button>
            </li>
        </ul>

        <Sheet v-if="sheet === 'create'" :title="$t('exercise.create')" @close="sheet = null">
            <ExerciseForm :submit-label="$t('common.save')" :busy="busy" @submit="create" />
        </Sheet>

        <Sheet v-if="sheet === 'edit'" :title="$t('exercise.edit', { name: selected.name })" @close="sheet = null">
            <ExerciseForm :exercise="selected" :submit-label="$t('common.save')" :busy="busy" @submit="save" />
            <button type="button" class="btn btn-line mt-2.5" :disabled="busy" @click="sheet = 'delete'">
                {{ $t("exercise.delete") }}
            </button>
        </Sheet>

        <ConfirmModal
            v-if="sheet === 'delete'"
            :title="$t('scheme.delete_title', { name: selected.name })"
            :message="deleteMessage"
            :confirm-label="$t('exercise.delete')"
            @confirm="destroy"
            @close="sheet = null"
        />
    </div>
</template>
