<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import CommandPaletteItem from './CommandPaletteItem.vue'
import FederatedSearch from '@js/Components/Typesense/FederatedSearch.vue'
import axios from 'axios'

const page = usePage()
const isOpen = ref(false)
const query = ref('')
const selectedIndex = ref(0)
const inputRef = ref(null)

const typesenseApiKey = ref(null)
const hasValidApiKey = ref(false)
const typesenseResults = ref([])
const isTypesenseSearching = ref(false)

const user = computed(() => page.props.auth?.user)

const hasPermission = permissionName =>
    !permissionName || (user.value?.permissions?.includes(permissionName) ?? false)

const pagesConfig = [
    {
        name: 'Dashboard Eksekutif',
        route: 'dashboard',
        icon: 'home',
        keywords: ['beranda', 'utama', 'kpi', 'rtlh'],
    },
    {
        name: 'Grafik & Statistik RTLH',
        route: 'chart.index',
        icon: 'chart',
        keywords: ['grafik', 'statistik', 'rtlh', 'realisasi'],
    },
]

const rtlhPages = [
    {
        name: 'Daftar Data RTLH',
        route: 'rtlh.index',
        permission: 'view-rtlh',
        icon: 'database',
        keywords: ['rtlh', 'rumah', 'nik', 'daftar', 'usulan'],
    },
    {
        name: 'Tambah Usulan RTLH',
        route: 'rtlh.create',
        permission: 'create-rtlh',
        icon: 'home',
        keywords: ['tambah', 'usulan', 'rtlh', 'baru'],
    },
    {
        name: 'Import Excel RTLH',
        route: 'rtlh.import.index',
        permission: 'import-rtlh',
        icon: 'database',
        keywords: ['import', 'excel', 'xlsx', 'rtlh'],
    },
    {
        name: 'Arsip RTLH 2017',
        route: 'rtlh.archive2017.index',
        permission: 'view-rtlh-archive',
        icon: 'database',
        keywords: ['arsip', '2017', 'historis', 'rtlh'],
    },
]

const gisPemukimanPages = [
    {
        name: 'Peta WebGIS RTLH',
        route: 'webgis.index',
        permission: 'view-gis',
        icon: 'database',
        keywords: ['gis', 'webgis', 'peta', 'koordinat', 'geojson', 'kumuh'],
    },
    {
        name: 'Kawasan Kumuh',
        route: 'admin.pemukiman.kawasan-kumuh.index',
        permission: 'manage-pemukiman',
        icon: 'database',
        keywords: ['kumuh', 'pemukiman', 'kawasan'],
    },
    {
        name: 'Bantaran Sungai',
        route: 'admin.pemukiman.bantaran-sungai.index',
        permission: 'manage-pemukiman',
        icon: 'database',
        keywords: ['sungai', 'bantaran', 'pemukiman'],
    },
]

const cmsPages = [
    {
        name: 'Berita & Artikel CMS',
        route: 'admin.cms.posts.index',
        permission: 'manage-cms',
        icon: 'database',
        keywords: ['berita', 'artikel', 'posts', 'cms'],
    },
    {
        name: 'Syarat & Ketentuan CMS',
        route: 'admin.cms.syarat.edit',
        permission: 'manage-cms',
        icon: 'shield',
        keywords: ['syarat', 'ketentuan', 'peraturan', 'cms'],
    },
    {
        name: 'Galeri Foto CMS',
        route: 'admin.cms.gallery.index',
        permission: 'manage-cms',
        icon: 'database',
        keywords: ['galeri', 'foto', 'album', 'cms'],
    },
    {
        name: 'Galeri Video CMS',
        route: 'admin.cms.videos.index',
        permission: 'manage-cms',
        icon: 'database',
        keywords: ['video', 'youtube', 'galeri', 'cms'],
    },
]

const conditionalPages = [
    {
        name: 'Notifikasi Sistem',
        route: 'admin.notifications.index',
        icon: 'bell',
        permission: 'manage-notifications',
        keywords: ['peringatan', 'pesan'],
        condition: () => page.props.settings?.notificationEnabled,
    },
    {
        name: 'Push Notification (FCM)',
        route: 'admin.fcm.index',
        icon: 'bell',
        permission: 'manage-fcm',
        keywords: ['fcm', 'push', 'broadcast', 'firebase', 'notifikasi'],
    },
]

const settingsPages = [
    {
        name: 'Pengaturan Sistem',
        route: 'admin.setting.index',
        icon: 'cog',
        keywords: ['konfigurasi', 'keamanan'],
    },
    {
        name: 'Token API Eksternal',
        route: 'admin.api-tokens.index',
        permission: 'manage-settings',
        icon: 'shield',
        keywords: ['api', 'token', 'sanctum', 'geojson', 'eksternal'],
    },
    {
        name: 'Audit Aktivitas',
        route: 'admin.audit.index',
        icon: 'activity',
        keywords: ['log', 'audit'],
    },
    {
        name: 'Tema & Logo Klien',
        route: 'admin.personalization.index',
        icon: 'palette',
        keywords: ['warna', 'logo', 'branding'],
    },
    {
        name: 'Manajemen Akun',
        route: 'admin.user.index',
        icon: 'users',
        keywords: ['akun', 'pengguna'],
    },
    {
        name: 'Cadangan Data',
        route: 'admin.backup.index',
        icon: 'database',
        keywords: ['backup', 'restore'],
    },
    {
        name: 'Hak Akses & Peran',
        route: 'admin.permission.role.index',
        icon: 'shield',
        keywords: ['role', 'permission'],
    },
]

const setupPages = [
    {
        name: 'Setup Wilayah',
        route: 'admin.setup.wilayah.index',
        permission: 'manage-setup',
        icon: 'database',
        keywords: ['wilayah', 'kecamatan', 'kelurahan', 'banjarmasin', 'master'],
    },
    {
        name: 'Setup RTLH',
        route: 'admin.setup.rtlh.index',
        permission: 'manage-setup',
        icon: 'cog',
        keywords: ['rtlh', 'opsi', 'parameter', 'kondisi', 'kelayakan', 'master'],
    },
    {
        name: 'Setup Verifikasi',
        route: 'admin.setup.verif.index',
        permission: 'manage-setup',
        icon: 'shield',
        keywords: ['verifikasi', 'field', 'form', 'uploads', 'tfl', 'master'],
    },
]

const actionsConfig = [
    {
        name: 'Pengaturan Tampilan (Warna & Sidebar)',
        action: 'openAppearance',
        icon: 'palette',
        keywords: ['tema', 'warna', 'sidebar', 'biru', 'tampilan', 'kustom'],
    },
    {
        name: 'Ganti Mode Terang / Gelap',
        action: 'toggleDarkMode',
        icon: 'moon',
        keywords: ['tema', 'gelap', 'terang', 'dark'],
    },
    {
        name: 'Lihat Akun Saya',
        route: 'user.index',
        icon: 'user',
        keywords: ['profil', 'akun'],
    },
    {
        name: 'Autentikasi Dua Faktor (2FA)',
        route: 'user.two.factor',
        icon: 'shield',
        keywords: ['2fa', 'keamanan'],
    },
    {
        name: 'Sesi Aktif Perangkat',
        route: 'user.session.index',
        icon: 'monitor',
        keywords: ['perangkat', 'sesi'],
    },
]

const allPages = computed(() => {
    const pages = [...pagesConfig, ...rtlhPages, ...gisPemukimanPages, ...cmsPages]

    conditionalPages.forEach(p => {
        if (p.condition?.() !== false) {
            pages.push(p)
        }
    })

    if (hasPermission('manage-settings')) {
        pages.push(...settingsPages)
    }

    if (hasPermission('manage-setup')) {
        pages.push(...setupPages)
    }

    return pages.filter(p => !p.permission || hasPermission(p.permission))
})

const allActions = computed(() => {
    const actions = [...actionsConfig]

    if (user.value) {
        actions.push({
            name: 'Keluar dari BAKAWAN RTLH',
            action: 'logout',
            icon: 'logout',
            keywords: ['logout', 'keluar', 'sign out', 'exit'],
        })
    }

    return actions
})

const fuzzyMatch = (text, pattern) => {
    if (!pattern) return true
    const lowerText = text.toLowerCase()
    const lowerPattern = pattern.toLowerCase()

    if (lowerText.includes(lowerPattern)) return true

    let patternIdx = 0
    for (let i = 0; i < lowerText.length && patternIdx < lowerPattern.length; i++) {
        if (lowerText[i] === lowerPattern[patternIdx]) {
            patternIdx++
        }
    }
    return patternIdx === lowerPattern.length
}

const filterByQuery = (items, q) => {
    if (!q) return items.slice(0, 5)
    return items.filter(item => {
        const searchText = [item.name, ...(item.keywords || [])].join(' ')
        return fuzzyMatch(searchText, q)
    })
}

const filteredPages = computed(() => filterByQuery(allPages.value, query.value))
const filteredActions = computed(() => filterByQuery(allActions.value, query.value))

const allFilteredItems = computed(() => {
    const items = []

    filteredActions.value.forEach(action => {
        items.push({ ...action, type: 'action' })
    })

    filteredPages.value.forEach(p => {
        items.push({ ...p, type: 'page' })
    })

    typesenseResults.value.forEach(result => {
        items.push({
            name: result.displayTitle,
            subtitle: result.displaySubtitle,
            url: result.url,
            icon: result.collection_name === 'users' ? 'user' : 'database',
            type: 'data',
        })
    })

    return items
})

const hasResults = computed(() => allFilteredItems.value.length > 0)

const actionHandlers = {
    openAppearance: () => {
        window.dispatchEvent(new CustomEvent('openAppearanceDrawer'))
    },
    toggleDarkMode: () => {
        document.documentElement.classList.toggle('dark')
        localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'))
    },
    logout: () => {
        router.post(route('logout'))
    },
}

const executeItem = item => {
    close()

    if (item.action && actionHandlers[item.action]) {
        actionHandlers[item.action]()
    } else if (item.url) {
        router.visit(item.url)
    } else if (item.route) {
        router.visit(route(item.route))
    }
}

const close = () => {
    isOpen.value = false
}

const handleKeyDown = e => {
    const handlers = {
        ArrowDown: () => {
            e.preventDefault()
            selectedIndex.value =
                selectedIndex.value < allFilteredItems.value.length - 1
                    ? selectedIndex.value + 1
                    : 0
        },
        ArrowUp: () => {
            e.preventDefault()
            selectedIndex.value =
                selectedIndex.value > 0
                    ? selectedIndex.value - 1
                    : allFilteredItems.value.length - 1
        },
        Enter: () => {
            e.preventDefault()
            const item = allFilteredItems.value[selectedIndex.value]
            if (item) executeItem(item)
        },
        Escape: () => {
            e.preventDefault()
            close()
        },
    }

    handlers[e.key]?.()
}

const handleGlobalKeyDown = e => {
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault()
        isOpen.value = !isOpen.value
    }
}

const handleOverlayClick = e => {
    if (e.target === e.currentTarget) close()
}

const fetchTypesenseApiKey = async () => {
    if (!page.props.settings?.typesenseEnabled) {
        hasValidApiKey.value = false
        return
    }

    try {
        const response = await axios.get('/typesense/scoped-key')
        if (response?.data?.apiKey) {
            typesenseApiKey.value = response.data.apiKey
            hasValidApiKey.value = true
        }
    } catch {
        hasValidApiKey.value = false
    }
}

const handleTypesenseResults = results => {
    typesenseResults.value = results
}

const handleTypesenseSearching = searching => {
    isTypesenseSearching.value = searching
}

watch(allFilteredItems, () => {
    selectedIndex.value = 0
})

watch(isOpen, async open => {
    if (open) {
        query.value = ''
        selectedIndex.value = 0
        typesenseResults.value = []
        await nextTick()
        inputRef.value?.focus()
    }
})

onMounted(() => {
    document.addEventListener('keydown', handleGlobalKeyDown)
    fetchTypesenseApiKey()
})

onUnmounted(() => {
    document.removeEventListener('keydown', handleGlobalKeyDown)
})
</script>

<template>
    <Teleport to="body">
        <Transition name="command-palette">
            <div
                v-if="isOpen"
                class="command-palette-overlay"
                role="dialog"
                aria-modal="true"
                aria-label="Command palette"
                @click="handleOverlayClick">
                <div class="command-palette-modal" @click.stop>
                    <div class="command-palette-header">
                        <svg
                            class="command-palette-search-icon"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                            aria-hidden="true">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>

                        <input
                            ref="inputRef"
                            v-model="query"
                            type="text"
                            class="command-palette-input"
                            placeholder="Cari halaman, menu BAKAWAN RTLH, atau aksi..."
                            autocomplete="off"
                            @keydown="handleKeyDown" />

                        <kbd class="command-palette-kbd">ESC</kbd>
                    </div>

                    <div class="command-palette-results" role="listbox">
                        <div
                            v-if="isTypesenseSearching && query.length > 0"
                            class="command-palette-loading">
                            <div class="command-palette-spinner" />
                        </div>

                        <div
                            v-else-if="!hasResults && query.length > 0"
                            class="command-palette-empty">
                            Tidak ditemukan hasil untuk "{{ query }}"
                        </div>

                        <template v-else>
                            <div v-if="filteredActions.length > 0" class="command-group">
                                <div class="command-group-label">Aksi Cepat</div>
                                <CommandPaletteItem
                                    v-for="(action, i) in filteredActions"
                                    :key="`action-${i}`"
                                    :item="{ ...action, type: 'action' }"
                                    :selected="selectedIndex === i"
                                    @select="executeItem" />
                            </div>

                            <div v-if="filteredPages.length > 0" class="command-group">
                                <div class="command-group-label">Halaman BAKAWAN RTLH</div>
                                <CommandPaletteItem
                                    v-for="(p, i) in filteredPages"
                                    :key="`page-${i}`"
                                    :item="{ ...p, type: 'page' }"
                                    :selected="selectedIndex === filteredActions.length + i"
                                    @select="executeItem" />
                            </div>

                            <div v-if="typesenseResults.length > 0" class="command-group">
                                <div class="command-group-label">Hasil Pencarian</div>
                                <CommandPaletteItem
                                    v-for="(result, i) in typesenseResults"
                                    :key="`data-${i}`"
                                    :item="{
                                        name: result.displayTitle,
                                        subtitle: result.displaySubtitle,
                                        url: result.url,
                                        icon:
                                            result.collection_name === 'users'
                                                ? 'user'
                                                : 'database',
                                        type: 'data',
                                    }"
                                    :selected="
                                        selectedIndex ===
                                        filteredActions.length + filteredPages.length + i
                                    "
                                    @select="executeItem" />
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </Transition>

        <FederatedSearch
            v-if="hasValidApiKey && typesenseApiKey && query.length >= 2"
            :search-query="query"
            :typesense-api-key="typesenseApiKey"
            @update:results="handleTypesenseResults"
            @searching="handleTypesenseSearching" />
    </Teleport>
</template>
