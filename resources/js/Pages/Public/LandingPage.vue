<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, ref } from 'vue'
import PublicPortalLayout from '@js/Layouts/PublicPortalLayout.vue'
import HeroRtlhIllustration from '@js/Components/Public/HeroRtlhIllustration.vue'
import {
    MagnifyingGlassIcon,
    BookOpenIcon,
    NewspaperIcon,
    PhotoIcon,
    CheckBadgeIcon,
    HomeModernIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    ClipboardDocumentCheckIcon,
    WrenchScrewdriverIcon,
    GlobeAltIcon,
    MapIcon,
    ShieldCheckIcon,
    ArrowRightIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: PublicPortalLayout,
})

const page = usePage()
const user = computed(() => page.props.auth?.user)

const props = defineProps({
    kpi: { type: Object, default: () => ({}) },
    posts: { type: Array, default: () => [] },
    galleries: { type: Array, default: () => [] },
})

const nikKk = ref('')
const statusLoading = ref(false)
const statusResult = ref(null)
const statusError = ref('')

const checkStatus = async () => {
    statusError.value = ''
    statusResult.value = null

    const clean = nikKk.value.replace(/[^0-9]/g, '')
    nikKk.value = clean

    if (clean.length !== 16) {
        statusError.value = 'NIK / Nomor KK harus terdiri dari tepat 16 digit angka.'
        return
    }

    statusLoading.value = true
    try {
        const res = await axios.post(route('public.check-status'), { nik_kk: clean })
        statusResult.value = res.data
    } catch (err) {
        if (err?.response?.status === 429) {
            statusError.value = 'Terlalu banyak permintaan pengecekan. Silakan tunggu 1 menit.'
        } else {
            statusError.value =
                err?.response?.data?.message ||
                err?.response?.data?.errors?.nik_kk?.[0] ||
                'Data tidak ditemukan.'
        }
    } finally {
        statusLoading.value = false
    }
}

const badgeClass = type => {
    if (type === 'success') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
    if (type === 'danger') return 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300'
    if (type === 'warning') return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
    return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
}

const registrationSteps = [
    {
        step: '01',
        title: 'Pendataan & Usulan Kelurahan/TFL',
        description: 'Warga diusulkan melalui kelurahan setempat atau pendataan lapangan oleh Tenaga Fasilitator Lapangan (TFL) dan konsultan.',
    },
    {
        step: '02',
        title: 'Verifikasi Lapangan & Administrasi',
        description: 'Tim melakukan verifikasi kondisi bangunan, sanitasi (WC), legalitas lahan, serta kelayakan calon penerima manfaat.',
    },
    {
        step: '03',
        title: 'Penetapan SK Penerima Bantuan',
        description: 'Calon penerima yang memenuhi syarat ditetapkan sebagai penerima bantuan perbaikan atau pembangunan rumah sesuai kuota.',
    },
    {
        step: '04',
        title: 'Realisasi & Monitoring Bantuan',
        description: 'Penyaluran dan pelaksanaan perbaikan rumah dipantau berkala hingga rumah tercatat berstatus Layak Huni.',
    },
]

const formatNumber = val => new Intl.NumberFormat('id-ID').format(Number(val ?? 0))

const stripHtmlPreview = html => {
    const text = String(html || '')
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
    return text.length > 140 ? `${text.slice(0, 140)}...` : text
}
</script>

<template>
    <Head title="Beranda" />

    <!-- Hero (Dominant Blue & Mobile-First) -->
    <section class="relative overflow-hidden bg-gradient-to-b from-blue-900 via-blue-800 to-blue-700 pt-6 pb-14 text-white sm:pt-9 sm:pb-16 lg:bg-gradient-to-br lg:from-blue-950 lg:via-blue-800 lg:to-sky-700 lg:pt-10 lg:pb-16">
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-sky-400/20 blur-3xl sm:h-96 sm:w-96" />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -bottom-24 -left-24 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl sm:h-80 sm:w-80" />

        <div class="relative mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12 lg:gap-10">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-medium text-blue-50 backdrop-blur-xs sm:text-[13px]">
                        <img
                            src="/images/bakawan-logo-dark.png"
                            alt=""
                            class="h-4 w-4 shrink-0 object-contain" />
                        DPRKP Kota Banjarmasin
                    </span>

                    <h1 class="mt-4 text-3xl leading-[1.12] font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl xl:text-[3.25rem]">
                        BAKAWAN RTLH
                    </h1>
                    <p class="mt-2.5 max-w-2xl text-balance text-base leading-relaxed font-medium text-blue-100/95 sm:text-lg lg:text-lg xl:text-xl">
                        Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak&nbsp;Huni
                    </p>

                    <div class="mt-6 flex flex-col gap-2.5 sm:mt-7 sm:flex-row sm:flex-wrap sm:gap-3">
                        <a
                            href="#cek-status"
                            class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-blue-800 shadow-md shadow-blue-950/20 transition hover:bg-blue-50 sm:w-auto">
                            <MagnifyingGlassIcon class="h-4 w-4" />
                            Cek Status Bantuan NIK/KK
                        </a>
                        <Link
                            :href="route('public.panduan')"
                            class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-xs transition hover:bg-white/20 sm:w-auto">
                            <BookOpenIcon class="h-4 w-4" />
                            Perwal &amp; Buku Panduan
                        </Link>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 text-xs text-blue-100/90 sm:text-[13px]">
                        <Link
                            :href="route('public.cek-dtsen')"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 transition hover:border-white/30 hover:bg-white/15 hover:text-white">
                            <GlobeAltIcon class="h-3.5 w-3.5" />
                            Cek DTSEN
                        </Link>
                        <Link
                            :href="route('public.syarat-ketentuan.alias')"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 transition hover:border-white/30 hover:bg-white/15 hover:text-white">
                            <ShieldCheckIcon class="h-3.5 w-3.5" />
                            Syarat &amp; Ketentuan
                        </Link>
                        <Link
                            v-if="user"
                            :href="route('webgis.index')"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 transition hover:border-white/30 hover:bg-white/15 hover:text-white">
                            <MapIcon class="h-3.5 w-3.5" />
                            Web GIS
                        </Link>
                        <a
                            v-else
                            href="https://webgis-bjm.vercel.app"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 transition hover:border-white/30 hover:bg-white/15 hover:text-white">
                            <MapIcon class="h-3.5 w-3.5" />
                            Web GIS ↗
                        </a>
                    </div>
                </div>

                <div class="hidden lg:col-span-5 lg:block">
                    <div class="rounded-2xl border border-white/20 bg-white/10 p-4 shadow-2xl shadow-blue-950/30 backdrop-blur-md xl:p-5">
                        <HeroRtlhIllustration />
                        <div class="mt-3 flex items-center justify-between gap-2 border-t border-white/15 pt-3 text-xs text-blue-100">
                            <span class="truncate font-medium">Portal Resmi RTLH Kota Banjarmasin</span>
                            <Link
                                :href="route('public.cekbantuan')"
                                class="inline-flex shrink-0 items-center gap-1 font-semibold text-white hover:underline">
                                Cek NIK
                                <ArrowRightIcon class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- KPI Statistik (2x2 Mobile-First Grid -> 4-Col Desktop) -->
    <section class="relative z-10 mx-auto -mt-8 max-w-7xl px-3.5 pb-6 sm:-mt-10 sm:px-6 sm:pb-10 lg:px-8">
        <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-blue-100/90 border-t-2 border-t-blue-600 bg-(--color-surface) p-3.5 shadow-sm dark:border-(--card-border) dark:border-t-blue-500 sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-blue-700 uppercase dark:text-blue-400 sm:text-xs">
                        {{ (kpi.baseline_offset ?? 0) > 0 ? 'Total Kasus RTLH' : 'RTLH Lolos Verifikasi' }}
                    </p>
                    <HomeModernIcon class="h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400 sm:h-5 sm:w-5" />
                </div>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-(--color-text) tabular-nums sm:mt-2 sm:text-3xl">
                    {{ formatNumber((kpi.baseline_offset ?? 0) > 0 ? kpi.tot_kasus_rtlh : kpi.tot_diterima) }}
                </p>
                <p v-if="(kpi.baseline_offset ?? 0) > 0" class="mt-1 text-[11px] leading-snug text-(--color-text-muted) sm:text-xs">
                    {{ formatNumber(kpi.tot_diterima) }} verifikasi sistem + {{ formatNumber(kpi.baseline_offset) }}
                    {{ kpi.baseline_label || 'baseline historis' }}
                </p>
                <p v-else class="mt-1 text-[11px] text-(--color-text-muted) sm:text-xs">
                    Siap / menunggu realisasi bantuan
                </p>
            </div>

            <div class="rounded-xl border border-blue-100/90 border-t-2 border-t-emerald-500 bg-(--color-surface) p-3.5 shadow-sm dark:border-(--card-border) dark:border-t-emerald-400 sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-(--color-text-muted) uppercase sm:text-xs">
                        Sudah Direalisasi
                    </p>
                    <CheckBadgeIcon class="h-4 w-4 shrink-0 text-emerald-600 sm:h-5 sm:w-5" />
                </div>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-emerald-600 tabular-nums sm:mt-2 sm:text-3xl">
                    {{ formatNumber(kpi.tot_realisasi) }}
                </p>
                <p class="mt-1 text-[11px] leading-snug text-(--color-text-muted) sm:text-xs">
                    Rumah penerima bantuan selesai
                </p>
            </div>

            <div class="rounded-xl border border-blue-100/90 border-t-2 border-t-amber-500 bg-(--color-surface) p-3.5 shadow-sm dark:border-(--card-border) dark:border-t-amber-400 sm:p-5">
                <p class="text-[11px] font-semibold tracking-wide text-(--color-text-muted) uppercase sm:text-xs">
                    Belum Memiliki WC
                </p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-amber-600 tabular-nums sm:mt-2 sm:text-3xl">
                    {{ formatNumber(kpi.tot_tanpa_wc) }}
                </p>
                <p class="mt-1 text-[11px] leading-snug text-(--color-text-muted) sm:text-xs">
                    Prioritas sanitasi layak
                </p>
            </div>

            <div class="rounded-xl border border-blue-100/90 border-t-2 border-t-sky-600 bg-(--color-surface) p-3.5 shadow-sm dark:border-(--card-border) dark:border-t-sky-400 sm:p-5">
                <p class="text-[11px] font-semibold tracking-wide text-sky-700 uppercase dark:text-sky-400 sm:text-xs">
                    Total Usulan Tercatat
                </p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-(--color-text) tabular-nums sm:mt-2 sm:text-3xl">
                    {{ formatNumber(kpi.tot_all) }}
                </p>
                <p class="mt-1 text-[11px] leading-snug text-(--color-text-muted) sm:text-xs">
                    Basis data RTLH Banjarmasin
                </p>
            </div>
        </div>
    </section>

    <!-- Cek Status Calon Penerima Bantuan (Inline, Mobile-First) -->
    <section id="cek-status" class="mx-auto max-w-7xl scroll-mt-20 px-3.5 pb-8 sm:px-6 sm:pb-12 lg:px-8">
        <div class="overflow-hidden rounded-2xl border border-blue-200/80 bg-(--color-surface) shadow-sm dark:border-blue-900/50">
            <div class="flex flex-col gap-3 border-b border-blue-100 bg-blue-50/70 px-4 py-4 dark:border-blue-900/50 dark:bg-blue-950/30 sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-5">
                <div>
                    <h2 class="text-base font-bold text-(--color-text) sm:text-xl">
                        Cek Status Calon Penerima Bantuan
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-(--color-text-muted) sm:text-sm">
                        Masukkan 16 digit NIK atau Nomor KK untuk mengecek status pengusulan RTLH Anda secara langsung.
                    </p>
                </div>
                <Link
                    :href="route('public.cek-dtsen')"
                    class="inline-flex min-h-[40px] w-full shrink-0 items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3.5 py-2 text-xs font-semibold text-blue-700 shadow-2xs transition hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-300 dark:hover:bg-blue-950 sm:w-auto">
                    <GlobeAltIcon class="h-4 w-4" />
                    Cek DTSEN (my.pkp.go.id)
                </Link>
            </div>

            <div class="p-4 sm:p-7">
                <form class="flex flex-col gap-2.5 sm:flex-row sm:gap-3" @submit.prevent="checkStatus">
                    <input
                        v-model="nikKk"
                        type="text"
                        inputmode="numeric"
                        maxlength="16"
                        aria-label="NIK atau Nomor KK 16 Digit"
                        placeholder="Masukkan 16 digit NIK / No. KK (Contoh: 637101xxxxxxxxxx)"
                        class="form-input min-h-[48px] flex-1 rounded-xl font-mono text-base sm:text-sm" />
                    <button
                        type="submit"
                        class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 disabled:opacity-60 sm:w-auto"
                        :disabled="statusLoading">
                        <MagnifyingGlassIcon class="h-4 w-4" />
                        {{ statusLoading ? 'Memeriksa...' : 'Cek Status Bantuan' }}
                    </button>
                </form>

                <div
                    v-if="statusError"
                    class="mt-4 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                    <ExclamationTriangleIcon class="h-4 w-4 shrink-0" />
                    <span>{{ statusError }}</span>
                </div>

                <div
                    v-if="statusResult?.data"
                    class="mt-5 rounded-xl border border-blue-200/70 bg-blue-50/40 p-4 dark:border-blue-900/50 dark:bg-blue-950/20 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-blue-100 pb-3 dark:border-blue-900/50">
                        <div class="flex items-center gap-2">
                            <CheckCircleIcon class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                            <h3 class="text-sm font-bold text-(--color-text)">Hasil Pencarian Data RTLH</h3>
                        </div>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="badgeClass(statusResult.modal_info?.type)">
                            {{ statusResult.modal_info?.label }}
                        </span>
                    </div>
                    <dl class="mt-3 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <dt class="text-(--color-text-muted)">Nama Pemohon</dt>
                            <dd class="mt-0.5 font-semibold text-(--color-text)">{{ statusResult.data.nama_lengkap }}</dd>
                        </div>
                        <div>
                            <dt class="text-(--color-text-muted)">NIK / No. KK</dt>
                            <dd class="mt-0.5 font-mono text-(--color-text)">
                                {{ statusResult.data.nik }} · {{ statusResult.data.no_kk }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-(--color-text-muted)">Wilayah</dt>
                            <dd class="mt-0.5 text-(--color-text)">
                                Kel. {{ statusResult.data.kelurahan }}, Kec. {{ statusResult.data.kecamatan }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-(--color-text-muted)">Tanggal Terdaftar</dt>
                            <dd class="mt-0.5 text-(--color-text)">{{ statusResult.data.tanggal_terdaftar }}</dd>
                        </div>
                        <div v-if="statusResult.modal_info?.keterangan_tambahan" class="sm:col-span-2 lg:col-span-4">
                            <dt class="text-(--color-text-muted)">Keterangan Terakhir</dt>
                            <dd class="mt-1 rounded-lg border border-(--card-border) bg-(--color-surface) p-2.5 text-(--color-text)">
                                {{ statusResult.modal_info.keterangan_tambahan }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <!-- Informasi Program Bantuan RTLH -->
    <section class="mx-auto max-w-7xl px-3.5 pb-8 sm:px-6 sm:pb-12 lg:px-8">
        <div class="mb-4 sm:mb-5">
            <h2 class="text-base font-bold text-(--color-text) sm:text-xl">
                Informasi Program Bantuan RTLH
            </h2>
            <p class="mt-1 text-xs leading-relaxed text-(--color-text-muted) sm:text-sm">
                Bentuk fasilitasi dan persyaratan utama program penanganan Rumah Tidak Layak Huni di Kota Banjarmasin.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">
            <div class="rounded-xl border border-blue-100/80 bg-(--color-surface) p-4 shadow-xs dark:border-(--card-border) sm:p-6">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                        <WrenchScrewdriverIcon class="h-4 w-4" />
                    </span>
                    <h3 class="text-sm font-bold text-(--color-text) sm:text-base">Jenis Bantuan</h3>
                </div>
                <ul class="mt-3.5 space-y-2.5 text-xs leading-relaxed text-(--color-text-muted) sm:mt-4 sm:text-sm">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>
                        <span>
                            <strong class="font-semibold text-(--color-text)">Peningkatan Kualitas Rumah Swadaya (PKRS):</strong>
                            Perbaikan komponen struktur rumah (atap, lantai, dinding) serta pemenuhan akses sanitasi layak (WC/jamban).
                        </span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>
                        <span>
                            <strong class="font-semibold text-(--color-text)">Pembangunan Baru (PB):</strong>
                            Pembangunan kembali rumah layak huni bagi rumah dengan tingkat kerusakan berat sesuai ketentuan program.
                        </span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-blue-100/80 bg-(--color-surface) p-4 shadow-xs dark:border-(--card-border) sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                            <ClipboardDocumentCheckIcon class="h-4 w-4" />
                        </span>
                        <h3 class="text-sm font-bold text-(--color-text) sm:text-base">Syarat &amp; Kriteria Penerima</h3>
                    </div>
                    <Link
                        :href="route('public.syarat-ketentuan')"
                        class="inline-flex min-h-[36px] items-center text-xs font-semibold text-blue-700 hover:underline dark:text-blue-400">
                        Detail Lengkap →
                    </Link>
                </div>
                <ul class="mt-3.5 space-y-2 text-xs leading-relaxed text-(--color-text-muted) sm:mt-4 sm:text-sm">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-600"></span>
                        <span>Warga Negara Indonesia (WNI) yang ber-KTP dan KK Kota Banjarmasin serta berpenghasilan rendah (MBR).</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-600"></span>
                        <span>Memiliki atau menguasai tanah secara sah dengan bukti kepemilikan dan tidak dalam sengketa.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-600"></span>
                        <span>Belum pernah menerima bantuan perbaikan/pembangunan rumah dari program pemerintah sejenis.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-600"></span>
                        <span>Kondisi fisik rumah memenuhi kategori tidak layak huni berdasarkan hasil verifikasi lapangan.</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Alur Pendaftaran & Penyaluran Bantuan -->
    <section class="mx-auto max-w-7xl px-3.5 pb-8 sm:px-6 sm:pb-12 lg:px-8">
        <div class="mb-4 sm:mb-5">
            <h2 class="text-base font-bold text-(--color-text) sm:text-xl">
                Alur Pendaftaran &amp; Penyaluran Bantuan
            </h2>
            <p class="mt-1 text-xs leading-relaxed text-(--color-text-muted) sm:text-sm">
                Tahapan penanganan RTLH mulai dari pendataan usulan hingga realisasi bantuan di lapangan.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
            <div
                v-for="item in registrationSteps"
                :key="item.step"
                class="flex items-start gap-3.5 rounded-xl border border-blue-100/80 bg-(--color-surface) p-4 shadow-xs dark:border-(--card-border) sm:block sm:p-5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-xs font-bold text-white shadow-xs shadow-blue-600/25">
                    {{ item.step }}
                </span>
                <div class="min-w-0 sm:mt-3">
                    <h3 class="text-sm font-bold text-(--color-text)">{{ item.title }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-(--color-text-muted)">{{ item.description }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Berita & Informasi -->
    <section class="mx-auto max-w-7xl px-3.5 pb-8 sm:px-6 sm:pb-12 lg:px-8">
        <div class="mb-4 flex items-center justify-between sm:mb-5">
            <h2 class="flex items-center gap-2 text-base font-bold text-(--color-text) sm:text-xl">
                <NewspaperIcon class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                Berita &amp; Informasi Program
            </h2>
        </div>

        <div v-if="posts.length === 0" class="rounded-xl border border-(--card-border) bg-(--color-surface) p-8 text-center text-sm text-(--color-text-muted)">
            Belum ada berita yang diterbitkan.
        </div>

        <div v-else class="grid grid-cols-1 gap-3.5 md:grid-cols-2 md:gap-5 lg:grid-cols-3">
            <article
                v-for="post in posts"
                :key="post.id"
                class="flex flex-col justify-between rounded-xl border border-blue-100/80 bg-(--color-surface) p-4 shadow-xs transition hover:border-blue-400/70 dark:border-(--card-border) sm:p-5">
                <div>
                    <p class="text-[11px] font-medium text-blue-700/80 dark:text-blue-300/80 sm:text-xs">
                        {{ post.tgl || '-' }} · {{ post.author?.name || 'Admin DPRKP' }}
                    </p>
                    <h3 class="mt-1.5 text-sm font-bold text-(--color-text) sm:text-base">
                        {{ post.title }}
                    </h3>
                    <p class="mt-2 text-xs leading-relaxed text-(--color-text-muted)">
                        {{ stripHtmlPreview(post.sanitized_content) }}
                    </p>
                </div>

                <div class="mt-3 pt-2 sm:mt-4 sm:pt-3">
                    <Link
                        :href="route('public.post', post.id)"
                        class="inline-flex min-h-[36px] items-center text-xs font-semibold text-blue-700 hover:underline dark:text-blue-400">
                        Baca selengkapnya →
                    </Link>
                </div>
            </article>
        </div>
    </section>

    <!-- Galeri Terbaru -->
    <section v-if="galleries.length" class="mx-auto max-w-7xl px-3.5 pb-10 sm:px-6 sm:pb-14 lg:px-8">
        <div class="mb-4 flex items-center justify-between gap-2 sm:mb-5">
            <h2 class="flex items-center gap-2 text-base font-bold text-(--color-text) sm:text-xl">
                <PhotoIcon class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                Dokumentasi Kegiatan
            </h2>
            <Link
                :href="route('public.gallery')"
                class="inline-flex min-h-[36px] shrink-0 items-center text-xs font-semibold text-blue-700 hover:underline dark:text-blue-400">
                Lihat semua →
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <Link
                v-for="album in galleries"
                :key="album.id"
                :href="route('public.gallery')"
                class="overflow-hidden rounded-xl border border-blue-100/80 bg-(--color-surface) shadow-xs transition hover:border-blue-400/70 dark:border-(--card-border)">
                <div class="aspect-[4/3] w-full bg-(--color-surface-muted)">
                    <img
                        v-if="album.files?.[0]?.file_url"
                        :src="album.files[0].file_url"
                        :alt="album.name"
                        class="h-full w-full object-cover" />
                    <div v-else class="flex h-full items-center justify-center text-xs text-(--color-text-muted)">
                        Album Kosong
                    </div>
                </div>
                <div class="p-3 sm:p-3.5">
                    <p class="truncate text-xs font-semibold text-(--color-text) sm:text-sm">{{ album.name }}</p>
                    <p class="text-[11px] text-(--color-text-muted) sm:text-xs">{{ album.files_count ?? 0 }} foto</p>
                </div>
            </Link>
        </div>
    </section>
</template>
