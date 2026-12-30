<script setup>
import { ref } from "vue";
import axios from "axios";
import { useI18n } from "vue-i18n";
import Sheet from "../Common/Sheet.vue";

const emit = defineEmits(["close"]);
const { t, locale } = useI18n();

const email = ref("");
const error = ref("");
const sentTo = ref("");
const sending = ref(false);

const submit = async () => {
    sending.value = true;
    error.value = "";
    sentTo.value = "";
    try {
        const address = email.value.trim();
        await axios.post("/api/invites", { email: address, locale: locale.value });
        sentTo.value = address;
        email.value = "";
    } catch (err) {
        const status = err.response?.status;
        error.value = t(status === 422 ? "invite.exists" : status === 429 ? "auth.too_many" : "invite.failed");
    } finally {
        sending.value = false;
    }
};
</script>

<template>
    <Sheet :title="$t('invite.title')" @close="emit('close')">
        <form @submit.prevent="submit">
            <p class="mb-4 text-steel">{{ $t("invite.explain") }}</p>
            <label class="label" for="invite-email">{{ $t("auth.email") }}</label>
            <input id="invite-email" v-model="email" data-autofocus class="field" type="email" maxlength="255" autocomplete="off" required />
            <p v-if="error" role="alert" class="mt-2.5 text-[17px] font-semibold text-[#ff8d8f]">{{ error }}</p>
            <p v-if="sentTo" role="status" class="mt-2.5 text-[17px] font-semibold wrap-anywhere text-[#7fdca0]">
                {{ $t("invite.sent", { email: sentTo }) }}
            </p>
            <button type="submit" class="btn btn-white mt-2.5" :disabled="sending || !email.trim()">{{ $t("invite.send") }}</button>
        </form>
    </Sheet>
</template>
