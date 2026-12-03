<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    PlusIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon,
    FolderIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    roots: {
        type: Array,
        default: () => [],
    },
    selectedRootId: {
        type: Number,
        default: null,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    selectedCategoryId: {
        type: Number,
        default: null,
    },
    options: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
})

const searchQuery = ref(props.filters?.search || '')
const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingItem = ref(null)
const modalLevel = ref(2) // 1 = Kategori, 2 = Pilihan
const itemToDelete = ref(null)

const form = useForm({
    parent_id: '',
    name: '',
    ref: '',
    ref2: '',
    status: '1',
})

const statusOptions = [
    { value: '1', label: 'Aktif' },
    { value: '0', label: 'Nonaktif' },
]

const selectedRoot = computed(
    () => props.roots.find(r => Number(r.id) === Number(props.selectedRootId)) || null
)
const selectedCategory = computed(
    () => props.categories.find(c => Number(c.id) === Number(props.selectedCategoryId)) || null
)

let searchTimeout = null
watch(searchQuery, newVal => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        router.get(
            route('admin.setup.rtlh.index'),
            {
                root_id: props.selectedRootId,
                category_id: props.selectedCategoryId,
                search: newVal || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    }, 300)
})

const selectRoot = rootId => {
    searchQuery.value = ''
    router.get(
        route('admin.setup.rtlh.index'),
        { root_id: rootId },
        { preserveState: true, preserveScroll: true }
    )
}

const selectCategory = categoryId => {
    searchQuery.value = ''
    router.get(
        route('admin.setup.rtlh.index'),
        { root_id: props.selectedRootId, category_id: categoryId },
        { preserveState: true, preserveScroll: true }
    )
}

const openCreateModal = level => {
    modalLevel.value = level
    editingItem.value = null
    form.clearErrors()
    form.parent_id = level === 1 ? props.selectedRootId : props.selectedCategoryId
    form.name = ''
    form.ref = ''
    form.ref2 = ''
    form.status = '1'
    showFormModal.value = true
}

const openEditModal = (item, level) => {
    modalLevel.value = level
    editingItem.value = item
    form.clearErrors()
    form.parent_id = item.parent_id
    form.name = item.name
    form.ref = item.ref || ''
    form.ref2 = item.ref2 || ''
    form.status = String(item.status ?? 1)
    showFormModal.value = true
}

const closeFormModal = () => {
    showFormModal.value = false
    editingItem.value = null
    form.reset()
    form.clearErrors()
}

const submitForm = () => {
    const payload = {
        parent_id: Number(form.parent_id),
        name: form.name,
        ref: form.ref || null,
        ref2: form.ref2 || null,
        status: Number(form.status),
    }

    if (editingItem.value) {
        form.transform(() => payload).put(route('admin.setup.rtlh.update', editingItem.value.id), {
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        })
        return
    }

    form.transform(() => payload).post(route('admin.setup.rtlh.store'), {
        preserveScroll: true,
        onSuccess: () => closeFormModal(),
    })
}

const toggleStatus = item => {
    router.patch(
        route('admin.setup.rtlh.toggle-status', item.id),
        {},
        { preserveScroll: true, preserveState: true }
    )
}

const confirmDelete = item => {
    if (Number(item.children_count || 0) > 0) return
    itemToDelete.value = item
    showDeleteModal.value = true
}

const closeDeleteModal = () => {
    showDeleteModal.value = false
    itemToDelete.value = null
}

const destroyItem = () => {
    if (!itemToDelete.value) return
    router.delete(route('admin.setup.rtlh.destroy', itemToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDeleteModal(),
    })
}
</script>

<template>
    <Head title="Setup Parameter RTLH" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Setup Parameter RTLH"
            description="Kelola struktur hierarkis parameter formulir RTLH (Identitas Diri, Kondisi Rumah, Kelayakan Rumah) serta daftar opsinya."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Master & Setup' },
                { label: 'Setup RTLH' },
            ]" />

        <!-- Level 0 Tabs: Kelompok Utama -->
        <div class="mb-5 flex flex-wrap gap-2">
            <button
                v-for="root in roots"
                :key="root.id"
                type="button"
                class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors"
                :class="
                    Number(root.id) === Number(selectedRootId)
                        ? 'border-(--primary-color) bg-(--primary-color) text-white shadow-xs'
                        : 'border-(--card-border) bg-(--color-surface) text-(--color-text) hover:bg-(--color-surface-muted)'
                "
                @click="selectRoot(root.id)">
                <span>{{ root.name }}</span>
                <span
                    class="rounded-full px-2 py-0.5 text-xs"
                    :class="
                        Number(root.id) === Number(selectedRootId)
                            ? 'bg-white/20 text-white'
                            : 'bg-(--color-surface-muted) text-(--color-text-muted)'
                    ">
                    {{ root.children_count }}
                </span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Panel Kiri: Level 1 Kategori -->
            <div class="lg:col-span-4">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div class="flex items-center justify-between border-b border-(--card-border) px-4 py-3.5">
                        <div class="min-w-0">
                            <h2 class="flex items-center gap-2 text-sm font-semibold text-(--color-text)">
                                <FolderIcon class="h-4 w-4 text-(--primary-color)" />
                                Kategori ({{ selectedRoot?.name || '-' }})
                            </h2>
                        </div>
                        <button
                            v-if="selectedRootId"
                            type="button"
                            class="btn-secondary inline-flex items-center gap-1 px-2.5 py-1 text-xs"
                            @click="openCreateModal(1)">
                            <PlusIcon class="h-3.5 w-3.5" />
                            Kategori
                        </button>
                    </div>

                    <ul class="divide-y divide-(--card-border) p-2">
                        <li v-if="categories.length === 0" class="px-3 py-6 text-center text-xs text-(--color-text-muted)">
                            Belum ada kategori pada kelompok ini.
                        </li>
                        <li
                            v-for="cat in categories"
                            :key="cat.id"
                            class="group flex items-center justify-between rounded-lg px-3 py-2 transition-colors"
                            :class="
                                Number(cat.id) === Number(selectedCategoryId)
                                    ? 'bg-(--color-surface-muted)'
                                    : 'hover:bg-(--color-surface-muted)/60'
                            ">
                            <button
                                type="button"
                                class="min-w-0 flex-1 cursor-pointer pr-2 text-left"
                                @click="selectCategory(cat.id)">
                                <p
                                    class="truncate text-sm"
                                    :class="
                                        Number(cat.id) === Number(selectedCategoryId)
                                            ? 'font-semibold text-(--primary-color)'
                                            : 'font-medium text-(--color-text)'
                                    ">
                                    {{ cat.name }}
                                </p>
                                <p class="text-[11px] text-(--color-text-muted)">
                                    ID #{{ cat.id }} · {{ cat.children_count }} opsi
                                    <span v-if="cat.ref"> · {{ cat.ref }}</span>
                                </p>
                            </button>

                            <div class="flex shrink-0 items-center gap-1">
                                <button
                                    type="button"
                                    class="rounded p-1 text-(--color-text-muted) hover:bg-(--color-bg) hover:text-(--primary-color)"
                                    title="Edit kategori"
                                    @click.stop="openEditModal(cat, 1)">
                                    <PencilSquareIcon class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    :disabled="Number(cat.children_count || 0) > 0"
                                    class="rounded p-1"
                                    :class="
                                        Number(cat.children_count || 0) > 0
                                            ? 'cursor-not-allowed text-(--color-text-muted)/35'
                                            : 'text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30'
                                    "
                                    :title="
                                        Number(cat.children_count || 0) > 0
                                            ? 'Kosongkan semua opsi terlebih dahulu'
                                            : 'Hapus kategori'
                                    "
                                    @click.stop="confirmDelete(cat)">
                                    <TrashIcon class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Panel Kanan: Level 2 Daftar Pilihan -->
            <div class="lg:col-span-8">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div
                        class="flex flex-col gap-3 border-b border-(--card-border) px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-(--color-text)">
                                Pilihan Opsi — {{ selectedCategory?.name || 'Pilih Kategori' }}
                            </h2>
                            <p class="text-xs text-(--color-text-muted)">
                                ID tetap dijaga agar data historis RTLH tetap konsisten.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <div class="relative">
                                <MagnifyingGlassIcon
                                    class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                                <input
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Cari opsi / ref..."
                                    class="form-input w-full py-1.5 pl-8 text-xs sm:w-48" />
                            </div>

                            <button
                                v-if="selectedCategoryId"
                                type="button"
                                class="btn-primary inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs"
                                @click="openCreateModal(2)">
                                <PlusIcon class="h-4 w-4" />
                                Tambah Opsi
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-(--card-border) text-sm">
                            <thead class="bg-(--color-surface-muted)">
                                <tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        ID
                                    </th>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Nama Pilihan
                                    </th>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Referensi
                                    </th>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Status
                                    </th>
                                    <th class="px-4 py-2.5 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-(--card-border)">
                                <tr v-if="options.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-(--color-text-muted)">
                                        Belum ada opsi pilihan pada kategori ini.
                                    </td>
                                </tr>
                                <tr
                                    v-for="option in options"
                                    :key="option.id"
                                    class="transition-colors hover:bg-(--color-surface-muted)/50">
                                    <td class="px-4 py-3 font-mono text-xs text-(--color-text-muted)">
                                        #{{ option.id }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-(--color-text)">
                                        {{ option.name }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-(--color-text-muted)">
                                        <span v-if="option.ref || option.ref2">
                                            {{ [option.ref, option.ref2].filter(Boolean).join(' / ') }}
                                        </span>
                                        <span v-else>-</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center rounded-full px-2.5 py-0.5 text-xs font-medium transition-colors"
                                            :class="
                                                Number(option.status) === 1
                                                    ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                    : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-400'
                                            "
                                            @click="toggleStatus(option)">
                                            {{ Number(option.status) === 1 ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-md border border-(--card-border) p-1.5 text-(--color-text-muted) transition-colors hover:bg-(--color-surface-muted) hover:text-(--primary-color)"
                                                title="Edit opsi"
                                                @click="openEditModal(option, 2)">
                                                <PencilSquareIcon class="h-4 w-4" />
                                            </button>

                                            <button
                                                type="button"
                                                class="rounded-md border border-(--card-border) p-1.5 text-red-500 transition-colors hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/30"
                                                title="Hapus opsi"
                                                @click="confirmDelete(option)">
                                                <TrashIcon class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah / Edit Setup RTLH -->
    <Modal :show="showFormModal" size="md" @close="closeFormModal">
        <template #title>
            {{
                editingItem
                    ? modalLevel === 1
                        ? 'Edit Kategori RTLH'
                        : 'Edit Opsi Setup RTLH'
                    : modalLevel === 1
                      ? 'Tambah Kategori RTLH'
                      : 'Tambah Opsi Setup RTLH'
            }}
        </template>

        <form id="setup-rtlh-form" class="space-y-4" @submit.prevent="submitForm">
            <FormInput
                v-model="form.name"
                label="Nama Item"
                :placeholder="modalLevel === 1 ? 'Contoh: Sumber Air Minum' : 'Contoh: PDAM / Air Kemasan'"
                :error="form.errors.name"
                required />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <FormInput
                    v-model="form.ref"
                    label="Referensi (Ref 1)"
                    placeholder="Opsional, misal: rtlh.pendidikan"
                    :error="form.errors.ref" />

                <FormInput
                    v-model="form.ref2"
                    label="Referensi Tambahan (Ref 2)"
                    placeholder="Opsional"
                    :error="form.errors.ref2" />
            </div>

            <FormSelect
                v-model="form.status"
                label="Status"
                :options="statusOptions"
                :error="form.errors.status"
                required />
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-2 text-xs" @click="closeFormModal">
                    Batal
                </button>
                <button
                    type="submit"
                    form="setup-rtlh-form"
                    class="btn-primary px-3.5 py-2 text-xs"
                    :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Konfirmasi Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="closeDeleteModal">
        <template #title>Hapus Item Setup RTLH</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus item
            <strong class="text-(--color-text)">{{ itemToDelete?.name }}</strong>?
            Tindakan ini tidak dapat dibatalkan.
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-2 text-xs" @click="closeDeleteModal">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3.5 py-2 text-xs" @click="destroyItem">
                    Hapus
                </button>
            </div>
        </template>
    </Modal>
</template>
