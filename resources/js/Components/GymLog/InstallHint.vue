<script setup>
// iPhones have no install button for websites, so explain the steps. Hidden once installed.
// An iPad calls itself a Mac, but has a touch screen.
const isApple =
    /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);
const isInstalled = navigator.standalone === true || window.matchMedia("(display-mode: standalone)").matches;
</script>

<template>
    <section v-if="isApple && !isInstalled" class="mt-8 flex gap-4 rounded-[14px] bg-panel p-4">
        <img :src="'/images/plate-icon-180.png'" alt="" class="size-15 shrink-0 rounded-[14px]" />
        <div>
            <h2 class="text-[22px] leading-none font-extrabold">{{ $t("install.title") }}</h2>
            <ol class="mt-2.5 list-decimal space-y-1 pl-5 text-steel">
                <li>{{ $t("install.share") }}</li>
                <li>{{ $t("install.add") }}</li>
                <li>{{ $t("install.confirm") }}</li>
            </ol>
        </div>
    </section>
</template>
