<script setup>
import { Head } from '@inertiajs/vue3'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'

defineOptions({
    layout: PublicPortalLayout,
})

defineProps({
    videos: { type: Array, default: () => [] },
})
</script>

<template>
    <Head title="Galeri Video" />

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-(--color-text)">Galeri Video Kegiatan</h1>
            <p class="mt-1.5 text-sm text-(--color-text-muted)">
                Liputan video sosialisasi dan penanganan RTLH Kota Banjarmasin.
            </p>
        </div>

        <div
            v-if="videos.length === 0"
            class="rounded-xl border border-(--card-border) bg-(--color-surface) p-10 text-center text-sm text-(--color-text-muted)">
            Belum ada video yang ditambahkan.
        </div>

        <div v-else class="grid grid-cols-1 gap-6 md:grid-cols-2">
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
                    <h2 class="text-sm font-semibold text-(--color-text)">{{ video.title }}</h2>
                    <a
                        :href="video.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-1 inline-block text-xs text-(--primary-color) hover:underline">
                        Tonton di YouTube →
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
