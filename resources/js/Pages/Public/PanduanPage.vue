<script setup>
import { Head } from '@inertiajs/vue3'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'
import { DocumentArrowDownIcon } from '@heroicons/vue/24/outline'

defineOptions({
    layout: PublicPortalLayout,
})

defineProps({
    documents: { type: Array, default: () => [] },
})
</script>

<template>
    <Head title="Panduan & Perwal RTLH" />

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-(--color-text)">Regulasi & Buku Panduan BAKAWAN RTLH</h1>
            <p class="mt-1.5 text-sm text-(--color-text-muted)">
                Unduh Peraturan Wali Kota Banjarmasin No. 25 Tahun 2025 serta panduan teknis penggunaan aplikasi sesuai peran.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div
                v-for="doc in documents"
                :key="doc.filename"
                class="flex flex-col justify-between rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                <div>
                    <span class="inline-flex rounded-full bg-(--color-surface-muted) px-2.5 py-0.5 text-[11px] font-semibold text-(--primary-color)">
                        {{ doc.category }}
                    </span>
                    <h2 class="mt-2 text-base font-semibold text-(--color-text)">{{ doc.title }}</h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-(--color-text-muted)">
                        {{ doc.description }}
                    </p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-(--card-border) pt-3">
                    <span class="text-xs text-(--color-text-muted)">
                        {{ doc.size_label || 'PDF' }}
                    </span>
                    <a
                        v-if="doc.available"
                        :href="doc.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn-primary inline-flex items-center gap-1.5 px-3 py-1.5 text-xs">
                        <DocumentArrowDownIcon class="h-4 w-4" />
                        Unduh / Buka PDF
                    </a>
                    <span v-else class="text-xs text-(--color-text-muted)">Berkas belum tersedia</span>
                </div>
            </div>
        </div>
    </div>
</template>
