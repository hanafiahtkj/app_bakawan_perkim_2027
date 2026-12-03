<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import {
    PaperAirplaneIcon,
    DevicePhoneMobileIcon,
    MagnifyingGlassIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    history: { type: Object, required: true },
    registeredDevicesCount: { type: Number, default: 0 },
    fcmEnabled: { type: Boolean, default: false },
    filters: { type: Object, default: () => ({}) },
})

const searchQuery = ref(props.filters?.search || '')
const mode = ref(props.filters?.mode === 'all' ? 'all' : 'grouped')
const perPage = ref(Number(props.filters?.per_page || 20))
const showBroadcastForm = ref(false)

watch(
    () => props.filters,
    next => {
        if (!next) return
        searchQuery.value = next.search || ''
        mode.value = next.mode === 'all' ? 'all' : 'grouped'
        perPage.value = Number(next.per_page || 20)
    },
    { deep: true }
)

const form = useForm({
    target: 'all',
    title: '',
    body: '',
})

const targetOptions = [
    { value: 'all', label: 'Semua Pengguna' },
    { value: 'Admin', label: 'Admin DPRKP' },
    { value: 'TFL', label: 'Tenaga Fasilitator Lapangan (TFL)' },
    { value: 'Konsultan', label: 'Konsultan' },
    { value: 'General', label: 'Operator Kelurahan / Kecamatan (General)' },
]

const visitFilters = (overrides = {}) => {
    const nextMode = overrides.mode ?? mode.value
    const nextPerPage = Number(overrides.per_page ?? perPage.value)
    const nextSearch = (overrides.search ?? searchQuery.value).trim()

    router.get(
        route('admin.fcm.index'),
        {
            search: nextSearch || undefined,
            mode: nextMode !== 'grouped' ? nextMode : undefined,
            per_page: nextPerPage !== 20 ? nextPerPage : undefined,
            page: overrides.page ?? 1,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    )
}

let searchTimer = null
watch(searchQuery, val => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
        if ((val || '').trim() === (props.filters?.search || '').trim()) return
        visitFilters({ search: val, page: 1 })
    }, 350)
})

const setMode = nextMode => {
    if (mode.value === nextMode) return
    mode.value = nextMode
    visitFilters({ mode: nextMode, page: 1 })
}

const onPerPageChange = event => {
    const nextPerPage = Number(event.target.value)
    perPage.value = nextPerPage
    visitFilters({ per_page: nextPerPage, page: 1 })
}

const goToPage = url => {
    if (!url) return
    router.get(url, {}, { preserveState: true, preserveScroll: true })
}

const submitBroadcast = () => {
    form.post(route('admin.fcm.send'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'body')
        },
    })
}

const formatNumber = val => new Intl.NumberFormat('id-ID').format(Number(val ?? 0))

const activityBadgeClass = title => {
    const normalized = String(title || '').toUpperCase()
    if (normalized.includes('BARU') || normalized.includes('TAMBAH')) {
        return 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-800/60 dark:bg-blue-950/60 dark:text-blue-300'
    }
    if (normalized.includes('EDIT') || normalized.includes('UBAH')) {
        return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800/60 dark:bg-amber-950/60 dark:text-amber-300'
    }
    if (normalized.includes('VERIF') || normalized.includes('TERIMA') || normalized.includes('REALISASI')) {
        return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-300'
    }
    if (normalized.includes('TOLAK') || normalized.includes('HAPUS')) {
        return 'border-red-200 bg-red-50 text-red-700 dark:border-red-800/60 dark:bg-red-950/60 dark:text-red-300'
    }
    return 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
}
</script>

<template>
    <Head title="Push Notification (FCM HTTP v1)" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="Push Notification (FCM HTTP v1)"
            description="Kirim siaran notifikasi real-time ke aplikasi mobile (FCM HTTP v1) sekaligus pusat notifikasi web."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Notifikasi' },
                { label: 'Push Notification (FCM)' },
            ]" />

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs text-(--color-text-muted) uppercase">Status Gateway FCM HTTP v1</p>
                        <p class="mt-1 text-base font-semibold text-(--color-text)">
                            {{ fcmEnabled ? 'Aktif (Service Account Terkonfigurasi)' : 'Mode In-App Lokal' }}
                        </p>
                    </div>
                    <span
                        class="rounded-full px-3 py-1 text-xs font-semibold"
                        :class="
                            fcmEnabled
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                        ">
                        {{ fcmEnabled ? 'Online' : 'Standby' }}
                    </span>
                </div>
            </div>

            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-4 shadow-xs">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-(--color-surface-muted)">
                        <DevicePhoneMobileIcon class="h-5 w-5 text-(--primary-color)" />
                    </div>
                    <div>
                        <p class="text-xs text-(--color-text-muted) uppercase">Perangkat Terdaftar Token FCM</p>
                        <p class="mt-0.5 text-xl font-bold text-(--color-text)">
                            {{ registeredDevicesCount }} perangkat
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Form Kirim (Disembunyikan tanpa menghapus fitur) -->
            <div v-show="showBroadcastForm" class="lg:col-span-4">
                <form
                    class="space-y-4 rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs"
                    @submit.prevent="submitBroadcast">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-(--color-text)">
                        <PaperAirplaneIcon class="h-4 w-4 text-(--primary-color)" />
                        Kirim Notifikasi Baru
                    </h2>

                    <FormSelect
                        v-model="form.target"
                        label="Target Penerima"
                        :options="targetOptions"
                        :error="form.errors.target"
                        required />

                    <FormInput
                        v-model="form.title"
                        label="Judul Notifikasi"
                        placeholder="Contoh: Jadwal Verifikasi Tahap II"
                        :error="form.errors.title"
                        required />

                    <div>
                        <label class="form-label">Isi Pesan <span class="text-red-500">*</span></label>
                        <textarea
                            v-model="form.body"
                            rows="4"
                            maxlength="500"
                            placeholder="Tuliskan informasi penting untuk petugas lapangan..."
                            class="form-input mt-1 text-xs" />
                        <p v-if="form.errors.body" class="mt-1 text-xs text-red-600">
                            {{ form.errors.body }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="btn-primary inline-flex w-full items-center justify-center gap-1.5 py-2.5 text-xs"
                        :disabled="form.processing">
                        <PaperAirplaneIcon class="h-4 w-4" />
                        {{ form.processing ? 'Mengirim...' : 'Kirim Notifikasi' }}
                    </button>
                </form>
            </div>

            <!-- Riwayat -->
            <div :class="showBroadcastForm ? 'lg:col-span-8' : 'lg:col-span-12'">
                <div class="overflow-hidden rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
                    <div class="space-y-3 border-b border-(--card-border) px-4 py-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-semibold text-(--color-text)">Riwayat Push Notification</h2>
                                <span
                                    class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 dark:border-blue-800/60 dark:bg-blue-950/50 dark:text-blue-300">
                                    {{ formatNumber(history.total) }} {{ mode === 'grouped' ? 'kejadian' : 'riwayat' }}
                                </span>
                            </div>

                            <!-- Mode Switcher -->
                            <div
                                role="group"
                                aria-label="Mode tampilan riwayat"
                                class="inline-flex rounded-lg border border-(--card-border) bg-(--color-surface-muted) p-0.5 text-xs">
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 font-medium transition-colors"
                                    :class="
                                        mode === 'grouped'
                                            ? 'bg-(--color-surface) font-semibold text-blue-700 shadow-2xs dark:text-blue-300'
                                            : 'text-(--color-text-muted) hover:text-(--color-text)'
                                    "
                                    @click="setMode('grouped')">
                                    Ringkas per Kejadian
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 font-medium transition-colors"
                                    :class="
                                        mode === 'all'
                                            ? 'bg-(--color-surface) font-semibold text-blue-700 shadow-2xs dark:text-blue-300'
                                            : 'text-(--color-text-muted) hover:text-(--color-text)'
                                    "
                                    @click="setMode('all')">
                                    Detail per Penerima
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2.5">
                            <div class="relative min-w-[200px] flex-1">
                                <MagnifyingGlassIcon
                                    class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-(--color-text-muted)" />
                                <input
                                    v-model="searchQuery"
                                    type="search"
                                    aria-label="Cari riwayat notifikasi"
                                    placeholder="Cari judul, NIK, kelurahan, atau isi pesan..."
                                    class="form-input py-1.5 pl-8 text-xs" />
                            </div>

                            <div class="flex items-center gap-2 text-xs text-(--color-text-muted)">
                                <label for="fcm-per-page" class="whitespace-nowrap">Tampilkan</label>
                                <select
                                    id="fcm-per-page"
                                    :value="perPage"
                                    class="form-input w-auto py-1.5 pr-7 text-xs"
                                    @change="onPerPageChange">
                                    <option :value="20">20</option>
                                    <option :value="50">50</option>
                                    <option :value="100">100</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full divide-y divide-(--card-border) text-sm">
                            <thead class="bg-(--color-surface-muted)">
                                <tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        {{ mode === 'grouped' ? 'Penerima' : 'Akun Penerima' }}
                                    </th>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold text-(--color-text-muted) uppercase">
                                        Judul &amp; Isi
                                    </th>
                                    <th class="px-4 py-2.5 text-right text-xs font-semibold whitespace-nowrap text-(--color-text-muted) uppercase">
                                        Waktu
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-(--card-border)">
                                <tr v-if="!history.data?.length">
                                    <td colspan="3" class="px-4 py-8 text-center text-xs text-(--color-text-muted)">
                                        Belum ada riwayat notifikasi push yang sesuai.
                                    </td>
                                </tr>
                                <tr
                                    v-for="item in history.data"
                                    :key="`${mode}-${item.id}`"
                                    class="hover:bg-(--color-surface-muted)/40">
                                    <td class="px-4 py-3 align-top text-xs whitespace-nowrap">
                                        <span
                                            v-if="mode === 'grouped' && item.recipients_count > 1"
                                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 dark:border-blue-800/60 dark:bg-blue-950/50 dark:text-blue-300">
                                            {{ item.recipients_count }} penerima
                                        </span>
                                        <span v-else class="font-medium text-(--color-text)">
                                            {{ item.recipient_name || `User #${item.id_user}` }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <span
                                            class="inline-flex items-center rounded-md border px-2 py-0.5 text-[10px] font-semibold uppercase"
                                            :class="activityBadgeClass(item.title)">
                                            {{ item.title }}
                                        </span>
                                        <p class="mt-1 text-xs leading-relaxed text-(--color-text)">
                                            {{ item.body }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 text-right align-top whitespace-nowrap">
                                        <p class="text-xs font-medium text-blue-700 dark:text-blue-400">
                                            {{ item.tgl_notif || '-' }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-(--color-text-muted)">
                                            {{ item.created_at_formatted || '-' }}
                                        </p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Bar -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-(--card-border) bg-(--color-surface-muted)/40 px-4 py-3 text-xs text-(--color-text-muted)">
                        <p>
                            Menampilkan
                            <strong class="font-semibold text-(--color-text)">{{ formatNumber(history.from ?? 0) }}–{{ formatNumber(history.to ?? 0) }}</strong>
                            dari
                            <strong class="font-semibold text-(--color-text)">{{ formatNumber(history.total ?? 0) }}</strong>
                            {{ mode === 'grouped' ? 'kejadian' : 'data' }}
                        </p>

                        <div class="flex items-center gap-2">
                            <span class="whitespace-nowrap">
                                Halaman
                                <strong class="font-semibold text-(--color-text)">{{ formatNumber(history.current_page ?? 1) }}</strong>
                                / {{ formatNumber(history.last_page ?? 1) }}
                            </span>

                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    :disabled="!history.prev_page_url"
                                    class="inline-flex items-center gap-1 rounded-lg border border-(--card-border) bg-(--color-surface) px-2.5 py-1.5 text-xs font-medium text-(--color-text) transition hover:bg-(--color-surface-muted) disabled:cursor-not-allowed disabled:opacity-45"
                                    @click="goToPage(history.prev_page_url)">
                                    <ChevronLeftIcon class="h-3.5 w-3.5" />
                                    Sebelumnya
                                </button>
                                <button
                                    type="button"
                                    :disabled="!history.next_page_url"
                                    class="inline-flex items-center gap-1 rounded-lg border border-(--card-border) bg-(--color-surface) px-2.5 py-1.5 text-xs font-medium text-(--color-text) transition hover:bg-(--color-surface-muted) disabled:cursor-not-allowed disabled:opacity-45"
                                    @click="goToPage(history.next_page_url)">
                                    Berikutnya
                                    <ChevronRightIcon class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
