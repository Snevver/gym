<script setup>
import { computed } from "vue";

// Draws a weight as plates on a bar, in competition colours. Decoration only:
// the number next to it is what counts.
const props = defineProps({ weight: { type: Number, required: true } });

const PLATES = [
    { kg: 25, color: "#d8262c", height: 76, width: 15 },
    { kg: 20, color: "#2563d9", height: 76, width: 13 },
    { kg: 15, color: "#f0b400", height: 67, width: 12 },
    { kg: 10, color: "#1f9d4d", height: 58, width: 11 },
    { kg: 5, color: "#f1f1ee", height: 44, width: 9 },
    { kg: 2.5, color: "#d8262c", height: 34, width: 7 },
    { kg: 1.25, color: "#9aa0a6", height: 28, width: 6 },
];
const MAX_PLATES = 20;

const plates = computed(() => {
    const loaded = [];
    let rest = props.weight;
    for (const plate of PLATES) {
        while (rest >= plate.kg - 0.001 && loaded.length < MAX_PLATES) {
            loaded.push(plate);
            rest -= plate.kg;
        }
    }
    return loaded;
});
</script>

<template>
    <div aria-hidden="true" class="relative flex h-20 min-w-0 flex-1 items-center gap-px overflow-hidden pl-4">
        <span class="absolute inset-x-0 top-[35px] h-2.5 rounded-xs bg-linear-to-b from-[#eef1f3] to-[#8c949b]"></span>
        <span class="absolute top-[26px] left-[7px] h-7 w-2 rounded-xs bg-linear-to-b from-[#eef1f3] to-[#7d858c]"></span>
        <TransitionGroup name="plate">
            <span
                v-for="(plate, index) in plates"
                :key="`${index}-${plate.kg}`"
                class="relative min-w-0.5 rounded-[3px]"
                :style="{
                    flex: `0 1 ${plate.width}px`,
                    height: `${plate.height}px`,
                    background: plate.color,
                    boxShadow: 'inset 2px 0 0 rgb(255 255 255 / .28), inset -3px 0 0 rgb(0 0 0 / .28)',
                }"
            ></span>
        </TransitionGroup>
    </div>
</template>

<style scoped>
.plate-enter-active {
    transition:
        transform 0.2s ease-out,
        opacity 0.2s;
}

.plate-enter-from {
    transform: translateX(28px);
    opacity: 0;
}
</style>
