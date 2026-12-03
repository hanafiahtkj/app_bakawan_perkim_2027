<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import {
    FolderIcon,
    PlusIcon,
    TrashIcon,
    ArrowUpTrayIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    directories: { type: Array, default: () => [] },
    selectedDirectoryId: { type: Number, default: null },
    files: { type: Array, default: () => [] },
})

const showDirModal = ref(false)
const showDeleteDirModal = ref(false)
const dirToDelete = ref(null)

const dirForm = useForm({
    name: '',
})

const uploadForm = useForm({
    file: null,
})

const selectedDirectory = computed(
    () => props.directories.find(d => Number(d.id) === Number(props.selectedDirectoryId)) || null
)

const selectDirectory = id => {
    router.get(
        route('admin.cms.gallery.index'),
        { directory_id: id },
        { preserveState: true, preserveScroll: true }
    )
}

const submitDirectory = () => {
    dirForm.post(route('admin.cms.gallery.directories.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showDirModal.value = false
            dirForm.reset()
        },
    })
}

const handleFileSelected = e => {
    const file = e.target.files?.[0]
    if (!file || !props.selectedDirectoryId) return
    uploadForm.file = file
    uploadForm.post(route('admin.cms.gallery.files.upload', props.selectedDirectoryId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset('file')
            e.target.value = ''
        },
    })
}

const destroyFile = file => {
    router.delete(route('admin.cms.gallery.files.destroy', file.id), {
        preserveScroll: true,
    })
}

const confirmDeleteDir = dir => {
    dirToDelete.value = dir
    showDeleteDirModal.value = true
}

const destroyDirectory = () => {
    if (!dirToDelete.value) return
    router.delete(route('admin.cms.gallery.directories.destroy', dirToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDirModal.value = false
            dirToDelete.value = null
        },
    })
}
</script>

<template>
    <Head title="Kelola Galeri Foto" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Galeri Foto Kegiatan"
            description="Kelola album dan unggah foto dokumentasi (disanitasi via re-encoding JPEG dan penghapusan aman berbasis ID)."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Konten & Portal (CMS)' },
                { label: 'Galeri Foto' },
            ]">
            <template #actions>
                <button
                    type="button"
                    class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs"
                    @click="showDirModal = true">
                    <PlusIcon class="h-4 w-4" />
                    Buat Album
                </button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Panel Kiri: Daftar Album -->
            <div class="lg:col-span-4">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div class="border-b border-(--card-border) px-4 py-3.5">
                        <h2 class="text-sm font-semibold text-(--color-text)">Daftar Album</h2>
                    </div>

                    <ul class="divide-y divide-(--card-border) p-2">
                        <li
                            v-if="directories.length === 0"
                            class="px-3 py-6 text-center text-xs text-(--color-text-muted)">
                            Belum ada album galeri.
                        </li>
                        <li
                            v-for="dir in directories"
                            :key="dir.id"
                            class="flex items-center justify-between rounded-lg px-3 py-2"
                            :class="
                                Number(dir.id) === Number(selectedDirectoryId)
                                    ? 'bg-(--color-surface-muted)'
                                    : 'hover:bg-(--color-surface-muted)/60'
                            ">
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 pr-2 text-left"
                                @click="selectDirectory(dir.id)">
                                <FolderIcon class="h-4 w-4 shrink-0 text-(--primary-color)" />
                                <div class="min-w-0">
                                    <p
                                        class="truncate text-sm"
                                        :class="
                                            Number(dir.id) === Number(selectedDirectoryId)
                                                ? 'font-semibold text-(--primary-color)'
                                                : 'font-medium text-(--color-text)'
                                        ">
                                        {{ dir.name }}
                                    </p>
                                    <p class="text-[11px] text-(--color-text-muted)">
                                        {{ dir.files_count ?? 0 }} foto
                                    </p>
                                </div>
                            </button>

                            <button
                                type="button"
                                class="rounded p-1 text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30"
                                title="Hapus album"
                                @click="confirmDeleteDir(dir)">
                                <TrashIcon class="h-4 w-4" />
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Panel Kanan: Foto dalam Album -->
            <div class="lg:col-span-8">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-4 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-(--card-border) pb-3">
                        <div>
                            <h2 class="text-sm font-semibold text-(--color-text)">
                                Foto — {{ selectedDirectory?.name || 'Pilih Album' }}
                            </h2>
                            <p class="text-xs text-(--color-text-muted)">
                                Menampilkan {{ files.length }} foto tersimpan
                            </p>
                        </div>

                        <label
                            v-if="selectedDirectoryId"
                            class="btn-primary inline-flex cursor-pointer items-center gap-1.5 px-3.5 py-2 text-xs">
                            <ArrowUpTrayIcon class="h-4 w-4" />
                            {{ uploadForm.processing ? 'Mengunggah...' : 'Unggah Foto' }}
                            <input
                                type="file"
                                class="hidden"
                                accept="image/jpeg,image/png,image/webp"
                                @change="handleFileSelected" />
                        </label>
                    </div>

                    <p v-if="uploadForm.errors.file" class="mb-3 text-xs text-red-600">
                        {{ uploadForm.errors.file }}
                    </p>

                    <div
                        v-if="!files.length"
                        class="py-12 text-center text-sm text-(--color-text-muted)">
                        Belum ada foto di album ini.
                    </div>

                    <div v-else class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <div
                            v-for="file in files"
                            :key="file.id"
                            class="overflow-hidden rounded-xl border border-(--card-border) bg-(--color-bg)">
                            <div class="aspect-[4/3] bg-(--color-surface-muted)">
                                <img
                                    :src="file.file_url"
                                    :alt="file.file_name"
                                    class="h-full w-full object-cover" />
                            </div>
                            <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                                <span class="truncate font-mono text-[11px] text-(--color-text-muted)">
                                    {{ file.file_name }}
                                </span>
                                <button
                                    type="button"
                                    class="rounded p-1 text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30"
                                    title="Hapus foto"
                                    @click="destroyFile(file)">
                                    <TrashIcon class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Buat Album -->
    <Modal :show="showDirModal" size="sm" @close="showDirModal = false">
        <template #title>Buat Album Galeri Baru</template>

        <form id="dir-form" class="space-y-4" @submit.prevent="submitDirectory">
            <FormInput
                v-model="dirForm.name"
                label="Nama Album"
                placeholder="Contoh: Sosialisasi RTLH 2027"
                :error="dirForm.errors.name"
                required />
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showDirModal = false">
                    Batal
                </button>
                <button
                    type="submit"
                    form="dir-form"
                    class="btn-primary px-3 py-1.5 text-xs"
                    :disabled="dirForm.processing">
                    Simpan
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Hapus Album -->
    <Modal :show="showDeleteDirModal" size="sm" @close="showDeleteDirModal = false">
        <template #title>Hapus Album Galeri</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus album <strong class="text-(--color-text)">{{ dirToDelete?.name }}</strong>
            beserta seluruh foto di dalamnya?
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showDeleteDirModal = false">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3 py-1.5 text-xs" @click="destroyDirectory">
                    Hapus Album
                </button>
            </div>
        </template>
    </Modal>
</template>
