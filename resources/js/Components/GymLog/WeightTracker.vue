<script setup>
import BodyWeight from "./BodyWeight.vue";
import Icon from "../Common/Icon.vue";
import ProgressPhotos from "./ProgressPhotos.vue";

const emit = defineEmits(["navigate"]);
</script>

<template>
    <div class="mx-auto w-full max-w-xl pb-6">
        <header class="flex items-center gap-1.5 px-3 pt-4 pb-2.5">
            <a href="/account" class="icon-btn" :aria-label="$t('common.back')" @click.exact.prevent="emit('navigate', '/account')">
                <Icon name="back" />
            </a>
            <h1 class="min-w-0 flex-1 text-[34px] leading-none font-extrabold">{{ $t("body.tracker") }}</h1>
        </header>
        <div class="px-4">
            <BodyWeight />
            <ProgressPhotos />
        </div>
    </div>
</template>
