<script setup>
defineProps({
    layout: {
        type: String,
        required: true,
    },
    primaryHex: {
        type: String,
        default: '#0d9488',
    },
})
</script>

<template>
    <div
        class="relative flex h-10 w-full overflow-hidden rounded border border-(--card-border) bg-white dark:bg-gray-900"
        aria-hidden="true">
        <!-- 1. Split Branding Kiri -->
        <template v-if="layout === 'split-left'">
            <div class="h-full w-2/5 shrink-0 p-1.5" :style="{ backgroundColor: primaryHex }">
                <div class="h-1 w-4 rounded-full bg-white/75" />
                <div class="mt-1 h-0.5 w-6 rounded-full bg-white/40" />
            </div>
            <div class="flex flex-1 flex-col justify-center gap-1 px-2">
                <div class="h-1 w-7 rounded-full bg-gray-300 dark:bg-gray-700" />
                <div class="h-1.5 w-full rounded bg-gray-100 dark:bg-gray-800" />
                <div class="h-1.5 w-8 rounded" :style="{ backgroundColor: primaryHex }" />
            </div>
        </template>

        <!-- 2. Split Form Kiri, Branding Kanan -->
        <template v-else-if="layout === 'split-right'">
            <div class="flex flex-1 flex-col justify-center gap-1 px-2">
                <div class="h-1 w-7 rounded-full bg-gray-300 dark:bg-gray-700" />
                <div class="h-1.5 w-full rounded bg-gray-100 dark:bg-gray-800" />
                <div class="h-1.5 w-8 rounded" :style="{ backgroundColor: primaryHex }" />
            </div>
            <div class="h-full w-2/5 shrink-0 p-1.5" :style="{ backgroundColor: primaryHex }">
                <div class="h-1 w-4 rounded-full bg-white/75" />
                <div class="mt-1 h-0.5 w-6 rounded-full bg-white/40" />
            </div>
        </template>

        <!-- 3. Kartu Terpusat atas Latar Penuh -->
        <template v-else-if="layout === 'centered-card'">
            <div
                class="flex h-full w-full items-center justify-center p-1.5"
                :style="{ background: `linear-gradient(135deg, ${primaryHex}, #0f172a)` }">
                <div class="flex h-6 w-10 flex-col justify-center gap-1 rounded-xs bg-white px-1.5 shadow-sm dark:bg-gray-900">
                    <div class="h-0.5 w-4 rounded-full bg-gray-300 dark:bg-gray-700" />
                    <div class="h-1 w-full rounded-xs bg-gray-100 dark:bg-gray-800" />
                    <div class="h-1 w-full rounded-xs" :style="{ backgroundColor: primaryHex }" />
                </div>
            </div>
        </template>

        <!-- 4. Kartu Ganda Mengambang -->
        <template v-else-if="layout === 'floating-wide'">
            <div
                class="flex h-full w-full items-center justify-center p-1.5"
                :style="{ backgroundColor: primaryHex }">
                <div class="flex h-6 w-4/5 overflow-hidden rounded-xs bg-white shadow-sm dark:bg-gray-900">
                    <div class="h-full w-2/5 opacity-85" :style="{ backgroundColor: primaryHex }" />
                    <div class="flex flex-1 flex-col justify-center gap-0.5 px-1.5">
                        <div class="h-0.5 w-5 rounded-full bg-gray-300 dark:bg-gray-700" />
                        <div class="h-1 w-full rounded-xs bg-gray-100 dark:bg-gray-800" />
                        <div class="h-1 w-4 rounded-xs" :style="{ backgroundColor: primaryHex }" />
                    </div>
                </div>
            </div>
        </template>

        <!-- 5. Minimalis Bersih -->
        <template v-else>
            <div class="flex h-full w-full flex-col bg-gray-50 dark:bg-gray-950">
                <div class="h-1 w-full" :style="{ backgroundColor: primaryHex }" />
                <div class="flex flex-1 items-center justify-center p-1">
                    <div class="flex h-6 w-10 flex-col justify-center gap-1 rounded-xs border border-gray-200 bg-white px-1.5 dark:border-gray-800 dark:bg-gray-900">
                        <div class="h-0.5 w-4 rounded-full bg-gray-300 dark:bg-gray-700" />
                        <div class="h-1 w-full rounded-xs bg-gray-100 dark:bg-gray-800" />
                        <div class="h-1 w-full rounded-xs" :style="{ backgroundColor: primaryHex }" />
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
