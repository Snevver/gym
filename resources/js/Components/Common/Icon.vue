<script setup>
defineProps({ name: { type: String, required: true } });

const paths = {
    train: "M3 12h2M19 12h2M5 8v8M8 6v12M16 6v12M19 8v8M8 12h8",
    calendar: "M4 10h16M8 3v4M16 3v4M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z",
    list: "M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01",
    account: "M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.5-6 8-6s8 2 8 6",
    back: "M15 5l-7 7 7 7",
    forward: "M9 5l7 7-7 7",
    up: "M5 15l7-7 7 7",
    down: "M5 9l7 7 7-7",
    plus: "M12 5v14M5 12h14",
    check: "M5 12.5l4.5 4.5L19 7",
    more: "M5 12h.01M12 12h.01M19 12h.01",
    close: "M6 6l12 12M18 6L6 18",
};
</script>

<template>
    <svg
        aria-hidden="true"
        class="size-6 shrink-0"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="name === 'more' ? 3 : 2"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path :d="paths[name]" />
    </svg>
</template>
