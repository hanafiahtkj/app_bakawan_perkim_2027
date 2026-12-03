<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    ArrowLeftIcon,
    PencilSquareIcon,
    TrashIcon,
    CheckBadgeIcon,
    ChatBubbleLeftRightIcon,
    MapPinIcon,
    ClipboardDocumentCheckIcon,
    DocumentTextIcon,
    XCircleIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    rtlh: { type: Object, required: true },
    setupLabels: { type: Object, default: () => ({}) },
    verifFieldMap: { type: Object, default: () => ({}) },
    sttsRealisasiOptions: { type: Array, default: () => [] },
    mediaAvailability: { type: Object, default: () => ({ foto: true, verif_files: {} }) },
    can: { type: Object, default: () => ({}) },
})

const showDeleteModal = ref(false)
const showRealisasiModal = ref(false)
const showCancelVerifModal = ref(false)
const fotoLoadError = ref(false)
const failedVerifFiles = ref({})

const markVerifFileFailed = id => {
    failedVerifFiles.value = { ...failedVerifFiles.value, [String(id)]: true }
}

const isFotoAvailable = computed(
    () =>
        Boolean(props.rtlh?.kondisi_rumah?.foto_bangunan_url) &&
        props.mediaAvailability?.foto !== false &&
        !fotoLoadError.value
)

const isVerifFileAvailable = file =>
    Boolean(file?.file_url) &&
    props.mediaAvailability?.verif_files?.[String(file.id)] !== false &&
    !failedVerifFiles.value[String(file.id)]

const catatanForm = useForm({
    catatan: '',
})

const realisasiForm = useForm({
    stts_realisasi: props.rtlh?.stts_realisasi ? String(props.rtlh.stts_realisasi) : '',
})

const realisasiOptions = computed(() => [
    { value: '', label: 'Belum Direalisasi' },
    ...props.sttsRealisasiOptions.map(item => ({ value: String(item.id), label: item.name })),
])

const labelFor = id => {
    if (id === null || id === undefined) return '-'
    return props.setupLabels[id] || props.setupLabels[String(id)] || `#${id}`
}

const googleMapsUrl = computed(() => {
    const coord = String(props.rtlh?.kondisi_rumah?.koordinat_rumah || '').trim()
    if (!coord) return null
    return `https://www.google.com/maps?q=${encodeURIComponent(coord)}`
})

const submitCatatan = () => {
    catatanForm.post(route('rtlh.catatan.store', props.rtlh.id), {
        preserveScroll: true,
        onSuccess: () => catatanForm.reset(),
    })
}

const submitRealisasi = () => {
    realisasiForm
        .transform(data => ({
            stts_realisasi: data.stts_realisasi ? Number(data.stts_realisasi) : null,
        }))
        .patch(route('rtlh.realisasi.update', props.rtlh.id), {
            preserveScroll: true,
            onSuccess: () => {
                showRealisasiModal.value = false
            },
        })
}

const destroyRtlh = () => {
    router.delete(route('rtlh.destroy', props.rtlh.id))
}

const cancelVerification = () => {
    router.delete(route('rtlh.verif.cancel', props.rtlh.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelVerifModal.value = false
        },
    })
}

const latestVerif = computed(() => props.rtlh?.verifications?.[0] || null)

const decodedVerifAnswers = computed(() => {
    const cf = latestVerif.value?.custom_field
    if (!cf || typeof cf !== 'object') return []

    return Object.entries(cf).map(([fieldId, rawVal]) => {
        const meta = props.verifFieldMap?.[String(fieldId)]
        const question = meta?.name || `Pertanyaan #${fieldId}`
        const opts = meta?.options || {}

        let answerText = ''
        if (Array.isArray(rawVal)) {
            answerText = rawVal.map(v => opts[String(v)] || String(v)).join(', ')
        } else {
            answerText = opts[String(rawVal)] || String(rawVal ?? '-')
        }

        return { fieldId, question, answer: answerText }
    })
})

const kelayakanItems = computed(() => {
    const k = props.rtlh?.kelayakan_rumah || {}
    return [
        ['Pondasi', labelFor(k.pondasi)],
        ['Kondisi Kolom', labelFor(k.kondisi_kolom)],
        ['Kondisi Konstruksi', labelFor(k.kondisi_konstruksi)],
        ['Kondisi Plafon', labelFor(k.kondisi_plafon)],
        ['Kondisi Balok', labelFor(k.kondisi_balok)],
        ['Kondisi Sloof', labelFor(k.kondisi_sloof)],
        ['Jendela', labelFor(k.jendela)],
        ['Ventilasi', labelFor(k.ventilasi)],
        ['Material Atap', labelFor(k.material_atap)],
        ['Kondisi Atap', labelFor(k.kondisi_atap)],
        ['Material Dinding', labelFor(k.material_dinding)],
        ['Kondisi Dinding', labelFor(k.kondisi_dinding)],
        ['Material Lantai', labelFor(k.material_lantai)],
        ['Kondisi Lantai', labelFor(k.kondisi_lantai)],
        ['Status WC', labelFor(k.stts_wc)],
        ['Jenis Kloset', labelFor(k.jenis_kloset)],
        ['Jenis TPA', labelFor(k.jenis_tpa)],
        ['Jarak Air ke TPA', labelFor(k.jarak_air_tpa)],
        ['Sumber Air Minum', labelFor(k.sumber_air_minum)],
        ['Sumber Listrik', labelFor(k.sumber_listrik)],
        ['Fungsi Ruang', labelFor(k.fungsi_ruang)],
        ['Dimensi Kelayakan', k.panjang || k.lebar ? `${k.panjang || 0} m x ${k.lebar || 0} m` : '-'],
    ]
})
</script>

<template>
    <Head :title="`Detail RTLH — ${rtlh.nama_lengkap}`" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            :title="rtlh.nama_lengkap"
            :description="`NIK: ${rtlh.nik} · ${rtlh.kelurahan?.name || '-'}, ${rtlh.kecamatan?.name || '-'}`"
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Data RTLH', href: route('rtlh.index') },
                { label: 'Detail RTLH' },
            ]">
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('rtlh.index')" class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ArrowLeftIcon class="h-4 w-4" />
                        Kembali
                    </Link>
                    <Link
                        v-if="can.edit"
                        :href="route('rtlh.edit', rtlh.id)"
                        class="btn-primary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <PencilSquareIcon class="h-4 w-4" />
                        Edit Data
                    </Link>
                    <Link
                        v-if="can.verify"
                        :href="route('rtlh.verif.show', rtlh.id)"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ClipboardDocumentCheckIcon class="h-4 w-4" />
                        Verifikasi
                    </Link>
                    <button
                        v-if="can.realize"
                        type="button"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs"
                        @click="showRealisasiModal = true">
                        <CheckBadgeIcon class="h-4 w-4" />
                        Realisasi
                    </button>
                    <button
                        v-if="can.delete"
                        type="button"
                        class="btn-danger inline-flex items-center gap-1.5 px-3 py-2 text-xs"
                        @click="showDeleteModal = true">
                        <TrashIcon class="h-4 w-4" />
                        Hapus
                    </button>
                </div>
            </template>
        </PageHeader>

        <!-- Status Ringkas -->
        <div class="mb-6 flex flex-wrap gap-2">
            <span class="rounded-full border border-(--card-border) bg-(--color-surface) px-3 py-1 text-xs font-medium text-(--color-text)">
                Verifikasi: <strong>{{ rtlh.status_verif?.name || 'Menunggu Verifikasi' }}</strong>
            </span>
            <span class="rounded-full border border-(--card-border) bg-(--color-surface) px-3 py-1 text-xs font-medium text-(--color-text)">
                Realisasi: <strong>{{ rtlh.status_realisasi?.name || 'Belum Direalisasi' }}</strong>
            </span>
            <span class="rounded-full border border-(--card-border) bg-(--color-surface) px-3 py-1 text-xs text-(--color-text-muted)">
                Diinput oleh: {{ rtlh.user?.name || '-' }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                <!-- Identitas -->
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                    <h2 class="mb-4 text-sm font-semibold text-(--color-text)">1. Identitas Pemohon & Wilayah</h2>
                    <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">NIK</dt>
                            <dd class="font-mono font-medium text-(--color-text)">{{ rtlh.nik }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">No. KK</dt>
                            <dd class="font-mono font-medium text-(--color-text)">{{ rtlh.no_kk || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Tanggal Lahir / Umur</dt>
                            <dd class="text-(--color-text)">
                                {{ rtlh.tgl_lahir ? String(rtlh.tgl_lahir).slice(0, 10) : '-' }}
                                <span v-if="rtlh.umur">({{ rtlh.umur }} tahun)</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Jenis Kelamin</dt>
                            <dd class="text-(--color-text)">{{ labelFor(rtlh.jenis_kelamin) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Pekerjaan</dt>
                            <dd class="text-(--color-text)">{{ labelFor(rtlh.jenis_pekerjaan) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Pendidikan</dt>
                            <dd class="text-(--color-text)">{{ labelFor(rtlh.pendidikan) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Penghasilan</dt>
                            <dd class="text-(--color-text)">{{ labelFor(rtlh.jml_penghasilan) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Kawasan Rumah</dt>
                            <dd class="text-(--color-text)">{{ labelFor(rtlh.kawasan_rumah) }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-(--color-text-muted)">Alamat Lengkap</dt>
                            <dd class="text-(--color-text)">
                                {{ rtlh.alamat_lengkap }} — Kel. {{ rtlh.kelurahan?.name || '-' }}, Kec.
                                {{ rtlh.kecamatan?.name || '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Pernah Dibantu</dt>
                            <dd class="text-(--color-text)">
                                {{ rtlh.pernah_dibantu === 1 ? `Ya (${rtlh.bantuan_dari || '-'})` : 'Tidak' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Kondisi Rumah -->
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                    <h2 class="mb-4 text-sm font-semibold text-(--color-text)">2. Kondisi Kepemilikan & Hunian</h2>
                    <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Jumlah KK / Penghuni</dt>
                            <dd class="text-(--color-text)">
                                {{ rtlh.kondisi_rumah?.jml_kk ?? 0 }} KK · {{ rtlh.kondisi_rumah?.jml_penghuni ?? 0 }} jiwa
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Dimensi Bangunan</dt>
                            <dd class="text-(--color-text)">
                                {{ rtlh.kondisi_rumah?.panjang || 0 }} m x {{ rtlh.kondisi_rumah?.lebar || 0 }} m
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Status Tanah / Rumah</dt>
                            <dd class="text-(--color-text)">
                                {{ labelFor(rtlh.kondisi_rumah?.stts_tanah) }} /
                                {{ labelFor(rtlh.kondisi_rumah?.stts_rumah) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-(--color-text-muted)">Aset Tanah / Rumah Lain</dt>
                            <dd class="text-(--color-text)">
                                {{ labelFor(rtlh.kondisi_rumah?.stts_tanah_lain) }} /
                                {{ labelFor(rtlh.kondisi_rumah?.stts_rumah_lain) }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-(--color-text-muted)">Bukti Kepemilikan</dt>
                            <dd class="mt-1 flex flex-wrap gap-1.5">
                                <span
                                    v-for="item in rtlh.bukti"
                                    :key="item.id"
                                    class="rounded-md border border-(--card-border) bg-(--color-surface-muted) px-2 py-0.5 text-xs text-(--color-text)">
                                    {{ item.setup?.name || labelFor(item.id_setup_bukti) }}
                                </span>
                                <span v-if="!rtlh.bukti?.length" class="text-xs text-(--color-text-muted)">-</span>
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-(--color-text-muted)">Koordinat Rumah</dt>
                            <dd class="mt-0.5 flex items-center gap-2 text-(--color-text)">
                                <span class="font-mono text-xs">{{ rtlh.kondisi_rumah?.koordinat_rumah || '-' }}</span>
                                <a
                                    v-if="googleMapsUrl"
                                    :href="googleMapsUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-xs text-(--primary-color) hover:underline">
                                    <MapPinIcon class="h-3.5 w-3.5" />
                                    Buka di Maps
                                </a>
                            </dd>
                        </div>
                    </dl>

                    <div v-if="rtlh.kondisi_rumah?.foto_bangunan" class="mt-4">
                        <p class="mb-2 text-xs text-(--color-text-muted)">Foto Bangunan</p>
                        <img
                            v-if="isFotoAvailable"
                            :src="rtlh.kondisi_rumah.foto_bangunan_url"
                            :alt="`Foto rumah ${rtlh.nama_lengkap}`"
                            class="max-h-72 rounded-lg border border-(--card-border) object-cover"
                            @error="fotoLoadError = true" />
                        <div
                            v-else
                            class="rounded-lg border border-dashed border-(--card-border) bg-(--color-surface-muted)/40 px-4 py-6 text-center text-xs text-(--color-text-muted)">
                            Foto bangunan belum tersedia di penyimpanan lokal ({{ rtlh.kondisi_rumah.foto_bangunan }}).
                        </div>
                    </div>
                </div>

                <!-- Kelayakan Rumah -->
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                    <h2 class="mb-4 text-sm font-semibold text-(--color-text)">3. Kelayakan Struktur & Sanitasi Rumah</h2>
                    <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="[title, val] in kelayakanItems" :key="title">
                            <dt class="text-xs text-(--color-text-muted)">{{ title }}</dt>
                            <dd class="font-medium text-(--color-text)">{{ val }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Hasil Verifikasi Lapangan -->
                <div
                    v-if="latestVerif"
                    class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-(--color-text)">
                                4. Hasil Verifikasi Lapangan TFL
                            </h2>
                            <p class="text-xs text-(--color-text-muted)">
                                Diverifikasi oleh {{ latestVerif.user?.name || '-' }} · Status:
                                <strong>{{ rtlh.status_verif?.name || '-' }}</strong>
                            </p>
                        </div>
                        <button
                            v-if="can.verify"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-md border border-red-300 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950/30"
                            @click="showCancelVerifModal = true">
                            <XCircleIcon class="h-3.5 w-3.5" />
                            Batalkan Verifikasi
                        </button>
                    </div>

                    <div v-if="latestVerif.catatan" class="mb-4 rounded-lg border border-(--card-border) bg-(--color-surface-muted)/50 p-3 text-xs">
                        <span class="font-semibold text-(--color-text)">Catatan Verifikator:</span>
                        <p class="mt-0.5 text-(--color-text-muted)">{{ latestVerif.catatan }}</p>
                    </div>

                    <div v-if="decodedVerifAnswers.length" class="mb-4 space-y-2">
                        <p class="text-xs font-semibold text-(--color-text-muted) uppercase">Jawaban Kuesioner</p>
                        <div
                            v-for="item in decodedVerifAnswers"
                            :key="item.fieldId"
                            class="flex flex-col justify-between gap-1 rounded-md border border-(--card-border) px-3 py-2 text-xs sm:flex-row sm:items-center">
                            <span class="text-(--color-text-muted)">{{ item.question }}</span>
                            <span class="font-semibold text-(--color-text)">{{ item.answer }}</span>
                        </div>
                    </div>

                    <div v-if="latestVerif.files?.length">
                        <p class="mb-2 text-xs font-semibold text-(--color-text-muted) uppercase">
                            Lampiran Bukti Verifikasi
                        </p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div
                                v-for="file in latestVerif.files"
                                :key="file.id"
                                class="rounded-lg border border-(--card-border) p-2">
                                <p class="mb-1.5 truncate text-[11px] font-medium text-(--color-text)">
                                    {{ file.setup?.name || `Lampiran #${file.id_setup}` }}
                                </p>
                                <template v-if="isVerifFileAvailable(file)">
                                    <a
                                        v-if="file.is_pdf"
                                        :href="file.file_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-xs text-(--primary-color) hover:underline">
                                        <DocumentTextIcon class="h-4 w-4" />
                                        Buka PDF
                                    </a>
                                    <a
                                        v-else
                                        :href="file.file_url"
                                        target="_blank"
                                        rel="noopener noreferrer">
                                        <img
                                            :src="file.file_url"
                                            :alt="file.setup?.name || 'Bukti Verifikasi'"
                                            class="h-24 w-full rounded object-cover"
                                            @error="markVerifFileFailed(file.id)" />
                                    </a>
                                </template>
                                <p v-else class="py-4 text-center text-[11px] text-(--color-text-muted)">
                                    Berkas tidak tersedia di lokal
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Catatan RTLH -->
            <div class="space-y-6 lg:col-span-4">
                <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                    <h2 class="mb-3 flex items-center gap-2 text-sm font-semibold text-(--color-text)">
                        <ChatBubbleLeftRightIcon class="h-4 w-4 text-(--primary-color)" />
                        Catatan RTLH ({{ rtlh.catatan?.length || 0 }})
                    </h2>

                    <form v-if="can.comment" class="mb-4 space-y-2" @submit.prevent="submitCatatan">
                        <textarea
                            v-model="catatanForm.catatan"
                            rows="3"
                            maxlength="255"
                            placeholder="Tulis catatan atau tindak lanjut..."
                            class="form-input text-xs" />
                        <p v-if="catatanForm.errors.catatan" class="text-xs text-red-600">
                            {{ catatanForm.errors.catatan }}
                        </p>
                        <button
                            type="submit"
                            class="btn-primary w-full py-2 text-xs"
                            :disabled="catatanForm.processing">
                            {{ catatanForm.processing ? 'Menyimpan...' : 'Tambah Catatan' }}
                        </button>
                    </form>

                    <div class="space-y-3">
                        <p v-if="!rtlh.catatan?.length" class="text-center text-xs text-(--color-text-muted)">
                            Belum ada catatan untuk RTLH ini.
                        </p>
                        <div
                            v-for="note in rtlh.catatan"
                            :key="note.id"
                            class="rounded-lg border border-(--card-border) bg-(--color-surface-muted)/50 p-3">
                            <p class="text-xs font-semibold text-(--color-text)">
                                {{ note.user?.name || 'Pengguna' }}
                            </p>
                            <p class="mt-1 text-xs text-(--color-text)">{{ note.catatan }}</p>
                            <p class="mt-1 text-[10px] text-(--color-text-muted)">
                                {{ note.created_at ? String(note.created_at).slice(0, 16).replace('T', ' ') : '' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Realisasi -->
    <Modal :show="showRealisasiModal" size="sm" @close="showRealisasiModal = false">
        <template #title>Tetapkan Status Realisasi</template>

        <form id="show-realisasi-form" class="space-y-4" @submit.prevent="submitRealisasi">
            <FormSelect
                v-model="realisasiForm.stts_realisasi"
                label="Status Realisasi"
                :options="realisasiOptions"
                :error="realisasiForm.errors.stts_realisasi" />
        </form>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showRealisasiModal = false">
                    Batal
                </button>
                <button
                    type="submit"
                    form="show-realisasi-form"
                    class="btn-primary px-3 py-1.5 text-xs"
                    :disabled="realisasiForm.processing">
                    Simpan
                </button>
            </div>
        </template>
    </Modal>

    <!-- Modal Hapus -->
    <Modal :show="showDeleteModal" size="sm" @close="showDeleteModal = false">
        <template #title>Hapus Data RTLH</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin menghapus data RTLH <strong class="text-(--color-text)">{{ rtlh.nama_lengkap }}</strong>?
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

    <!-- Modal Batalkan Verifikasi -->
    <Modal :show="showCancelVerifModal" size="sm" @close="showCancelVerifModal = false">
        <template #title>Batalkan Verifikasi RTLH</template>

        <p class="text-sm text-(--color-text-muted)">
            Yakin ingin membatalkan hasil verifikasi RTLH
            <strong class="text-(--color-text)">{{ rtlh.nama_lengkap }}</strong>?
            Status verifikasi & realisasi akan direset ke menunggu.
        </p>

        <template #footer>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="showCancelVerifModal = false">
                    Tutup
                </button>
                <button type="button" class="btn-danger px-3 py-1.5 text-xs" @click="cancelVerification">
                    Batalkan Verifikasi
                </button>
            </div>
        </template>
    </Modal>
</template>
