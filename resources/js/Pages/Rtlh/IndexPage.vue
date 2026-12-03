<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    PlusIcon,
    ArrowUpTrayIcon,
    ArrowDownTrayIcon,
    MagnifyingGlassIcon,
    EyeIcon,
    PencilSquareIcon,
    TrashIcon,
    CheckBadgeIcon,
    ClipboardDocumentCheckIcon,
    FunnelIcon,
    ViewColumnsIcon,
    ChevronDownIcon,
    ArrowUturnLeftIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    rtlhs: { type: Object, required: true },
    summary: { type: Object, default: () => ({}) },
    kecamatan: { type: Array, default: () => [] },
    kelurahanOptions: { type: Array, default: () => [] },
    setupColumns: { type: Array, default: () => [] },
    sttsVerifOptions: { type: Array, default: () => [] },
    sttsRealisasiOptions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
})

const STORAGE_COL_KEY = 'bakawan_rtlh_visible_columns_v3'
const DEFAULT_VISIBLE_COLUMNS = ['nik_nama', 'wilayah', 'verifikasi', 'catatan', 'realisasi', 'tanggal']

const filterState = ref({
    search: props.filters?.search || '',
    id_kecamatan: props.filters?.id_kecamatan ? String(props.filters.id_kecamatan) : '',
    id_kelurahan: props.filters?.id_kelurahan ? String(props.filters.id_kelurahan) : '',
    stts_verif: props.filters?.stts_verif ? String(props.filters.stts_verif) : 'all',
    stts_realisasi: props.filters?.stts_realisasi ? String(props.filters.stts_realisasi) : 'all',
    sort: props.filters?.sort === 'oldest' ? 'oldest' : 'latest',
    per_page: Number(props.filters?.per_page || 15),
})

const kelurahans = ref(props.kelurahanOptions || [])
const loadingKelurahan = ref(false)

const showDeleteModal = ref(false)
const rtlhToDelete = ref(null)

const showRealisasiModal = ref(false)
const rtlhToRealize = ref(null)
const realisasiForm = useForm({
    stts_realisasi: '',
})

const showColumnModal = ref(false)
const columnSearchQuery = ref('')
const visibleColumns = ref([...DEFAULT_VISIBLE_COLUMNS])

const showCatatanModal = ref(false)
const selectedCatatanItem = ref(null)

const showCancelVerifModal = ref(false)
const rtlhToCancelVerif = ref(null)
const cancellingVerif = ref(false)

const openActionItem = ref(null)
const actionMenuStyle = ref({})

const closeActionMenu = () => {
    openActionItem.value = null
}

const handleActionKeydown = event => {
    if (event.key === 'Escape') {
        closeActionMenu()
    }
}

const toggleActionMenu = (item, event) => {
    if (openActionItem.value?.id === item.id) {
        closeActionMenu()
        return
    }

    const rect = event.currentTarget.getBoundingClientRect()
    const right = Math.max(8, window.innerWidth - rect.right)
    const spaceBelow = window.innerHeight - rect.bottom

    if (spaceBelow < 230 && rect.top > 230) {
        actionMenuStyle.value = {
            right: `${right}px`,
            bottom: `${window.innerHeight - rect.top + 6}px`,
        }
    } else {
        actionMenuStyle.value = {
            right: `${right}px`,
            top: `${rect.bottom + 6}px`,
        }
    }

    openActionItem.value = item
}

const coreColumns = [
    { key: 'nik_nama', label: 'NIK / Nama Pemohon', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'wilayah', label: 'Wilayah & Alamat', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'verifikasi', label: 'Verifikasi', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'catatan', label: 'Catatan', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'realisasi', label: 'Realisasi', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'tanggal', label: 'Tanggal', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'pengusul', label: 'Pengusul', group: 'Kolom Utama & Tambahan', kind: 'core' },
    { key: 'no_kk', label: 'No. KK', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'tgl_lahir', label: 'Tanggal Lahir', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'pernah_dibantu', label: 'Pernah Dibantu', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'bantuan_dari', label: 'Bantuan Dari', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'jml_kk', label: 'Jumlah KK', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'jml_penghuni', label: 'Jumlah Penghuni', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'ukuran_rumah', label: 'Ukuran Rumah', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'koordinat_rumah', label: 'Koordinat', group: 'Kolom Utama & Tambahan', kind: 'extra' },
    { key: 'bukti_kepemilikan', label: 'Bukti Kepemilikan', group: 'Kolom Utama & Tambahan', kind: 'extra' },
]

const allColumns = computed(() => [
    ...coreColumns,
    ...props.setupColumns.map(col => ({
        key: col.key,
        label: col.label,
        group: col.group || 'Setup RTLH',
        kind: 'extra',
    })),
])

const validColumnKeys = computed(() => new Set(allColumns.value.map(c => c.key)))

const saveVisibleColumns = cols => {
    if (typeof window === 'undefined') return
    try {
        localStorage.setItem(STORAGE_COL_KEY, JSON.stringify(cols))
    } catch {
        // Abaikan jika penyimpanan lokal dibatasi browser
    }
}

onMounted(() => {
    if (typeof window === 'undefined') return
    document.addEventListener('click', closeActionMenu)
    document.addEventListener('keydown', handleActionKeydown)
    window.addEventListener('scroll', closeActionMenu, true)
    window.addEventListener('resize', closeActionMenu)

    try {
        const raw = localStorage.getItem(STORAGE_COL_KEY)
        if (!raw) return
        const parsed = JSON.parse(raw)
        if (Array.isArray(parsed)) {
            const filtered = parsed.filter(key => validColumnKeys.value.has(key))
            if (filtered.length > 0) {
                visibleColumns.value = filtered
            }
        }
    } catch {
        // Gunakan kolom default jika data lokal tidak valid
    }
})

onBeforeUnmount(() => {
    if (typeof window === 'undefined') return
    document.removeEventListener('click', closeActionMenu)
    document.removeEventListener('keydown', handleActionKeydown)
    window.removeEventListener('scroll', closeActionMenu, true)
    window.removeEventListener('resize', closeActionMenu)
})

const isColVisible = key => visibleColumns.value.includes(key)

const toggleColumn = key => {
    const exists = visibleColumns.value.includes(key)
    if (exists) {
        if (visibleColumns.value.length <= 1) return
        visibleColumns.value = visibleColumns.value.filter(item => item !== key)
    } else {
        visibleColumns.value = [...visibleColumns.value, key]
    }
    saveVisibleColumns(visibleColumns.value)
}

const showAllColumns = () => {
    visibleColumns.value = allColumns.value.map(c => c.key)
    saveVisibleColumns(visibleColumns.value)
}

const resetDefaultColumns = () => {
    visibleColumns.value = [...DEFAULT_VISIBLE_COLUMNS]
    saveVisibleColumns(visibleColumns.value)
}

const allColumnsVisible = computed(
    () => allColumns.value.length > 0 && visibleColumns.value.length >= allColumns.value.length
)

const activeExtraColumns = computed(() =>
    allColumns.value.filter(col => col.kind === 'extra' && isColVisible(col.key))
)

const visibleTableColspan = computed(() => visibleColumns.value.length + 1)
const useStickyActions = computed(() => visibleColumns.value.length > DEFAULT_VISIBLE_COLUMNS.length)

const columnGroups = computed(() => {
    const q = columnSearchQuery.value.trim().toLowerCase()
    const groupOrder = [
        'Kolom Utama & Tambahan',
        'Identitas & Sosial',
        'Kondisi & Aset Rumah',
        'Kelayakan & Sanitasi',
    ]
    const grouped = new Map()

    for (const col of allColumns.value) {
        if (q && !col.label.toLowerCase().includes(q) && !col.group.toLowerCase().includes(q)) {
            continue
        }
        if (!grouped.has(col.group)) grouped.set(col.group, [])
        grouped.get(col.group).push(col)
    }

    return groupOrder
        .filter(name => grouped.has(name))
        .map(name => ({ name, items: grouped.get(name) }))
})

const kecamatanSelectOptions = computed(() => [
    { value: '', label: 'Semua Kecamatan' },
    ...props.kecamatan.map(k => ({ value: String(k.id), label: k.name })),
])

const kelurahanSelectOptions = computed(() => [
    { value: '', label: 'Semua Kelurahan' },
    ...kelurahans.value.map(v => ({ value: String(v.id), label: v.name })),
])

const verifSelectOptions = computed(() => [
    { value: 'all', label: 'Semua Status Verifikasi' },
    { value: 'menunggu', label: 'Menunggu Verifikasi' },
    { value: 'perbaikan', label: 'Perlu Perbaikan / Selesai Diperbaiki' },
    ...props.sttsVerifOptions.map(s => ({ value: String(s.id), label: s.name })),
])

const realisasiSelectOptions = computed(() => [
    { value: 'all', label: 'Semua Realisasi' },
    { value: 'belum', label: 'Belum Direalisasi' },
    ...props.sttsRealisasiOptions.map(s => ({ value: String(s.id), label: s.name })),
])

const realisasiModalOptions = computed(() => [
    { value: '', label: 'Belum Direalisasi' },
    ...props.sttsRealisasiOptions.map(s => ({ value: String(s.id), label: s.name })),
])

const buildFilterParams = () => ({
    search: filterState.value.search || undefined,
    id_kecamatan: filterState.value.id_kecamatan || undefined,
    id_kelurahan: filterState.value.id_kelurahan || undefined,
    stts_verif: filterState.value.stts_verif !== 'all' ? filterState.value.stts_verif : undefined,
    stts_realisasi:
        filterState.value.stts_realisasi !== 'all' ? filterState.value.stts_realisasi : undefined,
    sort: filterState.value.sort !== 'latest' ? filterState.value.sort : undefined,
    per_page: filterState.value.per_page !== 15 ? filterState.value.per_page : undefined,
})

const applyFilters = () => {
    router.get(route('rtlh.index'), buildFilterParams(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

const applyKpiFilter = (verif, realisasi) => {
    filterState.value.stts_verif = verif
    filterState.value.stts_realisasi = realisasi
    applyFilters()
}

let searchTimer = null
watch(
    () => filterState.value.search,
    val => {
        if ((val || '') === (props.filters?.search || '')) return
        clearTimeout(searchTimer)
        searchTimer = setTimeout(() => applyFilters(), 350)
    }
)

watch(
    () => filterState.value.id_kecamatan,
    async (districtId, prevId) => {
        if (districtId === prevId) return
        filterState.value.id_kelurahan = ''
        if (!districtId) {
            kelurahans.value = []
            applyFilters()
            return
        }
        loadingKelurahan.value = true
        try {
            const response = await axios.get(route('wilayah.kelurahan', districtId))
            kelurahans.value = response.data || []
        } catch {
            kelurahans.value = []
        } finally {
            loadingKelurahan.value = false
            applyFilters()
        }
    }
)

const resetFilters = () => {
    filterState.value = {
        search: '',
        id_kecamatan: '',
        id_kelurahan: '',
        stts_verif: 'all',
        stts_realisasi: 'all',
        sort: 'latest',
        per_page: 15,
    }
    kelurahans.value = []
    router.get(route('rtlh.index'), {}, { preserveState: true, replace: true })
}

const exportExcelUrl = computed(() => route('rtlh.export.excel', buildFilterParams()))
const exportJsonUrl = computed(() => route('rtlh.export.json', buildFilterParams()))

const formatNumber = val => new Intl.NumberFormat('id-ID').format(Number(val ?? 0))

const getVerifBadgeClass = stts => {
    if (stts === 1) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
    if (stts === 2) return 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300'
    if (stts === 3) return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
    if (stts === 4) return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
    return 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'
}

const getRealisasiBadgeClass = stts => {
    if (stts === 1) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
    if (stts === 2) return 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
    return 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400'
}

const openRealisasiModal = row => {
    rtlhToRealize.value = row
    realisasiForm.clearErrors()
    realisasiForm.stts_realisasi = row.stts_realisasi ? String(row.stts_realisasi) : ''
    showRealisasiModal.value = true
}

const openCatatanModal = row => {
    selectedCatatanItem.value = row
    showCatatanModal.value = true
}

const getCatatanTextClass = stts => {
    if (stts === 2) return 'text-red-700 dark:text-red-300'
    if (stts === 3) return 'text-amber-700 dark:text-amber-300'
    return 'text-(--color-text-muted)'
}

const submitRealisasi = () => {
    if (!rtlhToRealize.value) return
    realisasiForm
        .transform(data => ({
            stts_realisasi: data.stts_realisasi ? Number(data.stts_realisasi) : null,
        }))
        .patch(route('rtlh.realisasi.update', rtlhToRealize.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showRealisasiModal.value = false
                rtlhToRealize.value = null
            },
        })
}

const confirmDelete = row => {
    rtlhToDelete.value = row
    showDeleteModal.value = true
}

const confirmCancelVerif = row => {
    rtlhToCancelVerif.value = row
    showCancelVerifModal.value = true
}

const submitCancelVerif = () => {
    if (!rtlhToCancelVerif.value || cancellingVerif.value) return
    router.delete(route('rtlh.verif.cancel', rtlhToCancelVerif.value.id), {
        preserveScroll: true,
        onStart: () => {
            cancellingVerif.value = true
        },
        onFinish: () => {
            cancellingVerif.value = false
        },
        onSuccess: () => {
            showCancelVerifModal.value = false
            rtlhToCancelVerif.value = null
        },
    })
}

const destroyRtlh = () => {
    if (!rtlhToDelete.value) return
    router.delete(route('rtlh.destroy', rtlhToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false
            rtlhToDelete.value = null
        },
    })
}
</script>

<template>
    <Head title="Daftar Data RTLH" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Daftar Data RTLH"
            description="Manajemen usulan Rumah Tidak Layak Huni (RTLH) Kota Banjarmasin."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Data RTLH' },
            ]">
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="can.export"
                        :href="exportExcelUrl"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ArrowDownTrayIcon class="h-4 w-4" />
                        Export Excel
                    </a>
                    <a
                        v-if="can.export"
                        :href="exportJsonUrl"
                        target="_blank"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ArrowDownTrayIcon class="h-4 w-4" />
                        JSON
                    </a>
                    <Link
                        v-if="can.import"
                        :href="route('rtlh.import.index')"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ArrowUpTrayIcon class="h-4 w-4" />
                        Import Excel
                    </Link>
                    <Link
                        v-if="can.create"
                        :href="route('rtlh.create')"
                        class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
                        <PlusIcon class="h-4 w-4" />
                        Tambah RTLH
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- Ringkasan KPI (Klik untuk Filter Cepat) -->
        <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <button
                type="button"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5 text-left transition hover:border-blue-300"
                :class="
                    filterState.stts_verif === 'all' && filterState.stts_realisasi === 'all'
                        ? 'ring-2 ring-blue-600/60'
                        : ''
                "
                @click="applyKpiFilter('all', 'all')">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">Total RTLH</p>
                <p class="mt-1 text-xl font-bold text-(--color-text)">{{ formatNumber(summary.total ?? 0) }}</p>
            </button>
            <button
                type="button"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5 text-left transition hover:border-blue-300"
                :class="filterState.stts_verif === 'menunggu' ? 'ring-2 ring-blue-600/60' : ''"
                @click="applyKpiFilter('menunggu', 'all')">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">Menunggu</p>
                <p class="mt-1 text-xl font-bold text-(--color-text)">{{ formatNumber(summary.menunggu ?? 0) }}</p>
            </button>
            <button
                type="button"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5 text-left transition hover:border-emerald-300"
                :class="filterState.stts_verif === '1' ? 'ring-2 ring-emerald-500/70' : ''"
                @click="applyKpiFilter('1', 'all')">
                <p class="text-[11px] font-medium text-emerald-600 uppercase">Diterima</p>
                <p class="mt-1 text-xl font-bold text-emerald-600">{{ formatNumber(summary.diterima ?? 0) }}</p>
            </button>
            <button
                type="button"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5 text-left transition hover:border-amber-300"
                :class="filterState.stts_verif === 'perbaikan' ? 'ring-2 ring-amber-500/70' : ''"
                @click="applyKpiFilter('perbaikan', 'all')">
                <p class="text-[11px] font-medium text-amber-600 uppercase">Perbaikan</p>
                <p class="mt-1 text-xl font-bold text-amber-600">{{ formatNumber(summary.perbaikan ?? 0) }}</p>
            </button>
            <button
                type="button"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5 text-left transition hover:border-red-300"
                :class="filterState.stts_verif === '2' ? 'ring-2 ring-red-500/70' : ''"
                @click="applyKpiFilter('2', 'all')">
                <p class="text-[11px] font-medium text-red-600 uppercase">Ditolak</p>
                <p class="mt-1 text-xl font-bold text-red-600">{{ formatNumber(summary.ditolak ?? 0) }}</p>
            </button>
            <button
                type="button"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5 text-left transition hover:border-blue-300"
                :class="filterState.stts_realisasi === '1' ? 'ring-2 ring-blue-600/70' : ''"
                @click="applyKpiFilter('all', '1')">
                <p class="text-[11px] font-medium text-(--primary-color) uppercase">Realisasi</p>
                <p class="mt-1 text-xl font-bold text-(--primary-color)">
                    {{ formatNumber(summary.realisasi ?? 0) }}
                </p>
            </button>
        </div>

        <!-- Bar Filter -->
        <div class="mb-5 rounded-xl border border-(--card-border) bg-(--color-surface) p-4">
            <div class="mb-3 flex items-center justify-between">
                <span class="flex items-center gap-1.5 text-xs font-semibold text-(--color-text-muted) uppercase">
                    <FunnelIcon class="h-3.5 w-3.5" />
                    Filter Data RTLH
                </span>
                <button
                    type="button"
                    class="text-xs text-(--primary-color) hover:underline"
                    @click="resetFilters">
                    Reset Filter
                </button>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="form-label">Pencarian</label>
                    <div class="relative">
                        <MagnifyingGlassIcon
                            class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="NIK / KK / Nama / Alamat..."
                            class="form-input py-2 pl-8 text-xs" />
                    </div>
                </div>

                <FormSelect
                    v-model="filterState.id_kecamatan"
                    label="Kecamatan"
                    :options="kecamatanSelectOptions" />

                <FormSelect
                    v-model="filterState.id_kelurahan"
                    label="Kelurahan"
                    :disabled="!filterState.id_kecamatan"
                    :loading="loadingKelurahan"
                    :options="kelurahanSelectOptions"
                    @update:model-value="applyFilters" />

                <FormSelect
                    v-model="filterState.stts_verif"
                    label="Status Verifikasi"
                    :options="verifSelectOptions"
                    @update:model-value="applyFilters" />

                <FormSelect
                    v-model="filterState.stts_realisasi"
                    label="Status Realisasi"
                    :options="realisasiSelectOptions"
                    @update:model-value="applyFilters" />
            </div>
        </div>

        <!-- Tabel Data RTLH -->
        <div class="overflow-hidden rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <!-- Toolbar Tabel: Sort, Per Page, dan Show / Hide Kolom -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-(--card-border) px-4 py-3">
                <p class="text-xs text-(--color-text-muted)">
                    Menampilkan
                    <strong class="font-semibold text-(--color-text)">{{ formatNumber(rtlhs.from || 0) }}–{{ formatNumber(rtlhs.to || 0) }}</strong>
                    dari
                    <strong class="font-semibold text-(--color-text)">{{ formatNumber(rtlhs.total || 0) }}</strong>
                    data RTLH
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1.5 text-xs text-(--color-text-muted)">
                        <label for="rtlh-sort" class="whitespace-nowrap">Urutkan</label>
                        <select
                            id="rtlh-sort"
                            v-model="filterState.sort"
                            class="form-input w-auto py-1.5 pr-7 text-xs"
                            @change="applyFilters">
                            <option value="latest">Terbaru</option>
                            <option value="oldest">Terlama</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-1.5 text-xs text-(--color-text-muted)">
                        <label for="rtlh-per-page" class="whitespace-nowrap">Baris</label>
                        <select
                            id="rtlh-per-page"
                            v-model.number="filterState.per_page"
                            class="form-input w-auto py-1.5 pr-7 text-xs"
                            @change="applyFilters">
                            <option :value="10">10</option>
                            <option :value="15">15</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </div>

                    <button
                        type="button"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-1.5 text-xs"
                        @click="allColumnsVisible ? resetDefaultColumns() : showAllColumns()">
                        {{ allColumnsVisible ? 'Ringkas Kolom' : 'Tampilkan Semua Kolom' }}
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-800/60 dark:bg-blue-950/50 dark:text-blue-300 dark:hover:bg-blue-900/60"
                        @click="showColumnModal = true">
                        <ViewColumnsIcon class="h-4 w-4" />
                        Show / Hide Kolom ({{ visibleColumns.length }}/{{ allColumns.length }})
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead class="bg-(--color-surface-muted)">
                        <tr>
                            <th
                                v-if="isColVisible('nik_nama')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                NIK / Nama Pemohon
                            </th>
                            <th
                                v-if="isColVisible('wilayah')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                Wilayah &amp; Alamat
                            </th>
                            <th
                                v-if="isColVisible('verifikasi')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                Verifikasi
                            </th>
                            <th
                                v-if="isColVisible('catatan')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                Catatan
                            </th>
                            <th
                                v-if="isColVisible('realisasi')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                Realisasi
                            </th>
                            <th
                                v-if="isColVisible('tanggal')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                Tanggal
                            </th>
                            <th
                                v-if="isColVisible('pengusul')"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                Pengusul
                            </th>
                            <th
                                v-for="col in activeExtraColumns"
                                :key="`th-${col.key}`"
                                class="px-2.5 py-2.5 text-left text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                {{ col.label }}
                            </th>
                            <th
                                class="px-2.5 py-2.5 text-right text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase"
                                :class="
                                    useStickyActions
                                        ? 'sticky right-0 border-l border-(--card-border) bg-(--color-surface-muted)'
                                        : ''
                                ">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-if="!rtlhs.data?.length">
                            <td :colspan="visibleTableColspan" class="px-3 py-10 text-center text-sm text-(--color-text-muted)">
                                Tidak ada data RTLH yang sesuai filter.
                            </td>
                        </tr>
                        <tr
                            v-for="item in rtlhs.data"
                            :key="item.id"
                            class="group transition-colors hover:bg-(--color-surface-muted)/50">
                            <td v-if="isColVisible('nik_nama')" class="px-2.5 py-2.5 whitespace-nowrap">
                                <Link
                                    :href="route('rtlh.show', item.id)"
                                    class="block max-w-[165px] truncate font-semibold text-(--color-text) hover:text-(--primary-color)">
                                    {{ item.nama_lengkap }}
                                </Link>
                                <p class="font-mono text-xs text-(--color-text-muted)">NIK: {{ item.nik }}</p>
                            </td>
                            <td v-if="isColVisible('wilayah')" class="px-2.5 py-2.5">
                                <p class="max-w-[155px] truncate text-xs font-medium text-(--color-text)">
                                    {{ item.kelurahan?.name || '-' }}, {{ item.kecamatan?.name || '-' }}
                                </p>
                                <p class="max-w-[155px] truncate text-xs text-(--color-text-muted)">
                                    {{ item.alamat_lengkap }}
                                </p>
                            </td>
                            <td v-if="isColVisible('verifikasi')" class="px-2.5 py-2.5 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="getVerifBadgeClass(item.stts_verif)">
                                    {{ item.status_verif?.name || 'Menunggu' }}
                                </span>
                            </td>
                            <td v-if="isColVisible('catatan')" class="px-2.5 py-2.5 align-top">
                                <button
                                    v-if="item.catatan"
                                    type="button"
                                    class="block max-w-[180px] cursor-pointer text-left transition-opacity hover:opacity-80"
                                    :title="item.catatan"
                                    @click="openCatatanModal(item)">
                                    <span
                                        class="line-clamp-2 text-xs leading-snug break-words"
                                        :class="getCatatanTextClass(item.stts_verif)">
                                        {{ item.catatan }}
                                    </span>
                                </button>
                                <span v-else class="text-xs text-(--color-text-muted)">-</span>
                            </td>
                            <td v-if="isColVisible('realisasi')" class="px-2.5 py-2.5 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="getRealisasiBadgeClass(item.stts_realisasi)">
                                    {{ item.status_realisasi?.name || 'Belum' }}
                                </span>
                            </td>
                            <td v-if="isColVisible('tanggal')" class="px-2.5 py-2.5 whitespace-nowrap">
                                <p class="text-xs font-medium text-(--color-text)">
                                    {{ item.tanggal || '-' }}
                                </p>
                                <p class="text-[11px] text-(--color-text-muted)">
                                    {{ item.tanggal_waktu || '-' }}
                                </p>
                            </td>
                            <td v-if="isColVisible('pengusul')" class="max-w-[140px] truncate px-2.5 py-2.5 text-xs text-(--color-text-muted)">
                                {{ item.user?.name || '-' }}
                            </td>
                            <td
                                v-for="col in activeExtraColumns"
                                :key="`td-${item.id}-${col.key}`"
                                class="max-w-[220px] truncate px-2.5 py-2.5 text-xs whitespace-nowrap text-(--color-text)"
                                :title="item.column_values?.[col.key] || '-'">
                                {{ item.column_values?.[col.key] || '-' }}
                            </td>
                            <td
                                class="px-2.5 py-2.5 text-right whitespace-nowrap"
                                :class="
                                    useStickyActions
                                        ? 'sticky right-0 border-l border-(--card-border) bg-(--color-surface) group-hover:bg-(--color-surface-muted)/80'
                                        : ''
                                ">
                                <button
                                    type="button"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-(--card-border) bg-(--color-surface) px-2.5 py-1.5 text-xs font-medium text-(--color-text) transition-colors hover:bg-(--color-surface-muted)"
                                    :aria-expanded="openActionItem?.id === item.id"
                                    aria-haspopup="menu"
                                    @click.stop="toggleActionMenu(item, $event)">
                                    Aksi
                                    <ChevronDownIcon
                                        class="h-3.5 w-3.5 text-(--color-text-muted) transition-transform"
                                        :class="openActionItem?.id === item.id ? 'rotate-180' : ''" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="rtlhs.links?.length > 3"
                class="flex flex-col items-center justify-between gap-3 border-t border-(--card-border) px-4 py-3 sm:flex-row">
                <p class="text-xs text-(--color-text-muted)">
                    Menampilkan {{ formatNumber(rtlhs.from || 0) }}–{{ formatNumber(rtlhs.to || 0) }} dari
                    {{ formatNumber(rtlhs.total || 0) }} data
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, idx) in rtlhs.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-md border px-2.5 py-1 text-xs transition-colors"
                            :class="
                                link.active
                                    ? 'border-(--primary-color) bg-(--primary-color) text-white'
                                    : 'border-(--card-border) text-(--color-text) hover:bg-(--color-surface-muted)'
                            "
                            v-html="link.label" />
                        <span
                            v-else
                            class="rounded-md border border-(--card-border) px-2.5 py-1 text-xs text-(--color-text-muted)/50"
                            v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Show / Hide Kolom -->
    <Modal :show="showColumnModal" size="lg" @close="showColumnModal = false">
        <template #title>Show / Hide Kolom Tabel RTLH</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div class="relative min-w-[200px] flex-1">
                    <MagnifyingGlassIcon
                        class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                    <input
                        v-model="columnSearchQuery"
                        type="search"
                        aria-label="Cari nama kolom"
                        placeholder="Cari nama kolom (misal: Pondasi, WC, Penghasilan)..."
                        class="form-input py-1.5 pl-8 text-xs" />
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="btn-primary px-3 py-1.5 text-xs"
                        @click="showAllColumns">
                        Tampilkan Semua Kolom
                    </button>
                    <button
                        type="button"
                        class="btn-secondary px-3 py-1.5 text-xs"
                        @click="resetDefaultColumns">
                        Reset Default
                    </button>
                </div>
            </div>

            <div class="max-h-[55vh] space-y-4 overflow-y-auto pr-1">
                <div v-if="columnGroups.length === 0" class="py-6 text-center text-xs text-(--color-text-muted)">
                    Tidak ada kolom yang cocok dengan pencarian Anda.
                </div>

                <div
                    v-for="grp in columnGroups"
                    :key="grp.name"
                    class="rounded-xl border border-(--card-border) bg-(--color-surface-muted)/30 p-3.5">
                    <h3 class="mb-2.5 text-xs font-semibold tracking-wider text-(--color-text-muted) uppercase">
                        {{ grp.name }} ({{ grp.items.length }})
                    </h3>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <label
                            v-for="col in grp.items"
                            :key="`chk-${col.key}`"
                            class="flex cursor-pointer items-center gap-2 rounded-lg border border-transparent px-2 py-1.5 text-xs transition hover:border-(--card-border) hover:bg-(--color-surface)">
                            <input
                                type="checkbox"
                                :checked="isColVisible(col.key)"
                                class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600/30"
                                @change="toggleColumn(col.key)" />
                            <span class="text-(--color-text)">{{ col.label }}</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex w-full items-center justify-between gap-2">
                <p class="text-xs text-(--color-text-muted)">
                    {{ visibleColumns.length }} dari {{ allColumns.length }} kolom aktif
                </p>
                <button
                    type="button"
                    class="btn-primary px-4 py-1.5 text-xs"
                    @click="showColumnModal = false">
                    Selesai
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Tetapkan Realisasi -->
    <Modal :show="showRealisasiModal" size="sm" @close="showRealisasiModal = false">
        <template #title>Tetapkan Status Realisasi</template>

        <form id="realisasi-form" class="space-y-4" @submit.prevent="submitRealisasi">
            <p class="text-xs text-(--color-text-muted)">
                Pemohon: <strong class="text-(--color-text)">{{ rtlhToRealize?.nama_lengkap }}</strong> ({{
                    rtlhToRealize?.nik
                }})
            </p>
            <FormSelect
                v-model="realisasiForm.stts_realisasi"
                label="Status Realisasi Bantuan"
                :options="realisasiModalOptions"
                :error="realisasiForm.errors.stts_realisasi" />
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showRealisasiModal = false">
                    Batal
                </button>
                <button
                    type="submit"
                    form="realisasi-form"
                    class="btn-primary px-3 py-1.5 text-xs"
                    :disabled="realisasiForm.processing">
                    Simpan
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Detail Catatan -->
    <Modal :show="showCatatanModal" size="md" @close="showCatatanModal = false">
        <template #title>Catatan RTLH</template>

        <div v-if="selectedCatatanItem" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-(--card-border) pb-3">
                <div>
                    <p class="text-sm font-semibold text-(--color-text)">
                        {{ selectedCatatanItem.nama_lengkap }}
                    </p>
                    <p class="font-mono text-xs text-(--color-text-muted)">
                        NIK: {{ selectedCatatanItem.nik }}
                    </p>
                </div>
                <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="getVerifBadgeClass(selectedCatatanItem.stts_verif)">
                    {{ selectedCatatanItem.status_verif?.name || 'Menunggu' }}
                </span>
            </div>

            <div v-if="selectedCatatanItem.catatan_verif" class="space-y-1.5">
                <p class="text-xs font-semibold tracking-wider text-(--color-text-muted) uppercase">
                    Catatan Verifikasi
                </p>
                <p
                    class="rounded-lg border border-(--card-border) bg-(--color-surface-muted)/40 p-3 text-sm whitespace-pre-line text-(--color-text)">
                    {{ selectedCatatanItem.catatan_verif }}
                </p>
            </div>

            <div v-if="selectedCatatanItem.catatan_tambahan" class="space-y-1.5">
                <p class="text-xs font-semibold tracking-wider text-(--color-text-muted) uppercase">
                    Catatan Tambahan
                </p>
                <p
                    class="rounded-lg border border-(--card-border) bg-(--color-surface-muted)/40 p-3 text-sm whitespace-pre-line text-(--color-text)">
                    {{ selectedCatatanItem.catatan_tambahan }}
                </p>
            </div>
        </div>

        <template #footer>
            <div class="flex w-full items-center justify-between gap-2">
                <Link
                    v-if="selectedCatatanItem"
                    :href="route('rtlh.show', selectedCatatanItem.id)"
                    class="btn-secondary px-3 py-1.5 text-xs">
                    Lihat Detail RTLH
                </Link>
                <button
                    type="button"
                    class="btn-primary px-4 py-1.5 text-xs"
                    @click="showCatatanModal = false">
                    Tutup
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Batalkan Verifikasi -->
    <Modal :show="showCancelVerifModal" size="sm" @close="showCancelVerifModal = false">
        <template #title>Batalkan Verifikasi RTLH</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin membatalkan hasil verifikasi RTLH atas nama
            <strong class="text-(--color-text)">{{ rtlhToCancelVerif?.nama_lengkap }}</strong>
            ({{ rtlhToCancelVerif?.nik }})? Status verifikasi akan kembali ke <strong>Menunggu</strong> dan status realisasi direset ke <strong>Belum</strong>.
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    class="btn-secondary px-3 py-1.5 text-xs"
                    :disabled="cancellingVerif"
                    @click="showCancelVerifModal = false">
                    Batal
                </button>
                <button
                    type="button"
                    class="btn-danger px-3 py-1.5 text-xs"
                    :disabled="cancellingVerif"
                    @click="submitCancelVerif">
                    {{ cancellingVerif ? 'Membatalkan...' : 'Ya, Batalkan Verifikasi' }}
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="showDeleteModal = false">
        <template #title>Hapus Data RTLH</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus data RTLH atas nama
            <strong class="text-(--color-text)">{{ rtlhToDelete?.nama_lengkap }}</strong>
            ({{ rtlhToDelete?.nik }}) beserta riwayat kondisi, kelayakan, catatan, dan verifikasinya?
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showDeleteModal = false">
                    Batal
                </button>
                <button type="button" class="btn-danger px-3 py-1.5 text-xs" @click="destroyRtlh">
                    Hapus Permanen
                </button>
            </div>
        </template>
    </Modal>

    <Teleport to="body">
        <div
            v-if="openActionItem"
            role="menu"
            :style="actionMenuStyle"
            class="fixed z-50 w-48 rounded-xl border border-(--card-border) bg-(--color-surface) p-1.5 shadow-lg"
            @click.stop>
            <Link
                :href="route('rtlh.show', openActionItem.id)"
                role="menuitem"
                class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-(--color-text) transition-colors hover:bg-(--color-surface-muted)"
                @click="closeActionMenu">
                <EyeIcon class="h-4 w-4 text-(--color-text-muted)" />
                <span>Detail RTLH</span>
            </Link>

            <Link
                v-if="openActionItem.can_edit"
                :href="route('rtlh.edit', openActionItem.id)"
                role="menuitem"
                class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-(--color-text) transition-colors hover:bg-(--color-surface-muted)"
                @click="closeActionMenu">
                <PencilSquareIcon class="h-4 w-4 text-(--color-text-muted)" />
                <span>Edit RTLH</span>
            </Link>

            <Link
                v-if="openActionItem.can_verify"
                :href="route('rtlh.verif.show', openActionItem.id)"
                role="menuitem"
                class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-(--color-text) transition-colors hover:bg-(--color-surface-muted)"
                @click="closeActionMenu">
                <ClipboardDocumentCheckIcon class="h-4 w-4 text-sky-600 dark:text-sky-400" />
                <span>Verifikasi Lapangan</span>
            </Link>

            <button
                v-if="openActionItem.can_realize"
                type="button"
                role="menuitem"
                class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-(--color-text) transition-colors hover:bg-(--color-surface-muted)"
                @click="() => { const target = openActionItem; closeActionMenu(); openRealisasiModal(target) }">
                <CheckBadgeIcon class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                <span>Tetapkan Realisasi</span>
            </button>

            <button
                v-if="openActionItem.can_cancel_verif"
                type="button"
                role="menuitem"
                class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-amber-600 transition-colors hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/30"
                @click="() => { const target = openActionItem; closeActionMenu(); confirmCancelVerif(target) }">
                <ArrowUturnLeftIcon class="h-4 w-4" />
                <span>Batal Verifikasi</span>
            </button>

            <template v-if="can.delete">
                <div class="my-1 border-t border-(--card-border)" />
                <button
                    type="button"
                    role="menuitem"
                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-red-600 transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30"
                    @click="() => { const target = openActionItem; closeActionMenu(); confirmDelete(target) }">
                    <TrashIcon class="h-4 w-4" />
                    <span>Hapus RTLH</span>
                </button>
            </template>
        </div>
    </Teleport>
</template>
