<script setup>
import AuthShell from "../Components/Common/AuthShell.vue";
</script>

<template>
    <AuthShell hub="404" :title="$t('not_found.title')">
        <p class="mb-6 text-[19px] text-steel">{{ $t("not_found.message") }}</p>
        <a href="/" class="btn btn-white">{{ $t("common.home") }}</a>
    </AuthShell>
</template>
