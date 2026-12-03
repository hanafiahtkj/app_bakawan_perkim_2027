<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import { ArchiveBoxIcon, ArrowDownTrayIcon, EyeIcon, MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    archives: { type: Object, required: true },
    totalArchive: { type: Number, default: 0 },
    kecamatan: { type: Array, default: () => [] },
    kelurahanOptions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const filterState = ref({
    search: props.filters?.search || '',
    id_kecamatan2: props.filters?.id_kecamatan2 ? String(props.filters.id_kecamatan2) : '',
    id_kelurahan2: props.filters?.id_kelurahan2 ? String(props.filters.id_kelurahan2) : '',
})

const kelurahans = ref(props.kelurahanOptions || [])
const loadingKelurahan = ref(false)
const showDetailModal = ref(false)
const detailItem = ref(null)
const loadingDetail = ref(false)

const kecamatanOptions = computed(() => [
    { value: '', label: 'Semua Kecamatan' },
    ...props.kecamatan.map(k => ({ value: String(k.id), label: k.name })),
])

const kelurahanSelectOptions = computed(() => [
    { value: '', label: 'Semua Kelurahan' },
    ...kelurahans.value.map(v => ({ value: String(v.id), label: v.name })),
])

const applyFilters = () => {
    router.get(
        route('rtlh.archive2017.index'),
        {
            search: filterState.value.search || undefined,
            id_kecamatan2: filterState.value.id_kecamatan2 || undefined,
            id_kelurahan2: filterState.value.id_kelurahan2 || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    )
}

let searchTimer = null
watch(
    () => filterState.value.search,
    () => {
        clearTimeout(searchTimer)
        searchTimer = setTimeout(() => applyFilters(), 350)
    }
)

watch(
    () => filterState.value.id_kecamatan2,
    async districtId => {
        filterState.value.id_kelurahan2 = ''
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

const openDetail = async row => {
    showDetailModal.value = true
    detailItem.value = null
    loadingDetail.value = true
    try {
        const res = await axios.get(route('rtlh.archive2017.show', row.id))
        detailItem.value = res.data
    } finally {
        loadingDetail.value = false
    }
}

const exportUrl = computed(() =>
    route('rtlh.archive2017.export', {
        search: filterState.value.search || undefined,
        id_kecamatan2: filterState.value.id_kecamatan2 || undefined,
        id_kelurahan2: filterState.value.id_kelurahan2 || undefined,
    })
)
</script>

<template>
    <Head title="Arsip RTLH 2017" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Arsip Data RTLH 2017"
            description="Arsip historis pendataan RTLH tahun 2017 (mode baca-saja untuk menjaga keutuhan data historis)."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Data RTLH', href: route('rtlh.index') },
                { label: 'Arsip RTLH 2017' },
            ]">
            <template #actions>
                <a
                    :href="exportUrl"
                    class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                    <ArrowDownTrayIcon class="h-4 w-4" />
                    Export Excel (.xlsx)
                </a>
            </template>
        </PageHeader>

        <div class="mb-5 flex items-center gap-3 rounded-xl border border-(--card-border) bg-(--color-surface) p-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-(--color-surface-muted)">
                <ArchiveBoxIcon class="h-5 w-5 text-(--primary-color)" />
            </div>
            <div>
                <p class="text-sm font-semibold text-(--color-text)">
                    Total Arsip Historis 2017: {{ totalArchive }} data
                </p>
                <p class="text-xs text-(--color-text-muted)">
                    Data bersumber dari tabel <code>__rtlh</code> hasil pendataan historis dan tidak dapat diubah/dihapus melalui antarmuka.
                </p>
            </div>
        </div>

        <!-- Filter -->
        <div class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-(--card-border) bg-(--color-surface) p-4 sm:grid-cols-3">
            <div>
                <label class="form-label">Pencarian NIK / Nama / Alamat</label>
                <div class="relative">
                    <MagnifyingGlassIcon
                        class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                    <input
                        v-model="filterState.search"
                        type="search"
                        placeholder="Cari arsip 2017..."
                        class="form-input py-2 pl-8 text-xs" />
                </div>
            </div>

            <FormSelect
                v-model="filterState.id_kecamatan2"
                label="Kecamatan"
                :options="kecamatanOptions" />

            <FormSelect
                v-model="filterState.id_kelurahan2"
                label="Kelurahan"
                :disabled="!filterState.id_kecamatan2"
                :loading="loadingKelurahan"
                :options="kelurahanSelectOptions"
                @update:model-value="applyFilters" />
        </div>

        <!-- Table -->
        <div class="rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead class="bg-(--color-surface-muted)">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                NIK
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Nama Lengkap
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Kecamatan / Kelurahan
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                Alamat
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-(--color-text-muted) uppercase">
                                Detail
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-if="!archives.data?.length">
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-(--color-text-muted)">
                                Tidak ada data arsip 2017 yang cocok.
                            </td>
                        </tr>
                        <tr
                            v-for="item in archives.data"
                            :key="item.id"
                            class="transition-colors hover:bg-(--color-surface-muted)/50">
                            <td class="px-4 py-3 font-mono text-xs text-(--color-text-muted)">{{ item.nik }}</td>
                            <td class="px-4 py-3 font-medium text-(--color-text)">{{ item.nama_lengkap || '-' }}</td>
                            <td class="px-4 py-3 text-xs text-(--color-text)">
                                {{ item.kelurahan?.name || item.id_kelurahan2 || '-' }},
                                {{ item.kecamatan?.name || item.id_kecamatan2 || '-' }}
                            </td>
                            <td class="max-w-xs truncate px-4 py-3 text-xs text-(--color-text-muted)">
                                {{ item.alamat_lengkap || '-' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-md border border-(--card-border) px-2.5 py-1 text-xs text-(--color-text) hover:bg-(--color-surface-muted)"
                                    @click="openDetail(item)">
                                    <EyeIcon class="h-3.5 w-3.5" />
                                    Detail
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="archives.links?.length > 3"
                class="flex flex-col items-center justify-between gap-3 border-t border-(--card-border) px-4 py-3 sm:flex-row">
                <p class="text-xs text-(--color-text-muted)">
                    Menampilkan {{ archives.from || 0 }}–{{ archives.to || 0 }} dari {{ archives.total || 0 }} arsip
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, idx) in archives.links" :key="idx">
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

    <!-- Modal Detail Arsip 2017 -->
    <Modal :show="showDetailModal" size="2xl" @close="showDetailModal = false">
        <template #title>Detail Arsip RTLH 2017</template>

        <div v-if="loadingDetail" class="py-8 text-center text-sm text-(--color-text-muted)">
            Memuat detail arsip...
        </div>

        <div v-else-if="detailItem" class="max-h-[70vh] space-y-4 overflow-y-auto pr-1 text-xs">
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <dt class="text-(--color-text-muted)">NIK</dt>
                    <dd class="font-mono font-semibold text-(--color-text)">{{ detailItem.nik }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Nama Lengkap</dt>
                    <dd class="font-semibold text-(--color-text)">{{ detailItem.nama_lengkap }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Kecamatan / Kelurahan</dt>
                    <dd class="text-(--color-text)">{{ detailItem.kelurahan }}, {{ detailItem.kecamatan }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Alamat</dt>
                    <dd class="text-(--color-text)">{{ detailItem.alamat_lengkap }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Tanggal Lahir / Umur</dt>
                    <dd class="text-(--color-text)">
                        {{ detailItem.tgl_lahir }} <span v-if="detailItem.umur">({{ detailItem.umur }} thn)</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Jenis Kelamin / Pekerjaan</dt>
                    <dd class="text-(--color-text)">{{ detailItem.jenis_kelamin }} · {{ detailItem.jenis_pekerjaan }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Penghasilan / Pendidikan</dt>
                    <dd class="text-(--color-text)">{{ detailItem.jml_penghasilan }} · {{ detailItem.pendidikan }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">KK / Penghuni / Dimensi</dt>
                    <dd class="text-(--color-text)">
                        {{ detailItem.jml_kk ?? '-' }} KK · {{ detailItem.jml_penghuni ?? '-' }} jiwa ·
                        {{ detailItem.dimensi }}
                    </dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Status Tanah / Rumah</dt>
                    <dd class="text-(--color-text)">{{ detailItem.stts_tanah }} / {{ detailItem.stts_rumah }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Koordinat</dt>
                    <dd class="font-mono text-(--color-text)">{{ detailItem.koordinat_rumah }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Pondasi / Kolom / Konstruksi</dt>
                    <dd class="text-(--color-text)">
                        {{ detailItem.pondasi }} · {{ detailItem.kondisi_kolom }} · {{ detailItem.kondisi_konstruksi }}
                    </dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Atap / Dinding / Lantai</dt>
                    <dd class="text-(--color-text)">
                        {{ detailItem.material_atap }} ({{ detailItem.kondisi_atap }}) ·
                        {{ detailItem.material_dinding }} ({{ detailItem.kondisi_dinding }}) ·
                        {{ detailItem.material_lantai }} ({{ detailItem.kondisi_lantai }})
                    </dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Air Minum / Listrik</dt>
                    <dd class="text-(--color-text)">{{ detailItem.sumber_air_minum }} · {{ detailItem.sumber_listrik }}</dd>
                </div>
                <div>
                    <dt class="text-(--color-text-muted)">Kawasan Rumah</dt>
                    <dd class="text-(--color-text)">{{ detailItem.kawasan_rumah }}</dd>
                </div>
            </dl>
        </div>

        <template #footer>
            <div class="flex justify-end">
                <button type="button" class="btn-secondary px-3.5 py-1.5 text-xs" @click="showDetailModal = false">
                    Tutup
                </button>
            </div>
        </template>
    </Modal>
</template>
