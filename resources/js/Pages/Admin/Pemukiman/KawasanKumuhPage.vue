<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, nextTick, ref, watch } from 'vue'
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
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    items: { type: Object, required: true },
    totals: { type: Object, default: () => ({}) },
    kecamatan: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const searchQuery = ref(props.filters?.search || '')
const filterKecamatan = ref(props.filters?.id_kecamatan ? String(props.filters.id_kecamatan) : '')

const showFormModal = ref(false)
const showDeleteModal = ref(false)
const editingItem = ref(null)
const deletingItem = ref(null)

const kelurahans = ref([])
const loadingKelurahan = ref(false)
const isHydratingEdit = ref(false)

const form = useForm({
    id_kecamatan: '',
    id_kelurahan: '',
    jml_rumah: '0',
    jml_kk: '0',
})

const kecamatanFilterOptions = computed(() => [
    { value: '', label: 'Semua Kecamatan' },
    ...props.kecamatan.map(k => ({ value: String(k.id), label: k.name })),
])

const kecamatanFormOptions = computed(() =>
    props.kecamatan.map(k => ({ value: String(k.id), label: k.name }))
)

const kelurahanFormOptions = computed(() =>
    kelurahans.value.map(v => ({ value: String(v.id), label: v.name }))
)

const applyFilters = () => {
    router.get(
        route('admin.pemukiman.kawasan-kumuh.index'),
        {
            search: searchQuery.value || undefined,
            id_kecamatan: filterKecamatan.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    )
}

let searchTimer = null
watch(searchQuery, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => applyFilters(), 350)
})

const loadKelurahanForDistrict = async (districtId, keepSelected = false) => {
    if (!keepSelected) {
        form.id_kelurahan = ''
    }
    if (!districtId) {
        kelurahans.value = []
        return
    }
    loadingKelurahan.value = true
    try {
        const res = await axios.get(route('wilayah.kelurahan', districtId))
        kelurahans.value = res.data || []
    } catch {
        kelurahans.value = []
    } finally {
        loadingKelurahan.value = false
    }
}

watch(
    () => form.id_kecamatan,
    (newVal, oldVal) => {
        if (isHydratingEdit.value) return
        if (newVal !== oldVal && showFormModal.value) {
            loadKelurahanForDistrict(newVal, false)
        }
    }
)

const openCreateModal = () => {
    editingItem.value = null
    form.clearErrors()
    form.id_kecamatan = ''
    form.id_kelurahan = ''
    form.jml_rumah = '0'
    form.jml_kk = '0'
    kelurahans.value = []
    showFormModal.value = true
}

const openEditModal = async item => {
    isHydratingEdit.value = true
    editingItem.value = item
    form.clearErrors()
    form.id_kecamatan = String(item.id_kecamatan || '')
    form.id_kelurahan = String(item.id_kelurahan || '')
    form.jml_rumah = String(item.jml_rumah ?? 0)
    form.jml_kk = String(item.jml_kk ?? 0)
    showFormModal.value = true
    await loadKelurahanForDistrict(form.id_kecamatan, true)
    await nextTick()
    isHydratingEdit.value = false
}

const closeFormModal = () => {
    showFormModal.value = false
    editingItem.value = null
    form.reset()
    form.clearErrors()
}

const submitForm = () => {
    const payload = {
        id_kecamatan: form.id_kecamatan,
        id_kelurahan: form.id_kelurahan,
        jml_rumah: Number(form.jml_rumah || 0),
        jml_kk: Number(form.jml_kk || 0),
    }

    if (editingItem.value) {
        form.transform(() => payload).put(
            route('admin.pemukiman.kawasan-kumuh.update', editingItem.value.id),
            {
                preserveScroll: true,
                onSuccess: () => closeFormModal(),
            }
        )
        return
    }

    form.transform(() => payload).post(route('admin.pemukiman.kawasan-kumuh.store'), {
        preserveScroll: true,
        onSuccess: () => closeFormModal(),
    })
}

const confirmDelete = item => {
    deletingItem.value = item
    showDeleteModal.value = true
}

const destroyItem = () => {
    if (!deletingItem.value) return
    router.delete(route('admin.pemukiman.kawasan-kumuh.destroy', deletingItem.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false
            deletingItem.value = null
        },
    })
}
</script>

<template>
    <Head title="Manajemen Kawasan Kumuh" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Data Kawasan Kumuh"
            description="Pendataan jumlah rumah dan kepala keluarga (KK) pada kawasan kumuh Kota Banjarmasin."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'WebGIS & Pemukiman' },
                { label: 'Kawasan Kumuh' },
            ]">
            <template #actions>
                <button
                    type="button"
                    class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs"
                    @click="openCreateModal">
                    <PlusIcon class="h-4 w-4" />
                    Tambah Kawasan Kumuh
                </button>
            </template>
        </PageHeader>

        <!-- Ringkasan -->
        <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-4">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">Total Lokasi</p>
                <p class="mt-1 text-xl font-bold text-(--color-text)">{{ totals.total_lokasi ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-4">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">Total Rumah</p>
                <p class="mt-1 text-xl font-bold text-(--primary-color)">{{ totals.total_rumah ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-4">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">Total KK</p>
                <p class="mt-1 text-xl font-bold text-(--color-text)">{{ totals.total_kk ?? 0 }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-(--card-border) bg-(--color-surface) p-4 sm:grid-cols-2">
            <div>
                <label class="form-label">Pencarian Wilayah</label>
                <div class="relative">
                    <MagnifyingGlassIcon
                        class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari kecamatan atau kelurahan..."
                        class="form-input py-2 pl-8 text-xs" />
                </div>
            </div>

            <FormSelect
                v-model="filterKecamatan"
                label="Filter Kecamatan"
                :options="kecamatanFilterOptions"
                @update:model-value="applyFilters" />
        </div>

        <!-- Tabel -->
        <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead class="bg-(--color-surface-muted)">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Kecamatan
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Kelurahan
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                Jumlah Rumah
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                Jumlah KK
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-if="!items.data?.length">
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-(--color-text-muted)">
                                Belum ada data kawasan kumuh.
                            </td>
                        </tr>
                        <tr
                            v-for="item in items.data"
                            :key="item.id"
                            class="transition-colors hover:bg-(--color-surface-muted)/50">
                            <td class="px-4 py-3 text-xs font-medium text-(--color-text)">
                                {{ item.kecamatan?.name || item.id_kecamatan }}
                            </td>
                            <td class="px-4 py-3 text-xs text-(--color-text)">
                                {{ item.kelurahan?.name || item.id_kelurahan }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-(--color-text)">
                                {{ item.jml_rumah }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-(--color-text)">
                                {{ item.jml_kk }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        aria-label="Edit kawasan kumuh"
                                        title="Edit"
                                        class="rounded-md border border-(--card-border) p-1.5 text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--primary-color)"
                                        @click="openEditModal(item)">
                                        <PencilSquareIcon class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Hapus kawasan kumuh"
                                        title="Hapus"
                                        class="rounded-md border border-(--card-border) p-1.5 text-red-500 hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/30"
                                        @click="confirmDelete(item)">
                                        <TrashIcon class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="items.links?.length > 3"
                class="flex items-center justify-between border-t border-(--card-border) px-4 py-3">
                <p class="text-xs text-(--color-text-muted)">
                    Menampilkan {{ items.from || 0 }}–{{ items.to || 0 }} dari {{ items.total || 0 }} data
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, idx) in items.links" :key="idx">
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

    <!-- Modal Tambah / Edit -->
    <Modal :show="showFormModal" size="md" @close="closeFormModal">
        <template #title>{{ editingItem ? 'Edit Kawasan Kumuh' : 'Tambah Kawasan Kumuh' }}</template>

        <form id="kumuh-form" class="space-y-4" @submit.prevent="submitForm">
            <FormSelect
                v-model="form.id_kecamatan"
                label="Kecamatan"
                :options="kecamatanFormOptions"
                :error="form.errors.id_kecamatan"
                required />

            <FormSelect
                v-model="form.id_kelurahan"
                label="Kelurahan"
                :disabled="!form.id_kecamatan"
                :loading="loadingKelurahan"
                :options="kelurahanFormOptions"
                :error="form.errors.id_kelurahan"
                required />

            <div class="grid grid-cols-2 gap-4">
                <FormInput
                    v-model="form.jml_rumah"
                    label="Jumlah Rumah"
                    type="number"
                    :error="form.errors.jml_rumah"
                    required />

                <FormInput
                    v-model="form.jml_kk"
                    label="Jumlah KK"
                    type="number"
                    :error="form.errors.jml_kk"
                    required />
            </div>
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3.5 py-1.5 text-xs" @click="closeFormModal">
                    Batal
                </button>
                <button
                    type="submit"
                    form="kumuh-form"
                    class="btn-primary px-3.5 py-1.5 text-xs"
                    :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="showDeleteModal = false">
        <template #title>Hapus Data Kawasan Kumuh</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus data kawasan kumuh kelurahan
            <strong class="text-(--color-text)">{{ deletingItem?.kelurahan?.name || '-' }}</strong>?
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showDeleteModal = false">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3 py-1.5 text-xs" @click="destroyItem">
                    Hapus
                </button>
            </div>
        </template>
    </Modal>
</template>
