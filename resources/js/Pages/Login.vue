<script setup>
    import { ref } from "vue";
    import axios from "axios";
    import { useI18n } from "vue-i18n";
    import AuthShell from "../Components/Common/AuthShell.vue";

    const { t } = useI18n();

    const email = ref("");
    const emailField = ref(null);
    const password = ref("");
    const error = ref("");
    const resetMessage = ref("");
    const isLoading = ref(false);
    const isResetting = ref(false);

    const handleLogin = async () => {
        isLoading.value = true;
        error.value = "";
        try {
            const response = await axios.post("/login", {
                email: email.value.trim(),
                password: password.value,
            });
            window.location.href = response.data.redirect || "/";
        } catch (err) {
            error.value =
                t(err.response?.status === 422 ? "auth.wrong_login" : err.response?.status === 429 ? "auth.too_many" : "auth.failed");
        } finally {
            isLoading.value = false;
        }
    };

    const handlePasswordResetRequest = async () => {
        // Only the email address is needed here, so check just that field.
        if (!emailField.value.reportValidity()) return;
        isResetting.value = true;
        error.value = "";
        resetMessage.value = "";

        try {
            await axios.post("/inchecken/reset-password/request", { email: email.value.trim() });

            resetMessage.value = t("auth.reset_sent");
        } catch (err) {
            error.value =
                t(err.response?.status === 429 ? "auth.too_many" : "auth.failed");
        } finally {
            isResetting.value = false;
        }
    };
</script>

<template>
    <AuthShell :title="$t('auth.login_title')">
        <form class="flex flex-col gap-2.5" @submit.prevent="handleLogin">
            <label class="label mb-0" for="email">{{ $t("auth.email") }}</label>
            <input id="email" ref="emailField" v-model="email" class="field" type="email" autocomplete="username" required />
            <label class="label mt-2 mb-0" for="password">{{ $t("auth.password") }}</label>
            <input id="password" v-model="password" class="field" type="password" autocomplete="current-password" required />
            <p v-if="error" role="alert" class="text-[17px] font-semibold text-[#ff8d8f]">{{ error }}</p>
            <p v-if="resetMessage" role="status" class="text-[17px] font-semibold text-[#7fdca0]">{{ resetMessage }}</p>
            <button type="submit" class="btn btn-red" :disabled="isLoading">{{ $t("auth.login") }}</button>
            <button type="button" class="btn btn-line" :disabled="isResetting" @click="handlePasswordResetRequest">
                {{ $t("auth.forgot") }}
            </button>
        </form>
    </AuthShell>
</template>
