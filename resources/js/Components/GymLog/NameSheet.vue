<script setup>
import { ref } from "vue";
import Sheet from "../Common/Sheet.vue";

const props = defineProps({
    title: { type: String, required: true },
    submitLabel: { type: String, required: true },
    initial: { type: String, default: "" },
});
const emit = defineEmits(["submit", "close"]);

const name = ref(props.initial);

const submit = () => {
    if (name.value.trim()) emit("submit", name.value.trim());
};
</script>

<template>
    <Sheet :title="title" @close="emit('close')">
        <form @submit.prevent="submit">
            <label class="label" for="scheme-name">{{ $t("scheme.name") }}</label>
            <input
                id="scheme-name"
                v-model="name"
                data-autofocus
                class="field"
                maxlength="255"
                autocomplete="off"
                :placeholder="$t('scheme.name_example')"
            />
            <button type="submit" class="btn btn-white mt-2.5" :disabled="!name.trim()">{{ submitLabel }}</button>
        </form>
    </Sheet>
</template>
