<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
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
    videos: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
})

const searchQuery = ref(props.filters?.search || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingVideo = ref(null)
const deletingVideo = ref(null)

const form = useForm({
    title: '',
    url: '',
})

let searchTimer = null
watch(searchQuery, val => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
        router.get(
            route('admin.cms.videos.index'),
            { search: val || undefined },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    }, 350)
})

const openCreateModal = () => {
    editingVideo.value = null
    form.clearErrors()
    form.title = ''
    form.url = ''
    showFormModal.value = true
}

const openEditModal = video => {
    editingVideo.value = video
    form.clearErrors()
    form.title = video.title
    form.url = video.url
    showFormModal.value = true
}

const closeFormModal = () => {
    showFormModal.value = false
    editingVideo.value = null
    form.reset()
    form.clearErrors()
}

const submitForm = () => {
    if (editingVideo.value) {
        form.put(route('admin.cms.videos.update', editingVideo.value.id), {
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        })
        return
    }

    form.post(route('admin.cms.videos.store'), {
        preserveScroll: true,
        onSuccess: () => closeFormModal(),
    })
}

const confirmDelete = video => {
    deletingVideo.value = video
    showDeleteModal.value = true
}

const destroyVideo = () => {
    if (!deletingVideo.value) return
    router.delete(route('admin.cms.videos.destroy', deletingVideo.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false
            deletingVideo.value = null
        },
    })
}
</script>

<template>
    <Head title="Kelola Galeri Video" />

    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Galeri Video YouTube"
            description="Kelola daftar video YouTube edukasi dan kegiatan RTLH untuk portal publik."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Konten & Portal (CMS)' },
                { label: 'Galeri Video' },
            ]">
            <template #actions>
                <button
                    type="button"
                    class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs"
                    @click="openCreateModal">
                    <PlusIcon class="h-4 w-4" />
                    Tambah Video
                </button>
            </template>
        </PageHeader>

        <div class="mb-5 rounded-xl border border-(--card-border) bg-(--color-surface) p-4">
            <div class="relative max-w-sm">
                <MagnifyingGlassIcon
                    class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari judul video..."
                    class="form-input py-2 pl-8 text-xs" />
            </div>
        </div>

        <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead class="bg-(--color-surface-muted)">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Judul Video
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Tautan YouTube
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-if="!videos.data?.length">
                            <td colspan="3" class="px-4 py-8 text-center text-sm text-(--color-text-muted)">
                                Belum ada video yang terdaftar.
                            </td>
                        </tr>
                        <tr
                            v-for="video in videos.data"
                            :key="video.id"
                            class="transition-colors hover:bg-(--color-surface-muted)/50">
                            <td class="px-4 py-3 font-medium text-(--color-text)">{{ video.title }}</td>
                            <td class="px-4 py-3 text-xs">
                                <a
                                    :href="video.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-(--primary-color) hover:underline">
                                    {{ video.url }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="rounded-md border border-(--card-border) p-1.5 text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--primary-color)"
                                        @click="openEditModal(video)">
                                        <PencilSquareIcon class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md border border-(--card-border) p-1.5 text-red-500 hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/30"
                                        @click="confirmDelete(video)">
                                        <TrashIcon class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="videos.links?.length > 3"
                class="flex items-center justify-between border-t border-(--card-border) px-4 py-3">
                <p class="text-xs text-(--color-text-muted)">
                    Menampilkan {{ videos.from || 0 }}–{{ videos.to || 0 }} dari {{ videos.total || 0 }} video
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, idx) in videos.links" :key="idx">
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

    <Modal :show="showFormModal" size="md" @close="closeFormModal">
        <template #title>{{ editingVideo ? 'Edit Video' : 'Tambah Video YouTube' }}</template>

        <form id="video-form" class="space-y-4" @submit.prevent="submitForm">
            <FormInput
                v-model="form.title"
                label="Judul Video"
                placeholder="Judul video dokumentasi..."
                :error="form.errors.title"
                required />

            <FormInput
                v-model="form.url"
                label="URL YouTube"
                placeholder="https://www.youtube.com/watch?v=..."
                :error="form.errors.url"
                required />
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-1.5 text-xs" @click="closeFormModal">
                    Batal
                </button>
                <button
                    type="submit"
                    form="video-form"
                    class="btn-primary px-3.5 py-1.5 text-xs"
                    :disabled="form.processing">
                    Simpan
                </button>
            </div>
        </template>
    </Modal>

    <Modal :show="showDeleteModal" size="sm" @close="showDeleteModal = false">
        <template #title>Hapus Video</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus video <strong class="text-(--color-text)">{{ deletingVideo?.title }}</strong>?
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showDeleteModal = false">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3 py-1.5 text-xs" @click="destroyVideo">
                    Hapus
                </button>
            </div>
        </template>
    </Modal>
</template>
