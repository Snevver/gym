<script setup>
import AppLayout from "../../Layouts/AppLayout.vue";
import BumperPlate from "./BumperPlate.vue";

defineProps({
    title: { type: String, required: true },
    hub: { type: String, default: "" },
});
</script>

<template>
    <AppLayout>
        <div class="flex grow flex-col overflow-hidden md:items-center md:justify-center md:py-10">
            <div class="relative h-[clamp(200px,42dvh,340px)] w-full md:max-w-md">
                <BumperPlate :hub="hub" class="absolute bottom-6 left-1/2 w-[max(430px,112vw)] -translate-x-1/2 md:w-[430px]" />
            </div>
            <div class="mx-auto w-full max-w-md px-5 pb-8">
                <h1 class="mb-5 text-[46px] leading-[0.95] font-extrabold">{{ title }}</h1>
                <slot />
            </div>
        </div>
    </AppLayout>
</template>
