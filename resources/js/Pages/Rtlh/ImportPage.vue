<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { onUnmounted, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import {
    ArrowLeftIcon,
    ArrowDownTrayIcon,
    ArrowUpTrayIcon,
    CheckCircleIcon,
    ExclamationCircleIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    templateUrl: { type: String, required: true },
    initialBatch: { type: Object, default: null },
})

const form = useForm({
    file: null,
})

const batchStatus = ref(props.initialBatch)
const fileInputRef = ref(null)
let pollInterval = null

const stopPolling = () => {
    if (pollInterval) {
        clearInterval(pollInterval)
        pollInterval = null
    }
}

const pollBatch = batchId => {
    stopPolling()
    if (!batchId) return

    const fetchStatus = async () => {
        try {
            const response = await axios.get(route('rtlh.import.status', batchId))
            batchStatus.value = response.data
            if (response.data?.status === 'completed' || response.data?.status === 'failed') {
                stopPolling()
            }
        } catch {
            stopPolling()
        }
    }

    fetchStatus()
    pollInterval = setInterval(fetchStatus, 2000)
}

watch(
    () => props.initialBatch,
    val => {
        batchStatus.value = val
        if (val?.batch_id && (val.status === 'queued' || val.status === 'processing')) {
            pollBatch(val.batch_id)
        }
    },
    { immediate: true }
)

onUnmounted(() => stopPolling())

const onFileChange = e => {
    form.file = e.target.files?.[0] || null
}

const submitImport = () => {
    form.post(route('rtlh.import.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('file')
            if (fileInputRef.value) {
                fileInputRef.value.value = ''
            }
        },
    })
}

const statusLabel = status => {
    if (status === 'queued') return 'Dalam Antrean'
    if (status === 'processing') return 'Sedang Diproses'
    if (status === 'completed') return 'Selesai'
    if (status === 'failed') return 'Gagal'
    return status
}
</script>

<template>
    <Head title="Import Excel RTLH" />

    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Import Data RTLH dari Excel"
            description="Unggah berkas format standar Excel (.xlsx) untuk impor massal data RTLH ke sistem."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Data RTLH', href: route('rtlh.index') },
                { label: 'Import Excel' },
            ]">
            <template #actions>
                <div class="flex flex-wrap gap-2">
                    <a
                        :href="templateUrl"
                        download
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ArrowDownTrayIcon class="h-4 w-4" />
                        Unduh Template Excel
                    </a>
                    <Link :href="route('rtlh.index')" class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs">
                        <ArrowLeftIcon class="h-4 w-4" />
                        Kembali
                    </Link>
                </div>
            </template>
        </PageHeader>

        <div class="space-y-6">
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                <h2 class="text-sm font-semibold text-(--color-text)">Ketentuan Import</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-(--color-text-muted)">
                    <li>Gunakan berkas berformat <code>.xlsx</code> sesuai struktur template standar 2020.</li>
                    <li>Baris dengan NIK yang sudah terdaftar akan dilewati otomatis untuk mencegah duplikasi data.</li>
                    <li>Kolom Kecamatan otomatis diturunkan dari Kode Wilayah Kelurahan Kota Banjarmasin.</li>
                    <li>Data hasil import Excel berstatus verifikasi awal <strong>Diterima</strong> (mengikuti alur legacy).</li>
                    <li>Berkas diproses langsung saat diunggah tanpa perlu menunggu antrian (queue).</li>
                </ul>
            </div>

            <form
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs"
                @submit.prevent="submitImport">
                <label class="form-label">Pilih Berkas Excel (.xlsx, Maks. 10 MB)</label>
                <input
                    ref="fileInputRef"
                    type="file"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    class="form-input mt-1 py-2 text-xs"
                    @change="onFileChange" />
                <p v-if="form.errors.file" class="mt-1.5 text-xs text-red-600">
                    {{ form.errors.file }}
                </p>

                <div class="mt-4 flex justify-end">
                    <button
                        type="submit"
                        class="btn-primary inline-flex items-center gap-1.5 px-4 py-2 text-xs"
                        :disabled="form.processing || !form.file">
                        <ArrowUpTrayIcon class="h-4 w-4" />
                        {{ form.processing ? 'Memproses Import...' : 'Mulai Proses Import' }}
                    </button>
                </div>
            </form>

            <!-- Status Batch -->
            <div
                v-if="batchStatus"
                class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-(--color-text)">Status Proses Import</h3>
                        <p class="font-mono text-xs text-(--color-text-muted)">
                            Batch ID: {{ batchStatus.batch_id }}
                        </p>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold"
                        :class="
                            batchStatus.status === 'completed'
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : batchStatus.status === 'failed'
                                  ? 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300'
                                  : 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
                        ">
                        <CheckCircleIcon v-if="batchStatus.status === 'completed'" class="h-4 w-4" />
                        <ExclamationCircleIcon v-else-if="batchStatus.status === 'failed'" class="h-4 w-4" />
                        {{ statusLabel(batchStatus.status) }}
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-3">
                    <div class="rounded-lg border border-(--card-border) bg-(--color-surface-muted) p-3 text-center">
                        <p class="text-[11px] text-(--color-text-muted) uppercase">Diproses</p>
                        <p class="mt-1 text-lg font-bold text-(--color-text)">{{ batchStatus.processed }}</p>
                    </div>
                    <div class="rounded-lg border border-(--card-border) bg-(--color-surface-muted) p-3 text-center">
                        <p class="text-[11px] text-emerald-600 uppercase">Berhasil Diimpor</p>
                        <p class="mt-1 text-lg font-bold text-emerald-600">{{ batchStatus.imported }}</p>
                    </div>
                    <div class="rounded-lg border border-(--card-border) bg-(--color-surface-muted) p-3 text-center">
                        <p class="text-[11px] text-amber-600 uppercase">Dilewati</p>
                        <p class="mt-1 text-lg font-bold text-amber-600">{{ batchStatus.skipped }}</p>
                    </div>
                </div>

                <div v-if="batchStatus.errors?.length" class="mt-4">
                    <p class="mb-1.5 text-xs font-semibold text-(--color-text)">Catatan / Baris Dilewati:</p>
                    <ul class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-(--card-border) bg-(--color-bg) p-3 text-xs text-(--color-text-muted)">
                        <li v-for="(err, idx) in batchStatus.errors" :key="idx">{{ err }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
