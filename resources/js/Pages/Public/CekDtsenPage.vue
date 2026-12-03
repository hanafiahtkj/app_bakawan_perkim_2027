<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'
import {
    ArrowPathIcon,
    ArrowsPointingOutIcon,
    ArrowTopRightOnSquareIcon,
    MagnifyingGlassIcon,
    GlobeAltIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: PublicPortalLayout,
})

const props = defineProps({
    dtsenUrl: {
        type: String,
        default: 'https://my.pkp.go.id/cekbantuan',
    },
})

const iframeKey = ref(0)
const isLoading = ref(true)
const frameContainerRef = ref(null)

const reloadFrame = () => {
    isLoading.value = true
    iframeKey.value += 1
}

const toggleFullscreen = async () => {
    const el = frameContainerRef.value
    if (!el || typeof document === 'undefined') return

    try {
        if (document.fullscreenElement) {
            await document.exitFullscreen()
        } else if (el.requestFullscreen) {
            await el.requestFullscreen()
        }
    } catch {
        // Fallback diam-diam jika browser memblokir fullscreen
    }
}
</script>

<template>
    <Head title="Cek DTSEN — Kementerian PKP" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 rounded-2xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                    <GlobeAltIcon class="h-3.5 w-3.5" />
                    Portal Resmi Kementerian PKP
                </div>
                <h1 class="mt-2 text-xl font-bold text-(--color-text) sm:text-2xl">
                    Cek DTSEN Bantuan Perumahan (my.pkp.go.id)
                </h1>
                <p class="mt-1 text-xs text-(--color-text-muted)">
                    Layanan pengecekan Data Tunggal Sosial Ekonomi Nasional (DTSEN) Kementerian Perumahan dan Kawasan Permukiman.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs"
                    @click="reloadFrame">
                    <ArrowPathIcon class="h-4 w-4" />
                    Muat Ulang
                </button>
                <button
                    type="button"
                    class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs"
                    @click="toggleFullscreen">
                    <ArrowsPointingOutIcon class="h-4 w-4" />
                    Layar Penuh
                </button>
                <a
                    :href="props.dtsenUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
                    <ArrowTopRightOnSquareIcon class="h-4 w-4" />
                    Buka di Tab Baru
                </a>
                <Link
                    :href="route('public.cekbantuan')"
                    class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                    <MagnifyingGlassIcon class="h-4 w-4" />
                    Cek RTLH Banjarmasin
                </Link>
            </div>
        </div>

        <div
            ref="frameContainerRef"
            class="relative mt-5 overflow-hidden rounded-2xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div
                v-if="isLoading"
                class="flex items-center justify-between border-b border-(--card-border) bg-(--color-surface-muted)/60 px-4 py-2 text-xs text-(--color-text-muted)">
                <span>Memuat halaman Cek DTSEN ({{ props.dtsenUrl }})...</span>
            </div>

            <iframe
                :key="iframeKey"
                :src="props.dtsenUrl"
                title="Cek DTSEN Kementerian PKP"
                class="h-[75vh] min-h-[560px] w-full border-0 bg-white"
                loading="lazy"
                referrerpolicy="strict-origin-when-cross-origin"
                @load="isLoading = false" />
        </div>

        <p class="mt-3 text-xs text-(--color-text-muted)">
            Apabila layanan eksternal tidak tampil di dalam bingkai karena kebijakan browser atau jaringan, klik tombol
            <strong class="font-semibold text-(--color-text)">Buka di Tab Baru</strong> di atas untuk mengakses langsung portal DTSEN Kementerian PKP.
        </p>
    </div>
</template>
