<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { usePage, Link, router } from '@inertiajs/vue3'
import NavSidebarDesktop from '@js/Components/Nav/NavSidebarDesktop.vue'
import NavProfile from '@js/Components/Nav/NavProfile.vue'
import Notification from '@js/Components/Notifications/Notification.vue'
import FlashMessage from '@js/Components/Notifications/FlashMessage.vue'
import SystemNotificationBanner from '@js/Components/Notifications/SystemNotificationBanner.vue'
import Logo from '@js/Components/Common/Logo.vue'
import Search from '@js/Components/Typesense/Search.vue'
import AppearanceDrawer from '@js/Components/Nav/AppearanceDrawer.vue'
import NavDarkModeToggle from '@js/Components/Nav/NavDarkModeToggle.vue'
import CommandPalette from '@js/Components/CommandPalette/CommandPalette.vue'
import ImpersonationBanner from '@js/Components/Admin/ImpersonationBanner.vue'
import { useAppearance } from '@js/Composables/useAppearance'
import { Bars3Icon, MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

const page = usePage()
const { appearance, isHeaderDark } = useAppearance()
const user = computed(() => page.props.auth?.user)
const isSidebarOpen = ref(false)
const isMobileSearchOpen = ref(false)
const isLayoutReady = ref(false)
const isDesktop = ref(typeof window !== 'undefined' ? window.innerWidth >= 768 : true)
const notificationEnabled = computed(() => page.props.settings?.notificationEnabled)
const bannerHeight = ref(0)

const sidebarFrame = computed(() => appearance.value?.sidebarFrame || 'below-header')
const sidebarSize = computed(() => appearance.value?.sidebarSize || 'normal')
const isFullHeightDesktop = computed(() => isDesktop.value && sidebarFrame.value === 'full-height')
const isFloatingDesktop = computed(() => isDesktop.value && sidebarFrame.value === 'floating')

const desktopSidebarWidthPx = computed(() => {
    if (sidebarSize.value === 'mini-rail') return 72
    if (sidebarSize.value === 'compact') return 220
    return 256
})

const sidebarStyle = computed(() => {
    const bh = bannerHeight.value
    if (!isDesktop.value) {
        return {
            top: `${bh + 70}px`,
            height: `calc(100vh - ${bh + 70}px)`,
            width: '256px',
            left: '0px',
        }
    }

    const top = isFullHeightDesktop.value ? bh : isFloatingDesktop.value ? bh + 70 + 12 : bh + 70

    const heightExpr = isFullHeightDesktop.value
        ? `calc(100vh - ${bh}px)`
        : isFloatingDesktop.value
          ? `calc(100vh - ${bh + 70 + 24}px)`
          : `calc(100vh - ${bh + 70}px)`

    return {
        top: `${top}px`,
        height: heightExpr,
        width: `${desktopSidebarWidthPx.value}px`,
        left: isFloatingDesktop.value ? '12px' : '0px',
    }
})

const headerStyle = computed(() => ({
    top: `${bannerHeight.value}px`,
    left:
        isFullHeightDesktop.value && isSidebarOpen.value
            ? `${desktopSidebarWidthPx.value}px`
            : '0px',
}))

const mainStyle = computed(() => ({
    paddingTop: `${bannerHeight.value + 70}px`,
    marginLeft:
        isDesktop.value && isSidebarOpen.value
            ? `${desktopSidebarWidthPx.value + (isFloatingDesktop.value ? 12 : 0)}px`
            : '0px',
}))

const isMobile = () => (typeof window !== 'undefined' ? window.innerWidth < 768 : false)
const searchPlaceholder = 'Cari menu atau tekan Ctrl+K...'

const readDesktopSidebarPref = () => {
    if (typeof window === 'undefined') return true
    const saved = localStorage.getItem('desktopSidebarOpen')
    return saved !== null ? saved === 'true' : true
}

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value
    if (isDesktop.value) {
        localStorage.setItem('desktopSidebarOpen', isSidebarOpen.value.toString())
    }
}

const closeSidebar = () => {
    isSidebarOpen.value = false
    if (isDesktop.value) {
        localStorage.setItem('desktopSidebarOpen', 'false')
    }
}

const toggleMobileSearch = () => {
    isMobileSearchOpen.value = !isMobileSearchOpen.value
}

const closeMobileSearch = () => {
    isMobileSearchOpen.value = false
}

const handlers = {
    sidebar: event => {
        const elements = {
            sidebar: document.querySelector('[data-sidebar]'),
            menuButton: document.querySelector('[data-menu-button]'),
            sidebarContent: document.querySelector('[data-sidebar-content]'),
        }

        if (Object.values(elements).some(el => el?.contains(event.target))) {
            return
        }

        if (isMobile()) {
            closeSidebar()
        }
    },

    search: event => {
        const elements = {
            overlay: document.querySelector('[data-search-overlay]'),
            panel: document.querySelector('[data-search-panel]'),
            button: document.querySelector('[data-search-button]'),
        }

        if (
            elements.overlay?.contains(event.target) &&
            !elements.panel?.contains(event.target) &&
            !elements.button?.contains(event.target)
        ) {
            closeMobileSearch()
        }
    },
}

const handleClickAway = event => {
    handlers.sidebar(event)
    handlers.search(event)
}

const handleKeyDown = event => {
    if (event.key === 'Escape') {
        if (isSidebarOpen.value && isMobile()) {
            closeSidebar()
        }
        if (isMobileSearchOpen.value) {
            closeMobileSearch()
        }
    }
}

let mediaQueryList = null
const updateBreakpoint = () => {
    const nextIsDesktop = mediaQueryList ? mediaQueryList.matches : window.innerWidth >= 768
    const changed = nextIsDesktop !== isDesktop.value
    isDesktop.value = nextIsDesktop
    if (changed) {
        isSidebarOpen.value = nextIsDesktop ? readDesktopSidebarPref() : false
    }
}

const removeNavigateListener = router.on('navigate', () => {
    if (isMobile()) closeSidebar()
})

onMounted(() => {
    localStorage.removeItem('sidebarOpen')
    mediaQueryList = window.matchMedia('(min-width: 768px)')
    isDesktop.value = mediaQueryList.matches
    mediaQueryList.addEventListener('change', updateBreakpoint)

    document.addEventListener('click', handleClickAway)
    document.addEventListener('keydown', handleKeyDown)

    isSidebarOpen.value = isDesktop.value ? readDesktopSidebarPref() : false

    setTimeout(() => {
        isLayoutReady.value = true
    }, 50)
})

onUnmounted(() => {
    mediaQueryList?.removeEventListener('change', updateBreakpoint)
    document.removeEventListener('click', handleClickAway)
    document.removeEventListener('keydown', handleKeyDown)
    removeNavigateListener()
})
</script>

<template>
    <div
        class="min-h-screen bg-[var(--color-bg)]"
        role="document"
        :class="{ 'opacity-0': !isLayoutReady }">
        <SystemNotificationBanner v-model="bannerHeight" />
        <CommandPalette />
        <ImpersonationBanner />

        <div
            v-if="isSidebarOpen && !isDesktop"
            class="fixed inset-0 z-30 bg-black/30 print:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Menu navigasi"
            aria-hidden="true"
            @click.stop="closeSidebar"></div>

        <NavSidebarDesktop
            data-sidebar
            role="navigation"
            aria-label="Navigasi utama"
            :aria-expanded="isSidebarOpen"
            :aria-hidden="!isSidebarOpen"
            :show-logo="isFullHeightDesktop"
            :is-desktop="isDesktop"
            class="fixed z-50 transition-all duration-200 print:hidden"
            :class="[isSidebarOpen ? 'translate-x-0' : '-translate-x-[calc(100%+1.5rem)]']"
            :style="sidebarStyle"
            @close="closeSidebar" />

        <div class="flex min-h-screen flex-col">
            <header
                role="banner"
                class="nav-header fixed right-0 z-55 h-[70px] transition-[left] duration-200 print:hidden"
                :style="headerStyle">
                <nav
                    class="flex h-full items-center gap-2 px-3 sm:gap-4 sm:px-4"
                    role="navigation"
                    aria-label="Navigasi atas">
                    <section
                        v-if="!(isFullHeightDesktop && isSidebarOpen)"
                        class="flex shrink-0 items-center transition-[width] duration-200"
                        :class="[
                            isSidebarOpen && !isFloatingDesktop && sidebarSize === 'normal'
                                ? 'md:w-52'
                                : 'md:w-auto',
                        ]">
                        <Link href="/dashboard" class="flex items-center">
                            <Logo :light-text="isHeaderDark" />
                        </Link>
                    </section>

                    <section class="shrink-0">
                        <button
                            type="button"
                            data-menu-button
                            class="nav-bar-btn"
                            aria-label="Buka/Tutup menu samping"
                            :aria-expanded="isSidebarOpen"
                            @click.stop="toggleSidebar">
                            <Bars3Icon class="nav-bar-icon" />
                            <span class="nav-bar-tooltip">Menu</span>
                        </button>
                    </section>

                    <section class="hidden shrink-0 lg:block">
                        <div class="w-64">
                            <Search :is-mobile="false" :placeholder="searchPlaceholder" />
                        </div>
                    </section>

                    <section class="shrink-0 lg:hidden">
                        <button
                            type="button"
                            data-search-button
                            class="nav-bar-btn"
                            aria-label="Cari"
                            :aria-expanded="isMobileSearchOpen"
                            @click="toggleMobileSearch">
                            <MagnifyingGlassIcon class="nav-bar-icon" />
                            <span class="nav-bar-tooltip">Cari</span>
                        </button>
                    </section>

                    <div class="flex-1"></div>

                    <section class="flex shrink-0 items-center gap-1">
                        <div class="hidden">
                            <AppearanceDrawer />
                        </div>
                        <Notification
                            v-if="user && notificationEnabled"
                            :user="user" />
                        <NavDarkModeToggle />
                        <NavProfile v-if="user" :user="user" />
                        <Link
                            v-else
                            href="/login"
                            class="text-sm font-medium text-(--color-text-muted) hover:text-(--color-text)">
                            Masuk
                        </Link>
                    </section>
                </nav>
            </header>

            <Search
                :is-open="isMobileSearchOpen"
                :is-mobile="true"
                :placeholder="searchPlaceholder"
                data-search-overlay
                @close="isMobileSearchOpen = false" />

            <main
                class="flex-1 px-3 transition-[margin] duration-200 sm:px-4 lg:px-8 print:ml-0! print:px-0! print:pt-0!"
                role="main"
                :style="mainStyle">
                <FlashMessage />

                <article class="py-4 sm:py-5 lg:py-6 print:py-0">
                    <slot />
                </article>
            </main>
        </div>
    </div>
</template>

<style scoped>
.min-h-screen {
    transition: opacity 0.1s ease-in-out;
}

@media (max-width: 640px) {
    button {
        min-height: 40px;
    }

    .gap-1 {
        gap: 0.25rem;
    }
}
</style>
