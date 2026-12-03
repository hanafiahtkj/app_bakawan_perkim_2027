<script setup>
import { Head } from '@inertiajs/vue3'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'

defineOptions({
    layout: PublicPortalLayout,
})

defineProps({
    post: { type: Object, default: null },
})
</script>

<template>
    <Head title="Syarat & Ketentuan" />

    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="rounded-2xl border border-(--card-border) bg-(--color-surface) p-6 shadow-xs sm:p-8">
            <h1 class="text-2xl font-bold text-(--color-text)">
                {{ post?.title || 'Syarat & Ketentuan Bantuan RTLH' }}
            </h1>
            <p v-if="post?.tgl" class="mt-1 text-xs text-(--color-text-muted)">
                Diperbarui: {{ post.tgl }}
            </p>

            <div
                v-if="post?.sanitized_content"
                v-dompurify-html="post.sanitized_content"
                class="prose prose-sm dark:prose-invert mt-6 max-w-none leading-relaxed text-(--color-text)" />

            <p v-else class="mt-6 text-sm text-(--color-text-muted)">
                Konten syarat dan ketentuan belum dikonfigurasi oleh administrator.
            </p>
        </div>
    </div>
</template>
