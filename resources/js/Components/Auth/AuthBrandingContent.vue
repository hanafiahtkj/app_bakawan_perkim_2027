<script setup>
import { CheckCircleIcon } from '@heroicons/vue/24/solid'
import Logo from '@js/Components/Common/Logo.vue'

defineProps({
    variant: {
        type: String,
        default: 'full', // 'full' | 'compact'
    },
    showFeatures: {
        type: Boolean,
        default: true,
    },
    institution: {
        type: String,
        default: 'DPRKP Kota Banjarmasin',
    },
})

const features = [
    'Pendataan & Verifikasi Rumah Tidak Layak Huni (RTLH)',
    'Pemetaan WebGIS Sebaran RTLH, Kawasan Kumuh & Bantaran Sungai',
    'Monitoring Realisasi Bantuan & Dokumentasi Lapangan',
    'Audit Trail Keamanan, RBAC Granular & Cadangan Data Terpadu',
]

const modules = ['Data RTLH', 'Verifikasi', 'WebGIS', 'Kawasan Kumuh', 'Arsip 2017']
</script>

<template>
    <div
        class="relative z-10 flex flex-1 flex-col justify-between"
        :class="variant === 'compact' ? 'gap-6 p-7 lg:p-9' : 'p-10 xl:p-12'">
        <!-- Logo -->
        <div>
            <Logo :light-text="true" />
        </div>

        <!-- Headline + Fitur -->
        <div :class="variant === 'compact' ? 'space-y-5' : 'space-y-8'">
            <div>
                <span
                    class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-medium text-white/95 backdrop-blur-xs">
                    {{ institution }}
                </span>
                <h2
                    class="mt-3.5 font-bold leading-tight text-white"
                    :class="variant === 'compact' ? 'text-xl lg:text-2xl' : 'text-2xl lg:text-3xl'">
                    Sistem Informasi<br />BAKAWAN RTLH.
                </h2>
                <p
                    class="mt-2.5 leading-relaxed text-white/80"
                    :class="variant === 'compact' ? 'text-xs lg:text-sm' : 'text-sm'">
                    Platform pendataan, verifikasi lapangan, WebGIS, dan monitoring realisasi penanganan rumah tidak layak huni serta kawasan permukiman Kota Banjarmasin.
                </p>
            </div>

            <ul v-if="showFeatures" class="space-y-2.5" role="list">
                <li
                    v-for="feature in features"
                    :key="feature"
                    class="flex items-start gap-2.5 text-white/90"
                    :class="variant === 'compact' ? 'text-xs lg:text-sm' : 'text-sm'">
                    <CheckCircleIcon class="mt-0.5 h-4 w-4 shrink-0 text-white/85" />
                    <span>{{ feature }}</span>
                </li>
            </ul>

            <div v-else class="grid grid-cols-2 gap-2">
                <div class="rounded-lg border border-white/15 bg-white/10 p-2.5 backdrop-blur-xs">
                    <span class="block text-sm font-bold text-white">WebGIS</span>
                    <span class="block text-[11px] text-white/75">Sebaran RTLH &amp; Kumuh</span>
                </div>
                <div class="rounded-lg border border-white/15 bg-white/10 p-2.5 backdrop-blur-xs">
                    <span class="block text-sm font-bold text-white">Terpadu</span>
                    <span class="block text-[11px] text-white/75">Verifikasi &amp; Realisasi</span>
                </div>
            </div>
        </div>

        <!-- Modul badge -->
        <div class="space-y-2.5">
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-for="mod in modules"
                    :key="mod"
                    class="rounded-full bg-white/15 px-2.5 py-0.5 text-xs text-white/85">
                    {{ mod }}
                </span>
            </div>
            <p class="text-xs text-white/60">
                Dinas Perumahan Rakyat dan Kawasan Permukiman
            </p>
        </div>
    </div>
</template>
