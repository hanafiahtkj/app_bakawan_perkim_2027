<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    MapPinIcon,
    PlusIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    districts: {
        type: Array,
        default: () => [],
    },
    selectedDistrictId: {
        type: String,
        default: null,
    },
    villages: {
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
const editingVillage = ref(null)
const villageToDelete = ref(null)

const form = useForm({
    id: '',
    district_id: props.selectedDistrictId || '',
    name: '',
})

const selectedDistrict = computed(
    () => props.districts.find(d => String(d.id) === String(props.selectedDistrictId)) || null
)

const districtOptions = computed(() =>
    props.districts.map(d => ({
        label: `${d.id} — ${d.name}`,
        value: String(d.id),
    }))
)

let searchTimeout = null
watch(searchQuery, newVal => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        router.get(
            route('admin.setup.wilayah.index'),
            {
                district_id: props.selectedDistrictId,
                search: newVal || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        )
    }, 300)
})

const selectDistrict = districtId => {
    searchQuery.value = ''
    router.get(
        route('admin.setup.wilayah.index'),
        { district_id: districtId },
        { preserveState: true, preserveScroll: true }
    )
}

const openCreateModal = () => {
    editingVillage.value = null
    form.clearErrors()
    form.id = ''
    form.district_id = props.selectedDistrictId || props.districts[0]?.id || ''
    form.name = ''
    showFormModal.value = true
}

const openEditModal = village => {
    editingVillage.value = village
    form.clearErrors()
    form.id = String(village.id)
    form.district_id = String(village.district_id)
    form.name = village.name
    showFormModal.value = true
}

const closeFormModal = () => {
    showFormModal.value = false
    editingVillage.value = null
    form.reset()
    form.clearErrors()
}

const submitForm = () => {
    if (editingVillage.value) {
        form.put(route('admin.setup.wilayah.villages.update', editingVillage.value.id), {
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        })
        return
    }

    form.post(route('admin.setup.wilayah.villages.store'), {
        preserveScroll: true,
        onSuccess: () => closeFormModal(),
    })
}

const isVillageUsed = village => Number(village.rtlh_count || 0) > 0 || Number(village.users_count || 0) > 0

const confirmDelete = village => {
    if (isVillageUsed(village)) return
    villageToDelete.value = village
    showDeleteModal.value = true
}

const closeDeleteModal = () => {
    showDeleteModal.value = false
    villageToDelete.value = null
}

const destroyVillage = () => {
    if (!villageToDelete.value) return
    router.delete(route('admin.setup.wilayah.villages.destroy', villageToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDeleteModal(),
    })
}
</script>

<template>
    <Head title="Setup Wilayah Banjarmasin" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Setup Wilayah Banjarmasin"
            description="Kelola daftar kecamatan dan kelurahan Kota Banjarmasin (kode wilayah 6371) untuk pendataan RTLH dan akun operator."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Master & Setup' },
                { label: 'Setup Wilayah' },
            ]" />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Panel Kiri: Daftar Kecamatan -->
            <div class="lg:col-span-4">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div class="border-b border-(--card-border) px-4 py-3.5">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-(--color-text)">
                            <MapPinIcon class="h-4 w-4 text-(--primary-color)" />
                            Kecamatan Kota Banjarmasin (6371)
                        </h2>
                    </div>

                    <ul class="divide-y divide-(--card-border) p-2">
                        <li v-for="district in districts" :key="district.id">
                            <button
                                type="button"
                                class="flex w-full cursor-pointer items-center justify-between rounded-lg px-3 py-2.5 text-left text-sm transition-colors"
                                :class="
                                    String(district.id) === String(selectedDistrictId)
                                        ? 'bg-(--color-surface-muted) font-semibold text-(--primary-color)'
                                        : 'text-(--color-text) hover:bg-(--color-surface-muted)'
                                "
                                @click="selectDistrict(district.id)">
                                <div class="min-w-0 pr-2">
                                    <p class="truncate">{{ district.name }}</p>
                                    <p class="font-mono text-xs text-(--color-text-muted)">
                                        Kode: {{ district.id }}
                                    </p>
                                </div>
                                <span
                                    class="inline-flex shrink-0 items-center rounded-full border border-(--card-border) bg-(--color-bg) px-2.5 py-0.5 text-xs font-medium text-(--color-text-muted)">
                                    {{ district.villages_count }} kelurahan
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Panel Kanan: Daftar Kelurahan -->
            <div class="lg:col-span-8">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div
                        class="flex flex-col gap-3 border-b border-(--card-border) px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-(--color-text)">
                                Kelurahan — {{ selectedDistrict?.name || 'Pilih Kecamatan' }}
                            </h2>
                            <p class="text-xs text-(--color-text-muted)">
                                Menampilkan {{ villages.length }} kelurahan terdaftar
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <div class="relative">
                                <MagnifyingGlassIcon
                                    class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                                <input
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Cari kode / nama kelurahan..."
                                    class="form-input w-full py-1.5 pl-8 text-xs sm:w-56" />
                            </div>

                            <button
                                type="button"
                                class="btn-primary inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs"
                                @click="openCreateModal">
                                <PlusIcon class="h-4 w-4" />
                                Tambah Kelurahan
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-(--card-border) text-sm">
                            <thead class="bg-(--color-surface-muted)">
                                <tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Kode Wilayah
                                    </th>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Nama Kelurahan
                                    </th>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Penggunaan Data
                                    </th>
                                    <th class="px-4 py-2.5 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-(--card-border)">
                                <tr v-if="villages.length === 0">
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-(--color-text-muted)">
                                        Belum ada data kelurahan yang cocok pada kecamatan ini.
                                    </td>
                                </tr>
                                <tr
                                    v-for="village in villages"
                                    :key="village.id"
                                    class="transition-colors hover:bg-(--color-surface-muted)/50">
                                    <td class="px-4 py-3 font-mono text-xs text-(--color-text-muted)">
                                        {{ village.id }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-(--color-text)">
                                        {{ village.name }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1.5 text-xs">
                                            <span
                                                class="inline-flex items-center rounded-md border border-(--card-border) bg-(--color-surface-muted) px-2 py-0.5 text-(--color-text-muted)">
                                                {{ village.rtlh_count }} RTLH
                                            </span>
                                            <span
                                                class="inline-flex items-center rounded-md border border-(--card-border) bg-(--color-surface-muted) px-2 py-0.5 text-(--color-text-muted)">
                                                {{ village.users_count }} Akun
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-md border border-(--card-border) p-1.5 text-(--color-text-muted) transition-colors hover:bg-(--color-surface-muted) hover:text-(--primary-color)"
                                                title="Edit kelurahan"
                                                @click="openEditModal(village)">
                                                <PencilSquareIcon class="h-4 w-4" />
                                            </button>

                                            <button
                                                type="button"
                                                :disabled="isVillageUsed(village)"
                                                class="rounded-md border border-(--card-border) p-1.5 transition-colors"
                                                :class="
                                                    isVillageUsed(village)
                                                        ? 'cursor-not-allowed text-(--color-text-muted)/40'
                                                        : 'text-red-500 hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/30'
                                                "
                                                :title="
                                                    isVillageUsed(village)
                                                        ? 'Kelurahan masih digunakan oleh data RTLH atau akun'
                                                        : 'Hapus kelurahan'
                                                "
                                                @click="confirmDelete(village)">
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

    <!-- Modal Tambah / Edit Kelurahan -->
    <Modal :show="showFormModal" size="md" @close="closeFormModal">
        <template #title>
            {{ editingVillage ? 'Edit Kelurahan' : 'Tambah Kelurahan Baru' }}
        </template>

        <form id="village-form" class="space-y-4" @submit.prevent="submitForm">
            <FormSelect
                v-model="form.district_id"
                label="Kecamatan"
                :options="districtOptions"
                :error="form.errors.district_id"
                required />

            <FormInput
                v-model="form.id"
                label="Kode Wilayah Kelurahan (10 Digit)"
                placeholder="Contoh: 6371010001"
                :disabled="Boolean(editingVillage)"
                :error="form.errors.id"
                help="Mengacu pada kode Kemendagri / Laravolt (10 digit angka). Kode tidak dapat diubah setelah disimpan."
                required />

            <FormInput
                v-model="form.name"
                label="Nama Kelurahan"
                placeholder="Contoh: MANTUIL"
                :error="form.errors.name"
                required />
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-2 text-xs" @click="closeFormModal">
                    Batal
                </button>
                <button
                    type="submit"
                    form="village-form"
                    class="btn-primary px-3.5 py-2 text-xs"
                    :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Konfirmasi Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="closeDeleteModal">
        <template #title>Hapus Kelurahan</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus kelurahan
            <strong class="text-(--color-text)">{{ villageToDelete?.name }}</strong>
            ({{ villageToDelete?.id }})? Tindakan ini tidak dapat dibatalkan.
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-2 text-xs" @click="closeDeleteModal">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3.5 py-2 text-xs" @click="destroyVillage">
                    Hapus
                </button>
            </div>
        </template>
    </Modal>
</template>
