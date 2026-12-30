<script setup>
import { computed, ref } from "vue";
import AddExerciseSheet from "./AddExerciseSheet.vue";
import ConfirmModal from "../Common/ConfirmModal.vue";
import ExerciseCard from "./ExerciseCard.vue";
import Icon from "../Common/Icon.vue";
import LogButton from "./LogButton.vue";
import NameSheet from "./NameSheet.vue";
import Sheet from "../Common/Sheet.vue";
import { useGym } from "../../Composables/useGym";

const props = defineProps({ schemeId: { type: Number, required: true } });
const emit = defineEmits(["navigate"]);

const { schemes, schemesLoaded, setWeight, removeExercise, renameScheme, deleteScheme, moveScheme } = useGym();

const index = computed(() => schemes.value.findIndex((scheme) => scheme.id === props.schemeId));
const scheme = computed(() => schemes.value[index.value]);

// Which sheet is open: "menu", "rename", "delete" or "add".
const sheet = ref(null);

const rename = async (name) => {
    if (await renameScheme(props.schemeId, name)) sheet.value = null;
};

const destroy = async () => {
    if (await deleteScheme(props.schemeId)) emit("navigate", "/");
};
</script>

<template>
    <div v-if="scheme" class="flex grow flex-col">
        <header class="flex items-center gap-1.5 px-3 pt-4 pb-2.5 md:px-6">
            <a href="/" class="icon-btn" :aria-label="$t('common.back')" @click.exact.prevent="emit('navigate', '/')">
                <Icon name="back" />
            </a>
            <h1 class="min-w-0 flex-1 text-[40px] leading-none font-extrabold wrap-anywhere">{{ scheme.name }}</h1>
            <button type="button" class="icon-btn" :aria-label="$t('scheme.manage')" @click="sheet = 'menu'">
                <Icon name="more" />
            </button>
        </header>

        <div class="grid gap-2.5 px-4 pb-4 md:grid-cols-2 md:gap-4 md:px-8 lg:grid-cols-3">
            <ExerciseCard
                v-for="exercise in scheme.exercises"
                :key="exercise.id"
                :exercise="exercise"
                @weight="setWeight(exercise, $event)"
                @remove="removeExercise(scheme.id, exercise.id)"
            />
            <p v-if="!scheme.exercises.length" class="py-8 text-center text-[19px] text-steel">{{ $t("scheme.empty") }}</p>
            <button type="button" class="btn btn-line md:h-full" @click="sheet = 'add'">
                <Icon name="plus" /><span>{{ $t("exercise.add") }}</span>
            </button>
        </div>

        <div class="sticky bottom-0 mt-auto bg-pit px-4 pt-3 md:bg-floor pb-[max(1rem,env(safe-area-inset-bottom))] md:px-8">
            <LogButton class="md:mx-auto md:max-w-md" />
        </div>

        <AddExerciseSheet v-if="sheet === 'add'" :scheme="scheme" @close="sheet = null" />

        <Sheet v-if="sheet === 'menu'" :title="scheme.name" @close="sheet = null">
            <div class="flex flex-col gap-2.5">
                <button type="button" class="btn btn-line" @click="sheet = 'rename'">{{ $t("scheme.rename") }}</button>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" class="btn btn-line" :disabled="index === 0" @click="moveScheme(scheme.id, -1)">
                        <Icon name="up" />{{ $t("scheme.earlier") }}
                    </button>
                    <button type="button" class="btn btn-line" :disabled="index === schemes.length - 1" @click="moveScheme(scheme.id, 1)">
                        <Icon name="down" />{{ $t("scheme.later") }}
                    </button>
                </div>
                <p class="text-center text-steel" aria-live="polite">
                    {{ $t("scheme.position", { position: index + 1, count: schemes.length }) }}
                </p>
                <button type="button" class="btn btn-red" @click="sheet = 'delete'">{{ $t("scheme.delete") }}</button>
            </div>
        </Sheet>

        <NameSheet
            v-if="sheet === 'rename'"
            :title="$t('scheme.rename')"
            :initial="scheme.name"
            :submit-label="$t('common.save')"
            @submit="rename"
            @close="sheet = null"
        />

        <ConfirmModal
            v-if="sheet === 'delete'"
            :title="$t('scheme.delete_title', { name: scheme.name })"
            :message="$t('scheme.delete_message')"
            :confirm-label="$t('scheme.delete')"
            @confirm="destroy"
            @close="sheet = null"
        />
    </div>

    <div v-else class="px-5 py-10">
        <p class="mb-6 text-xl text-steel">{{ $t(schemesLoaded ? "scheme.missing" : "common.loading") }}</p>
        <a v-if="schemesLoaded" href="/" class="btn btn-white" @click.exact.prevent="emit('navigate', '/')">{{ $t("common.home") }}</a>
    </div>
</template>
