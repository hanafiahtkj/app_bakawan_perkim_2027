<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import RichTextEditor from '@js/Components/Forms/RichTextEditor.vue'

defineOptions({
    layout: Default,
})

const props = defineProps({
    post: { type: Object, default: null },
})

const activeTab = ref('editor')

const form = useForm({
    title: props.post?.title || 'Syarat dan Ketentuan Bantuan RTLH',
    status: props.post?.status || 'Publish',
    content: props.post?.sanitized_content || props.post?.content || '<p>Syarat dan ketentuan bantuan RTLH Kota Banjarmasin.</p>',
})

const statusOptions = [
    { value: 'Publish', label: 'Publish (Tayang Publik)' },
    { value: 'Pending', label: 'Pending (Sembunyikan)' },
]

const submitSyarat = () => {
    form.put(route('admin.cms.syarat.update'), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head title="Kelola Syarat & Ketentuan" />

    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Syarat & Ketentuan Bantuan"
            description="Mengelola halaman Syarat & Ketentuan (Post #6 legacy) yang ditampilkan pada portal publik."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Konten & Portal (CMS)' },
                { label: 'Syarat & Ketentuan' },
            ]" />

        <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs sm:p-6">
            <div class="mb-4 flex gap-2 border-b border-(--card-border) pb-3">
                <button
                    type="button"
                    class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-medium"
                    :class="
                        activeTab === 'editor'
                            ? 'bg-(--primary-color) text-white'
                            : 'bg-(--color-surface-muted) text-(--color-text-muted)'
                    "
                    @click="activeTab = 'editor'">
                    Editor Konten
                </button>
                <button
                    type="button"
                    class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-medium"
                    :class="
                        activeTab === 'preview'
                            ? 'bg-(--primary-color) text-white'
                            : 'bg-(--color-surface-muted) text-(--color-text-muted)'
                    "
                    @click="activeTab = 'preview'">
                    Pratinjau Aman
                </button>
            </div>

            <form v-if="activeTab === 'editor'" class="space-y-4" @submit.prevent="submitSyarat">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <FormInput
                            v-model="form.title"
                            label="Judul Halaman"
                            :error="form.errors.title"
                            required />
                    </div>
                    <FormSelect
                        v-model="form.status"
                        label="Status"
                        :options="statusOptions"
                        :error="form.errors.status"
                        required />
                </div>

                <div>
                    <label class="form-label">Isi Syarat & Ketentuan (HTML Aman)</label>
                    <RichTextEditor
                        v-model="form.content"
                        placeholder="Tulis syarat & ketentuan bantuan RTLH..."
                        min-height="260px" />
                    <p v-if="form.errors.content" class="mt-1 text-xs text-red-600">
                        {{ form.errors.content }}
                    </p>
                </div>

                <div class="flex justify-end border-t border-(--card-border) pt-4">
                    <button type="submit" class="btn-primary px-5 py-2 text-xs" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Syarat & Ketentuan' }}
                    </button>
                </div>
            </form>

            <div v-else class="space-y-3">
                <h2 class="text-lg font-bold text-(--color-text)">{{ form.title }}</h2>
                <div
                    v-dompurify-html="form.content"
                    class="prose prose-sm dark:prose-invert max-w-none leading-relaxed text-(--color-text)" />
            </div>
        </div>
    </div>
</template>
