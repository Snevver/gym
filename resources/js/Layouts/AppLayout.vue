<script setup>
import Icon from "../Components/Common/Icon.vue";

// `tabs` is empty on the login, reset and error pages: they show no navigation.
defineProps({
    tabs: { type: Array, default: () => [] },
    active: { type: String, default: "" },
});

const emit = defineEmits(["navigate"]);
</script>

<template>
    <div class="flex min-h-dvh flex-col md:flex-col-reverse md:justify-end">
        <main class="mx-auto flex w-full max-w-6xl grow flex-col pt-[env(safe-area-inset-top)]">
            <slot />
        </main>

        <nav
            v-if="tabs.length"
            :aria-label="$t('nav.label')"
            class="sticky bottom-0 z-20 bg-pit pb-[env(safe-area-inset-bottom)] md:top-0 md:bottom-auto"
        >
            <div class="mx-auto flex max-w-6xl px-3 py-1.5 md:justify-end md:gap-2 md:px-8">
                <a
                    v-for="tab in tabs"
                    :key="tab.id"
                    :href="tab.href"
                    class="flex h-15 flex-1 flex-col items-center justify-center gap-0.5 rounded-xl text-[15px] font-semibold md:h-12 md:flex-none md:flex-row md:gap-2 md:px-5 md:text-[19px]"
                    :class="tab.id === active ? 'text-white' : 'text-dim'"
                    :aria-current="tab.id === active ? 'page' : undefined"
                    @click.exact.prevent="emit('navigate', tab.href)"
                >
                    <Icon :name="tab.icon" />
                    <span>{{ $t(tab.label) }}</span>
                </a>
            </div>
        </nav>
    </div>
</template>
