<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import AppLayout from "../Layouts/AppLayout.vue";
import AccountPanel from "../Components/GymLog/AccountPanel.vue";
import ExerciseDetail from "../Components/GymLog/ExerciseDetail.vue";
import ExerciseList from "../Components/GymLog/ExerciseList.vue";
import GymCalendar from "../Components/GymLog/GymCalendar.vue";
import GymHome from "../Components/GymLog/GymHome.vue";
import NameSheet from "../Components/GymLog/NameSheet.vue";
import TrainingDay from "../Components/GymLog/TrainingDay.vue";
import WeightTracker from "../Components/GymLog/WeightTracker.vue";
import { useGym } from "../Composables/useGym";

const { errorKey, loadSchemes, createScheme, refreshToday } = useGym();

const TABS = [
    { id: "home", href: "/", icon: "train", label: "nav.train" },
    { id: "exercises", href: "/exercises", icon: "list", label: "nav.exercises" },
    { id: "calendar", href: "/calendar", icon: "calendar", label: "nav.calendar" },
    { id: "account", href: "/account", icon: "account", label: "nav.account" },
];

// The path decides what is shown, so deep links and the back button both work.
const path = ref(window.location.pathname);
const schemeId = computed(() => Number(path.value.match(/^\/scheme\/(\d+)/)?.[1] ?? 0) || null);
const exerciseId = computed(() => Number(path.value.match(/^\/exercises\/(\d+)/)?.[1] ?? 0) || null);
const section = computed(() => {
    if (exerciseId.value) return "exercises";
    if (schemeId.value) return "scheme";
    return { "/exercises": "exercises", "/calendar": "calendar", "/account": "account", "/account/weight": "account" }[path.value] ?? "home";
});

const navigate = (href) => {
    if (href !== path.value) window.history.pushState({}, "", href);
    path.value = href;
    window.scrollTo(0, 0);
};

const addingScheme = ref(false);
const addScheme = async (name) => {
    const scheme = await createScheme(name);
    if (!scheme) return;
    addingScheme.value = false;
    navigate(`/scheme/${scheme.id}`);
};

const onPopState = () => {
    path.value = window.location.pathname;
};
const onVisible = () => {
    if (document.visibilityState === "visible") refreshToday();
};

onMounted(() => {
    loadSchemes();
    refreshToday();
    window.addEventListener("popstate", onPopState);
    document.addEventListener("visibilitychange", onVisible);
});
onBeforeUnmount(() => {
    window.removeEventListener("popstate", onPopState);
    document.removeEventListener("visibilitychange", onVisible);
});
</script>

<template>
    <AppLayout :tabs="section === 'scheme' ? [] : TABS" :active="section" @navigate="navigate">
        <TrainingDay v-if="schemeId" :key="schemeId" :scheme-id="schemeId" @navigate="navigate" />
        <ExerciseDetail v-else-if="exerciseId" :key="exerciseId" :exercise-id="exerciseId" @navigate="navigate" />
        <ExerciseList v-else-if="section === 'exercises'" @navigate="navigate" />
        <GymCalendar v-else-if="section === 'calendar'" />
        <WeightTracker v-else-if="path === '/account/weight'" @navigate="navigate" />
        <AccountPanel v-else-if="section === 'account'" @navigate="navigate" />
        <GymHome v-else @navigate="navigate" @add-scheme="addingScheme = true" />

        <NameSheet
            v-if="addingScheme"
            :title="$t('scheme.new')"
            :submit-label="$t('scheme.create')"
            @submit="addScheme"
            @close="addingScheme = false"
        />

        <p
            v-if="errorKey"
            role="alert"
            popover="manual"
            :ref="(el) => el?.isConnected && !el.matches(':popover-open') && el.showPopover()"
            class="fixed inset-x-4 top-4 bottom-auto m-auto max-w-md rounded-[14px] border-0 bg-white px-4 py-3 text-center text-[19px] font-semibold text-floor"
        >
            {{ $t(`errors.${errorKey}`) }}
        </p>
    </AppLayout>
</template>
