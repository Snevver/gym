<script setup>
    import { ref } from "vue";
    import axios from "axios";
    import { useI18n } from "vue-i18n";
    import AuthShell from "../Components/Common/AuthShell.vue";

    const { t } = useI18n();

    const props = defineProps({
        token: {
            type: String,
            required: true,
        },
        email: {
            type: String,
            required: true,
        },
    });

    const password = ref("");
    const passwordConfirmation = ref("");
    const error = ref("");
    const success = ref("");
    const isLoading = ref(false);

    const handleReset = async () => {
        isLoading.value = true;
        error.value = "";
        success.value = "";

        try {
            const response = await axios.post("/inchecken/reset-password", {
                token: props.token,
                email: props.email,
                password: password.value,
                password_confirmation: passwordConfirmation.value,
            });

            success.value = t("auth.updated");

            setTimeout(() => {
                window.location.href = response.data.redirect || "/";
            }, 900);
        } catch (err) {
            const errors = err.response?.data?.errors ?? {};
            error.value = t(
                errors.token ? "auth.link_expired" : errors.password ? "auth.password_rules" : err.response?.status === 429 ? "auth.too_many" : "auth.failed",
            );
        } finally {
            isLoading.value = false;
        }
    };
</script>

<template>
    <AuthShell :title="$t('auth.new_password_title')">
        <form class="flex flex-col gap-2.5" @submit.prevent="handleReset">
            <label class="label mb-0" for="email">{{ $t("auth.email") }}</label>
            <input id="email" :value="email" class="field text-dim" type="email" autocomplete="username" readonly />
            <label class="label mt-2 mb-0" for="password">{{ $t("auth.new_password") }}</label>
            <input id="password" v-model="password" class="field" type="password" autocomplete="new-password" minlength="8" required />
            <label class="label mt-2 mb-0" for="password-confirm">{{ $t("auth.repeat_password") }}</label>
            <input id="password-confirm" v-model="passwordConfirmation" class="field" type="password" autocomplete="new-password" minlength="8" required />
            <p v-if="error" role="alert" class="text-[17px] font-semibold text-[#ff8d8f]">{{ error }}</p>
            <p v-if="success" role="status" class="text-[17px] font-semibold text-[#7fdca0]">{{ success }}</p>
            <button type="submit" class="btn btn-red mt-2" :disabled="isLoading">{{ $t("auth.save_password") }}</button>
            <a href="/inchecken" class="btn btn-line">{{ $t("auth.back_to_login") }}</a>
        </form>
    </AuthShell>
</template>
