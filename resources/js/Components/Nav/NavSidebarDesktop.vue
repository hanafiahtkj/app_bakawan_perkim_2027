<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, ref, markRaw, watch, onMounted, onUnmounted } from 'vue'
import { useAppearance } from '@js/Composables/useAppearance'
import Logo from '@js/Components/Common/Logo.vue'
import {
    HomeIcon,
    ChartBarIcon,
    BellIcon,
    Cog8ToothIcon,
    ChevronDownIcon,
    MagnifyingGlassIcon,
    XMarkIcon,
    ShieldCheckIcon,
    ServerStackIcon,
    MapPinIcon,
    AdjustmentsHorizontalIcon,
    ClipboardDocumentCheckIcon,
    HomeModernIcon,
    PlusCircleIcon,
    ArrowUpTrayIcon,
    ArchiveBoxIcon,
    PaperAirplaneIcon,
    MapIcon,
    BuildingOffice2Icon,
    GlobeAsiaAustraliaIcon,
    NewspaperIcon,
    DocumentTextIcon,
    PhotoIcon,
    VideoCameraIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
    showLogo: { type: Boolean, default: false },
    isDesktop: { type: Boolean, default: true },
})

const SECTION_STORAGE_KEY = 'bakawan_sidebar_sections_v1'

const page = usePage()
const { appearance, isSidebarDark } = useAppearance()

const user = computed(() => page.props.auth?.user)

const isMini = computed(() => props.isDesktop && appearance.value.sidebarSize === 'mini-rail')
const sidebarSurface = computed(() => appearance.value.sidebarSurface || 'clean')
const showSearch = computed(() => Boolean(appearance.value.sidebarSearch) && !isMini.value)
const showUserCard = computed(() => Boolean(appearance.value.sidebarUserCard))
const isCollapsibleGroups = computed(
    () => Boolean(appearance.value.sidebarCollapsibleGroups) && !isMini.value
)
const showBadges = computed(() => appearance.value.sidebarShowBadges !== false)

const menuQuery = ref('')

const loadCollapsedSections = () => {
    if (typeof window === 'undefined') return {}
    try {
        return JSON.parse(localStorage.getItem(SECTION_STORAGE_KEY) || '{}')
    } catch {
        return {}
    }
}

const collapsedSections = ref(loadCollapsedSections())

const toggleSection = label => {
    if (!isCollapsibleGroups.value || !label) return
    const next = { ...collapsedSections.value, [label]: !collapsedSections.value[label] }
    collapsedSections.value = next
    try {
        localStorage.setItem(SECTION_STORAGE_KEY, JSON.stringify(next))
    } catch {
        // abaikan error penyimpanan
    }
}

const hasPermission = permissionName =>
    !permissionName || (user.value?.permissions?.includes(permissionName) ?? false)

const isPetugasRole = computed(() => {
    const roles = user.value?.roles || []
    return (
        roles.includes('General') &&
        !roles.includes('Admin') &&
        !roles.includes('superuser') &&
        !roles.includes('TFL')
    )
})

const isCurrentRoute = routeName => {
    if (!routeName) return false
    if (Array.isArray(routeName)) return routeName.some(r => isCurrentRoute(r))
    return route().current(String(routeName))
}

const hasVisibleChildren = item => {
    if (!item?.children?.length) return false
    return item.children.some(child => hasPermission(child.permission))
}

const isChildCurrentRoute = item => {
    if (!item?.children?.length) return false
    return item.children.some(child => {
        if (!hasPermission(child.permission)) return false
        if (isCurrentRoute(child.route)) return true
        return isChildCurrentRoute(child)
    })
}

const isParentOrChildActive = item => {
    return (
        isCurrentRoute(item?.activeRoutes) ||
        isCurrentRoute(item.route) ||
        isChildCurrentRoute(item)
    )
}

const collapsedParents = ref({})
const getParentKey = item => item.route || item.name

const isParentExpanded = item => {
    if (isMini.value || !item?.children?.length || !hasVisibleChildren(item)) return false
    if (menuQuery.value.trim()) return true
    const key = getParentKey(item)
    if (isCurrentRoute(item.route)) return collapsedParents.value[key] !== true
    if (isChildCurrentRoute(item)) return true
    return false
}

// Tooltip & Submenu Flyout untuk mode Mini-Rail
const hoveredTooltip = ref(null)
const miniFlyout = ref(null)

const showMiniTooltip = (event, label, badge = 0) => {
    if (!isMini.value) return
    const rect = event.currentTarget.getBoundingClientRect()
    hoveredTooltip.value = {
        label,
        badge,
        top: rect.top + rect.height / 2,
        left: rect.right + 10,
    }
}

const hideMiniTooltip = () => {
    hoveredTooltip.value = null
}

const closeMiniFlyout = () => {
    miniFlyout.value = null
}

const onParentClick = (event, item) => {
    if (!item.children || !hasVisibleChildren(item)) return

    if (isMini.value) {
        event.preventDefault()
        event.stopPropagation()
        if (miniFlyout.value?.item?.name === item.name) {
            miniFlyout.value = null
            return
        }
        const rect = event.currentTarget.getBoundingClientRect()
        const maxTop = typeof window !== 'undefined' ? window.innerHeight - 260 : rect.top
        miniFlyout.value = {
            item,
            top: Math.max(12, Math.min(rect.top, maxTop)),
            left: rect.right + 10,
        }
        hideMiniTooltip()
        return
    }

    const key = getParentKey(item)
    if (isCurrentRoute(item.route)) {
        event.preventDefault()
        collapsedParents.value[key] = !collapsedParents.value[key]
        return
    }
    collapsedParents.value[key] = false
}

const handleDocumentClick = event => {
    if (!miniFlyout.value) return
    const target = event.target
    if (target?.closest?.('[data-mini-flyout]')) return
    closeMiniFlyout()
}

const handleEscapeKey = event => {
    if (event.key === 'Escape') {
        closeMiniFlyout()
        hideMiniTooltip()
    }
}

const removeNavigateListener = router.on('navigate', () => {
    closeMiniFlyout()
    hideMiniTooltip()
})

watch(isMini, val => {
    if (val) {
        menuQuery.value = ''
    } else {
        closeMiniFlyout()
        hideMiniTooltip()
    }
})

onMounted(() => {
    document.addEventListener('click', handleDocumentClick)
    document.addEventListener('keydown', handleEscapeKey)
})

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick)
    document.removeEventListener('keydown', handleEscapeKey)
    removeNavigateListener()
})

const navigationSections = computed(() => {
    const utamaItems = [
        {
            name: 'Dashboard',
            route: 'dashboard',
            icon: markRaw(HomeIcon),
        },
    ]

    if (!isPetugasRole.value) {
        utamaItems.push(
            {
                name: 'Statistik RTLH',
                route: 'chart.index',
                icon: markRaw(ChartBarIcon),
            },
            {
                name: 'Peta WebGIS RTLH',
                route: 'webgis.index',
                permission: 'view-gis',
                icon: markRaw(MapIcon),
            }
        )
    }

    const sections = [
        {
            label: 'Utama',
            items: utamaItems,
        },
    ]

    if (
        hasPermission('view-rtlh') ||
        hasPermission('create-rtlh') ||
        hasPermission('import-rtlh') ||
        hasPermission('view-rtlh-archive')
    ) {
        sections.push({
            label: 'Data RTLH',
            items: [
                {
                    name: 'Daftar RTLH',
                    route: 'rtlh.index',
                    activeRoutes: ['rtlh.index', 'rtlh.show', 'rtlh.edit'],
                    permission: 'view-rtlh',
                    icon: markRaw(HomeModernIcon),
                },
                {
                    name: 'Tambah Usulan RTLH',
                    route: 'rtlh.create',
                    permission: 'create-rtlh',
                    icon: markRaw(PlusCircleIcon),
                },
                {
                    name: 'Import Excel RTLH',
                    route: 'rtlh.import.index',
                    permission: 'import-rtlh',
                    icon: markRaw(ArrowUpTrayIcon),
                },
                // Disembunyikan dari sidebar (route & halaman Arsip RTLH 2017 tetap dipertahankan)
                // {
                //     name: 'Arsip RTLH 2017',
                //     route: 'rtlh.archive2017.index',
                //     permission: 'view-rtlh-archive',
                //     icon: markRaw(ArchiveBoxIcon),
                // },
            ],
        })
    }

    // if (hasPermission('view-gis')) {
    //     sections.push({
    //         label: 'WebGIS',
    //         items: [
    //             {
    //                 name: 'Peta WebGIS RTLH',
    //                 route: 'webgis.index',
    //                 permission: 'view-gis',
    //                 icon: markRaw(MapIcon),
    //             },
    //             Disembunyikan dari sidebar seperti di aplikasi lama (route & halaman tetap dipertahankan)
    //             {
    //                 name: 'Kawasan Kumuh',
    //                 route: 'admin.pemukiman.kawasan-kumuh.index',
    //                 permission: 'manage-pemukiman',
    //                 icon: markRaw(BuildingOffice2Icon),
    //             },
    //             {
    //                 name: 'Bantaran Sungai',
    //                 route: 'admin.pemukiman.bantaran-sungai.index',
    //                 permission: 'manage-pemukiman',
    //                 icon: markRaw(GlobeAsiaAustraliaIcon),
    //             },
    //         ],
    //     })
    // }

    // if (hasPermission('view-notifications') || hasPermission('manage-notifications') || hasPermission('manage-fcm')) {
    //     sections.push({
    //         label: 'Notifikasi',
    //         items: [
    //             {
    //                 name: 'Pusat Notifikasi',
    //                 route: 'notifications.index',
    //                 permission: 'view-notifications',
    //                 icon: markRaw(BellIcon),
    //             },
    //             {
    //                 name: 'Push Notification (FCM)',
    //                 route: 'admin.fcm.index',
    //                 permission: 'manage-fcm',
    //                 icon: markRaw(PaperAirplaneIcon),
    //             },
    //         ],
    //     })
    // }

    if (hasPermission('manage-setup')) {
        sections.push({
            label: 'Master & Setup',
            items: [
                {
                    name: 'Setup Wilayah',
                    route: 'admin.setup.wilayah.index',
                    permission: 'manage-setup',
                    icon: markRaw(MapPinIcon),
                },
                {
                    name: 'Setup RTLH',
                    route: 'admin.setup.rtlh.index',
                    permission: 'manage-setup',
                    icon: markRaw(AdjustmentsHorizontalIcon),
                },
                {
                    name: 'Setup Verifikasi',
                    route: 'admin.setup.verif.index',
                    permission: 'manage-setup',
                    icon: markRaw(ClipboardDocumentCheckIcon),
                },
            ],
        })
    }

    if (hasPermission('manage-cms')) {
        sections.push({
            label: 'Konten & Portal (CMS)',
            items: [
                {
                    name: 'Berita & Artikel',
                    route: 'admin.cms.posts.index',
                    permission: 'manage-cms',
                    icon: markRaw(NewspaperIcon),
                },
                {
                    name: 'Syarat & Ketentuan',
                    route: 'admin.cms.syarat.edit',
                    permission: 'manage-cms',
                    icon: markRaw(DocumentTextIcon),
                },
                {
                    name: 'Galeri Foto',
                    route: 'admin.cms.gallery.index',
                    permission: 'manage-cms',
                    icon: markRaw(PhotoIcon),
                },
                {
                    name: 'Galeri Video',
                    route: 'admin.cms.videos.index',
                    permission: 'manage-cms',
                    icon: markRaw(VideoCameraIcon),
                },
            ],
        })
    }

    if (
        hasPermission('manage-settings') ||
        hasPermission('view-users') ||
        hasPermission('view-audits') ||
        hasPermission('view-health')
    ) {
        sections.push({
            label: 'Administrasi',
            items: [
                {
                    name: 'Pengaturan Sistem',
                    icon: markRaw(Cog8ToothIcon),
                    route: 'admin.personalization.index',
                    children: [
                        {
                            name: 'Tema & Logo Instansi',
                            route: 'admin.personalization.index',
                            permission: 'manage-personalization',
                        },
                        {
                            name: 'Manajemen Akun',
                            route: 'admin.user.index',
                            permission: 'view-users',
                        },
                        {
                            name: 'Hak Akses & Peran',
                            route: 'admin.permission.role.index',
                            permission: 'manage-settings',
                        },
                        {
                            name: 'Audit Aktivitas',
                            route: 'admin.audit.index',
                            permission: 'view-audits',
                        },
                        {
                            name: 'Riwayat Login',
                            route: 'admin.login.history.index',
                            permission: 'view-login-history',
                        },
                        {
                            name: 'Sesi Aktif',
                            route: 'admin.sessions.index',
                            permission: 'view-sessions',
                        },
                        {
                            name: 'Cadangan Data',
                            route: 'admin.backup.index',
                            permission: 'view-backups',
                        },
                        {
                            name: 'Keamanan & Konfigurasi',
                            route: 'admin.setting.index',
                            permission: 'manage-settings',
                        },
                        {
                            name: 'Token API Eksternal',
                            route: 'admin.api-tokens.index',
                            permission: 'manage-settings',
                        },
                    ],
                },
                {
                    name: 'Kesehatan Sistem',
                    route: 'admin.health.index',
                    permission: 'view-health',
                    icon: markRaw(ServerStackIcon),
                },
                {
                    name: 'Kelola Notifikasi',
                    route: 'admin.notifications.index',
                    permission: 'manage-notifications',
                    icon: markRaw(ShieldCheckIcon),
                },
            ],
        })
    }

    return sections
})

const filteredSections = computed(() => {
    const q = menuQuery.value.trim().toLowerCase()

    return navigationSections.value
        .map(section => {
            const visibleItems = section.items
                .filter(
                    item =>
                        item.type !== 'divider' &&
                        (hasPermission(item.permission) ||
                            (item.children && hasVisibleChildren(item)))
                )
                .map(item => {
                    if (!q) return item
                    const selfMatch = item.name.toLowerCase().includes(q)
                    const matchingChildren = item.children
                        ? item.children.filter(
                              c => hasPermission(c.permission) && c.name.toLowerCase().includes(q)
                          )
                        : []
                    if (selfMatch) return item
                    if (matchingChildren.length > 0) {
                        return { ...item, children: matchingChildren }
                    }
                    return null
                })
                .filter(Boolean)

            return { ...section, items: visibleItems }
        })
        .filter(section => section.items.length > 0)
})

const isSectionCollapsed = label => {
    if (!isCollapsibleGroups.value || menuQuery.value.trim()) return false
    return Boolean(collapsedSections.value[label])
}

const displayName = computed(() => user.value?.name || 'Pengguna')
const displayRole = computed(() => user.value?.roles?.[0] || 'BAKAWAN RTLH')
const initials = computed(() =>
    displayName.value
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map(w => w[0].toUpperCase())
        .join('')
)
</script>

<template>
    <aside data-sidebar-content class="nav-sidebar print:hidden" @click.stop>
        <!-- Lapisan Motif Permukaan Sidebar -->
        <div
            v-if="sidebarSurface === 'tirta-motif' || sidebarSurface === 'subtle-grid'"
            class="pointer-events-none absolute inset-0 overflow-hidden rounded-[inherit]"
            aria-hidden="true">
            <!-- Motif Gelombang Tirta -->
            <svg
                v-if="sidebarSurface === 'tirta-motif'"
                class="absolute right-0 bottom-0 left-0 h-44 w-full transition-opacity"
                :class="
                    isSidebarDark
                        ? 'text-white opacity-[0.11]'
                        : 'text-(--primary-color) opacity-[0.07]'
                "
                viewBox="0 0 260 180"
                preserveAspectRatio="none">
                <path
                    fill="currentColor"
                    d="M0,70 C55,40 115,105 180,75 C215,58 240,68 260,82 L260,180 L0,180 Z" />
                <path
                    fill="currentColor"
                    fill-opacity="0.6"
                    d="M0,115 C70,90 135,140 205,110 C230,100 248,108 260,118 L260,180 L0,180 Z" />
            </svg>

            <!-- Pola Kisi Titik Halus -->
            <div
                v-else
                class="h-full w-full"
                :class="
                    isSidebarDark
                        ? 'text-white opacity-[0.09]'
                        : 'text-(--primary-color) opacity-[0.08]'
                "
                style="
                    background-image: radial-gradient(currentColor 1px, transparent 1px);
                    background-size: 16px 16px;
                " />
        </div>

        <!-- Header Logo (Khusus Mode Full-Height pada Desktop) -->
        <div
            v-if="showLogo"
            class="relative z-10 hidden h-[70px] shrink-0 items-center border-b border-(--sidebar-border) md:flex"
            :class="isMini ? 'justify-center px-2' : 'px-4'">
            <Link href="/dashboard" class="flex items-center">
                <Logo :light-text="isSidebarDark" :compact="isMini" />
            </Link>
        </div>

        <!-- Kotak Filter Cepat Menu -->
        <div v-if="showSearch" class="relative z-10 shrink-0 px-2.5 pt-3 pb-1">
            <div class="relative flex items-center">
                <MagnifyingGlassIcon
                    class="pointer-events-none absolute left-2.5 h-3.5 w-3.5 text-(--sidebar-text-muted)" />
                <input
                    v-model="menuQuery"
                    type="text"
                    placeholder="Filter menu..."
                    aria-label="Filter menu sidebar"
                    class="w-full rounded-lg border border-(--sidebar-border) bg-(--sidebar-hover-bg) py-1.5 pr-7 pl-8 text-xs text-(--sidebar-text) placeholder:text-(--sidebar-text-muted) focus:outline-none" />
                <button
                    v-if="menuQuery"
                    type="button"
                    class="absolute right-2 cursor-pointer text-(--sidebar-text-muted) hover:text-(--sidebar-text)"
                    aria-label="Bersihkan filter menu"
                    @click="menuQuery = ''">
                    <XMarkIcon class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>

        <!-- Daftar Navigasi Utama -->
        <nav class="relative z-10 flex-1 overflow-y-auto px-2.5 py-3">
            <div
                v-if="filteredSections.length === 0"
                class="px-2 py-6 text-center text-xs text-(--sidebar-text-muted)">
                Menu tidak ditemukan
            </div>

            <div v-else :class="isMini ? 'space-y-1.5' : 'space-y-4'">
                <template v-for="(section, si) in filteredSections" :key="section.label || si">
                    <div>
                        <div
                            v-if="isMini && si > 0"
                            class="mx-2 my-2 h-px"
                            style="background-color: var(--sidebar-border)" />

                        <button
                            v-else-if="!isMini && section.label && isCollapsibleGroups"
                            type="button"
                            class="nav-section-label mb-1.5 flex w-full cursor-pointer items-center justify-between px-2.5 text-left text-[10px] font-semibold tracking-wider uppercase transition-opacity hover:opacity-80"
                            @click="toggleSection(section.label)">
                            <span>{{ section.label }}</span>
                            <ChevronDownIcon
                                class="h-3 w-3 transition-transform duration-150"
                                :class="isSectionCollapsed(section.label) ? '-rotate-90' : ''" />
                        </button>

                        <p
                            v-else-if="!isMini && section.label"
                            class="nav-section-label mb-1.5 px-2.5 text-[10px] font-semibold tracking-wider uppercase">
                            {{ section.label }}
                        </p>

                        <ul v-show="!isSectionCollapsed(section.label)" class="space-y-0.5">
                            <template v-for="(item, ii) in section.items" :key="item.name || ii">
                                <li v-if="hasPermission(item.permission) && item.route">
                                    <Link
                                        :href="route(item.route)"
                                        :class="[
                                            'nav-item',
                                            isMini ? 'nav-item-rail' : '',
                                            isParentOrChildActive(item)
                                                ? 'nav-item-active'
                                                : 'nav-item-default',
                                        ]"
                                        :aria-label="isMini ? item.name : undefined"
                                        @click="onParentClick($event, item)"
                                        @mouseenter="
                                            showMiniTooltip(
                                                $event,
                                                item.name,
                                                showBadges ? item.badge : 0
                                            )
                                        "
                                        @mouseleave="hideMiniTooltip">
                                        <component
                                            :is="item.icon"
                                            :class="[
                                                'nav-icon',
                                                isMini ? 'h-4.5 w-4.5' : '',
                                                isParentOrChildActive(item)
                                                    ? 'nav-icon-active'
                                                    : 'nav-icon-default',
                                            ]"
                                            aria-hidden="true" />

                                        <template v-if="!isMini">
                                            <span class="flex-1 truncate">{{ item.name }}</span>

                                            <span
                                                v-if="showBadges && item.badge > 0"
                                                class="nav-badge-pill inline-flex h-4 min-w-4 items-center justify-center rounded-full px-1.5 text-[10px] font-semibold">
                                                {{ item.badge }}
                                            </span>

                                            <ChevronDownIcon
                                                v-if="item.children && hasVisibleChildren(item)"
                                                :class="[
                                                    'nav-chevron h-3.5 w-3.5 shrink-0 transition-transform duration-150',
                                                    isParentExpanded(item) ? 'rotate-180' : '',
                                                ]"
                                                aria-hidden="true" />
                                        </template>

                                        <span
                                            v-else-if="showBadges && item.badge > 0"
                                            class="absolute top-1 right-1 flex h-3.5 min-w-3.5 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white shadow-xs">
                                            {{ item.badge }}
                                        </span>
                                    </Link>
                                </li>

                                <li
                                    v-if="
                                        !isMini &&
                                        item.children &&
                                        hasVisibleChildren(item) &&
                                        isParentExpanded(item)
                                    ">
                                    <ul class="nav-child-tree mt-0.5 ml-5 space-y-0.5 pl-2.5">
                                        <li v-for="child in item.children" :key="child.name">
                                            <Link
                                                v-if="hasPermission(child.permission)"
                                                :href="route(child.route)"
                                                :class="[
                                                    'nav-item',
                                                    isCurrentRoute(child.route)
                                                        ? 'nav-item-active'
                                                        : 'nav-item-default',
                                                ]">
                                                <span class="truncate">{{ child.name }}</span>
                                            </Link>
                                        </li>
                                    </ul>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </nav>

        <!-- Kartu Identitas Pengguna & Sudut Pandang Demo -->
        <div
            v-if="showUserCard && user"
            class="relative z-10 shrink-0 border-t border-(--sidebar-border) p-2.5">
            <div
                v-if="isMini"
                class="flex justify-center"
                @mouseenter="showMiniTooltip($event, `${displayName} · ${displayRole}`, 0)"
                @mouseleave="hideMiniTooltip">
                <div
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-(--sidebar-border) bg-(--sidebar-hover-bg) text-xs font-bold text-(--sidebar-text)">
                    {{ initials }}
                </div>
            </div>

            <div
                v-else
                class="flex items-center gap-2.5 rounded-lg border border-(--sidebar-border) bg-(--sidebar-hover-bg) px-2.5 py-2">
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-(--sidebar-badge-bg) text-xs font-bold text-(--sidebar-badge-text)">
                    {{ initials }}
                </div>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-xs font-semibold text-(--sidebar-text)">
                        {{ displayName }}
                    </p>
                    <p class="mt-0.5 truncate text-[10px] text-(--sidebar-text-muted)">
                        {{ displayRole }}
                    </p>
                </div>
                <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-400" title="Aktif" />
            </div>
        </div>

        <!-- Tooltip & Flyout Submenu Mengambang untuk Mode Mini-Rail -->
        <Teleport to="body">
            <div
                v-if="isMini && hoveredTooltip && !miniFlyout"
                class="pointer-events-none fixed z-[85] -translate-y-1/2 rounded-md border border-(--card-border) bg-(--color-text) px-2.5 py-1 text-xs font-medium whitespace-nowrap text-(--color-bg) shadow-lg print:hidden"
                :style="{ top: `${hoveredTooltip.top}px`, left: `${hoveredTooltip.left}px` }">
                <span>{{ hoveredTooltip.label }}</span>
                <span
                    v-if="hoveredTooltip.badge > 0"
                    class="ml-1.5 rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] text-white">
                    {{ hoveredTooltip.badge }}
                </span>
            </div>

            <div
                v-if="isMini && miniFlyout"
                data-mini-flyout
                class="fixed z-[85] w-56 rounded-xl border border-(--card-border) bg-(--color-surface) p-1.5 shadow-2xl print:hidden"
                :style="{ top: `${miniFlyout.top}px`, left: `${miniFlyout.left}px` }">
                <div
                    class="border-b border-(--card-border) px-2.5 py-1.5 text-xs font-semibold text-(--color-text)">
                    {{ miniFlyout.item.name }}
                </div>
                <ul class="mt-1 space-y-0.5">
                    <li v-for="child in miniFlyout.item.children" :key="child.name">
                        <Link
                            v-if="hasPermission(child.permission)"
                            :href="route(child.route)"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition-colors"
                            :class="
                                isCurrentRoute(child.route)
                                    ? 'bg-(--color-surface-muted) font-semibold text-(--primary-color)'
                                    : 'text-(--color-text-muted) hover:bg-(--color-surface-muted) hover:text-(--color-text)'
                            "
                            @click="closeMiniFlyout">
                            {{ child.name }}
                        </Link>
                    </li>
                </ul>
            </div>
        </Teleport>
    </aside>
</template>
