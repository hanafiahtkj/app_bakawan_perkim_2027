<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    ArrowLeftIcon,
    ArrowRightIcon,
    CheckCircleIcon,
    ClipboardDocumentCheckIcon,
    DocumentTextIcon,
    ExclamationTriangleIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    rtlh: { type: Object, required: true },
    latestVerif: { type: Object, default: null },
    verifFileAvailability: { type: Object, default: () => ({}) },
    kecamatan: { type: Array, default: () => [] },
    initialVillages: { type: Array, default: () => [] },
    uploadFields: { type: Array, default: () => [] },
    verifFields: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
    sttsVerifOptions: { type: Array, default: () => [] },
})

const currentStep = ref(1)
const maxValidatedStep = ref(1)
const validatingStep = ref(false)
const stepErrorMessage = ref('')

const stepNameMap = {
    1: 'identitas',
    2: 'kondisi',
    3: 'kelayakan',
    4: 'uploads',
    5: 'verifikasi',
}

const steps = [
    { id: 1, title: 'Identitas & Wilayah' },
    { id: 2, title: 'Kondisi Rumah' },
    { id: 3, title: 'Kelayakan Rumah' },
    { id: 4, title: 'Uploads' },
    { id: 5, title: 'Data Verifikasi' },
]

const kelurahans = ref(props.initialVillages || [])
const loadingKelurahan = ref(false)
const nikCheckResult = ref(null)
const checkingNik = ref(false)
const photoPreview = ref(
    props.rtlh?.foto_available ? props.rtlh?.kondisi_rumah?.foto_bangunan_url || null : null
)

const existingFilesBySetupId = computed(() => {
    const map = {}
    for (const file of props.latestVerif?.files || []) {
        map[String(file.id_setup)] = file
    }
    return map
})

const initialCustomField = {}
for (const field of props.verifFields) {
    const key = String(field.id)
    const prev = props.latestVerif?.custom_field?.[key]
    if (field.type === 'checkbox') {
        initialCustomField[key] = Array.isArray(prev) ? prev.map(String) : []
    } else {
        initialCustomField[key] = prev !== undefined && prev !== null ? String(prev) : ''
    }
}

const form = useForm({
    // Step 1: Identitas & Wilayah
    nik: props.rtlh?.nik || '',
    no_kk: props.rtlh?.no_kk || '',
    nama_lengkap: props.latestVerif?.nama_lengkap || props.rtlh?.nama_lengkap || '',
    id_kecamatan: props.rtlh?.id_kecamatan ? String(props.rtlh.id_kecamatan) : '',
    id_kelurahan: props.rtlh?.id_kelurahan ? String(props.rtlh.id_kelurahan) : '',
    alamat_lengkap: props.latestVerif?.alamat_lengkap || props.rtlh?.alamat_lengkap || '',
    tgl_lahir: props.rtlh?.tgl_lahir || '',
    jenis_kelamin: props.rtlh?.jenis_kelamin ? String(props.rtlh.jenis_kelamin) : '',
    jenis_pekerjaan: String(props.latestVerif?.jenis_pekerjaan || props.rtlh?.jenis_pekerjaan || ''),
    jml_penghasilan: String(props.latestVerif?.jml_penghasilan ?? props.rtlh?.jml_penghasilan ?? ''),
    pernah_dibantu: String(props.rtlh?.pernah_dibantu ?? 0),
    bantuan_dari:
        props.rtlh?.bantuan_dari && props.rtlh.bantuan_dari !== '-' ? props.rtlh.bantuan_dari : '',
    pendidikan: props.rtlh?.pendidikan ? String(props.rtlh.pendidikan) : '',
    kawasan_rumah: props.rtlh?.kawasan_rumah ? String(props.rtlh.kawasan_rumah) : '',

    // Step 2: Kondisi Rumah
    jml_kk: String(props.rtlh?.kondisi_rumah?.jml_kk ?? 1),
    jml_penghuni: String(props.rtlh?.kondisi_rumah?.jml_penghuni ?? 1),
    panjang1: props.rtlh?.kondisi_rumah?.panjang ? String(props.rtlh.kondisi_rumah.panjang) : '',
    lebar1: props.rtlh?.kondisi_rumah?.lebar ? String(props.rtlh.kondisi_rumah.lebar) : '',
    stts_tanah: props.rtlh?.kondisi_rumah?.stts_tanah ? String(props.rtlh.kondisi_rumah.stts_tanah) : '',
    stts_rumah: props.rtlh?.kondisi_rumah?.stts_rumah ? String(props.rtlh.kondisi_rumah.stts_rumah) : '',
    stts_tanah_lain: props.rtlh?.kondisi_rumah?.stts_tanah_lain
        ? String(props.rtlh.kondisi_rumah.stts_tanah_lain)
        : '',
    stts_rumah_lain: props.rtlh?.kondisi_rumah?.stts_rumah_lain
        ? String(props.rtlh.kondisi_rumah.stts_rumah_lain)
        : '',
    bukti_kepemilikan: [...(props.rtlh?.bukti_kepemilikan || [])],
    koordinat_rumah:
        props.latestVerif?.koordinat_rumah || props.rtlh?.kondisi_rumah?.koordinat_rumah || '',
    foto_bangunan: null,

    // Step 3: Kelayakan Rumah
    pondasi: props.rtlh?.kelayakan_rumah?.pondasi ? String(props.rtlh.kelayakan_rumah.pondasi) : '',
    kondisi_kolom: props.rtlh?.kelayakan_rumah?.kondisi_kolom
        ? String(props.rtlh.kelayakan_rumah.kondisi_kolom)
        : '',
    kondisi_konstruksi: props.rtlh?.kelayakan_rumah?.kondisi_konstruksi
        ? String(props.rtlh.kelayakan_rumah.kondisi_konstruksi)
        : '',
    jendela: props.rtlh?.kelayakan_rumah?.jendela ? String(props.rtlh.kelayakan_rumah.jendela) : '',
    ventilasi: props.rtlh?.kelayakan_rumah?.ventilasi
        ? String(props.rtlh.kelayakan_rumah.ventilasi)
        : '',
    stts_wc: props.rtlh?.kelayakan_rumah?.stts_wc ? String(props.rtlh.kelayakan_rumah.stts_wc) : '',
    jarak_air_tpa: props.rtlh?.kelayakan_rumah?.jarak_air_tpa
        ? String(props.rtlh.kelayakan_rumah.jarak_air_tpa)
        : '',
    sumber_air_minum: props.rtlh?.kelayakan_rumah?.sumber_air_minum
        ? String(props.rtlh.kelayakan_rumah.sumber_air_minum)
        : '',
    sumber_listrik: props.rtlh?.kelayakan_rumah?.sumber_listrik
        ? String(props.rtlh.kelayakan_rumah.sumber_listrik)
        : '',
    panjang2: props.rtlh?.kelayakan_rumah?.panjang ? String(props.rtlh.kelayakan_rumah.panjang) : '',
    lebar2: props.rtlh?.kelayakan_rumah?.lebar ? String(props.rtlh.kelayakan_rumah.lebar) : '',
    material_atap: props.rtlh?.kelayakan_rumah?.material_atap
        ? String(props.rtlh.kelayakan_rumah.material_atap)
        : '',
    kondisi_atap: props.rtlh?.kelayakan_rumah?.kondisi_atap
        ? String(props.rtlh.kelayakan_rumah.kondisi_atap)
        : '',
    material_dinding: props.rtlh?.kelayakan_rumah?.material_dinding
        ? String(props.rtlh.kelayakan_rumah.material_dinding)
        : '',
    kondisi_dinding: props.rtlh?.kelayakan_rumah?.kondisi_dinding
        ? String(props.rtlh.kelayakan_rumah.kondisi_dinding)
        : '',
    material_lantai: props.rtlh?.kelayakan_rumah?.material_lantai
        ? String(props.rtlh.kelayakan_rumah.material_lantai)
        : '',
    kondisi_lantai: props.rtlh?.kelayakan_rumah?.kondisi_lantai
        ? String(props.rtlh.kelayakan_rumah.kondisi_lantai)
        : '',
    jenis_kloset: props.rtlh?.kelayakan_rumah?.jenis_kloset
        ? String(props.rtlh.kelayakan_rumah.jenis_kloset)
        : '',
    jenis_tpa: props.rtlh?.kelayakan_rumah?.jenis_tpa
        ? String(props.rtlh.kelayakan_rumah.jenis_tpa)
        : '',
    kondisi_plafon: props.rtlh?.kelayakan_rumah?.kondisi_plafon
        ? String(props.rtlh.kelayakan_rumah.kondisi_plafon)
        : '',
    kondisi_balok: props.rtlh?.kelayakan_rumah?.kondisi_balok
        ? String(props.rtlh.kelayakan_rumah.kondisi_balok)
        : '',
    kondisi_sloof: props.rtlh?.kelayakan_rumah?.kondisi_sloof
        ? String(props.rtlh.kelayakan_rumah.kondisi_sloof)
        : '',
    fungsi_ruang: props.rtlh?.kelayakan_rumah?.fungsi_ruang
        ? String(props.rtlh.kelayakan_rumah.fungsi_ruang)
        : '',

    // Step 4 & 5: Uploads & Verifikasi
    uploads: {},
    custom_field: initialCustomField,
    stts_verif: props.rtlh?.stts_verif ? String(props.rtlh.stts_verif) : '1',
    catatan: props.latestVerif?.catatan || '',
})

const mapOpts = key =>
    (props.options?.[key] || []).map(item => ({
        value: String(item.value),
        label: item.label,
    }))

const kecamatanOptions = computed(() =>
    props.kecamatan.map(k => ({ value: String(k.id), label: k.name }))
)

const kelurahanOptions = computed(() =>
    kelurahans.value.map(v => ({ value: String(v.id), label: v.name }))
)

const pernahDibantuOptions = [
    { value: '0', label: 'Belum Pernah' },
    { value: '1', label: 'Pernah Dibantu' },
]

const verifStatusOptions = computed(() =>
    props.sttsVerifOptions.map(s => ({ value: String(s.id), label: s.name }))
)

const luasKondisi = computed(() => {
    const p = Number(form.panjang1 || 0)
    const l = Number(form.lebar1 || 0)
    return p > 0 && l > 0 ? p * l : 0
})

const luasKelayakan = computed(() => {
    const p = Number(form.panjang2 || 0)
    const l = Number(form.lebar2 || 0)
    return p > 0 && l > 0 ? p * l : 0
})

watch(
    () => form.id_kecamatan,
    async (newDistrictId, oldDistrictId) => {
        if (newDistrictId === oldDistrictId) return
        form.id_kelurahan = ''
        if (!newDistrictId) {
            kelurahans.value = []
            return
        }
        loadingKelurahan.value = true
        try {
            const response = await axios.get(route('wilayah.kelurahan', newDistrictId))
            kelurahans.value = response.data || []
        } catch {
            kelurahans.value = []
        } finally {
            loadingKelurahan.value = false
        }
    }
)

let nikCheckTimer = null
let nikCheckSeq = 0

watch(
    () => form.nik,
    newVal => {
        if (nikCheckTimer) {
            clearTimeout(nikCheckTimer)
            nikCheckTimer = null
        }

        const clean = String(newVal || '').replace(/[^0-9]/g, '')
        const initialNikClean = String(props.rtlh?.nik || '').replace(/[^0-9]/g, '')
        if (clean.length !== 16 || clean === initialNikClean) {
            nikCheckSeq += 1
            checkingNik.value = false
            nikCheckResult.value = null
            return
        }

        const currentSeq = ++nikCheckSeq
        checkingNik.value = true
        nikCheckTimer = setTimeout(async () => {
            try {
                const res = await axios.get(route('rtlh.check-nik', clean))
                if (currentSeq === nikCheckSeq) {
                    nikCheckResult.value = res.data
                }
            } catch {
                if (currentSeq === nikCheckSeq) {
                    nikCheckResult.value = null
                }
            } finally {
                if (currentSeq === nikCheckSeq) {
                    checkingNik.value = false
                }
            }
        }, 300)
    }
)

onBeforeUnmount(() => {
    if (nikCheckTimer) {
        clearTimeout(nikCheckTimer)
    }
})

const handleMainPhotoChange = e => {
    const file = e.target.files?.[0]
    if (!file) return
    form.foto_bangunan = file
    photoPreview.value = URL.createObjectURL(file)
}

const handleEvidenceFile = (fieldId, e) => {
    const file = e.target.files?.[0]
    if (!file) {
        delete form.uploads[String(fieldId)]
        return
    }
    form.uploads[String(fieldId)] = file
}

const toggleBukti = id => {
    const numId = Number(id)
    const idx = form.bukti_kepemilikan.indexOf(numId)
    if (idx === -1) {
        form.bukti_kepemilikan.push(numId)
    } else {
        form.bukti_kepemilikan.splice(idx, 1)
    }
}

const toggleCheckboxAnswer = (fieldId, optionId) => {
    const key = String(fieldId)
    const val = String(optionId)
    const list = Array.isArray(form.custom_field[key]) ? [...form.custom_field[key]] : []
    const idx = list.indexOf(val)
    if (idx === -1) list.push(val)
    else list.splice(idx, 1)
    form.custom_field[key] = list
}

const kelayakanFields = [
    { key: 'pondasi', label: 'Pondasi' },
    { key: 'kondisi_kolom', label: 'Kondisi Kolom' },
    { key: 'kondisi_konstruksi', label: 'Kondisi Konstruksi Atap' },
    { key: 'kondisi_plafon', label: 'Kondisi Plafon' },
    { key: 'kondisi_balok', label: 'Kondisi Balok' },
    { key: 'kondisi_sloof', label: 'Kondisi Sloof' },
    { key: 'jendela', label: 'Jendela / Lubang Cahaya' },
    { key: 'ventilasi', label: 'Ventilasi' },
    { key: 'material_atap', label: 'Material Atap' },
    { key: 'kondisi_atap', label: 'Kondisi Atap' },
    { key: 'material_dinding', label: 'Material Dinding Terluas' },
    { key: 'kondisi_dinding', label: 'Kondisi Dinding' },
    { key: 'material_lantai', label: 'Material Lantai Terluas' },
    { key: 'kondisi_lantai', label: 'Kondisi Lantai' },
    { key: 'stts_wc', label: 'Kepemilikan Kamar Mandi & WC' },
    { key: 'jenis_kloset', label: 'Jenis Kloset' },
    { key: 'jenis_tpa', label: 'Jenis TPA Tinja' },
    { key: 'jarak_air_tpa', label: 'Jarak Sumber Air ke TPA Tinja' },
    { key: 'sumber_air_minum', label: 'Sumber Air Minum' },
    { key: 'sumber_listrik', label: 'Sumber Listrik' },
    { key: 'fungsi_ruang', label: 'Fungsi Ruang' },
]

const step1Keys = [
    'nik',
    'no_kk',
    'nama_lengkap',
    'id_kecamatan',
    'id_kelurahan',
    'alamat_lengkap',
    'tgl_lahir',
    'jenis_kelamin',
    'jenis_pekerjaan',
    'jml_penghasilan',
    'pernah_dibantu',
    'bantuan_dari',
    'pendidikan',
    'kawasan_rumah',
]

const step2Keys = [
    'jml_kk',
    'jml_penghuni',
    'panjang1',
    'lebar1',
    'stts_tanah',
    'stts_rumah',
    'stts_tanah_lain',
    'stts_rumah_lain',
    'bukti_kepemilikan',
    'koordinat_rumah',
    'foto_bangunan',
]

const step3Keys = [
    'panjang2',
    'lebar2',
    ...kelayakanFields.map(f => f.key),
]

const nullableInt = val => (val !== '' && val !== null && val !== undefined ? Number(val) : null)

const buildPayload = data => ({
    ...data,
    pernah_dibantu: Number(data.pernah_dibantu),
    jenis_kelamin: nullableInt(data.jenis_kelamin),
    jenis_pekerjaan: nullableInt(data.jenis_pekerjaan),
    jml_penghasilan: nullableInt(data.jml_penghasilan),
    pendidikan: nullableInt(data.pendidikan),
    kawasan_rumah: nullableInt(data.kawasan_rumah),
    jml_kk: nullableInt(data.jml_kk),
    jml_penghuni: nullableInt(data.jml_penghuni),
    panjang1: nullableInt(data.panjang1),
    lebar1: nullableInt(data.lebar1),
    stts_tanah: nullableInt(data.stts_tanah),
    stts_rumah: nullableInt(data.stts_rumah),
    stts_tanah_lain: nullableInt(data.stts_tanah_lain),
    stts_rumah_lain: nullableInt(data.stts_rumah_lain),
    pondasi: nullableInt(data.pondasi),
    kondisi_kolom: nullableInt(data.kondisi_kolom),
    kondisi_konstruksi: nullableInt(data.kondisi_konstruksi),
    jendela: nullableInt(data.jendela),
    ventilasi: nullableInt(data.ventilasi),
    stts_wc: nullableInt(data.stts_wc),
    jarak_air_tpa: nullableInt(data.jarak_air_tpa),
    sumber_air_minum: nullableInt(data.sumber_air_minum),
    sumber_listrik: nullableInt(data.sumber_listrik),
    panjang2: nullableInt(data.panjang2),
    lebar2: nullableInt(data.lebar2),
    material_atap: nullableInt(data.material_atap),
    kondisi_atap: nullableInt(data.kondisi_atap),
    material_dinding: nullableInt(data.material_dinding),
    kondisi_dinding: nullableInt(data.kondisi_dinding),
    material_lantai: nullableInt(data.material_lantai),
    kondisi_lantai: nullableInt(data.kondisi_lantai),
    jenis_kloset: nullableInt(data.jenis_kloset),
    jenis_tpa: nullableInt(data.jenis_tpa),
    kondisi_plafon: nullableInt(data.kondisi_plafon),
    kondisi_balok: nullableInt(data.kondisi_balok),
    kondisi_sloof: nullableInt(data.kondisi_sloof),
    fungsi_ruang: nullableInt(data.fungsi_ruang),
    stts_verif: Number(data.stts_verif),
})

const buildStepFormData = stepName => {
    const fd = new FormData()
    fd.append('step', stepName)

    const payload = buildPayload(form.data())
    for (const [key, val] of Object.entries(payload)) {
        if (val === null || val === undefined) {
            continue
        }
        if (val instanceof File) {
            fd.append(key, val)
            continue
        }
        if (Array.isArray(val)) {
            for (const item of val) {
                if (item !== null && item !== undefined) {
                    fd.append(`${key}[]`, String(item))
                }
            }
            continue
        }
        if (typeof val === 'object') {
            for (const [subKey, subVal] of Object.entries(val)) {
                if (subVal === null || subVal === undefined) {
                    continue
                }
                if (subVal instanceof File) {
                    fd.append(`${key}[${subKey}]`, subVal)
                } else if (Array.isArray(subVal)) {
                    for (const item of subVal) {
                        if (item !== null && item !== undefined) {
                            fd.append(`${key}[${subKey}][]`, String(item))
                        }
                    }
                } else {
                    fd.append(`${key}[${subKey}]`, String(subVal))
                }
            }
            continue
        }
        fd.append(key, String(val))
    }

    return fd
}

const validateStepOnBackend = async stepId => {
    validatingStep.value = true
    stepErrorMessage.value = ''

    try {
        const res = await axios.post(
            route('rtlh.verif.validate-step', props.rtlh.id),
            buildStepFormData(stepNameMap[stepId]),
            { headers: { Accept: 'application/json' } }
        )
        if (res.data?.status === true) {
            form.clearErrors()
            return true
        }
        return false
    } catch (err) {
        if (err.response?.status === 422) {
            form.clearErrors()
            const errors = err.response.data?.errors || {}
            for (const [rawKey, msgs] of Object.entries(errors)) {
                const key = rawKey.startsWith('uploads.')
                    ? rawKey
                    : rawKey.includes('.')
                      ? rawKey.split('.')[0]
                      : rawKey
                const message = Array.isArray(msgs) ? msgs[0] : String(msgs)
                if (!form.errors[key]) {
                    form.setError(key, message)
                }
            }
            stepErrorMessage.value =
                err.response.data?.message || 'Mohon lengkapi data yang wajib diisi pada tahap ini.'
            await nextTick()
            const firstInvalid = document.querySelector('[aria-invalid="true"], [role="alert"]')
            firstInvalid?.scrollIntoView({ behavior: 'smooth', block: 'center' })
            return false
        }

        stepErrorMessage.value = 'Gagal memvalidasi tahap ini di server. Silakan coba lagi.'
        return false
    } finally {
        validatingStep.value = false
    }
}

const handleNextStep = async () => {
    if (validatingStep.value || currentStep.value >= 5) return
    const ok = await validateStepOnBackend(currentStep.value)
    if (!ok) return

    currentStep.value += 1
    maxValidatedStep.value = Math.max(maxValidatedStep.value, currentStep.value)
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

const handlePrevStep = () => {
    if (validatingStep.value || currentStep.value <= 1) return
    stepErrorMessage.value = ''
    currentStep.value -= 1
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

const handleStepClick = async targetStepId => {
    if (validatingStep.value || targetStepId === currentStep.value) return
    if (targetStepId < currentStep.value) {
        stepErrorMessage.value = ''
        currentStep.value = targetStepId
        return
    }
    if (targetStepId > maxValidatedStep.value) {
        return
    }

    for (let s = currentStep.value; s < targetStepId; s += 1) {
        const ok = await validateStepOnBackend(s)
        if (!ok) {
            currentStep.value = s
            return
        }
        currentStep.value = s + 1
    }
}

const jumpToFirstErrorStep = errors => {
    const keys = Object.keys(errors || {})
    if (keys.some(k => step1Keys.includes(k))) currentStep.value = 1
    else if (keys.some(k => step2Keys.includes(k))) currentStep.value = 2
    else if (keys.some(k => step3Keys.includes(k))) currentStep.value = 3
    else if (keys.some(k => k.startsWith('uploads'))) currentStep.value = 4
    else if (keys.length > 0) currentStep.value = 5
}

const handleFormSubmit = () => {
    if (currentStep.value < 5) {
        handleNextStep()
        return
    }
    submitVerif()
}

const submitVerif = () => {
    stepErrorMessage.value = ''
    form.transform(buildPayload).post(route('rtlh.verif.store', props.rtlh.id), {
        forceFormData: true,
        preserveScroll: true,
        onError: errors => jumpToFirstErrorStep(errors),
    })
}
</script>

<template>
    <Head :title="`Verifikasi RTLH — ${rtlh.nama_lengkap}`" />

    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            :title="`Verifikasi Lapangan — ${rtlh.nama_lengkap}`"
            :description="`NIK: ${rtlh.nik} · ${rtlh.kelurahan?.name || '-'}, ${rtlh.kecamatan?.name || '-'}`"
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Data RTLH', href: route('rtlh.index') },
                { label: rtlh.nama_lengkap, href: route('rtlh.show', rtlh.id) },
                { label: 'Verifikasi' },
            ]">
            <template #actions>
                <Link
                    :href="route('rtlh.show', rtlh.id)"
                    class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                    <ArrowLeftIcon class="h-4 w-4" />
                    Kembali ke Detail
                </Link>
            </template>
        </PageHeader>

        <!-- Stepper 5 Tahap -->
        <div class="mb-6 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
            <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                :disabled="validatingStep || step.id > maxValidatedStep"
                class="flex items-center gap-2 rounded-xl border px-3 py-2.5 text-left transition-colors"
                :class="
                    currentStep === step.id
                        ? 'cursor-pointer border-(--primary-color) bg-(--primary-color) text-white'
                        : step.id <= maxValidatedStep
                          ? 'cursor-pointer border-(--card-border) bg-(--color-surface) text-(--color-text) hover:bg-(--color-surface-muted)'
                          : 'cursor-not-allowed border-(--card-border) bg-(--color-surface-muted)/60 text-(--color-text-muted) opacity-60'
                "
                @click="handleStepClick(step.id)">
                <span
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                    :class="
                        currentStep === step.id
                            ? 'bg-white/20 text-white'
                            : 'bg-(--color-surface-muted) text-(--color-text-muted)'
                    ">
                    {{ step.id }}
                </span>
                <span class="truncate text-xs font-semibold">{{ step.title }}</span>
            </button>
        </div>

        <form
            novalidate
            class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs sm:p-6"
            @submit.prevent="handleFormSubmit">
            <div
                v-if="stepErrorMessage"
                role="alert"
                class="mb-5 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300">
                <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ stepErrorMessage }}</span>
            </div>

            <!-- STEP 1: IDENTITAS & WILAYAH -->
            <div v-show="currentStep === 1" class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <FormInput
                            v-model="form.nik"
                            label="NIK (16 Digit)"
                            placeholder="6371xxxxxxxxxxxx"
                            :error="form.errors.nik"
                            required />

                        <p v-if="checkingNik" class="mt-1.5 text-xs text-(--color-text-muted)">
                            Memeriksa NIK...
                        </p>

                        <div v-else-if="nikCheckResult" class="mt-2 space-y-1 text-xs">
                            <p
                                v-if="nikCheckResult.exists_rtlh"
                                class="flex flex-wrap items-center gap-1 text-amber-600 dark:text-amber-400">
                                <ExclamationTriangleIcon class="h-4 w-4 shrink-0" />
                                <span>
                                    NIK sudah tercatat di data RTLH
                                    <span v-if="nikCheckResult.rtlh_summary">
                                        ({{ nikCheckResult.rtlh_summary.nama_lengkap }} —
                                        {{ nikCheckResult.rtlh_summary.status }})
                                    </span>
                                </span>
                                <a
                                    v-if="nikCheckResult.rtlh_summary?.id"
                                    :href="route('rtlh.show', nikCheckResult.rtlh_summary.id)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="ml-1 font-semibold underline hover:opacity-80">
                                    Lihat
                                </a>
                            </p>
                            <p
                                v-if="nikCheckResult.exists_archive_2017"
                                class="flex items-center gap-1 text-sky-600 dark:text-sky-400">
                                <ExclamationTriangleIcon class="h-4 w-4 shrink-0" />
                                NIK ditemukan pada Arsip RTLH 2017 ({{ nikCheckResult.archive_summary?.nama_lengkap }})
                            </p>
                            <p
                                v-if="!nikCheckResult.exists_rtlh && !nikCheckResult.exists_archive_2017"
                                class="flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                                <CheckCircleIcon class="h-4 w-4 shrink-0" />
                                NIK belum terdaftar di RTLH maupun Arsip 2017.
                            </p>
                        </div>
                    </div>

                    <FormInput
                        v-model="form.no_kk"
                        label="Nomor KK (16 Digit)"
                        placeholder="Opsional"
                        :error="form.errors.no_kk" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormInput
                        v-model="form.nama_lengkap"
                        label="Nama Lengkap"
                        placeholder="Nama sesuai KTP"
                        :error="form.errors.nama_lengkap"
                        required />

                    <FormInput
                        v-model="form.tgl_lahir"
                        label="Tanggal Lahir"
                        type="date"
                        :error="form.errors.tgl_lahir"
                        required />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormSelect
                        v-model="form.id_kecamatan"
                        label="Kecamatan"
                        :options="kecamatanOptions"
                        :error="form.errors.id_kecamatan"
                        required />

                    <FormSelect
                        v-model="form.id_kelurahan"
                        label="Kelurahan"
                        :options="kelurahanOptions"
                        :loading="loadingKelurahan"
                        :disabled="!form.id_kecamatan"
                        :error="form.errors.id_kelurahan"
                        required />
                </div>

                <FormInput
                    v-model="form.alamat_lengkap"
                    label="Alamat Lengkap (Jalan / Gang / RT / RW)"
                    placeholder="Jl. ... RT ... RW ..."
                    :error="form.errors.alamat_lengkap"
                    required />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <FormSelect
                        v-model="form.jenis_kelamin"
                        label="Jenis Kelamin"
                        :options="mapOpts('jenis_kelamin')"
                        :error="form.errors.jenis_kelamin"
                        required />

                    <FormSelect
                        v-model="form.jenis_pekerjaan"
                        label="Jenis Pekerjaan"
                        :options="mapOpts('jenis_pekerjaan')"
                        :error="form.errors.jenis_pekerjaan"
                        required />

                    <FormSelect
                        v-model="form.pendidikan"
                        label="Pendidikan Terakhir"
                        :options="mapOpts('pendidikan')"
                        :error="form.errors.pendidikan"
                        required />

                    <FormSelect
                        v-model="form.jml_penghasilan"
                        label="Jumlah Penghasilan"
                        :options="mapOpts('jml_penghasilan')"
                        :error="form.errors.jml_penghasilan" />

                    <FormSelect
                        v-model="form.kawasan_rumah"
                        label="Kawasan Rumah"
                        :options="mapOpts('kawasan_rumah')"
                        :error="form.errors.kawasan_rumah" />

                    <FormSelect
                        v-model="form.pernah_dibantu"
                        label="Pernah Menerima Bantuan?"
                        :options="pernahDibantuOptions"
                        :error="form.errors.pernah_dibantu"
                        required />
                </div>

                <FormInput
                    v-if="form.pernah_dibantu === '1'"
                    v-model="form.bantuan_dari"
                    label="Sumber Bantuan Sebelumnya"
                    placeholder="Contoh: BSPS / APBD Kota"
                    :error="form.errors.bantuan_dari"
                    required />
            </div>

            <!-- STEP 2: KONDISI RUMAH -->
            <div v-show="currentStep === 2" class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <FormInput
                        v-model="form.jml_kk"
                        label="Jumlah KK dalam Rumah"
                        type="number"
                        :error="form.errors.jml_kk"
                        required />

                    <FormInput
                        v-model="form.jml_penghuni"
                        label="Jumlah Penghuni"
                        type="number"
                        :error="form.errors.jml_penghuni"
                        required />

                    <FormInput
                        v-model="form.panjang1"
                        label="Panjang Rumah (m)"
                        type="number"
                        :error="form.errors.panjang1" />

                    <FormInput
                        v-model="form.lebar1"
                        label="Lebar Rumah (m)"
                        type="number"
                        :error="form.errors.lebar1"
                        :help="luasKondisi > 0 ? `Perkiraan luas: ${luasKondisi} m²` : null" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormSelect
                        v-model="form.stts_tanah"
                        label="Status Kepemilikan Tanah"
                        :options="mapOpts('stts_tanah')"
                        :error="form.errors.stts_tanah" />

                    <FormSelect
                        v-model="form.stts_rumah"
                        label="Status Kepemilikan Rumah"
                        :options="mapOpts('stts_rumah')"
                        :error="form.errors.stts_rumah" />

                    <FormSelect
                        v-model="form.stts_tanah_lain"
                        label="Aset Tanah di Tempat Lain"
                        :options="mapOpts('stts_tanah_lain')"
                        :error="form.errors.stts_tanah_lain" />

                    <FormSelect
                        v-model="form.stts_rumah_lain"
                        label="Aset Rumah di Tempat Lain"
                        :options="mapOpts('stts_rumah_lain')"
                        :error="form.errors.stts_rumah_lain" />
                </div>

                <div>
                    <label class="form-label">Bukti Kepemilikan Tanah / Rumah</label>
                    <div
                        v-if="mapOpts('bukti_kepemilikan').length"
                        class="mt-1.5 grid grid-cols-1 gap-2 rounded-lg border border-(--card-border) p-3 sm:grid-cols-2 lg:grid-cols-3">
                        <label
                            v-for="item in mapOpts('bukti_kepemilikan')"
                            :key="item.value"
                            class="flex cursor-pointer items-center gap-2 text-xs text-(--color-text)">
                            <input
                                type="checkbox"
                                class="rounded border-(--card-border)"
                                :checked="form.bukti_kepemilikan.includes(Number(item.value))"
                                @change="toggleBukti(item.value)" />
                            <span>{{ item.label }}</span>
                        </label>
                    </div>
                    <p v-else class="text-xs text-(--color-text-muted)">
                        Belum ada opsi bukti kepemilikan di Setup RTLH.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormInput
                        v-model="form.koordinat_rumah"
                        label="Koordinat Rumah (Latitude,Longitude)"
                        placeholder="-3.3186,114.5944"
                        :error="form.errors.koordinat_rumah" />

                    <div>
                        <label class="form-label">Foto Bangunan</label>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="form-input py-1.5 text-xs"
                            @change="handleMainPhotoChange" />
                        <p v-if="form.errors.foto_bangunan" class="mt-1 text-xs text-red-600">
                            {{ form.errors.foto_bangunan }}
                        </p>
                        <img
                            v-if="photoPreview"
                            :src="photoPreview"
                            alt="Preview Foto Bangunan"
                            class="mt-2 h-32 w-auto rounded-lg border border-(--card-border) object-cover" />
                        <p
                            v-else-if="rtlh.kondisi_rumah?.foto_bangunan"
                            class="mt-1.5 text-xs text-(--color-text-muted)">
                            Berkas foto tersimpan tidak tersedia di penyimpanan lokal.
                        </p>
                    </div>
                </div>
            </div>

            <!-- STEP 3: KELAYAKAN RUMAH -->
            <div v-show="currentStep === 3" class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormInput
                        v-model="form.panjang2"
                        label="Panjang Bangunan Kelayakan (m)"
                        type="number"
                        :error="form.errors.panjang2" />

                    <FormInput
                        v-model="form.lebar2"
                        label="Lebar Bangunan Kelayakan (m)"
                        type="number"
                        :error="form.errors.lebar2"
                        :help="luasKelayakan > 0 ? `Perkiraan luas: ${luasKelayakan} m²` : null" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <FormSelect
                        v-for="field in kelayakanFields"
                        :key="field.key"
                        v-model="form[field.key]"
                        :label="field.label"
                        :options="mapOpts(field.key)"
                        :error="form.errors[field.key]" />
                </div>
            </div>

            <!-- STEP 4: UPLOADS -->
            <div v-show="currentStep === 4" class="space-y-5">
                <div>
                    <h2 class="text-sm font-semibold text-(--color-text)">
                        Lampiran Foto &amp; Dokumen Verifikasi
                    </h2>
                    <p class="mt-0.5 text-xs text-(--color-text-muted)">
                        Unggah foto atau dokumen pendukung hasil peninjauan lapangan (opsional, JPG/PNG/WEBP/PDF maksimal 4 MB).
                    </p>
                </div>

                <div v-if="uploadFields.length === 0" class="text-xs text-(--color-text-muted)">
                    Belum ada field unggahan aktif di Setup Verifikasi.
                </div>

                <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div
                        v-for="field in uploadFields"
                        :key="field.id"
                        class="rounded-lg border border-(--card-border) p-3.5">
                        <label class="form-label">{{ field.name }}</label>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            class="form-input mt-1 py-1.5 text-xs"
                            @change="handleEvidenceFile(field.id, $event)" />
                        <p v-if="form.errors[`uploads.${field.id}`]" class="mt-1 text-xs text-red-600">
                            {{ form.errors[`uploads.${field.id}`] }}
                        </p>

                        <div v-if="existingFilesBySetupId[String(field.id)]" class="mt-2">
                            <template v-if="verifFileAvailability[String(existingFilesBySetupId[String(field.id)].id)]">
                                <a
                                    v-if="existingFilesBySetupId[String(field.id)].is_pdf"
                                    :href="existingFilesBySetupId[String(field.id)].file_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-xs text-(--primary-color) hover:underline">
                                    <DocumentTextIcon class="h-4 w-4" />
                                    Lihat Dokumen PDF Tersimpan
                                </a>
                                <img
                                    v-else
                                    :src="existingFilesBySetupId[String(field.id)].file_url"
                                    :alt="field.name"
                                    class="h-24 rounded-md border border-(--card-border) object-cover" />
                            </template>
                            <p v-else class="text-xs text-(--color-text-muted)">
                                Berkas tersimpan tidak tersedia di penyimpanan lokal.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 5: DATA VERIFIKASI -->
            <div v-show="currentStep === 5" class="space-y-6">
                <div>
                    <h2 class="mb-3 text-sm font-semibold text-(--color-text)">
                        Kuesioner Kriteria Verifikasi
                    </h2>

                    <div v-if="verifFields.length === 0" class="text-xs text-(--color-text-muted)">
                        Belum ada field kuesioner aktif di Setup Verifikasi.
                    </div>

                    <div v-else class="space-y-4">
                        <div
                            v-for="field in verifFields"
                            :key="field.id"
                            class="rounded-lg border border-(--card-border) bg-(--color-surface-muted)/40 p-3.5">
                            <label class="mb-2 block text-xs font-semibold text-(--color-text)">
                                {{ field.name }}
                            </label>

                            <div v-if="field.type === 'radio'" class="flex flex-wrap gap-4">
                                <label
                                    v-for="opt in field.field_value"
                                    :key="opt.id"
                                    class="flex cursor-pointer items-center gap-2 text-xs text-(--color-text)">
                                    <input
                                        v-model="form.custom_field[String(field.id)]"
                                        type="radio"
                                        :name="`cf_${field.id}`"
                                        :value="String(opt.id)" />
                                    <span>{{ opt.name }}</span>
                                </label>
                            </div>

                            <select
                                v-else-if="field.type === 'select'"
                                v-model="form.custom_field[String(field.id)]"
                                class="form-input py-2 text-xs">
                                <option value="">Pilih...</option>
                                <option v-for="opt in field.field_value" :key="opt.id" :value="String(opt.id)">
                                    {{ opt.name }}
                                </option>
                            </select>

                            <div v-else-if="field.type === 'checkbox'" class="flex flex-wrap gap-4">
                                <label
                                    v-for="opt in field.field_value"
                                    :key="opt.id"
                                    class="flex cursor-pointer items-center gap-2 text-xs text-(--color-text)">
                                    <input
                                        type="checkbox"
                                        :checked="(form.custom_field[String(field.id)] || []).includes(String(opt.id))"
                                        @change="toggleCheckboxAnswer(field.id, opt.id)" />
                                    <span>{{ opt.name }}</span>
                                </label>
                            </div>

                            <textarea
                                v-else-if="field.type === 'textarea'"
                                v-model="form.custom_field[String(field.id)]"
                                rows="2"
                                class="form-input text-xs" />

                            <input
                                v-else
                                v-model="form.custom_field[String(field.id)]"
                                :type="field.type === 'number' || field.type === 'date' ? field.type : 'text'"
                                class="form-input py-2 text-xs" />
                        </div>
                    </div>
                </div>

                <div class="border-t border-(--card-border) pt-5">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-(--color-text)">
                        <ClipboardDocumentCheckIcon class="h-4 w-4 text-(--primary-color)" />
                        Keputusan Akhir Verifikasi
                    </h2>

                    <div class="space-y-4">
                        <FormSelect
                            v-model="form.stts_verif"
                            label="Status Verifikasi"
                            :options="verifStatusOptions"
                            :error="form.errors.stts_verif"
                            required />

                        <div>
                            <label class="form-label">
                                Catatan Verifikator
                                <span v-if="form.stts_verif === '2' || form.stts_verif === '3'" class="text-red-500">
                                    *
                                </span>
                            </label>
                            <textarea
                                v-model="form.catatan"
                                rows="3"
                                placeholder="Tuliskan catatan hasil peninjauan lapangan..."
                                class="form-input mt-1 text-xs"
                                :aria-invalid="Boolean(form.errors.catatan)" />
                            <p v-if="form.errors.catatan" role="alert" class="mt-1 text-xs text-red-600">
                                {{ form.errors.catatan }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigasi Footer -->
            <div class="mt-6 flex items-center justify-between border-t border-(--card-border) pt-4">
                <button
                    v-if="currentStep > 1"
                    type="button"
                    class="btn-secondary inline-flex items-center gap-1.5 px-4 py-2 text-xs"
                    :disabled="validatingStep || form.processing"
                    @click="handlePrevStep">
                    <ArrowLeftIcon class="h-4 w-4" />
                    Sebelumnya
                </button>
                <div v-else />

                <div class="flex items-center gap-2">
                    <button
                        v-if="currentStep < 5"
                        type="button"
                        class="btn-primary inline-flex items-center gap-1.5 px-4 py-2 text-xs"
                        :disabled="validatingStep"
                        @click="handleNextStep">
                        {{ validatingStep ? 'Memvalidasi...' : 'Lanjut' }}
                        <ArrowRightIcon v-if="!validatingStep" class="h-4 w-4" />
                    </button>

                    <button
                        v-if="currentStep === 5"
                        type="submit"
                        class="btn-primary inline-flex items-center gap-1.5 px-5 py-2 text-xs"
                        :disabled="form.processing || validatingStep">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Hasil Verifikasi' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>
