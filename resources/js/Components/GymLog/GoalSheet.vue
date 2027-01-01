<script setup>
import { ref } from "vue";
import Sheet from "../Common/Sheet.vue";
import { useWeight } from "../../Composables/useWeight";

const props = defineProps({
    goal: { type: Number, default: null },
    busy: { type: Boolean, default: false },
});
// `submit` carries the goal in kg, or null to remove it.
const emit = defineEmits(["submit", "close"]);

const { format, parse } = useWeight();
const typed = ref(props.goal === null ? "" : format(props.goal));

// 0 is refused by the server, so a typo shows an error instead of removing the goal.
const submit = () => emit("submit", parse(typed.value) ?? 0);
</script>

<template>
    <Sheet :title="$t('body.goal')" @close="emit('close')">
        <form @submit.prevent="submit">
            <label class="label" for="goal-weight">{{ $t("body.goal_weight") }}</label>
            <input id="goal-weight" v-model="typed" data-autofocus type="text" inputmode="decimal" autocomplete="off" required class="field" />
            <button type="submit" class="btn btn-white mt-2.5" :disabled="busy">{{ $t("common.save") }}</button>
            <button v-if="goal !== null" type="button" class="btn btn-line mt-2.5" :disabled="busy" @click="emit('submit', null)">
                {{ $t("body.goal_remove") }}
            </button>
        </form>
    </Sheet>
</template>
