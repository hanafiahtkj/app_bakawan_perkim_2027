<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import RichTextEditor from '@js/Components/Forms/RichTextEditor.vue'
import {
    PlusIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    posts: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
})

const searchQuery = ref(props.filters?.search || '')
const statusFilter = ref(props.filters?.status || 'all')

const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingPost = ref(null)
const deletingPost = ref(null)
const uploadingImage = ref(false)

const form = useForm({
    title: '',
    status: 'Publish',
    content: '',
})

const statusOptions = [
    { value: 'Publish', label: 'Publish (Tayang Publik)' },
    { value: 'Pending', label: 'Pending (Draft)' },
]

const filterStatusOptions = [
    { value: 'all', label: 'Semua Status' },
    ...statusOptions,
]

const applyFilters = () => {
    router.get(
        route('admin.cms.posts.index'),
        {
            search: searchQuery.value || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    )
}

let searchTimer = null
watch(searchQuery, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => applyFilters(), 350)
})

const openCreateModal = () => {
    editingPost.value = null
    form.clearErrors()
    form.title = ''
    form.status = 'Publish'
    form.content = ''
    showFormModal.value = true
}

const openEditModal = post => {
    editingPost.value = post
    form.clearErrors()
    form.title = post.title
    form.status = post.status
    form.content = post.sanitized_content || post.content || ''
    showFormModal.value = true
}

const closeFormModal = () => {
    showFormModal.value = false
    editingPost.value = null
    form.reset()
    form.clearErrors()
}

const insertImage = async file => {
    if (!file) return

    const fd = new FormData()
    fd.append('file', file)
    uploadingImage.value = true
    try {
        const res = await axios.post(route('admin.cms.posts.upload-image'), fd)
        if (res.data?.url) {
            form.content = `${form.content}\n<p><img src="${res.data.url}" alt="Gambar Artikel" /></p>`
        }
    } finally {
        uploadingImage.value = false
    }
}

const submitForm = () => {
    if (editingPost.value) {
        form.put(route('admin.cms.posts.update', editingPost.value.id), {
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        })
        return
    }

    form.post(route('admin.cms.posts.store'), {
        preserveScroll: true,
        onSuccess: () => closeFormModal(),
    })
}

const confirmDelete = post => {
    deletingPost.value = post
    showDeleteModal.value = true
}

const destroyPost = () => {
    if (!deletingPost.value) return
    router.delete(route('admin.cms.posts.destroy', deletingPost.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false
            deletingPost.value = null
        },
    })
}
</script>

<template>
    <Head title="Kelola Berita & Artikel" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Berita & Artikel Portal"
            description="Kelola artikel informasi program RTLH yang tampil di portal publik (disanitasi HTML otomatis)."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Konten & Portal (CMS)' },
                { label: 'Berita & Artikel' },
            ]">
            <template #actions>
                <button
                    type="button"
                    class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs"
                    @click="openCreateModal">
                    <PlusIcon class="h-4 w-4" />
                    Tulis Artikel
                </button>
            </template>
        </PageHeader>

        <!-- Filter -->
        <div class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-(--card-border) bg-(--color-surface) p-4 sm:grid-cols-2">
            <div>
                <label class="form-label">Pencarian Judul</label>
                <div class="relative">
                    <MagnifyingGlassIcon
                        class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari judul artikel..."
                        class="form-input py-2 pl-8 text-xs" />
                </div>
            </div>

            <FormSelect
                v-model="statusFilter"
                label="Filter Status"
                :options="filterStatusOptions"
                @update:model-value="applyFilters" />
        </div>

        <!-- Tabel -->
        <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead class="bg-(--color-surface-muted)">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Judul Artikel
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Penulis
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Status
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Tanggal
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-if="!posts.data?.length">
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-(--color-text-muted)">
                                Belum ada artikel berita.
                            </td>
                        </tr>
                        <tr
                            v-for="post in posts.data"
                            :key="post.id"
                            class="transition-colors hover:bg-(--color-surface-muted)/50">
                            <td class="px-4 py-3 font-medium text-(--color-text)">
                                {{ post.title }}
                            </td>
                            <td class="px-4 py-3 text-xs text-(--color-text-muted)">
                                {{ post.author?.name || '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        post.status === 'Publish'
                                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                                    ">
                                    {{ post.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-(--color-text-muted)">
                                {{ post.tgl || '-' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="rounded-md border border-(--card-border) p-1.5 text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--primary-color)"
                                        @click="openEditModal(post)">
                                        <PencilSquareIcon class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md border border-(--card-border) p-1.5 text-red-500 hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/30"
                                        @click="confirmDelete(post)">
                                        <TrashIcon class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="posts.links?.length > 3"
                class="flex items-center justify-between border-t border-(--card-border) px-4 py-3">
                <p class="text-xs text-(--color-text-muted)">
                    Menampilkan {{ posts.from || 0 }}–{{ posts.to || 0 }} dari {{ posts.total || 0 }} artikel
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, idx) in posts.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-md border px-2.5 py-1 text-xs"
                            :class="
                                link.active
                                    ? 'border-(--primary-color) bg-(--primary-color) text-white'
                                    : 'border-(--card-border) text-(--color-text)'
                            "
                            v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tulis / Edit Artikel -->
    <Modal :show="showFormModal" size="2xl" @close="closeFormModal">
        <template #title>{{ editingPost ? 'Edit Artikel' : 'Tulis Artikel Baru' }}</template>

        <form id="post-form" class="max-h-[70vh] space-y-4 overflow-y-auto pr-1" @submit.prevent="submitForm">
            <FormInput
                v-model="form.title"
                label="Judul Artikel"
                placeholder="Judul berita..."
                :error="form.errors.title"
                required />

            <FormSelect
                v-model="form.status"
                label="Status Tayang"
                :options="statusOptions"
                :error="form.errors.status"
                required />

            <div>
                <label class="form-label">Konten Artikel (HTML Aman) <span class="text-red-500">*</span></label>
                <RichTextEditor
                    v-model="form.content"
                    placeholder="Tulis isi artikel atau berita di sini..."
                    :allow-image-upload="true"
                    :uploading-image="uploadingImage"
                    min-height="220px"
                    @upload-image="insertImage" />
                <p v-if="form.errors.content" class="mt-1 text-xs text-red-600">
                    {{ form.errors.content }}
                </p>
            </div>
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-1.5 text-xs" @click="closeFormModal">
                    Batal
                </button>
                <button
                    type="submit"
                    form="post-form"
                    class="btn-primary px-3.5 py-1.5 text-xs"
                    :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Artikel' }}
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="showDeleteModal = false">
        <template #title>Hapus Artikel</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus artikel <strong class="text-(--color-text)">{{ deletingPost?.title }}</strong>?
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showDeleteModal = false">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3 py-1.5 text-xs" @click="destroyPost">
                    Hapus
                </button>
            </div>
        </template>
    </Modal>
</template>
