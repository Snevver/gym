<script setup>
import { inject, ref } from "vue";
import axios from "axios";
import Icon from "../Common/Icon.vue";
import LanguageSwitcher from "../Common/LanguageSwitcher.vue";
import InviteSheet from "./InviteSheet.vue";
import InstallHint from "./InstallHint.vue";

const emit = defineEmits(["navigate"]);

const user = inject("user");
const inviting = ref(false);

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
        <h1 class="text-[46px] leading-[0.95] font-extrabold">{{ $t("nav.account") }}</h1>
        <p class="mt-1.5 mb-7 wrap-anywhere text-dim">{{ user.email }}</p>
        <a href="/account/weight" class="btn btn-white" @click.exact.prevent="emit('navigate', '/account/weight')">
            {{ $t("body.tracker") }}
            <Icon name="forward" />
        </a>
        <h2 class="label mt-8">{{ $t("account.language") }}</h2>
        <LanguageSwitcher />
        <InstallHint />
        <button v-if="user.canInvite" type="button" class="btn btn-red mt-8" @click="inviting = true">
            <Icon name="plus" />
            {{ $t("invite.title") }}
        </button>
        <button type="button" class="btn btn-line" :class="user.canInvite ? 'mt-2.5' : 'mt-8'" @click="logout">{{ $t("account.logout") }}</button>
        <InviteSheet v-if="inviting" @close="inviting = false" />
    </div>
</template>
