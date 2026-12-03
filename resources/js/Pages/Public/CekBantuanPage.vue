<script setup>
import { Head } from '@inertiajs/vue3'
import axios from 'axios'
import { ref } from 'vue'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'
import { MagnifyingGlassIcon, CheckCircleIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/outline'

defineOptions({
    layout: PublicPortalLayout,
})

const nikKk = ref('')
const loading = ref(false)
const result = ref(null)
const errorMessage = ref('')

const checkStatus = async () => {
    errorMessage.value = ''
    result.value = null

    const clean = nikKk.value.replace(/[^0-9]/g, '')
    nikKk.value = clean

    if (clean.length !== 16) {
        errorMessage.value = 'NIK / Nomor KK harus terdiri dari tepat 16 digit angka.'
        return
    }

    loading.value = true
    try {
        const res = await axios.post(route('public.check-status'), { nik_kk: clean })
        result.value = res.data
    } catch (err) {
        if (err?.response?.status === 429) {
            errorMessage.value = 'Terlalu banyak permintaan pengecekan. Silakan tunggu 1 menit.'
        } else {
            errorMessage.value =
                err?.response?.data?.message ||
                err?.response?.data?.errors?.nik_kk?.[0] ||
                'Data tidak ditemukan.'
        }
    } finally {
        loading.value = false
    }
}

const badgeClass = type => {
    if (type === 'success') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
    if (type === 'danger') return 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300'
    if (type === 'warning') return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
    return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
}
</script>

<template>
    <Head title="Cek Status Bantuan RTLH" />

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-(--color-text) sm:text-3xl">
                Cek Status Bantuan RTLH
            </h1>
            <p class="mt-2 text-sm text-(--color-text-muted)">
                Masukkan 16 digit NIK atau Nomor Kartu Keluarga (KK) untuk memantau status usulan perbaikan rumah.
            </p>
        </div>

        <form
            class="mt-8 rounded-2xl border border-(--card-border) bg-(--color-surface) p-6 shadow-xs"
            @submit.prevent="checkStatus">
            <label for="nik_kk" class="form-label">NIK / Nomor KK (16 Digit Angka)</label>
            <div class="mt-1.5 flex flex-col gap-3 sm:flex-row">
                <input
                    id="nik_kk"
                    v-model="nikKk"
                    type="text"
                    inputmode="numeric"
                    maxlength="16"
                    placeholder="Contoh: 637101xxxxxxxxxx"
                    class="form-input flex-1 font-mono text-sm" />
                <button
                    type="submit"
                    class="btn-primary inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm"
                    :disabled="loading">
                    <MagnifyingGlassIcon class="h-4 w-4" />
                    {{ loading ? 'Memeriksa...' : 'Cek Status' }}
                </button>
            </div>

            <div
                v-if="errorMessage"
                class="mt-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                <ExclamationTriangleIcon class="h-4 w-4 shrink-0" />
                <span>{{ errorMessage }}</span>
            </div>
        </form>

        <!-- Hasil Pencarian (NIK/KK Ter-Masking) -->
        <div
            v-if="result?.data"
            class="mt-6 rounded-2xl border border-(--card-border) bg-(--color-surface) p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-(--card-border) pb-4">
                <div class="flex items-center gap-2">
                    <CheckCircleIcon class="h-5 w-5 text-(--primary-color)" />
                    <h2 class="text-base font-bold text-(--color-text)">Hasil Pencarian Data RTLH</h2>
                </div>
                <span
                    class="rounded-full px-3 py-1 text-xs font-semibold"
                    :class="badgeClass(result.modal_info?.type)">
                    {{ result.modal_info?.label }}
                </span>
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-(--color-text-muted)">Nama Pemohon</dt>
                    <dd class="font-semibold text-(--color-text)">{{ result.data.nama_lengkap }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-(--color-text-muted)">NIK / No. KK (Ter-masking)</dt>
                    <dd class="font-mono text-xs text-(--color-text)">
                        {{ result.data.nik }} · KK: {{ result.data.no_kk }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-(--color-text-muted)">Wilayah</dt>
                    <dd class="text-(--color-text)">
                        Kel. {{ result.data.kelurahan }}, Kec. {{ result.data.kecamatan }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-(--color-text-muted)">Tanggal Terdaftar</dt>
                    <dd class="text-(--color-text)">{{ result.data.tanggal_terdaftar }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-(--color-text-muted)">Keterangan / Catatan Terakhir</dt>
                    <dd class="mt-1 rounded-lg border border-(--card-border) bg-(--color-surface-muted)/50 p-3 text-xs text-(--color-text)">
                        {{ result.modal_info?.keterangan_tambahan }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</template>
