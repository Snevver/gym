<script setup>
import axios from "axios";
import LanguageSwitcher from "../Common/LanguageSwitcher.vue";

const logout = async () => {
    try {
        await axios.post("/logout");
    } finally {
        window.location.href = "/inchecken";
    }
};
</script>

<template>
    <div class="mx-auto w-full max-w-xl px-5 pt-6 pb-5">
        <h1 class="mb-7 text-[46px] leading-[0.95] font-extrabold">{{ $t("nav.account") }}</h1>
        <h2 class="label">{{ $t("account.language") }}</h2>
        <LanguageSwitcher />
        <button type="button" class="btn btn-line mt-8" @click="logout">{{ $t("account.logout") }}</button>
    </div>
</template>
