<script setup>
defineProps({ hub: { type: [String, Number], default: "" } });
</script>

<template>
    <svg aria-hidden="true" viewBox="0 0 400 400" class="block">
        <defs>
            <linearGradient id="plate-rubber" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#ee3a3c" />
                <stop offset="1" stop-color="#b3171d" />
            </linearGradient>
            <linearGradient id="plate-steel" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#f3f5f6" />
                <stop offset=".5" stop-color="#a9b0b6" />
                <stop offset="1" stop-color="#dfe3e6" />
            </linearGradient>
            <path id="plate-arc" d="M58 200a142 142 0 0 1 284 0" />
        </defs>
        <circle cx="200" cy="200" r="194" fill="#8f1016" />
        <circle cx="200" cy="200" r="190" fill="url(#plate-rubber)" />
        <circle cx="200" cy="200" r="174" fill="none" stroke="#8f1016" stroke-width="3" />
        <circle cx="200" cy="200" r="122" fill="#9c1218" />
        <circle cx="200" cy="200" r="118" fill="#c91f25" />
        <text fill="#fff" font-weight="800" font-size="31" letter-spacing="2">
            <textPath href="#plate-arc" startOffset="50%" text-anchor="middle">GYM LOG</textPath>
        </text>
        <circle cx="200" cy="200" r="96" fill="#7f868c" />
        <circle cx="200" cy="200" r="93" fill="url(#plate-steel)" />
        <circle cx="200" cy="200" r="82" fill="none" stroke="#8b9299" stroke-width="1.5" />
        <circle v-if="hub === ''" cx="200" cy="200" r="34" fill="#17191b" />
        <text
            v-else
            x="200"
            y="200"
            dy=".35em"
            text-anchor="middle"
            fill="#17191b"
            font-weight="800"
            :font-size="String(hub).length > 2 ? 72 : 88"
        >
            {{ hub }}
        </text>
    </svg>
</template>
