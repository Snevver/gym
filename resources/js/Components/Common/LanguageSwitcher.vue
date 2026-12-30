<script setup>
import { useI18n } from "vue-i18n";

const { locale } = useI18n();
const languages = [
    { id: "en", label: "English" },
    { id: "nl", label: "Nederlands" },
];

const setLocale = (id) => {
    locale.value = id;
    localStorage.setItem("locale", id);
};
</script>

<template>
    <div class="grid grid-cols-2 gap-1 rounded-[14px] bg-panel p-1">
        <button
            v-for="language in languages"
            :key="language.id"
            type="button"
            class="h-12 rounded-[10px] text-[19px] font-semibold"
            :class="locale === language.id ? 'bg-white text-floor' : 'text-steel'"
            :aria-pressed="locale === language.id"
            :lang="language.id"
            @click="setLocale(language.id)"
        >
            {{ language.label }}
        </button>
    </div>
</template>
