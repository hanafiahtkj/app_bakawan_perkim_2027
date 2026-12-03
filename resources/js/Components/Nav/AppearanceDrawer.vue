<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useAppearance } from '@js/Composables/useAppearance'
import {
    colors,
    isDarkColor,
    LOGIN_LAYOUTS,
    LOGIN_THEMES,
    QUICK_PRESETS,
    SIDEBAR_FRAMES,
    SIDEBAR_INDICATORS,
    SIDEBAR_SIZES,
    SIDEBAR_SURFACES,
    SIDEBAR_THEMES,
} from '@js/utils/themeInit'
import { getCurrentThemePreference, setTheme } from '@js/utils/darkMode'
import LoginLayoutWireframe from '@js/Components/Auth/LoginLayoutWireframe.vue'
import SidebarFrameWireframe from '@js/Components/Nav/SidebarFrameWireframe.vue'
import {
    ArrowPathIcon,
    PaintBrushIcon,
    SparklesIcon,
    SunIcon,
    MoonIcon,
    ComputerDesktopIcon,
    XMarkIcon,
} from '@heroicons/vue/24/outline'
import { CheckIcon } from '@heroicons/vue/24/solid'

const {
    appearance,
    appearanceMeta,
    primaryHex,
    primaryGradientFrom,
    primaryGradientTo,
    updateAppearance,
    applyPreset,
    resetAppearance,
} = useAppearance()

const sidebarAccentHex = computed(() => appearanceMeta.value?.sidebarFrom || primaryHex.value)

const isOpen = ref(false)
const brightnessMode = ref(getCurrentThemePreference())

const syncBrightness = () => {
    brightnessMode.value = getCurrentThemePreference()
}

const changeBrightness = mode => {
    setTheme(mode)
    syncBrightness()
    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { preference: mode } }))
}

const openDrawer = () => {
    syncBrightness()
    isOpen.value = true
}

const closeDrawer = () => {
    isOpen.value = false
}

const handleKeydown = e => {
    if (e.key === 'Escape' && isOpen.value) {
        closeDrawer()
    }
}

const handleOpenEvent = () => openDrawer()

onMounted(() => {
    document.addEventListener('keydown', handleKeydown)
    window.addEventListener('openAppearanceDrawer', handleOpenEvent)
    window.addEventListener('themeChanged', syncBrightness)
})

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown)
    window.removeEventListener('openAppearanceDrawer', handleOpenEvent)
    window.removeEventListener('themeChanged', syncBrightness)
})

const handleReset = () => {
    resetAppearance()
    setTheme('light')
    syncBrightness()
}

const isSidebarSwatchDark = sb => {
    if (sb.swatch === 'brand') return isDarkColor(primaryHex.value)
    if (sb.swatch === 'custom') return isDarkColor(appearance.value.sidebarCustomHex)
    return sb.value !== 'neutral'
}

const headerOptions = [
    { value: 'neutral', label: 'Standar' },
    { value: 'soft', label: 'Lembut' },
    { value: 'colored', label: 'Berwarna' },
]

const radiusOptions = [
    { value: 'sharp', label: 'Tajam' },
    { value: 'default', label: 'Standar' },
    { value: 'rounded', label: 'Membulat' },
]

const cardOptions = [
    { value: 'shadow', label: 'Bayangan' },
    { value: 'flat', label: 'Datar' },
]
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="nav-bar-btn"
            aria-label="Pengaturan Tampilan"
            @click="openDrawer">
            <PaintBrushIcon class="nav-bar-icon" />
            <span class="nav-bar-tooltip">Tampilan</span>
        </button>

        <Teleport to="body">
            <Transition name="drawer-fade">
                <div
                    v-if="isOpen"
                    class="fixed inset-0 z-[95] flex justify-end bg-black/25 backdrop-blur-[1px] print:hidden"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Pengaturan Tampilan"
                    @click="closeDrawer">
                    <aside
                        class="flex h-full w-full max-w-sm flex-col border-l border-(--card-border) bg-(--color-surface) text-(--color-text) shadow-2xl"
                        @click.stop>
                        <!-- Header Drawer -->
                        <div
                            class="flex items-center justify-between border-b border-(--card-border) px-5 py-4">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg text-white"
                                    :style="{
                                        background: `linear-gradient(135deg, ${primaryGradientFrom}, ${primaryGradientTo})`,
                                    }">
                                    <PaintBrushIcon class="h-4 w-4" />
                                </div>
                                <div>
                                    <h2 class="text-sm font-semibold text-(--color-text)">
                                        Pengaturan Tampilan
                                    </h2>
                                    <p class="text-[11px] text-(--color-text-muted)">
                                        Tersimpan otomatis di browser ini
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="rounded-lg p-1.5 text-(--color-text-muted) transition-colors hover:bg-(--color-surface-muted) hover:text-(--color-text)"
                                aria-label="Tutup pengaturan tampilan"
                                @click="closeDrawer">
                                <XMarkIcon class="h-5 w-5" />
                            </button>
                        </div>

                        <!-- Konten Pengaturan -->
                        <div class="flex-1 space-y-6 overflow-y-auto px-5 py-4 text-xs">
                            <!-- 1. Preset Cepat Instansi -->
                            <section>
                                <div class="mb-2.5 flex items-center gap-1.5">
                                    <SparklesIcon class="h-3.5 w-3.5 text-(--primary-color)" />
                                    <h3
                                        class="font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Preset Cepat Tema
                                    </h3>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        v-for="preset in QUICK_PRESETS"
                                        :key="preset.id"
                                        type="button"
                                        class="group cursor-pointer rounded-lg border p-2.5 text-left transition-all"
                                        :class="
                                            appearance.preset === preset.id
                                                ? 'border-(--primary-color) bg-(--color-surface-muted) ring-1 ring-(--primary-color)'
                                                : 'border-(--card-border) hover:border-(--color-border-strong)'
                                        "
                                        @click="applyPreset(preset.id)">
                                        <div
                                            class="mb-2 flex h-7 overflow-hidden rounded border border-(--card-border)">
                                            <div
                                                class="w-1/3"
                                                :style="{
                                                    backgroundColor: preset.previewSidebar,
                                                }" />
                                            <div
                                                class="flex flex-1 flex-col justify-center bg-white px-1.5 dark:bg-gray-900">
                                                <div
                                                    class="h-1.5 w-8 rounded-full"
                                                    :style="{
                                                        backgroundColor: preset.previewPrimary,
                                                    }" />
                                                <div
                                                    class="mt-1 h-1 w-5 rounded-full bg-gray-200 dark:bg-gray-700" />
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between gap-1">
                                            <span
                                                class="truncate font-semibold text-(--color-text)">
                                                {{ preset.name }}
                                            </span>
                                            <CheckIcon
                                                v-if="appearance.preset === preset.id"
                                                class="h-3.5 w-3.5 shrink-0 text-(--primary-color)" />
                                        </div>
                                        <p
                                            class="mt-0.5 truncate text-[10px] text-(--color-text-muted)">
                                            {{ preset.subtitle }}
                                        </p>
                                    </button>
                                </div>
                            </section>

                            <!-- 2. Warna Sidebar -->
                            <section>
                                <h3
                                    class="mb-2.5 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                    Warna &amp; Tema Sidebar
                                </h3>
                                <div class="grid grid-cols-3 gap-2">
                                    <button
                                        v-for="sb in SIDEBAR_THEMES"
                                        :key="sb.value"
                                        type="button"
                                        class="flex cursor-pointer flex-col items-center gap-1.5 rounded-lg border p-2 text-center transition-all"
                                        :class="
                                            appearance.sidebarTheme === sb.value
                                                ? 'border-(--primary-color) bg-(--color-surface-muted) ring-1 ring-(--primary-color)'
                                                : 'border-(--card-border) hover:bg-(--color-surface-muted)'
                                        "
                                        :title="sb.description"
                                        @click="updateAppearance({ sidebarTheme: sb.value })">
                                        <span
                                            class="flex h-6 w-6 items-center justify-center rounded-full border shadow-xs"
                                            :style="
                                                sb.swatch === 'brand'
                                                    ? {
                                                          backgroundColor: primaryHex,
                                                          borderColor: 'transparent',
                                                      }
                                                    : sb.swatch === 'custom'
                                                      ? {
                                                            backgroundColor:
                                                                appearance.sidebarCustomHex,
                                                            borderColor: 'transparent',
                                                        }
                                                      : {
                                                            backgroundColor: sb.swatch,
                                                            borderColor: sb.border || 'transparent',
                                                        }
                                            ">
                                            <CheckIcon
                                                v-if="appearance.sidebarTheme === sb.value"
                                                class="h-3.5 w-3.5"
                                                :class="
                                                    isSidebarSwatchDark(sb)
                                                        ? 'text-white'
                                                        : 'text-gray-900'
                                                " />
                                        </span>
                                        <span
                                            class="line-clamp-1 text-[11px] font-medium text-(--color-text)">
                                            {{ sb.name.split(' ')[0] }}
                                        </span>
                                    </button>
                                </div>

                                <div
                                    v-if="appearance.sidebarTheme === 'custom'"
                                    class="mt-2.5 flex items-center justify-between gap-2 rounded-lg border border-(--card-border) bg-(--color-surface-muted) p-2.5">
                                    <label
                                        for="custom-sidebar-hex"
                                        class="font-medium text-(--color-text)">
                                        Pilih Warna Sidebar Kustom
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <input
                                            id="custom-sidebar-hex"
                                            type="color"
                                            :value="appearance.sidebarCustomHex"
                                            class="h-7 w-9 cursor-pointer rounded border border-(--card-border) bg-transparent p-0.5"
                                            @input="
                                                e =>
                                                    updateAppearance({
                                                        sidebarCustomHex: e.target.value,
                                                    })
                                            " />
                                        <span
                                            class="font-mono text-[11px] text-(--color-text-muted) uppercase">
                                            {{ appearance.sidebarCustomHex }}
                                        </span>
                                    </div>
                                </div>
                            </section>

                            <!-- 2b. Struktur, Gaya & Fitur Sidebar -->
                            <section class="space-y-3 border-t border-(--card-border) pt-4">
                                <div>
                                    <h3
                                        class="mb-2 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Bentuk &amp; Posisi Sidebar
                                    </h3>
                                    <div class="grid grid-cols-3 gap-2">
                                        <button
                                            v-for="fr in SIDEBAR_FRAMES"
                                            :key="fr.value"
                                            type="button"
                                            :title="fr.description"
                                            class="cursor-pointer rounded-lg border p-1.5 text-left transition-all"
                                            :class="
                                                appearance.sidebarFrame === fr.value
                                                    ? 'border-(--primary-color) bg-(--color-surface-muted) ring-1 ring-(--primary-color)'
                                                    : 'border-(--card-border) hover:border-(--color-border-strong)'
                                            "
                                            @click="updateAppearance({ sidebarFrame: fr.value })">
                                            <SidebarFrameWireframe
                                                :frame="fr.value"
                                                :accent-color="sidebarAccentHex" />
                                            <span
                                                class="mt-1 block truncate text-[11px] font-medium text-(--color-text)">
                                                {{ fr.shortLabel }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="mb-1.5 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Ukuran &amp; Lebar Sidebar
                                    </h3>
                                    <div
                                        class="grid grid-cols-3 gap-1.5 rounded-lg bg-(--color-surface-muted) p-1">
                                        <button
                                            v-for="sz in SIDEBAR_SIZES"
                                            :key="sz.value"
                                            type="button"
                                            :title="`Lebar ${sz.widthLabel} di layar desktop`"
                                            class="cursor-pointer rounded-md py-1.5 text-[11px] font-medium transition-colors"
                                            :class="
                                                appearance.sidebarSize === sz.value
                                                    ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                    : 'text-(--color-text-muted) hover:text-(--color-text)'
                                            "
                                            @click="updateAppearance({ sidebarSize: sz.value })">
                                            {{ sz.label }}
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="mb-1.5 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Gaya Indikator Menu Aktif
                                    </h3>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <button
                                            v-for="ind in SIDEBAR_INDICATORS"
                                            :key="ind.value"
                                            type="button"
                                            :title="ind.description"
                                            class="flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 text-left text-[11px] font-medium transition-colors"
                                            :class="
                                                appearance.sidebarIndicator === ind.value
                                                    ? 'border-(--primary-color) bg-(--color-surface-muted) text-(--color-text) ring-1 ring-(--primary-color)'
                                                    : 'border-(--card-border) text-(--color-text-muted) hover:text-(--color-text)'
                                            "
                                            @click="
                                                updateAppearance({ sidebarIndicator: ind.value })
                                            ">
                                            <span
                                                v-if="ind.value === 'left-accent'"
                                                class="h-4 w-1 shrink-0 rounded-full"
                                                :style="{ backgroundColor: primaryHex }" />
                                            <span
                                                v-else-if="ind.value === 'rounded-pill'"
                                                class="h-3.5 w-6 shrink-0 rounded-full opacity-25"
                                                :style="{ backgroundColor: primaryHex }" />
                                            <span
                                                v-else-if="ind.value === 'solid-contrast'"
                                                class="h-3.5 w-6 shrink-0 rounded"
                                                :style="{ backgroundColor: primaryHex }" />
                                            <span
                                                v-else
                                                class="h-3.5 w-6 shrink-0 rounded opacity-20"
                                                :style="{ backgroundColor: primaryHex }" />
                                            <span class="truncate">{{ ind.label }}</span>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="mb-1.5 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Motif &amp; Efek Permukaan Sidebar
                                    </h3>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <button
                                            v-for="sf in SIDEBAR_SURFACES"
                                            :key="sf.value"
                                            type="button"
                                            :title="sf.description"
                                            class="cursor-pointer rounded-lg border px-2.5 py-1.5 text-left text-[11px] font-medium transition-colors"
                                            :class="
                                                appearance.sidebarSurface === sf.value
                                                    ? 'border-(--primary-color) bg-(--color-surface-muted) text-(--color-text) ring-1 ring-(--primary-color)'
                                                    : 'border-(--card-border) text-(--color-text-muted) hover:text-(--color-text)'
                                            "
                                            @click="updateAppearance({ sidebarSurface: sf.value })">
                                            {{ sf.label }}
                                        </button>
                                    </div>
                                </div>

                                <div
                                    class="space-y-1.5 rounded-lg border border-(--card-border) p-2.5">
                                    <p
                                        class="text-[10px] font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Fitur Tambahan di Sidebar
                                    </p>

                                    <label
                                        class="flex cursor-pointer items-center gap-2 py-0.5 text-[11px] text-(--color-text)">
                                        <input
                                            type="checkbox"
                                            :checked="appearance.sidebarSearch"
                                            class="rounded border-(--card-border) text-(--primary-color)"
                                            @change="
                                                e =>
                                                    updateAppearance({
                                                        sidebarSearch: e.target.checked,
                                                    })
                                            " />
                                        <span>Kotak filter pencarian menu cepat</span>
                                    </label>

                                    <label
                                        class="flex cursor-pointer items-center gap-2 py-0.5 text-[11px] text-(--color-text)">
                                        <input
                                            type="checkbox"
                                            :checked="appearance.sidebarUserCard"
                                            class="rounded border-(--card-border) text-(--primary-color)"
                                            @change="
                                                e =>
                                                    updateAppearance({
                                                        sidebarUserCard: e.target.checked,
                                                    })
                                            " />
                                        <span>Kartu profil &amp; peran aktif di dasar sidebar</span>
                                    </label>

                                    <label
                                        class="flex cursor-pointer items-center gap-2 py-0.5 text-[11px] text-(--color-text)">
                                        <input
                                            type="checkbox"
                                            :checked="appearance.sidebarCollapsibleGroups"
                                            class="rounded border-(--card-border) text-(--primary-color)"
                                            @change="
                                                e =>
                                                    updateAppearance({
                                                        sidebarCollapsibleGroups: e.target.checked,
                                                    })
                                            " />
                                        <span>Grup seksi menu dapat dilipat</span>
                                    </label>

                                    <label
                                        class="flex cursor-pointer items-center gap-2 py-0.5 text-[11px] text-(--color-text)">
                                        <input
                                            type="checkbox"
                                            :checked="appearance.sidebarShowBadges"
                                            class="rounded border-(--card-border) text-(--primary-color)"
                                            @change="
                                                e =>
                                                    updateAppearance({
                                                        sidebarShowBadges: e.target.checked,
                                                    })
                                            " />
                                        <span>Tampilkan lencana angka antrean persetujuan</span>
                                    </label>
                                </div>
                            </section>

                            <!-- 3. Warna Aksen Utama -->
                            <section>
                                <h3
                                    class="mb-2.5 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                    Warna Aksen Utama (Tombol &amp; Grafik)
                                </h3>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        v-for="color in colors"
                                        :key="color.value"
                                        type="button"
                                        :title="color.name"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 transition-transform hover:scale-105"
                                        :class="
                                            appearance.primaryColor === color.value
                                                ? 'scale-105 border-(--color-text)'
                                                : 'border-transparent'
                                        "
                                        :style="{
                                            background: `linear-gradient(135deg, ${color.gradientFrom}, ${color.gradientTo})`,
                                        }"
                                        @click="updateAppearance({ primaryColor: color.value })">
                                        <CheckIcon
                                            v-if="appearance.primaryColor === color.value"
                                            class="h-4 w-4 text-white drop-shadow-xs" />
                                    </button>

                                    <label
                                        title="Warna Aksen Kustom"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center overflow-hidden rounded-full border-2 transition-transform hover:scale-105"
                                        :class="
                                            appearance.primaryColor === 'custom'
                                                ? 'border-(--color-text)'
                                                : 'border-(--card-border)'
                                        "
                                        :style="{ backgroundColor: appearance.primaryCustomHex }">
                                        <input
                                            type="color"
                                            :value="appearance.primaryCustomHex"
                                            class="sr-only"
                                            @input="
                                                e =>
                                                    updateAppearance({
                                                        primaryColor: 'custom',
                                                        primaryCustomHex: e.target.value,
                                                    })
                                            " />
                                        <CheckIcon
                                            v-if="appearance.primaryColor === 'custom'"
                                            class="h-4 w-4 drop-shadow-xs"
                                            :class="
                                                isDarkColor(appearance.primaryCustomHex)
                                                    ? 'text-white'
                                                    : 'text-gray-900'
                                            " />
                                        <span
                                            v-else
                                            class="text-[11px] font-bold drop-shadow-xs"
                                            :class="
                                                isDarkColor(appearance.primaryCustomHex)
                                                    ? 'text-white'
                                                    : 'text-gray-900'
                                            ">
                                            +
                                        </span>
                                    </label>
                                </div>
                            </section>

                            <!-- 4. Gaya Header / Topbar -->
                            <section>
                                <h3
                                    class="mb-2 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                    Gaya Header Atas
                                </h3>
                                <div
                                    class="grid grid-cols-3 gap-1.5 rounded-lg bg-(--color-surface-muted) p-1">
                                    <button
                                        v-for="opt in headerOptions"
                                        :key="opt.value"
                                        type="button"
                                        class="cursor-pointer rounded-md py-1.5 font-medium transition-colors"
                                        :class="
                                            appearance.headerTheme === opt.value
                                                ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                : 'text-(--color-text-muted) hover:text-(--color-text)'
                                        "
                                        @click="updateAppearance({ headerTheme: opt.value })">
                                        {{ opt.label }}
                                    </button>
                                </div>
                            </section>

                            <!-- 5. Mode Kecerahan -->
                            <section>
                                <h3
                                    class="mb-2 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                    Mode Kecerahan
                                </h3>
                                <div
                                    class="grid grid-cols-3 gap-1.5 rounded-lg bg-(--color-surface-muted) p-1">
                                    <button
                                        type="button"
                                        class="flex cursor-pointer items-center justify-center gap-1 rounded-md py-1.5 font-medium transition-colors"
                                        :class="
                                            brightnessMode === 'light'
                                                ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                : 'text-(--color-text-muted) hover:text-(--color-text)'
                                        "
                                        @click="changeBrightness('light')">
                                        <SunIcon class="h-3.5 w-3.5" />
                                        Terang
                                    </button>
                                    <button
                                        type="button"
                                        class="flex cursor-pointer items-center justify-center gap-1 rounded-md py-1.5 font-medium transition-colors"
                                        :class="
                                            brightnessMode === 'dark'
                                                ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                : 'text-(--color-text-muted) hover:text-(--color-text)'
                                        "
                                        @click="changeBrightness('dark')">
                                        <MoonIcon class="h-3.5 w-3.5" />
                                        Gelap
                                    </button>
                                    <button
                                        type="button"
                                        class="flex cursor-pointer items-center justify-center gap-1 rounded-md py-1.5 font-medium transition-colors"
                                        :class="
                                            brightnessMode === 'system'
                                                ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                : 'text-(--color-text-muted) hover:text-(--color-text)'
                                        "
                                        @click="changeBrightness('system')">
                                        <ComputerDesktopIcon class="h-3.5 w-3.5" />
                                        Sistem
                                    </button>
                                </div>
                            </section>

                            <!-- 6. Sudut & Gaya Kartu -->
                            <section class="grid grid-cols-2 gap-3">
                                <div>
                                    <h3
                                        class="mb-2 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Sudut Kartu
                                    </h3>
                                    <div
                                        class="grid grid-cols-3 gap-1 rounded-lg bg-(--color-surface-muted) p-1">
                                        <button
                                            v-for="r in radiusOptions"
                                            :key="r.value"
                                            type="button"
                                            class="cursor-pointer rounded-md py-1 text-[11px] font-medium transition-colors"
                                            :class="
                                                appearance.borderRadius === r.value
                                                    ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                    : 'text-(--color-text-muted) hover:text-(--color-text)'
                                            "
                                            @click="updateAppearance({ borderRadius: r.value })">
                                            {{ r.label }}
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="mb-2 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Efek Kartu
                                    </h3>
                                    <div
                                        class="grid grid-cols-2 gap-1 rounded-lg bg-(--color-surface-muted) p-1">
                                        <button
                                            v-for="c in cardOptions"
                                            :key="c.value"
                                            type="button"
                                            class="cursor-pointer rounded-md py-1 text-[11px] font-medium transition-colors"
                                            :class="
                                                appearance.cardStyle === c.value
                                                    ? 'bg-(--color-surface) text-(--color-text) shadow-xs'
                                                    : 'text-(--color-text-muted) hover:text-(--color-text)'
                                            "
                                            @click="updateAppearance({ cardStyle: c.value })">
                                            {{ c.label }}
                                        </button>
                                    </div>
                                </div>
                            </section>

                            <!-- 7. Tata Letak Login & Opsi Demo -->
                            <section class="space-y-3 border-t border-(--card-border) pt-4">
                                <div>
                                    <h3
                                        class="mb-1 font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Tata Letak Halaman Login
                                    </h3>
                                    <p class="mb-2 text-[10px] text-(--color-text-muted)">
                                        Perubahan berlaku pada halaman
                                        <code class="font-mono">/login</code>
                                        setelah keluar.
                                    </p>
                                    <div class="grid grid-cols-3 gap-2">
                                        <button
                                            v-for="ltLayout in LOGIN_LAYOUTS"
                                            :key="ltLayout.value"
                                            type="button"
                                            :title="ltLayout.description"
                                            class="cursor-pointer rounded-lg border p-1.5 text-left transition-all"
                                            :class="
                                                appearance.loginLayout === ltLayout.value
                                                    ? 'border-(--primary-color) bg-(--color-surface-muted) ring-1 ring-(--primary-color)'
                                                    : 'border-(--card-border) hover:border-(--color-border-strong)'
                                            "
                                            @click="
                                                updateAppearance({ loginLayout: ltLayout.value })
                                            ">
                                            <LoginLayoutWireframe
                                                :layout="ltLayout.value"
                                                :primary-hex="primaryHex" />
                                            <span
                                                class="mt-1 block truncate text-[11px] font-medium text-(--color-text)">
                                                {{ ltLayout.shortLabel }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="login-theme-select"
                                        class="mb-1.5 block font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Latar Belakang Halaman Login
                                    </label>
                                    <select
                                        id="login-theme-select"
                                        :value="appearance.loginStyle"
                                        class="w-full rounded-lg border border-(--card-border) bg-(--color-surface) px-3 py-1.5 text-xs text-(--color-text)"
                                        @change="
                                            e => updateAppearance({ loginStyle: e.target.value })
                                        ">
                                        <option
                                            v-for="lt in LOGIN_THEMES"
                                            :key="lt.value"
                                            :value="lt.value">
                                            {{ lt.label }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label
                                        for="drawer-login-institution"
                                        class="mb-1.5 block font-semibold tracking-wider text-(--color-text-muted) uppercase">
                                        Nama Instansi di Halaman Login
                                    </label>
                                    <input
                                        id="drawer-login-institution"
                                        type="text"
                                        :value="appearance.loginInstitution"
                                        placeholder="DPRKP Kota Banjarmasin"
                                        class="w-full rounded-lg border border-(--card-border) bg-(--color-surface) px-3 py-1.5 text-xs text-(--color-text)"
                                        @input="
                                            e =>
                                                updateAppearance({
                                                    loginInstitution: e.target.value,
                                                })
                                        " />
                                </div>

                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-(--card-border) p-2.5 hover:bg-(--color-surface-muted)">
                                    <input
                                        type="checkbox"
                                        :checked="appearance.loginShowFeatures"
                                        class="mt-0.5 rounded border-(--card-border) text-(--primary-color)"
                                        @change="
                                            e =>
                                                updateAppearance({
                                                    loginShowFeatures: e.target.checked,
                                                })
                                        " />
                                    <div>
                                        <span class="block font-medium text-(--color-text)">
                                            Tampilkan Poin Fitur di Panel Login
                                        </span>
                                        <span class="block text-[10px] text-(--color-text-muted)">
                                            Matikan untuk tampilan panel informasi yang lebih
                                            ringkas.
                                        </span>
                                    </div>
                                </label>

                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-(--card-border) p-2.5 hover:bg-(--color-surface-muted)">
                                    <input
                                        type="checkbox"
                                        :checked="appearance.showDemoBar"
                                        class="mt-0.5 rounded border-(--card-border) text-(--primary-color)"
                                        @change="
                                            e => updateAppearance({ showDemoBar: e.target.checked })
                                        " />
                                    <div>
                                        <span class="block font-medium text-(--color-text)">
                                            Tampilkan Bilah "Mode Demo Presentasi"
                                        </span>
                                        <span class="block text-[10px] text-(--color-text-muted)">
                                            Matikan bila ingin menampilkan antarmuka murni tanpa
                                            banner pengubah peran.
                                        </span>
                                    </div>
                                </label>
                            </section>
                        </div>

                        <!-- Footer Drawer -->
                        <div
                            class="flex items-center justify-between gap-2 border-t border-(--card-border) px-5 py-3.5">
                            <button
                                type="button"
                                class="btn btn-secondary btn-sm"
                                @click="handleReset">
                                <ArrowPathIcon class="h-4 w-4" />
                                Reset Bawaan
                            </button>
                            <button
                                type="button"
                                class="btn btn-primary btn-sm"
                                @click="closeDrawer">
                                Selesai
                            </button>
                        </div>
                    </aside>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.drawer-fade-enter-active,
.drawer-fade-leave-active {
    transition: opacity 0.2s ease;
}
.drawer-fade-enter-from,
.drawer-fade-leave-to {
    opacity: 0;
}
</style>
