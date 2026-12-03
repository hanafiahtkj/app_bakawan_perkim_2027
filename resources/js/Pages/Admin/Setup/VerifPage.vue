<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    PlusIcon,
    PencilSquareIcon,
    TrashIcon,
    ClipboardDocumentCheckIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    groups: {
        type: Array,
        default: () => [],
    },
    selectedSetupId: {
        type: Number,
        default: null,
    },
    fields: {
        type: Array,
        default: () => [],
    },
    fieldTypes: {
        type: Array,
        default: () => [],
    },
})

const OPTION_TYPES = ['radio', 'select', 'checkbox']

const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingField = ref(null)
const fieldToDelete = ref(null)

const form = useForm({
    id_setup: '',
    name: '',
    type: 'file',
    value: '',
    status: '1',
    sort_order: '1',
    options: [],
})

const statusOptions = [
    { value: '1', label: 'Aktif' },
    { value: '0', label: 'Nonaktif' },
]

const groupOptions = computed(() =>
    props.groups.map(g => ({
        value: String(g.id),
        label: g.name,
    }))
)

const selectedGroup = computed(
    () => props.groups.find(g => Number(g.id) === Number(props.selectedSetupId)) || null
)

const requiresOptions = computed(() => OPTION_TYPES.includes(form.type))

const getTypeLabel = type => props.fieldTypes.find(t => t.value === type)?.label || type

const selectGroup = setupId => {
    router.get(
        route('admin.setup.verif.index'),
        { setup_id: setupId },
        { preserveState: true, preserveScroll: true }
    )
}

const addOptionRow = () => {
    form.options.push({
        id: null,
        name: '',
        sort_order: String(form.options.length + 1),
    })
}

const removeOptionRow = index => {
    form.options.splice(index, 1)
}

const openCreateModal = () => {
    editingField.value = null
    form.clearErrors()
    form.id_setup = String(props.selectedSetupId || props.groups[0]?.id || '')
    form.name = ''
    form.type = 'file'
    form.value = ''
    form.status = '1'
    form.sort_order = String(props.fields.length + 1)
    form.options = []
    showFormModal.value = true
}

const openEditModal = field => {
    editingField.value = field
    form.clearErrors()
    form.id_setup = String(field.id_setup)
    form.name = field.name
    form.type = field.type
    form.value = field.value || ''
    form.status = String(field.status ?? 1)
    form.sort_order = String(field.sort_order ?? 1)
    form.options = (field.field_value || []).map(opt => ({
        id: opt.id,
        name: opt.name,
        sort_order: String(opt.sort_order ?? 1),
    }))
    showFormModal.value = true
}

const closeFormModal = () => {
    showFormModal.value = false
    editingField.value = null
    form.reset()
    form.clearErrors()
}

const submitForm = () => {
    const payload = {
        id_setup: Number(form.id_setup),
        name: form.name,
        type: form.type,
        value: form.value || '',
        status: Number(form.status),
        sort_order: Number(form.sort_order || 0),
        options: requiresOptions.value
            ? form.options.map((opt, idx) => ({
                  id: opt.id || null,
                  name: opt.name,
                  sort_order: Number(opt.sort_order || idx + 1),
              }))
            : [],
    }

    if (editingField.value) {
        form.transform(() => payload).put(
            route('admin.setup.verif.fields.update', editingField.value.id),
            {
                preserveScroll: true,
                onSuccess: () => closeFormModal(),
            }
        )
        return
    }

    form.transform(() => payload).post(route('admin.setup.verif.fields.store'), {
        preserveScroll: true,
        onSuccess: () => closeFormModal(),
    })
}

const toggleFieldStatus = field => {
    router.patch(
        route('admin.setup.verif.fields.toggle-status', field.id),
        {},
        { preserveScroll: true, preserveState: true }
    )
}

const confirmDelete = field => {
    fieldToDelete.value = field
    showDeleteModal.value = true
}

const closeDeleteModal = () => {
    showDeleteModal.value = false
    fieldToDelete.value = null
}

const destroyField = () => {
    if (!fieldToDelete.value) return
    router.delete(route('admin.setup.verif.fields.destroy', fieldToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDeleteModal(),
    })
}
</script>

<template>
    <Head title="Setup Form Verifikasi RTLH" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Setup Form Verifikasi RTLH"
            description="Konfigurasi field dinamis formulir verifikasi lapangan TFL (dokumen unggahan dan pertanyaan kuesioner verifikasi)."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Master & Setup' },
                { label: 'Setup Verifikasi' },
            ]" />

        <!-- Tabs Grup Verifikasi -->
        <div class="mb-5 flex flex-wrap gap-2">
            <button
                v-for="group in groups"
                :key="group.id"
                type="button"
                class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors"
                :class="
                    Number(group.id) === Number(selectedSetupId)
                        ? 'border-(--primary-color) bg-(--primary-color) text-white shadow-xs'
                        : 'border-(--card-border) bg-(--color-surface) text-(--color-text) hover:bg-(--color-surface-muted)'
                "
                @click="selectGroup(group.id)">
                <ClipboardDocumentCheckIcon class="h-4 w-4" />
                <span>{{ group.name }}</span>
                <span
                    class="rounded-full px-2 py-0.5 text-xs"
                    :class="
                        Number(group.id) === Number(selectedSetupId)
                            ? 'bg-white/20 text-white'
                            : 'bg-(--color-surface-muted) text-(--color-text-muted)'
                    ">
                    {{ group.fields_count }}
                </span>
            </button>
        </div>

        <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div
                class="flex flex-col gap-3 border-b border-(--card-border) px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-(--color-text)">
                        Daftar Field — {{ selectedGroup?.name || 'Pilih Grup' }}
                    </h2>
                    <p class="text-xs text-(--color-text-muted)">
                        Total {{ fields.length }} field terkonfigurasi dalam grup ini.
                    </p>
                </div>

                <button
                    v-if="selectedSetupId"
                    type="button"
                    class="btn-primary inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs"
                    @click="openCreateModal">
                    <PlusIcon class="h-4 w-4" />
                    Tambah Field
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead class="bg-(--color-surface-muted)">
                        <tr>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Urutan
                            </th>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Nama Field
                            </th>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Tipe Input
                            </th>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Opsi Pilihan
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
                        <tr v-if="fields.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-(--color-text-muted)">
                                Belum ada field verifikasi pada grup ini.
                            </td>
                        </tr>
                        <tr
                            v-for="field in fields"
                            :key="field.id"
                            class="transition-colors hover:bg-(--color-surface-muted)/50">
                            <td class="px-4 py-3 font-mono text-xs text-(--color-text-muted)">
                                {{ field.sort_order }}
                            </td>
                            <td class="px-4 py-3 font-medium text-(--color-text)">
                                {{ field.name }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center rounded-md border border-(--card-border) bg-(--color-surface-muted) px-2 py-0.5 text-xs text-(--color-text)">
                                    {{ getTypeLabel(field.type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="field.field_value?.length" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="opt in field.field_value"
                                        :key="opt.id"
                                        class="inline-flex items-center rounded-full border border-(--card-border) bg-(--color-bg) px-2 py-0.5 text-xs text-(--color-text-muted)">
                                        {{ opt.name }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-(--color-text-muted)">-</span>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    class="inline-flex cursor-pointer items-center rounded-full px-2.5 py-0.5 text-xs font-medium transition-colors"
                                    :class="
                                        Number(field.status) === 1
                                            ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-400'
                                    "
                                    @click="toggleFieldStatus(field)">
                                    {{ Number(field.status) === 1 ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="rounded-md border border-(--card-border) p-1.5 text-(--color-text-muted) transition-colors hover:bg-(--color-surface-muted) hover:text-(--primary-color)"
                                        title="Edit field"
                                        @click="openEditModal(field)">
                                        <PencilSquareIcon class="h-4 w-4" />
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-md border border-(--card-border) p-1.5 text-red-500 transition-colors hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/30"
                                        title="Hapus field"
                                        @click="confirmDelete(field)">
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

    <!-- Modal Tambah / Edit Field Verifikasi -->
    <Modal :show="showFormModal" size="xl" @close="closeFormModal">
        <template #title>
            {{ editingField ? 'Edit Field Verifikasi' : 'Tambah Field Verifikasi Baru' }}
        </template>

        <form id="verif-field-form" class="max-h-[70vh] space-y-4 overflow-y-auto pr-1" @submit.prevent="submitForm">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <FormSelect
                    v-model="form.id_setup"
                    label="Grup Verifikasi"
                    :options="groupOptions"
                    :error="form.errors.id_setup"
                    required />

                <FormSelect
                    v-model="form.type"
                    label="Tipe Input"
                    :options="fieldTypes"
                    :error="form.errors.type"
                    required />
            </div>

            <FormInput
                v-model="form.name"
                label="Nama Field"
                placeholder="Contoh: Foto Tampak Depan / Status Kepemilikan"
                :error="form.errors.name"
                required />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <FormInput
                    v-model="form.sort_order"
                    label="Urutan Tampil"
                    type="number"
                    placeholder="1"
                    :error="form.errors.sort_order"
                    required />

                <FormSelect
                    v-model="form.status"
                    label="Status"
                    :options="statusOptions"
                    :error="form.errors.status"
                    required />
            </div>

            <!-- Editor Opsi Pilihan untuk Radio / Select / Checkbox -->
            <div
                v-if="requiresOptions"
                class="rounded-lg border border-(--card-border) bg-(--color-surface-muted)/40 p-3.5">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-semibold text-(--color-text) uppercase">
                            Daftar Pilihan Opsi
                        </h3>
                        <p class="text-[11px] text-(--color-text-muted)">
                            ID opsi lama dipertahankan otomatis saat diedit agar riwayat verifikasi tetap cocok.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn-secondary inline-flex items-center gap-1 px-2.5 py-1 text-xs"
                        @click="addOptionRow">
                        <PlusIcon class="h-3.5 w-3.5" />
                        Tambah Opsi
                    </button>
                </div>

                <p v-if="form.errors.options" class="mb-2 text-xs text-red-600">
                    {{ form.errors.options }}
                </p>

                <div v-if="form.options.length === 0" class="py-4 text-center text-xs text-(--color-text-muted)">
                    Belum ada opsi. Klik "Tambah Opsi" untuk menambahkan pilihan (misal: Ya / Tidak).
                </div>

                <div v-else class="space-y-2">
                    <div
                        v-for="(option, index) in form.options"
                        :key="index"
                        class="grid grid-cols-12 items-start gap-2">
                        <div class="col-span-7">
                            <input
                                v-model="option.name"
                                type="text"
                                placeholder="Nama opsi (misal: Ya)"
                                class="form-input py-1.5 text-xs" />
                            <p v-if="form.errors[`options.${index}.name`]" class="mt-1 text-[11px] text-red-600">
                                {{ form.errors[`options.${index}.name`] }}
                            </p>
                        </div>
                        <div class="col-span-3">
                            <input
                                v-model="option.sort_order"
                                type="number"
                                min="0"
                                placeholder="Urutan"
                                class="form-input py-1.5 text-xs" />
                        </div>
                        <div class="col-span-2 flex justify-end">
                            <button
                                type="button"
                                class="rounded-md border border-(--card-border) p-1.5 text-red-500 transition-colors hover:bg-red-50 dark:hover:bg-red-950/30"
                                title="Hapus baris opsi"
                                @click="removeOptionRow(index)">
                                <TrashIcon class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-2 text-xs" @click="closeFormModal">
                    Batal
                </button>
                <button
                    type="submit"
                    form="verif-field-form"
                    class="btn-primary px-3.5 py-2 text-xs"
                    :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Konfirmasi Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="closeDeleteModal">
        <template #title>Hapus Field Verifikasi</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus field
            <strong class="text-(--color-text)">{{ fieldToDelete?.name }}</strong>
            beserta seluruh opsi pilihannya?
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-2 text-xs" @click="closeDeleteModal">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3.5 py-2 text-xs" @click="destroyField">
                    Hapus
                </button>
            </div>
        </template>
    </Modal>
</template>
