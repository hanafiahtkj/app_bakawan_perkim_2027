<script setup>
import { computed } from 'vue'
import { useAppearance } from '@js/Composables/useAppearance'
import { mixHex } from '@js/utils/themeInit'

const { appearance, primaryHex, primaryGradientFrom, primaryGradientTo } = useAppearance()

const loginStyle = computed(() => appearance.value?.loginStyle || 'brand-wave')

const deepBase = computed(() => mixHex(primaryHex.value, '#0f172a', 0.45))
const midTone = computed(() => mixHex(primaryHex.value, '#0f172a', 0.22))
const softHighlight = computed(() => mixHex(primaryHex.value, '#ffffff', 0.25))

const containerGradient = computed(() => ({
    background: `linear-gradient(155deg, ${deepBase.value} 0%, ${primaryGradientFrom.value} 58%, ${primaryGradientTo.value} 100%)`,
}))
</script>

<template>
    <div class="absolute inset-0 overflow-hidden" :style="containerGradient">
        <!-- Gaya 1: Gelombang Modern -->
        <svg
            v-if="loginStyle === 'brand-wave'"
            class="absolute inset-0 h-full w-full opacity-35"
            viewBox="0 0 800 900"
            preserveAspectRatio="none"
            aria-hidden="true">
            <path
                :fill="softHighlight"
                fill-opacity="0.3"
                d="M0,180 C180,250 320,90 540,170 C680,220 740,150 800,130 L800,0 L0,0 Z" />
            <path
                :fill="deepBase"
                fill-opacity="0.45"
                d="M0,580 C170,490 360,670 560,570 C690,505 750,550 800,590 L800,900 L0,900 Z" />
            <path
                :fill="midTone"
                fill-opacity="0.6"
                d="M0,700 C210,630 390,770 610,680 C720,635 765,660 800,685 L800,900 L0,900 Z" />
            <circle cx="670" cy="140" r="140" :fill="softHighlight" fill-opacity="0.16" />
            <circle cx="130" cy="760" r="110" :fill="softHighlight" fill-opacity="0.12" />
        </svg>

        <!-- Gaya 2: Geometris Dinamis -->
        <svg
            v-else-if="loginStyle === 'brand-polygon'"
            class="absolute inset-0 h-full w-full opacity-45"
            viewBox="0 0 800 900"
            preserveAspectRatio="none"
            aria-hidden="true">
            <polygon :fill="deepBase" fill-opacity="0.65" points="0,900 420,420 800,900" />
            <polygon :fill="midTone" fill-opacity="0.55" points="280,900 660,340 800,900" />
            <polygon :fill="softHighlight" fill-opacity="0.22" points="0,0 520,0 240,380 0,260" />
            <polygon
                :fill="softHighlight"
                fill-opacity="0.14"
                points="520,0 800,0 800,480 420,260" />
        </svg>

        <!-- Gaya 3: Minimalis Bersih -->
        <div
            v-else
            class="absolute inset-0"
            :style="{
                background: `radial-gradient(circle at 80% 15%, ${softHighlight}33 0%, transparent 45%), linear-gradient(180deg, ${deepBase} 0%, ${midTone} 100%)`,
            }" />

        <!-- Lapisan kedalaman agar teks putih selalu terbaca tajam -->
        <div class="absolute inset-0 bg-slate-950/25" />
    </div>
</template>
