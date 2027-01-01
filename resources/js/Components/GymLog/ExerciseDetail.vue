<script setup>
import { computed, onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import ConfirmModal from "../Common/ConfirmModal.vue";
import ExerciseForm from "./ExerciseForm.vue";
import Icon from "../Common/Icon.vue";
import ProgressChart from "./ProgressChart.vue";
import { useGym } from "../../Composables/useGym";
import { useWeight } from "../../Composables/useWeight";

const props = defineProps({ exerciseId: { type: Number, required: true } });
const emit = defineEmits(["navigate"]);

const { t } = useI18n();
const { daysOf, loadExercise, updateExercise, deleteExercise } = useGym();
const { format, unit } = useWeight();

const exercise = ref(null);
const loading = ref(true);
const busy = ref(false);
const deleting = ref(false);

const points = computed(() => exercise.value.months.map(({ month, weight }) => ({ date: `${month}-01`, weight })));
const days = computed(() => daysOf(props.exerciseId));
const deleteMessage = computed(() =>
    days.value ? t("exercise.delete_message_days", { days: days.value }) : t("exercise.delete_message"),
);

const load = async () => {
    exercise.value = (await loadExercise(props.exerciseId)) ?? exercise.value;
    loading.value = false;
};

const save = async (values) => {
    if (busy.value) return;
    busy.value = true;
    if (await updateExercise(exercise.value, values)) await load();
    busy.value = false;
};

const destroy = async () => {
    if (busy.value) return;
    busy.value = true;
    if (await deleteExercise(props.exerciseId)) emit("navigate", "/exercises");
    busy.value = false;
};

onMounted(load);
</script>

<template>
    <div class="mx-auto w-full max-w-xl pb-6">
        <header class="flex items-center gap-1.5 px-3 pt-4 pb-2.5">
            <a href="/exercises" class="icon-btn" :aria-label="$t('common.back')" @click.exact.prevent="emit('navigate', '/exercises')">
                <Icon name="back" />
            </a>
            <h1 class="min-w-0 flex-1 text-[34px] leading-none font-extrabold wrap-anywhere">{{ exercise?.name }}</h1>
        </header>

        <div v-if="exercise" class="flex flex-col gap-6 px-4">
            <section class="rounded-[14px] bg-panel p-3.5">
                <p class="text-[56px] leading-none font-extrabold whitespace-nowrap">
                    {{ format(exercise.current_weight) }}<span class="pl-1.5 text-[19px] font-semibold text-dim">{{ unit(exercise) }}</span>
                </p>
                <p class="mt-1 mb-4 text-dim wrap-anywhere">{{ days || $t("exercise.no_day") }}</p>
                <ProgressChart v-if="exercise.months.length" :points="points" :unit="unit(exercise)" :title="$t('exercise.progress')" />
                <p v-if="exercise.months.length < 2" class="mt-3 text-steel">
                    {{ $t(exercise.months.length ? "exercise.progress_start" : "exercise.progress_empty") }}
                </p>
            </section>

            <section>
                <ExerciseForm :exercise="exercise" :submit-label="$t('common.save')" :busy="busy" @submit="save" />
                <button type="button" class="btn btn-line mt-2.5" :disabled="busy" @click="deleting = true">{{ $t("exercise.delete") }}</button>
            </section>
        </div>

        <p v-else class="px-5 py-6 text-xl text-steel">{{ $t(loading ? "common.loading" : "exercise.missing") }}</p>

        <ConfirmModal
            v-if="deleting"
            :title="$t('scheme.delete_title', { name: exercise.name })"
            :message="deleteMessage"
            :confirm-label="$t('exercise.delete')"
            @confirm="destroy"
            @close="deleting = false"
        />
    </div>
</template>
