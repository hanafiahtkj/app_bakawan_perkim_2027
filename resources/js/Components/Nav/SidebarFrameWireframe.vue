<script setup>
defineProps({
    frame: {
        type: String,
        required: true,
    },
    accentColor: {
        type: String,
        default: '#0d9488',
    },
})
</script>

<template>
    <div
        class="relative flex h-10 w-full overflow-hidden rounded border border-(--card-border) bg-gray-50 dark:bg-gray-950"
        aria-hidden="true">
        <!-- 1. Standar: Sidebar di Bawah Topbar -->
        <template v-if="frame === 'below-header'">
            <div class="flex h-full w-full flex-col">
                <div class="h-2.5 w-full border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900" />
                <div class="flex flex-1">
                    <div class="w-1/3 p-1" :style="{ backgroundColor: accentColor }">
                        <div class="h-0.5 w-4 rounded-full bg-white/75" />
                        <div class="mt-1 h-0.5 w-5 rounded-full bg-white/45" />
                    </div>
                    <div class="flex-1 p-1">
                        <div class="h-1.5 w-7 rounded-xs bg-gray-200 dark:bg-gray-800" />
                    </div>
                </div>
            </div>
        </template>

        <!-- 2. Sidebar Penuh (Full-Height) -->
        <template v-else-if="frame === 'full-height'">
            <div class="flex h-full w-full">
                <div class="h-full w-1/3 p-1" :style="{ backgroundColor: accentColor }">
                    <div class="h-1.5 w-4 rounded-xs bg-white/90" />
                    <div class="mt-1.5 h-0.5 w-5 rounded-full bg-white/55" />
                    <div class="mt-1 h-0.5 w-4 rounded-full bg-white/40" />
                </div>
                <div class="flex flex-1 flex-col">
                    <div class="h-2.5 w-full border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900" />
                    <div class="flex-1 p-1">
                        <div class="h-1.5 w-7 rounded-xs bg-gray-200 dark:bg-gray-800" />
                    </div>
                </div>
            </div>
        </template>

        <!-- 3. Mengambang (Floating Card) -->
        <template v-else>
            <div class="flex h-full w-full flex-col">
                <div class="h-2 w-full border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900" />
                <div class="flex flex-1 gap-1 p-1">
                    <div class="w-1/3 rounded-sm p-1 shadow-xs" :style="{ backgroundColor: accentColor }">
                        <div class="h-0.5 w-3.5 rounded-full bg-white/75" />
                        <div class="mt-1 h-0.5 w-4 rounded-full bg-white/45" />
                    </div>
                    <div class="flex-1 rounded-xs bg-white/80 p-1 dark:bg-gray-900/60">
                        <div class="h-1.5 w-6 rounded-xs bg-gray-200 dark:bg-gray-800" />
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
