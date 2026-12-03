<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, onMounted, ref, watch } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import Default from '@js/Layouts/Default.vue'
import { useAppearance } from '@js/Composables/useAppearance'
import {
    HomeModernIcon,
    ClockIcon,
    CheckBadgeIcon,
    ExclamationTriangleIcon,
    XCircleIcon,
    SparklesIcon,
    UserGroupIcon,
    FunnelIcon,
    MapPinIcon,
    BellAlertIcon,
    ArrowRightIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    summary: {
        type: Object,
        default: () => ({
            tot_all: 0,
            tot_menunggu: 0,
            tot_diterima: 0,
            tot_ditolak: 0,
            tot_perbaikan: 0,
            tot_realisasi: 0,
        }),
    },
    userSummary: {
        type: Object,
        default: () => ({
            tot_admin: 0,
            tot_tfl: 0,
            tot_general: 0,
            tot_konsultan: 0,
        }),
    },
    monthlyTrend: {
        type: Array,
        default: () => [],
    },
    districtBreakdown: {
        type: Array,
        default: () => [],
    },
    setupCategories: {
        type: Array,
        default: () => [],
    },
    recentActivities: {
        type: Array,
        default: () => [],
    },
    isAdminView: {
        type: Boolean,
        default: false,
    },
})

const page = usePage()
const { primaryHex } = useAppearance()
const userName = computed(() => page.props.auth?.user?.name || 'Pengguna')
const userRoles = computed(() => (page.props.auth?.user?.roles || []).join(', ') || 'Pengguna')

const activityBadgeClass = title => {
    const normalized = String(title || '').toUpperCase()
    if (normalized.includes('BARU') || normalized.includes('TAMBAH')) {
        return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800/60'
    }
    if (normalized.includes('EDIT') || normalized.includes('UBAH')) {
        return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/60'
    }
    if (normalized.includes('VERIF') || normalized.includes('TERIMA') || normalized.includes('REALISASI')) {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60'
    }
    if (normalized.includes('TOLAK') || normalized.includes('HAPUS')) {
        return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/60 dark:text-red-300 dark:border-red-800/60'
    }
    return 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'
}

const isDark = computed(() =>
    typeof document !== 'undefined' ? document.documentElement.classList.contains('dark') : false
)

const kpiCards = computed(() => [
    {
        label: 'Total Data RTLH',
        value: props.summary?.tot_all ?? 0,
        icon: HomeModernIcon,
        tone: 'text-teal-600 bg-teal-50 dark:bg-teal-950/50 dark:text-teal-400',
    },
    {
        label: 'Menunggu Verifikasi',
        value: props.summary?.tot_menunggu ?? 0,
        icon: ClockIcon,
        tone: 'text-amber-600 bg-amber-50 dark:bg-amber-950/50 dark:text-amber-400',
    },
    {
        label: 'Diterima',
        value: props.summary?.tot_diterima ?? 0,
        icon: CheckBadgeIcon,
        tone: 'text-blue-600 bg-blue-50 dark:bg-blue-950/50 dark:text-blue-400',
    },
    {
        label: 'Perlu Perbaikan',
        value: props.summary?.tot_perbaikan ?? 0,
        icon: ExclamationTriangleIcon,
        tone: 'text-orange-600 bg-orange-50 dark:bg-orange-950/50 dark:text-orange-400',
    },
    {
        label: 'Ditolak',
        value: props.summary?.tot_ditolak ?? 0,
        icon: XCircleIcon,
        tone: 'text-rose-600 bg-rose-50 dark:bg-rose-950/50 dark:text-rose-400',
    },
    {
        label: 'Sudah Direalisasi',
        value: props.summary?.tot_realisasi ?? 0,
        icon: SparklesIcon,
        tone: 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950/50 dark:text-emerald-400',
    },
])

const trendSeries = computed(() => [
    {
        name: 'Usulan Masuk',
        data: (props.monthlyTrend || []).map(item => item.total),
    },
])

const trendOptions = computed(() => ({
    chart: {
        type: 'bar',
        toolbar: { show: false },
        animations: { enabled: false },
        foreColor: isDark.value ? '#9ca3af' : '#6b7280',
        fontFamily: 'Inter, sans-serif',
    },
    colors: [primaryHex.value],
    plotOptions: {
        bar: { columnWidth: '48%', borderRadius: 4 },
    },
    dataLabels: { enabled: false },
    xaxis: {
        categories: (props.monthlyTrend || []).map(item => item.label),
    },
    yaxis: {
        labels: { formatter: v => Math.round(v) },
    },
    grid: { borderColor: isDark.value ? '#374151' : '#e5e7eb', strokeDashArray: 4 },
    tooltip: { theme: 'dark' },
}))

const statusDonutSeries = computed(() => [
    props.summary?.tot_menunggu ?? 0,
    props.summary?.tot_diterima ?? 0,
    props.summary?.tot_perbaikan ?? 0,
    props.summary?.tot_ditolak ?? 0,
])

const statusDonutOptions = computed(() => ({
    chart: {
        type: 'donut',
        animations: { enabled: false },
        foreColor: isDark.value ? '#9ca3af' : '#6b7280',
        fontFamily: 'Inter, sans-serif',
    },
    labels: ['Menunggu', 'Diterima', 'Perlu Perbaikan', 'Ditolak'],
    colors: ['#f59e0b', '#3b82f6', '#f97316', '#ef4444'],
    legend: { position: 'bottom', fontSize: '12px' },
    tooltip: { theme: 'dark' },
}))

const districtSeries = computed(() => [
    {
        name: 'Total Usulan',
        data: (props.districtBreakdown || []).map(item => item.total),
    },
    {
        name: 'Terverifikasi',
        data: (props.districtBreakdown || []).map(item => item.diterima),
    },
    {
        name: 'Terealisasi',
        data: (props.districtBreakdown || []).map(item => item.realisasi),
    },
])

const districtOptions = computed(() => ({
    chart: {
        type: 'bar',
        toolbar: { show: false },
        animations: { enabled: false },
        foreColor: isDark.value ? '#9ca3af' : '#6b7280',
        fontFamily: 'Inter, sans-serif',
    },
    colors: [primaryHex.value, '#3b82f6', '#10b981'],
    plotOptions: {
        bar: { columnWidth: '58%', borderRadius: 4 },
    },
    dataLabels: { enabled: false },
    xaxis: {
        categories: (props.districtBreakdown || []).map(item =>
            item.name.replace(/^BANJARMASIN\s+/i, '')
        ),
    },
    yaxis: {
        labels: { formatter: v => Math.round(v) },
    },
    legend: { position: 'top', fontSize: '12px' },
    grid: { borderColor: isDark.value ? '#374151' : '#e5e7eb', strokeDashArray: 4 },
    tooltip: { theme: 'dark' },
}))

const selectedSetupId = ref(props.setupCategories?.[0]?.id ? String(props.setupCategories[0].id) : '')
const loadingSetupChart = ref(false)
const setupChartData = ref({
    labels: [],
    totals: [],
})

const loadSetupChart = async setupId => {
    if (!setupId) {
        setupChartData.value = { labels: [], totals: [] }
        return
    }

    loadingSetupChart.value = true
    try {
        const res = await axios.get(route('dashboard.filter-chart'), {
            params: { id_setup: setupId },
        })
        if (res.data?.status && res.data?.data) {
            setupChartData.value = {
                labels: res.data.data.labels || [],
                totals: res.data.data.totals || [],
            }
        }
    } catch {
        setupChartData.value = { labels: [], totals: [] }
    } finally {
        loadingSetupChart.value = false
    }
}

watch(selectedSetupId, val => {
    loadSetupChart(val)
})

onMounted(() => {
    if (selectedSetupId.value) {
        loadSetupChart(selectedSetupId.value)
    }
})

const setupSeries = computed(() => [
    {
        name: 'Jumlah RTLH',
        data: setupChartData.value.totals || [],
    },
])

const setupOptions = computed(() => ({
    chart: {
        type: 'bar',
        toolbar: { show: false },
        animations: { enabled: false },
        foreColor: isDark.value ? '#9ca3af' : '#6b7280',
        fontFamily: 'Inter, sans-serif',
    },
    colors: ['#0d9488'],
    plotOptions: {
        bar: { horizontal: true, borderRadius: 4, barHeight: '55%' },
    },
    dataLabels: { enabled: true },
    xaxis: {
        categories: setupChartData.value.labels || [],
        labels: { formatter: v => Math.round(v) },
    },
    grid: { borderColor: isDark.value ? '#374151' : '#e5e7eb', strokeDashArray: 4 },
    tooltip: { theme: 'dark' },
}))
</script>

<template>
    <Head title="Dashboard" />

    <div class="mx-auto max-w-7xl space-y-6">
        <div class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-(--primary-color) uppercase">
                        BAKAWAN RTLH · Kota Banjarmasin
                    </p>
                    <h1 class="mt-1 text-xl font-bold text-(--color-text) sm:text-2xl">
                        Selamat datang, {{ userName }}
                    </h1>
                    <p class="mt-1 text-sm text-(--color-text-muted)">
                        Peran aktif: <strong class="text-(--color-text)">{{ userRoles }}</strong>
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="card in kpiCards" :key="card.label" class="card p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-(--color-text-muted)">
                            {{ card.label }}
                        </p>
                        <p class="mt-1 text-2xl font-bold text-(--color-text)">
                            {{ card.value.toLocaleString('id-ID') }}
                        </p>
                    </div>
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                        :class="card.tone">
                        <component :is="card.icon" class="h-6 w-6" />
                    </div>
                </div>
            </div>
        </div>

        <div v-if="isAdminView" class="card p-5">
            <div class="mb-3 flex items-center gap-2">
                <UserGroupIcon class="h-5 w-5 text-(--primary-color)" />
                <h2 class="text-base font-semibold text-(--color-text)">
                    Ringkasan Pengguna Berdasarkan Peran
                </h2>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border border-(--card-border) p-3">
                    <p class="text-xs text-(--color-text-muted)">Admin</p>
                    <p class="mt-1 text-lg font-bold text-(--color-text)">
                        {{ userSummary.tot_admin }}
                    </p>
                </div>
                <div class="rounded-lg border border-(--card-border) p-3">
                    <p class="text-xs text-(--color-text-muted)">TFL</p>
                    <p class="mt-1 text-lg font-bold text-(--color-text)">
                        {{ userSummary.tot_tfl }}
                    </p>
                </div>
                <div class="rounded-lg border border-(--card-border) p-3">
                    <p class="text-xs text-(--color-text-muted)">General / Kelurahan</p>
                    <p class="mt-1 text-lg font-bold text-(--color-text)">
                        {{ userSummary.tot_general }}
                    </p>
                </div>
                <div class="rounded-lg border border-(--card-border) p-3">
                    <p class="text-xs text-(--color-text-muted)">Konsultan</p>
                    <p class="mt-1 text-lg font-bold text-(--color-text)">
                        {{ userSummary.tot_konsultan }}
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="card p-5 lg:col-span-2">
                <h2 class="mb-3 text-base font-semibold text-(--color-text)">
                    Tren Pendataan RTLH (8 Bulan Terakhir)
                </h2>
                <VueApexCharts
                    type="bar"
                    height="280"
                    :options="trendOptions"
                    :series="trendSeries" />
            </div>

            <div class="card p-5">
                <h2 class="mb-3 text-base font-semibold text-(--color-text)">
                    Distribusi Status Verifikasi
                </h2>
                <VueApexCharts
                    type="donut"
                    height="280"
                    :options="statusDonutOptions"
                    :series="statusDonutSeries" />
            </div>
        </div>

        <!-- Aktivitas Terakhir (Seperti Aplikasi Lama + Tautan Riwayat Lengkap) -->
        <section aria-labelledby="aktivitas-terakhir-heading" class="card overflow-hidden p-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-(--card-border) px-5 py-4">
                <div class="flex items-start gap-2.5">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                        <BellAlertIcon class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 id="aktivitas-terakhir-heading" class="text-base font-semibold text-(--color-text)">
                            Aktivitas Terakhir
                        </h2>
                        <p class="text-xs text-(--color-text-muted)">
                            Riwayat penambahan, pembaruan, dan verifikasi data RTLH terbaru
                        </p>
                    </div>
                </div>

                <div v-if="isAdminView" class="flex flex-wrap items-center gap-2 text-xs">
                    <Link
                        :href="route('admin.fcm.index')"
                        class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-800/60 dark:bg-blue-950/50 dark:text-blue-300 dark:hover:bg-blue-900/60">
                        Lihat Semua Riwayat
                        <ArrowRightIcon class="h-3.5 w-3.5" />
                    </Link>
                    <Link
                        :href="route('admin.audit.index')"
                        class="inline-flex items-center gap-1 rounded-lg border border-(--card-border) px-3 py-1.5 font-medium text-(--color-text-muted) transition hover:bg-(--color-surface-muted) hover:text-(--color-text)">
                        Audit Sistem
                    </Link>
                </div>
                <Link
                    v-else
                    :href="route('notifications.index')"
                    class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-800/60 dark:bg-blue-950/50 dark:text-blue-300">
                    Pusat Notifikasi
                    <ArrowRightIcon class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div v-if="recentActivities.length === 0" class="px-5 py-8 text-center text-sm text-(--color-text-muted)">
                Belum ada catatan aktivitas terbaru untuk akun Anda.
            </div>

            <ul v-else class="divide-y divide-(--card-border)">
                <li
                    v-for="item in recentActivities"
                    :key="item.id"
                    class="flex flex-col gap-1.5 px-5 py-3.5 transition-colors hover:bg-(--color-surface-muted)/50 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold uppercase"
                                :class="activityBadgeClass(item.title)">
                                {{ item.title }}
                            </span>
                            <span class="text-xs text-(--color-text-muted) sm:hidden">
                                {{ item.tgl_notif }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm leading-snug text-(--color-text)">
                            {{ item.body }}
                        </p>
                    </div>

                    <div class="hidden shrink-0 text-right sm:block">
                        <p class="text-xs font-medium text-blue-700 dark:text-blue-400">
                            {{ item.tgl_notif }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-(--color-text-muted)">
                            {{ item.created_at_formatted }}
                        </p>
                    </div>
                </li>
            </ul>
        </section>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div v-if="districtBreakdown.length > 0" class="card p-5">
                <div class="mb-3 flex items-center gap-2">
                    <MapPinIcon class="h-5 w-5 text-(--primary-color)" />
                    <h2 class="text-base font-semibold text-(--color-text)">
                        Distribusi RTLH per Kecamatan (Kota Banjarmasin)
                    </h2>
                </div>
                <VueApexCharts
                    type="bar"
                    height="290"
                    :options="districtOptions"
                    :series="districtSeries" />
            </div>

            <div
                v-if="setupCategories.length > 0"
                class="card p-5"
                :class="districtBreakdown.length === 0 ? 'lg:col-span-2' : ''">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <FunnelIcon class="h-5 w-5 text-(--primary-color)" />
                        <h2 class="text-base font-semibold text-(--color-text)">
                            Analisis Parameter RTLH (Setup)
                        </h2>
                    </div>
                    <select
                        v-model="selectedSetupId"
                        aria-label="Pilih kategori parameter RTLH"
                        class="form-input w-auto py-1.5 text-xs">
                        <option v-for="cat in setupCategories" :key="cat.id" :value="String(cat.id)">
                            {{ cat.name }}
                        </option>
                    </select>
                </div>

                <div class="relative min-h-[270px]">
                    <div
                        v-if="loadingSetupChart"
                        class="absolute inset-0 z-10 flex items-center justify-center rounded-lg bg-(--color-surface)/80 text-xs text-(--color-text-muted)">
                        Memuat grafik parameter...
                    </div>
                    <VueApexCharts
                        type="bar"
                        height="270"
                        :options="setupOptions"
                        :series="setupSeries" />
                </div>
            </div>
        </div>
    </div>
</template>
