<script setup>
import { Link, usePage, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import Logo from '@js/Components/Common/Logo.vue'
import NavDarkModeToggle from '@js/Components/Nav/NavDarkModeToggle.vue'
import {
    Bars3Icon,
    XMarkIcon,
    ChevronDownIcon,
    MegaphoneIcon,
    MapIcon,
    HomeIcon,
    MagnifyingGlassIcon,
    GlobeAltIcon,
    BookOpenIcon,
} from '@heroicons/vue/24/outline'

const page = usePage()
const user = computed(() => page.props.auth?.user)
const announcements = computed(() => page.props.publicAnnouncements ?? [])
const mobileOpen = ref(false)
const openDropdown = ref(null)
const mobileAnnouncementOpen = ref(false)
const navRef = ref(null)

const layananItems = [
    {
        label: 'Cek Status Bantuan',
        description: 'Periksa status penerima via NIK/KK',
        route: 'public.cekbantuan',
    },
    {
        label: 'Cek DTSEN',
        description: 'Portal DTSEN Kementerian PKP',
        route: 'public.cek-dtsen',
    },
]

const informasiItems = [
    {
        label: 'Panduan & Perwal',
        description: 'Regulasi & buku panduan penggunaan',
        route: 'public.panduan',
    },
    {
        label: 'Syarat & Ketentuan',
        description: 'Kriteria penerima bantuan RTLH',
        route: 'public.syarat-ketentuan.alias',
    },
    {
        label: 'Galeri Foto',
        description: 'Dokumentasi kegiatan lapangan',
        route: 'public.gallery',
    },
    {
        label: 'Video',
        description: 'Video sosialisasi & dokumentasi',
        route: 'public.video',
    },
]

const mobileBottomNavItems = [
    { label: 'Beranda', route: 'home', icon: HomeIcon },
    { label: 'Cek Bantuan', route: 'public.cekbantuan', icon: MagnifyingGlassIcon },
    { label: 'Cek DTSEN', route: 'public.cek-dtsen', icon: GlobeAltIcon },
    { label: 'Panduan', route: 'public.panduan', icon: BookOpenIcon },
]

const isActive = routeName => {
    if (routeName === 'public.syarat-ketentuan.alias') {
        return route().current('public.syarat-ketentuan') || route().current('public.syarat-ketentuan.alias')
    }
    return route().current(routeName)
}

const isLayananActive = computed(() => layananItems.some(item => isActive(item.route)))
const isInformasiActive = computed(() => informasiItems.some(item => isActive(item.route)))

const toggleDropdown = key => {
    openDropdown.value = openDropdown.value === key ? null : key
}

const closeDropdown = () => {
    openDropdown.value = null
}

const handleDocumentClick = event => {
    if (navRef.value && !navRef.value.contains(event.target)) {
        openDropdown.value = null
    }
}

const handleEscape = event => {
    if (event.key === 'Escape') {
        openDropdown.value = null
        mobileOpen.value = false
    }
}

let removeNavigateListener = null

onMounted(() => {
    document.addEventListener('click', handleDocumentClick)
    document.addEventListener('keydown', handleEscape)
    removeNavigateListener = router.on('navigate', () => {
        openDropdown.value = null
        mobileOpen.value = false
    })
})

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick)
    document.removeEventListener('keydown', handleEscape)
    if (removeNavigateListener) removeNavigateListener()
})
</script>

<template>
    <div
        class="flex min-h-screen flex-col bg-(--color-bg) text-(--color-text)"
        style="--primary-color: #1d4ed8; --primary-hover: #1e40af; --primary-gradient-from: #1d4ed8; --primary-gradient-to: #2563eb; --primary-color-rgb: 29, 78, 216;">
        <!-- Header Portal Publik -->
        <header
            class="sticky top-0 z-40 border-b border-blue-900/60 bg-blue-800 text-white shadow-sm"
            style="--header-text: #ffffff; --header-text-muted: #dbeafe; --header-btn-hover: rgba(255, 255, 255, 0.16);">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-2 px-3 sm:h-16 sm:gap-3 sm:px-6 lg:px-6 xl:px-8">
                <Link :href="route('home')" class="flex min-w-0 shrink items-center gap-2 lg:shrink-0">
                    <Logo light-text />
                </Link>

                <nav ref="navRef" class="hidden items-center gap-1 lg:flex">
                    <Link
                        :href="route('home')"
                        class="rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap transition-colors"
                        :class="
                            isActive('home')
                                ? 'bg-white/20 font-semibold text-white'
                                : 'text-blue-100 hover:bg-white/10 hover:text-white'
                        ">
                        Beranda
                    </Link>

                    <!-- Dropdown Layanan -->
                    <div class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap transition-colors"
                            :class="
                                isLayananActive || openDropdown === 'layanan'
                                    ? 'bg-white/20 font-semibold text-white'
                                    : 'text-blue-100 hover:bg-white/10 hover:text-white'
                            "
                            :aria-expanded="openDropdown === 'layanan'"
                            @click.stop="toggleDropdown('layanan')">
                            Layanan
                            <ChevronDownIcon
                                class="h-3.5 w-3.5 transition-transform"
                                :class="{ 'rotate-180': openDropdown === 'layanan' }" />
                        </button>

                        <div
                            v-if="openDropdown === 'layanan'"
                            class="absolute left-0 z-50 mt-2 w-64 rounded-xl border border-(--card-border) bg-(--color-surface) p-1.5 text-(--color-text) shadow-lg">
                            <Link
                                v-for="item in layananItems"
                                :key="item.route"
                                :href="route(item.route)"
                                class="block rounded-lg px-3 py-2 transition-colors"
                                :class="
                                    isActive(item.route)
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                        : 'hover:bg-(--color-surface-muted)'
                                "
                                @click="closeDropdown">
                                <p class="text-xs font-semibold">{{ item.label }}</p>
                                <p class="mt-0.5 text-[11px] text-(--color-text-muted)">{{ item.description }}</p>
                            </Link>
                        </div>
                    </div>

                    <!-- Dropdown Informasi -->
                    <div class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap transition-colors"
                            :class="
                                isInformasiActive || openDropdown === 'informasi'
                                    ? 'bg-white/20 font-semibold text-white'
                                    : 'text-blue-100 hover:bg-white/10 hover:text-white'
                            "
                            :aria-expanded="openDropdown === 'informasi'"
                            @click.stop="toggleDropdown('informasi')">
                            Informasi
                            <ChevronDownIcon
                                class="h-3.5 w-3.5 transition-transform"
                                :class="{ 'rotate-180': openDropdown === 'informasi' }" />
                        </button>

                        <div
                            v-if="openDropdown === 'informasi'"
                            class="absolute left-0 z-50 mt-2 w-64 rounded-xl border border-(--card-border) bg-(--color-surface) p-1.5 text-(--color-text) shadow-lg">
                            <Link
                                v-for="item in informasiItems"
                                :key="item.route"
                                :href="route(item.route)"
                                class="block rounded-lg px-3 py-2 transition-colors"
                                :class="
                                    isActive(item.route)
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                        : 'hover:bg-(--color-surface-muted)'
                                "
                                @click="closeDropdown">
                                <p class="text-xs font-semibold">{{ item.label }}</p>
                                <p class="mt-0.5 text-[11px] text-(--color-text-muted)">{{ item.description }}</p>
                            </Link>
                        </div>
                    </div>

                    <!-- Dropdown Pengumuman -->
                    <div class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap transition-colors"
                            :class="
                                openDropdown === 'pengumuman'
                                    ? 'bg-white/20 font-semibold text-white'
                                    : 'text-blue-100 hover:bg-white/10 hover:text-white'
                            "
                            :aria-expanded="openDropdown === 'pengumuman'"
                            @click.stop="toggleDropdown('pengumuman')">
                            <MegaphoneIcon class="h-3.5 w-3.5" />
                            Pengumuman
                            <ChevronDownIcon
                                class="h-3.5 w-3.5 transition-transform"
                                :class="{ 'rotate-180': openDropdown === 'pengumuman' }" />
                        </button>

                        <div
                            v-if="openDropdown === 'pengumuman'"
                            class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-(--card-border) bg-(--color-surface) p-1.5 text-(--color-text) shadow-lg">
                            <div class="border-b border-(--card-border) px-3 py-2 text-[11px] font-semibold text-(--color-text-muted) uppercase">
                                Pengumuman &amp; Berita Terbaru
                            </div>
                            <div v-if="announcements.length === 0" class="px-3 py-4 text-center text-xs text-(--color-text-muted)">
                                Belum ada pengumuman terbaru.
                            </div>
                            <ul v-else class="max-h-72 space-y-0.5 overflow-y-auto py-1">
                                <li v-for="item in announcements" :key="item.id">
                                    <Link
                                        :href="route('public.post', item.id)"
                                        class="block rounded-lg px-3 py-2 text-xs transition-colors hover:bg-(--color-surface-muted)"
                                        @click="closeDropdown">
                                        <p class="line-clamp-2 font-medium text-(--color-text)">{{ item.title }}</p>
                                        <p v-if="item.tgl" class="mt-0.5 text-[10px] text-(--color-text-muted)">{{ item.tgl }}</p>
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Web GIS -->
                    <Link
                        v-if="user"
                        :href="route('webgis.index')"
                        class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap transition-colors"
                        :class="
                            isActive('webgis.index')
                                ? 'bg-white/20 font-semibold text-white'
                                : 'text-blue-100 hover:bg-white/10 hover:text-white'
                        ">
                        <MapIcon class="h-3.5 w-3.5" />
                        Web GIS
                    </Link>
                    <a
                        v-else
                        href="https://webgis-bjm.vercel.app"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap text-blue-100 transition-colors hover:bg-white/10 hover:text-white">
                        <MapIcon class="h-3.5 w-3.5" />
                        Web GIS ↗
                    </a>
                </nav>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <div class="[&_.nav-bar-btn]:!h-9 [&_.nav-bar-btn]:!w-9 [&_.nav-bar-btn]:rounded-lg [&_.nav-bar-btn]:border [&_.nav-bar-btn]:border-white/25 [&_.nav-bar-btn]:bg-white/10">
                        <NavDarkModeToggle />
                    </div>

                    <Link
                        v-if="user"
                        :href="route('dashboard')"
                        class="whitespace-nowrap rounded-lg bg-white px-2.5 py-1.5 text-xs font-semibold text-blue-800 shadow-xs transition hover:bg-blue-50 sm:px-3.5 sm:py-2">
                        Dashboard
                    </Link>
                    <Link
                        v-else
                        :href="route('login')"
                        class="whitespace-nowrap rounded-lg bg-white px-2.5 py-1.5 text-xs font-semibold text-blue-800 shadow-xs transition hover:bg-blue-50 sm:px-3.5 sm:py-2">
                        <span class="sm:hidden">Masuk</span>
                        <span class="hidden sm:inline">Masuk Petugas</span>
                    </Link>

                    <button
                        type="button"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white transition hover:bg-white/20 lg:hidden"
                        aria-label="Toggle Menu"
                        @click="mobileOpen = !mobileOpen">
                        <XMarkIcon v-if="mobileOpen" class="h-5 w-5" />
                        <Bars3Icon v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <!-- Menu Mobile -->
            <div
                v-if="mobileOpen"
                class="border-t border-blue-900/30 bg-(--color-surface) px-4 py-3 text-(--color-text) shadow-lg lg:hidden">
                <div class="flex flex-col space-y-2">
                    <Link
                        :href="route('home')"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="
                            isActive('home')
                                ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                : 'text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--color-text)'
                        "
                        @click="mobileOpen = false">
                        Beranda
                    </Link>

                    <!-- Kelompok Layanan -->
                    <div class="pt-1">
                        <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-(--color-text-muted) uppercase">
                            Layanan
                        </p>
                        <div class="space-y-0.5">
                            <Link
                                v-for="item in layananItems"
                                :key="item.route"
                                :href="route(item.route)"
                                class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                                :class="
                                    isActive(item.route)
                                        ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                        : 'text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--color-text)'
                                "
                                @click="mobileOpen = false">
                                {{ item.label }}
                            </Link>
                            <Link
                                v-if="user"
                                :href="route('webgis.index')"
                                class="flex min-h-[44px] items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-(--color-text-muted) hover:bg-(--color-surface-muted)"
                                @click="mobileOpen = false">
                                <MapIcon class="h-4 w-4" />
                                Web GIS
                            </Link>
                            <a
                                v-else
                                href="https://webgis-bjm.vercel.app"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex min-h-[44px] items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-(--color-text-muted) hover:bg-(--color-surface-muted)">
                                <MapIcon class="h-4 w-4" />
                                Web GIS ↗
                            </a>
                        </div>
                    </div>

                    <!-- Kelompok Informasi -->
                    <div class="pt-1">
                        <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-(--color-text-muted) uppercase">
                            Informasi
                        </p>
                        <div class="space-y-0.5">
                            <Link
                                v-for="item in informasiItems"
                                :key="item.route"
                                :href="route(item.route)"
                                class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                                :class="
                                    isActive(item.route)
                                        ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                        : 'text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--color-text)'
                                "
                                @click="mobileOpen = false">
                                {{ item.label }}
                            </Link>
                        </div>
                    </div>

                    <!-- Pengumuman -->
                    <div class="pt-1">
                        <button
                            type="button"
                            class="flex min-h-[44px] w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-(--color-text-muted) hover:bg-(--color-surface-muted)"
                            @click="mobileAnnouncementOpen = !mobileAnnouncementOpen">
                            <span class="inline-flex items-center gap-2">
                                <MegaphoneIcon class="h-4 w-4" />
                                Pengumuman ({{ announcements.length }})
                            </span>
                            <ChevronDownIcon
                                class="h-4 w-4 transition-transform"
                                :class="{ 'rotate-180': mobileAnnouncementOpen }" />
                        </button>
                        <div v-if="mobileAnnouncementOpen" class="ml-3 space-y-1 border-l border-blue-200 pl-3 dark:border-blue-800">
                            <p v-if="announcements.length === 0" class="py-1.5 text-xs text-(--color-text-muted)">
                                Belum ada pengumuman terbaru.
                            </p>
                            <Link
                                v-for="item in announcements"
                                :key="item.id"
                                :href="route('public.post', item.id)"
                                class="block rounded-md px-2 py-2 text-xs text-(--color-text-muted) hover:text-(--color-text)"
                                @click="mobileOpen = false">
                                {{ item.title }}
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Konten Utama -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="border-t border-blue-800 bg-gradient-to-br from-blue-950 via-blue-900 to-slate-950 pt-8 pb-28 text-blue-100/85 lg:py-10">
            <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 px-4 text-xs sm:px-6 lg:flex-row lg:items-center lg:px-8">
                <div class="space-y-2.5">
                    <Logo light-text />
                    <p class="max-w-xl font-semibold text-white">
                        BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni
                    </p>
                    <p class="max-w-xl leading-relaxed text-blue-100/80">
                        Dinas Perumahan Rakyat dan Kawasan Permukiman Kota Banjarmasin — Sistem Informasi Pendataan,
                        Verifikasi, dan Pemetaan Rumah Tidak Layak Huni (RTLH).
                    </p>
                </div>
                <div class="flex flex-wrap gap-x-5 gap-y-2.5 font-medium text-blue-100">
                    <Link :href="route('public.cekbantuan')" class="transition hover:text-white hover:underline">
                        Cek Status Bantuan
                    </Link>
                    <Link :href="route('public.cek-dtsen')" class="transition hover:text-white hover:underline">
                        Cek DTSEN
                    </Link>
                    <Link :href="route('public.panduan')" class="transition hover:text-white hover:underline">
                        Perwal &amp; Panduan
                    </Link>
                    <Link :href="route('public.syarat-ketentuan.alias')" class="transition hover:text-white hover:underline">
                        Syarat &amp; Ketentuan
                    </Link>
                </div>
            </div>
        </footer>

        <!-- Mobile-First Quick Bottom Navigation -->
        <nav
            aria-label="Navigasi Cepat Mobile"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-blue-100 bg-white/95 shadow-[0_-4px_20px_rgba(15,23,42,0.08)] backdrop-blur-md dark:border-blue-900/60 dark:bg-slate-900/95 lg:hidden">
            <div class="mx-auto grid max-w-md grid-cols-4">
                <Link
                    v-for="item in mobileBottomNavItems"
                    :key="`bottom-${item.route}`"
                    :href="route(item.route)"
                    class="relative flex min-h-[56px] flex-col items-center justify-center gap-0.5 px-1 text-[11px] transition-colors"
                    :class="
                        isActive(item.route)
                            ? 'font-semibold text-blue-700 dark:text-blue-400'
                            : 'font-medium text-slate-500 hover:text-blue-700 dark:text-slate-400 dark:hover:text-blue-300'
                    ">
                    <span
                        v-if="isActive(item.route)"
                        class="absolute top-0 h-0.5 w-8 rounded-full bg-blue-600 dark:bg-blue-400" />
                    <component :is="item.icon" class="h-5 w-5" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>
