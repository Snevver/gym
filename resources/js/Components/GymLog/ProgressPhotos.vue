<script setup>
import { computed, onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import ConfirmModal from "../Common/ConfirmModal.vue";
import Icon from "../Common/Icon.vue";
import Sheet from "../Common/Sheet.vue";
import { useGym } from "../../Composables/useGym";

const { t } = useI18n();
const { today, loadProgressPhotos, saveProgressPhoto, deleteProgressPhoto } = useGym();

const photos = ref(null);
// Hidden until asked for: this page is also opened in the gym, to fill in a weight.
const shown = ref(false);
const busy = ref(false);
const input = ref(null);
const opened = ref(null);
const deleting = ref(false);

const hasThisMonth = computed(() => photos.value?.some(({ date }) => date.slice(0, 7) === today.value.slice(0, 7)));
const pair = computed(() => (photos.value.length > 1 ? [photos.value[0], photos.value.at(-1)] : photos.value));

const src = (photo) => `/api/progress-photos/${photo.id}`;
const month = ({ date }) => `${t(`months.${Number(date.slice(5, 7)) - 1}`)} ${date.slice(0, 4)}`;

const save = async (event) => {
    const file = event.target.files[0];
    // Lets the same file be picked again after a failed upload
    event.target.value = "";
    if (!file || busy.value) return;
    busy.value = true;
    const saved = await saveProgressPhoto(file);
    if (saved) {
        photos.value = saved;
        shown.value = true;
    }
    busy.value = false;
};

const destroy = async () => {
    if (busy.value) return;
    busy.value = true;
    const left = await deleteProgressPhoto(opened.value.id);
    if (left) {
        photos.value = left;
        opened.value = null;
    }
    deleting.value = false;
    busy.value = false;
};

onMounted(async () => {
    const loaded = await loadProgressPhotos();
    photos.value ??= loaded;
});
</script>

<template>
    <section class="mt-4 rounded-[14px] bg-panel p-3.5">
        <h2 class="text-[22px] leading-none font-extrabold">{{ $t("photos.title") }}</h2>
        <p class="mt-3 text-steel">{{ $t("photos.explain") }}</p>

        <template v-if="photos?.length">
            <template v-if="shown">
                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <button v-for="photo in pair" :key="photo.id" type="button" class="text-left" @click="opened = photo">
                        <img :src="src(photo)" :alt="$t('photos.alt', { month: month(photo) })" class="aspect-3/4 w-full rounded-[10px] bg-pit object-cover" />
                        <span class="mt-1.5 block font-semibold">{{ month(photo) }}</span>
                    </button>
                </div>
                <template v-if="photos.length > 2">
                    <h3 class="label mt-4">{{ $t("photos.all") }}</h3>
                    <ul class="-mx-3.5 flex gap-2.5 overflow-x-auto px-3.5 pb-1">
                        <li v-for="photo in photos" :key="photo.id" class="w-24 shrink-0">
                            <button type="button" class="w-full text-left" @click="opened = photo">
                                <img :src="src(photo)" :alt="$t('photos.alt', { month: month(photo) })" loading="lazy" class="aspect-3/4 w-full rounded-[10px] bg-pit object-cover" />
                                <span class="mt-1 block text-[15px] leading-tight text-steel">{{ month(photo) }}</span>
                            </button>
                        </li>
                    </ul>
                </template>
            </template>
            <button type="button" class="btn btn-line mt-4" :aria-expanded="shown" @click="shown = !shown">
                {{ shown ? $t("photos.hide") : $t("photos.show", photos.length) }}
            </button>
        </template>

        <template v-if="photos">
            <!-- Naming the formats makes an iPhone hand over its HEIC photos as JPEG -->
            <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="save" />
            <button type="button" class="btn mt-2.5" :class="hasThisMonth ? 'btn-line' : 'btn-white'" :disabled="busy" @click="input.click()">
                <Icon v-if="!hasThisMonth && !busy" name="plus" />
                {{ $t(busy ? "photos.saving" : hasThisMonth ? "photos.replace" : "photos.add") }}
            </button>
        </template>

        <Sheet v-if="opened && !deleting" :title="month(opened)" @close="opened = null">
            <img :src="src(opened)" :alt="$t('photos.alt', { month: month(opened) })" class="mx-auto max-h-[62dvh] rounded-[10px]" />
            <button type="button" class="btn btn-line mt-4" @click="deleting = true">{{ $t("photos.delete") }}</button>
        </Sheet>
        <ConfirmModal
            v-if="opened && deleting"
            :title="$t('photos.delete_title', { month: month(opened) })"
            :message="$t('photos.delete_message')"
            :confirm-label="$t('photos.delete')"
            @confirm="destroy"
            @close="deleting = false"
        />
    </section>
</template>
