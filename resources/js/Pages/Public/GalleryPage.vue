<script setup>
import { Head } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import { PhotoIcon } from '@heroicons/vue/24/outline'

defineOptions({
    layout: PublicPortalLayout,
})

const props = defineProps({
    directories: { type: Array, default: () => [] },
    videos: { type: Array, default: () => [] },
})

const selectedDirId = ref(props.directories[0]?.id || null)
const lightboxImage = ref(null)

const activeDirectory = computed(
    () => props.directories.find(d => d.id === selectedDirId.value) || null
)
</script>

<template>
    <Head title="Galeri Dokumentasi" />

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-(--color-text)">Galeri Foto Kegiatan</h1>
            <p class="mt-1.5 text-sm text-(--color-text-muted)">
                Dokumentasi program pendataan dan perbaikan RTLH DPRKP Kota Banjarmasin.
            </p>
        </div>

        <div
            v-if="directories.length === 0"
            class="rounded-xl border border-(--card-border) bg-(--color-surface) p-10 text-center text-sm text-(--color-text-muted)">
            Belum ada album galeri foto yang tersedia.
        </div>

        <div v-else class="space-y-6">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="dir in directories"
                    :key="dir.id"
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-medium transition-colors"
                    :class="
                        dir.id === selectedDirId
                            ? 'border-(--primary-color) bg-(--primary-color) text-white'
                            : 'border-(--card-border) bg-(--color-surface) text-(--color-text) hover:bg-(--color-surface-muted)'
                    "
                    @click="selectedDirId = dir.id">
                    <PhotoIcon class="h-4 w-4" />
                    <span>{{ dir.name }}</span>
                    <span class="opacity-80">({{ dir.files_count ?? dir.files?.length ?? 0 }})</span>
                </button>
            </div>

            <div
                v-if="!activeDirectory?.files?.length"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-8 text-center text-xs text-(--color-text-muted)">
                Belum ada foto di album ini.
            </div>

            <div v-else class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                <button
                    v-for="file in activeDirectory.files"
                    :key="file.id"
                    type="button"
                    class="group overflow-hidden rounded-xl border border-(--card-border) bg-(--color-surface) text-left shadow-xs"
                    @click="lightboxImage = file">
                    <div class="aspect-[4/3] overflow-hidden bg-(--color-surface-muted)">
                        <img
                            :src="file.file_url"
                            :alt="file.file_name"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
                    </div>
                </button>
            </div>
        </div>

        <div v-if="videos.length" class="mt-12 border-t border-(--card-border) pt-10">
            <h2 class="mb-5 text-lg font-bold text-(--color-text)">Dokumentasi Video</h2>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div
                    v-for="video in videos"
                    :key="video.id"
                    class="overflow-hidden rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div v-if="video.embed_url" class="aspect-video w-full bg-black">
                        <iframe
                            :src="video.embed_url"
                            :title="video.title"
                            class="h-full w-full"
                            allowfullscreen
                            loading="lazy" />
                    </div>
                    <div class="p-4">
                        <h3 class="text-sm font-semibold text-(--color-text)">{{ video.title }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <Modal :show="Boolean(lightboxImage)" size="2xl" @close="lightboxImage = null">
        <template #title>{{ activeDirectory?.name || 'Pratinjau Foto' }}</template>

        <img
            v-if="lightboxImage?.file_url"
            :src="lightboxImage.file_url"
            :alt="lightboxImage.file_name"
            class="max-h-[75vh] w-full rounded-lg object-contain" />
    </Modal>
</template>
