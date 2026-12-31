<script setup>
import { computed, ref } from "vue";
import BarLoad from "./BarLoad.vue";
import Icon from "../Common/Icon.vue";
import Sheet from "../Common/Sheet.vue";
import { useWeight } from "../../Composables/useWeight";

const props = defineProps({ exercise: { type: Object, required: true } });
const emit = defineEmits(["weight", "remove"]);

const STEPS = [-5, -2.5, 2.5, 5];

const { format, parse } = useWeight();
const weight = computed(() => Number(props.exercise.current_weight ?? 0));

const editing = ref(false);
const typed = ref("");

const open = () => {
    typed.value = format(weight.value);
    editing.value = true;
};

const save = () => {
    const value = parse(typed.value);
    if (value === null) return;
    emit("weight", value);
    editing.value = false;
};

const remove = () => {
    editing.value = false;
    emit("remove");
};
</script>

<template>
    <article class="rounded-[14px] bg-panel p-3.5 pt-1.5">
        <div class="flex items-center">
            <h2 class="min-w-0 flex-1 text-xl leading-tight font-semibold wrap-anywhere">{{ exercise.name }}</h2>
            <button type="button" class="icon-btn -mr-3" :aria-label="$t('exercise.edit', { name: exercise.name })" @click="open">
                <Icon name="more" />
            </button>
        </div>

        <div class="-mt-1.5 flex items-center gap-3">
            <button
                type="button"
                class="min-w-34 shrink-0 text-left text-[56px] leading-none font-extrabold whitespace-nowrap"
                :aria-label="$t('exercise.type_weight', { weight: format(weight) })"
                @click="open"
            >
                {{ format(weight) }}<span class="inline-block pl-1 text-[19px] leading-none font-semibold text-dim"
                    >kg<span v-if="exercise.per_hand" class="block text-base leading-none">{{ $t("exercise.per_hand_short") }}</span></span
                >
            </button>
            <BarLoad :weight="weight" />
        </div>

        <div class="mt-1 grid grid-cols-4 gap-2">
            <button
                v-for="step in STEPS"
                :key="step"
                type="button"
                class="h-12 rounded-[10px] text-xl font-bold transition-transform active:scale-95"
                :class="step > 0 ? 'bg-white text-floor' : 'bg-raised'"
                :disabled="step < 0 && weight === 0"
                @click="emit('weight', weight + step)"
            >
                {{ step > 0 ? "+" : "−" }}{{ format(Math.abs(step)) }}
            </button>
        </div>

        <Sheet v-if="editing" :title="exercise.name" @close="editing = false">
            <form @submit.prevent="save">
                <label class="label" :for="`weight-${exercise.id}`">{{ $t("exercise.weight") }}</label>
                <input
                    :id="`weight-${exercise.id}`"
                    v-model="typed"
                    data-autofocus
                    class="field"
                    type="text"
                    inputmode="decimal"
                    autocomplete="off"
                    @focus="$event.target.select()"
                />
                <button type="submit" class="btn btn-white mt-2.5" :disabled="parse(typed) === null">
                    {{ $t("common.save") }}
                </button>
            </form>
            <button type="button" class="btn btn-line mt-2.5" @click="remove">{{ $t("exercise.remove") }}</button>
        </Sheet>
    </article>
</template>
