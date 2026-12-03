<script setup>
import { Head, Link } from '@inertiajs/vue3'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'
import { ArrowLeftIcon } from '@heroicons/vue/24/outline'

defineOptions({
    layout: PublicPortalLayout,
})

defineProps({
    post: { type: Object, required: true },
})
</script>

<template>
    <Head :title="post.title" />

    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-4">
            <Link
                :href="route('home')"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-(--color-text-muted) hover:text-(--primary-color)">
                <ArrowLeftIcon class="h-4 w-4" />
                Kembali ke Beranda
            </Link>
        </div>

        <article class="rounded-2xl border border-(--card-border) bg-(--color-surface) p-6 shadow-xs sm:p-8">
            <p class="text-xs text-(--color-text-muted)">
                {{ post.tgl || '-' }} · Oleh {{ post.author?.name || 'Admin DPRKP' }}
            </p>
            <h1 class="mt-2 text-2xl font-bold text-(--color-text) sm:text-3xl">{{ post.title }}</h1>

            <div
                v-dompurify-html="post.sanitized_content"
                class="prose prose-sm dark:prose-invert mt-6 max-w-none leading-relaxed text-(--color-text)" />
        </article>
    </div>
</template>
