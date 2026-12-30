<script setup>
import Sheet from "./Sheet.vue";

defineProps({
    title: { type: String, required: true },
    message: { type: String, required: true },
    confirmLabel: { type: String, required: true },
});

const emit = defineEmits(["close", "confirm"]);
</script>

<template>
    <Sheet :title="title" @close="emit('close')">
        <p class="mb-6 text-[19px] text-steel">{{ message }}</p>
        <div class="flex flex-col gap-2.5">
            <button type="button" class="btn btn-red" @click="emit('confirm')">{{ confirmLabel }}</button>
            <button type="button" class="btn btn-line" @click="emit('close')">{{ $t("common.cancel") }}</button>
        </div>
    </Sheet>
</template>
