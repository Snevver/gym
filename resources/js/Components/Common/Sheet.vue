<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, useId } from "vue";
import Icon from "./Icon.vue";

// Mount with v-if. Slides up from the bottom on a phone, sits centred on a wide screen.
defineProps({ title: { type: String, required: true } });
const emit = defineEmits(["close"]);

const id = useId();
const dialog = ref(null);

onMounted(() => {
    dialog.value.showModal();
    document.documentElement.style.overflow = "hidden";
    // showModal focuses the close button; prefer a field that asks for focus.
    nextTick(() => dialog.value?.querySelector("[data-autofocus]")?.focus());
});
onBeforeUnmount(() => {
    document.documentElement.style.overflow = "";
    dialog.value?.close();
});
</script>

<template>
    <Teleport to="body">
        <dialog
            ref="dialog"
            :aria-labelledby="id"
            class="sheet"
            @cancel.prevent="emit('close')"
            @click.self="emit('close')"
        >
            <div class="p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))]">
                <div class="mb-4 flex items-start gap-3">
                    <h2 :id="id" class="min-w-0 flex-1 pt-2 text-[28px] leading-none font-extrabold wrap-anywhere">
                        {{ title }}
                    </h2>
                    <button type="button" class="icon-btn -mr-2" :aria-label="$t('common.close')" @click="emit('close')">
                        <Icon name="close" />
                    </button>
                </div>
                <slot />
            </div>
        </dialog>
    </Teleport>
</template>

<style scoped>
.sheet {
    width: 100%;
    max-width: 32rem;
    max-height: 88dvh;
    margin: auto auto 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    border: 0;
    border-radius: 22px 22px 0 0;
    background: #1d2022;
    color: #fff;
    animation: rise 0.2s ease-out;
}

.sheet::backdrop {
    background: rgb(0 0 0 / 0.65);
}

@media (min-width: 640px) {
    .sheet {
        margin: auto;
        border-radius: 22px;
    }
}

@keyframes rise {
    from {
        transform: translateY(40px);
        opacity: 0;
    }
}
</style>
