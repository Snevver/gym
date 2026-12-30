<script setup>
import Icon from "../Common/Icon.vue";
import { useGym } from "../../Composables/useGym";

const { today, todayLogged, toggleDay, toggling, loadedMonths } = useGym();
</script>

<template>
    <button
        type="button"
        class="btn"
        :class="todayLogged ? 'bg-raised text-white' : 'btn-red'"
        :aria-pressed="todayLogged"
        :disabled="toggling.has(today) || !loadedMonths.has(today.slice(0, 7))"
        @click="toggleDay(today)"
    >
        <Icon name="check" />
        <span>{{ $t(todayLogged ? "log.done" : "log.today") }}</span>
    </button>
</template>
