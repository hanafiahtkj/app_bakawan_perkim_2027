const STORAGE_KEY = 'bakawan_appearance_v1'

export const colors = [
    {
        name: 'Teal Tirta',
        value: 'teal',
        gradientFrom: '#0d9488',
        gradientTo: '#14b8a6',
        primary: '#0d9488',
        hover: '#0f766e',
        rgb: '13, 148, 136',
    },
    {
        name: 'Biru Samudera',
        value: 'blue',
        gradientFrom: '#2563eb',
        gradientTo: '#3b82f6',
        primary: '#2563eb',
        hover: '#1d4ed8',
        rgb: '37, 99, 235',
    },
    {
        name: 'Biru Langit',
        value: 'cyan',
        gradientFrom: '#0891b2',
        gradientTo: '#06b6d4',
        primary: '#0891b2',
        hover: '#0e7490',
        rgb: '8, 145, 178',
    },
    {
        name: 'Indigo Korporat',
        value: 'indigo',
        gradientFrom: '#4338ca',
        gradientTo: '#6366f1',
        primary: '#4338ca',
        hover: '#3730a3',
        rgb: '67, 56, 202',
    },
    {
        name: 'Zamrud',
        value: 'emerald',
        gradientFrom: '#059669',
        gradientTo: '#10b981',
        primary: '#059669',
        hover: '#047857',
        rgb: '5, 150, 105',
    },
    {
        name: 'Oranye Hangat',
        value: 'orange',
        gradientFrom: '#ea580c',
        gradientTo: '#f97316',
        primary: '#ea580c',
        hover: '#c2410c',
        rgb: '234, 88, 12',
    },
    {
        name: 'Ungu Modern',
        value: 'purple',
        gradientFrom: '#7c3aed',
        gradientTo: '#a855f7',
        primary: '#7c3aed',
        hover: '#6d28d9',
        rgb: '124, 58, 237',
    },
]

export const SIDEBAR_THEMES = [
    {
        value: 'neutral',
        name: 'Netral (Standar)',
        description: 'Putih di mode terang, gelap di mode malam',
        swatch: '#f8fafc',
        border: '#cbd5e1',
    },
    {
        value: 'blue',
        name: 'Biru Instansi',
        description: 'Biru korporat khas instansi pemerintah',
        bgFrom: '#1e3a8a',
        bgTo: '#1d4ed8',
        swatch: '#1d4ed8',
    },
    {
        value: 'navy',
        name: 'Navy Eksekutif',
        description: 'Biru dongker gelap bernuansa eksekutif',
        bgFrom: '#0f172a',
        bgTo: '#1e3a5f',
        swatch: '#0f172a',
    },
    {
        value: 'teal',
        name: 'Teal Tirta',
        description: 'Toska mendalam serasi tema BAKAWAN PERKIM',
        bgFrom: '#115e59',
        bgTo: '#0f766e',
        swatch: '#0f766e',
    },
    {
        value: 'indigo',
        name: 'Indigo',
        description: 'Biru keunguan modern & tegas',
        bgFrom: '#312e81',
        bgTo: '#4338ca',
        swatch: '#4338ca',
    },
    {
        value: 'emerald',
        name: 'Hijau Zamrud',
        description: 'Hijau segar bernuansa layanan publik',
        bgFrom: '#064e3b',
        bgTo: '#047857',
        swatch: '#047857',
    },
    {
        value: 'carbon',
        name: 'Gelap Carbon',
        description: 'Sidebar gelap elegan dengan aksen menyala',
        bgFrom: '#18181b',
        bgTo: '#27272a',
        swatch: '#18181b',
    },
    {
        value: 'brand',
        name: 'Ikuti Aksen',
        description: 'Otomatis menyesuaikan warna aksen utama',
        swatch: 'brand',
    },
    {
        value: 'custom',
        name: 'Kustom Hex',
        description: 'Pilih warna sidebar bebas sesuai logo klien',
        swatch: 'custom',
    },
]

export const SIDEBAR_FRAMES = [
    {
        value: 'below-header',
        label: 'Di Bawah Topbar',
        shortLabel: 'Standar',
        description: 'Topbar membentang penuh di atas, sidebar di bawahnya',
    },
    {
        value: 'full-height',
        label: 'Sidebar Penuh',
        shortLabel: 'Penuh',
        description: 'Sidebar penuh dari puncak layar disertai logo instansi',
    },
    {
        value: 'floating',
        label: 'Mengambang',
        shortLabel: 'Melayang',
        description: 'Kartu sidebar terpisah melayang di sisi kiri',
    },
]

export const SIDEBAR_SIZES = [
    { value: 'normal', label: 'Normal', widthLabel: '256px' },
    { value: 'compact', label: 'Ramping', widthLabel: '220px' },
    { value: 'mini-rail', label: 'Mini Ikon', widthLabel: '72px' },
]

export const SIDEBAR_INDICATORS = [
    { value: 'soft-fill', label: 'Sorotan Lembut', description: 'Blok transparan menyatu' },
    { value: 'left-accent', label: 'Garis Aksen Kiri', description: 'Garis vertikal tegas di tepi kiri' },
    { value: 'rounded-pill', label: 'Kapsul Membulat', description: 'Tombol menu berbentuk kapsul' },
    { value: 'solid-contrast', label: 'Blok Kontras', description: 'Menu aktif menyala solid mencolok' },
]

export const SIDEBAR_SURFACES = [
    { value: 'clean', label: 'Polos / Gradien', description: 'Permukaan mulus tanpa ornamen' },
    { value: 'tirta-motif', label: 'Gelombang Sungai', description: 'Motif gelombang sungai Kota Banjarmasin' },
    { value: 'subtle-grid', label: 'Kisi Halus', description: 'Pola titik geometris modern' },
    { value: 'glass', label: 'Kaca Buram', description: 'Efek translucent kaca elegan' },
]

export const QUICK_PRESETS = [
    {
        id: 'bakawan-teal',
        name: 'Bakawan Teal',
        subtitle: 'Standar Teal + Sidebar Netral',
        previewSidebar: '#f8fafc',
        previewPrimary: '#0d9488',
        config: {
            preset: 'bakawan-teal',
            primaryColor: 'teal',
            sidebarTheme: 'neutral',
            sidebarFrame: 'below-header',
            sidebarSize: 'normal',
            sidebarIndicator: 'soft-fill',
            sidebarSurface: 'clean',
            headerTheme: 'neutral',
            borderRadius: 'default',
            cardStyle: 'shadow',
            loginLayout: 'split-left',
            loginStyle: 'brand-wave',
        },
    },
    {
        id: 'perkim-biru',
        name: 'PERKIM Biru Resmi',
        subtitle: 'Biru Penuh + Gelombang Sungai',
        previewSidebar: '#1e40af',
        previewPrimary: '#2563eb',
        config: {
            preset: 'perkim-biru',
            primaryColor: 'blue',
            sidebarTheme: 'blue',
            sidebarFrame: 'full-height',
            sidebarSize: 'normal',
            sidebarIndicator: 'solid-contrast',
            sidebarSurface: 'tirta-motif',
            headerTheme: 'neutral',
            borderRadius: 'default',
            cardStyle: 'shadow',
            loginLayout: 'floating-wide',
            loginStyle: 'brand-wave',
        },
    },
    {
        id: 'eksekutif-navy',
        name: 'Eksekutif Navy',
        subtitle: 'Navy Full + Garis Aksen Kiri',
        previewSidebar: '#0f172a',
        previewPrimary: '#4338ca',
        config: {
            preset: 'eksekutif-navy',
            primaryColor: 'indigo',
            sidebarTheme: 'navy',
            sidebarFrame: 'full-height',
            sidebarSize: 'compact',
            sidebarIndicator: 'left-accent',
            sidebarSurface: 'clean',
            headerTheme: 'soft',
            borderRadius: 'sharp',
            cardStyle: 'shadow',
            loginLayout: 'centered-card',
            loginStyle: 'brand-polygon',
        },
    },
    {
        id: 'bakawan-mengambang',
        name: 'Bakawan Mengambang',
        subtitle: 'Sidebar Teal Melayang + Kaca',
        previewSidebar: '#115e59',
        previewPrimary: '#0d9488',
        config: {
            preset: 'bakawan-mengambang',
            primaryColor: 'teal',
            sidebarTheme: 'teal',
            sidebarFrame: 'floating',
            sidebarSize: 'normal',
            sidebarIndicator: 'rounded-pill',
            sidebarSurface: 'glass',
            headerTheme: 'colored',
            borderRadius: 'rounded',
            cardStyle: 'shadow',
            loginLayout: 'split-right',
            loginStyle: 'brand-wave',
        },
    },
]

export const LOGIN_LAYOUTS = [
    {
        value: 'split-left',
        label: 'Split Branding Kiri',
        shortLabel: 'Split Kiri',
        description: 'Panel info di kiri, form login di kanan',
    },
    {
        value: 'split-right',
        label: 'Split Form Kiri',
        shortLabel: 'Split Kanan',
        description: 'Form login di kiri, panel branding di kanan',
    },
    {
        value: 'centered-card',
        label: 'Kartu Terpusat',
        shortLabel: 'Kartu Tengah',
        description: 'Kartu form di tengah atas latar penuh',
    },
    {
        value: 'floating-wide',
        label: 'Kartu Ganda Mengambang',
        shortLabel: 'Kartu Ganda',
        description: 'Kartu lebar 2 kolom mengambang di tengah',
    },
    {
        value: 'minimal-clean',
        label: 'Minimalis Bersih',
        shortLabel: 'Minimalis',
        description: 'Form bersih fokus tinggi dengan garis aksen atas',
    },
]

export const LOGIN_THEMES = [
    { value: 'brand-wave', label: 'Gelombang Modern (Mengikuti Warna Utama)' },
    { value: 'brand-polygon', label: 'Geometris Dinamis (Mengikuti Warna Utama)' },
    { value: 'minimal', label: 'Gradien Bersih Minimalis' },
]

export const DEFAULT_APPEARANCE = {
    preset: 'kustom',
    primaryColor: 'blue',
    primaryCustomHex: '#2563eb',
    sidebarTheme: 'blue',
    sidebarCustomHex: '#1e40af',
    sidebarFrame: 'floating',
    sidebarSize: 'normal',
    sidebarIndicator: 'solid-contrast',
    sidebarSurface: 'tirta-motif',
    sidebarSearch: false,
    sidebarUserCard: true,
    sidebarCollapsibleGroups: false,
    sidebarShowBadges: true,
    headerTheme: 'neutral',
    borderRadius: 'default',
    cardStyle: 'shadow',
    loginLayout: 'split-left',
    loginStyle: 'brand-wave',
    loginShowFeatures: true,
    loginInstitution: 'DPRKP Kota Banjarmasin',
    showDemoBar: false,
}

export function normalizeHex(hex, fallback = '#2563eb') {
    if (typeof hex !== 'string') return fallback
    const clean = hex.trim()
    if (/^#[0-9a-fA-F]{6}$/.test(clean)) return clean.toLowerCase()
    if (/^#[0-9a-fA-F]{3}$/.test(clean)) {
        const [, r, g, b] = clean
        return `#${r}${r}${g}${g}${b}${b}`.toLowerCase()
    }
    return fallback
}

export function hexToRgbObject(hex) {
    const norm = normalizeHex(hex)
    return {
        r: parseInt(norm.slice(1, 3), 16),
        g: parseInt(norm.slice(3, 5), 16),
        b: parseInt(norm.slice(5, 7), 16),
    }
}

export function hexToRgbString(hex) {
    const { r, g, b } = hexToRgbObject(hex)
    return `${r}, ${g}, ${b}`
}

export function mixHex(hexA, hexB, weightB = 0.2) {
    const a = hexToRgbObject(hexA)
    const b = hexToRgbObject(hexB)
    const w = Math.max(0, Math.min(1, weightB))
    const r = Math.round(a.r * (1 - w) + b.r * w)
    const g = Math.round(a.g * (1 - w) + b.g * w)
    const bl = Math.round(a.b * (1 - w) + b.b * w)
    return `#${[r, g, bl].map(v => v.toString(16).padStart(2, '0')).join('')}`
}

export function isDarkColor(hex) {
    const { r, g, b } = hexToRgbObject(hex)
    const toLinear = c => {
        const s = c / 255
        return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4)
    }
    const luminance = 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b)
    return luminance < 0.45
}

export function resolvePrimaryPalette(settings) {
    if (settings.primaryColor === 'custom') {
        const primary = normalizeHex(settings.primaryCustomHex, '#0d9488')
        return {
            name: 'Kustom',
            value: 'custom',
            primary,
            hover: mixHex(primary, '#000000', 0.16),
            gradientFrom: mixHex(primary, '#000000', 0.08),
            gradientTo: mixHex(primary, '#ffffff', 0.18),
            rgb: hexToRgbString(primary),
        }
    }

    return colors.find(c => c.value === settings.primaryColor) || colors[0]
}

export function computeAppearanceMeta(settings) {
    const palette = resolvePrimaryPalette(settings)
    const isDocDark = typeof document !== 'undefined' && document.documentElement.classList.contains('dark')

    let sidebarFrom = null
    let sidebarTo = null
    let sidebarDark = isDocDark

    if (settings.sidebarTheme === 'neutral') {
        sidebarDark = isDocDark
    } else if (settings.sidebarTheme === 'brand') {
        sidebarFrom = mixHex(palette.primary, '#0f172a', 0.35)
        sidebarTo = palette.primary
        sidebarDark = isDarkColor(sidebarFrom)
    } else if (settings.sidebarTheme === 'custom') {
        const base = normalizeHex(settings.sidebarCustomHex, '#1e40af')
        sidebarFrom = base
        sidebarTo = mixHex(base, isDarkColor(base) ? '#ffffff' : '#000000', 0.12)
        sidebarDark = isDarkColor(base)
    } else {
        const found = SIDEBAR_THEMES.find(s => s.value === settings.sidebarTheme)
        if (found && found.bgFrom) {
            sidebarFrom = found.bgFrom
            sidebarTo = found.bgTo
            sidebarDark = true
        }
    }

    let headerColoredHex = null
    let headerDark = isDocDark
    if (settings.headerTheme === 'colored') {
        headerColoredHex = sidebarFrom || palette.primary
        headerDark = isDarkColor(headerColoredHex)
    }

    return {
        palette,
        sidebarFrom,
        sidebarTo,
        isSidebarDark: sidebarDark,
        headerColoredHex,
        isHeaderDark: headerDark,
    }
}

export function loadAppearance() {
    if (typeof window === 'undefined') return { ...DEFAULT_APPEARANCE }

    try {
        const raw = localStorage.getItem(STORAGE_KEY)
        if (raw) {
            const parsed = JSON.parse(raw)
            const merged = { ...DEFAULT_APPEARANCE, ...parsed }
            if (merged.loginInstitution === 'Dinas PERKIM Kota Banjarmasin') {
                merged.loginInstitution = 'DPRKP Kota Banjarmasin'
            }
            return merged
        }

        // Migrasi dari kunci lama theme-color bila ada
        const legacyColor = localStorage.getItem('theme-color')
        if (legacyColor && colors.some(c => c.value === legacyColor)) {
            return { ...DEFAULT_APPEARANCE, primaryColor: legacyColor }
        }
    } catch {
        // abaikan error parse localStorage
    }

    return { ...DEFAULT_APPEARANCE }
}

export function saveAppearance(settings) {
    if (typeof window === 'undefined') return
    localStorage.setItem(STORAGE_KEY, JSON.stringify(settings))
    if (settings.primaryColor) {
        localStorage.setItem('theme-color', settings.primaryColor)
    }
}

const SIDEBAR_STYLE_PROPS = [
    '--sidebar-bg',
    '--sidebar-bg-image',
    '--sidebar-border',
    '--sidebar-text',
    '--sidebar-text-muted',
    '--sidebar-hover-bg',
    '--sidebar-active-bg',
    '--sidebar-active-text',
    '--sidebar-active-border',
    '--sidebar-solid-bg',
    '--sidebar-solid-text',
    '--sidebar-section-label',
    '--sidebar-badge-bg',
    '--sidebar-badge-text',
    '--sidebar-child-border',
]

const HEADER_STYLE_PROPS = [
    '--header-bg',
    '--header-border',
    '--header-text',
    '--header-text-muted',
    '--header-btn-hover',
    '--header-input-bg',
    '--header-input-border',
    '--header-input-text',
    '--header-input-placeholder',
]

export function applyAppearance(inputSettings = null) {
    if (typeof document === 'undefined') return computeAppearanceMeta(DEFAULT_APPEARANCE)

    const settings = inputSettings ? { ...DEFAULT_APPEARANCE, ...inputSettings } : loadAppearance()
    const root = document.documentElement
    const meta = computeAppearanceMeta(settings)
    const { palette } = meta

    // 1. Primary Color CSS Vars
    root.style.setProperty('--primary-gradient-from', palette.gradientFrom)
    root.style.setProperty('--primary-gradient-to', palette.gradientTo)
    root.style.setProperty('--primary-color', palette.primary)
    root.style.setProperty('--primary-hover', palette.hover)
    root.style.setProperty('--primary-color-rgb', palette.rgb)

    // 2. Sidebar Theme, Frame, Size, Indicator & Surface
    root.dataset.sidebarTheme = settings.sidebarTheme || 'neutral'
    root.dataset.sidebarFrame = settings.sidebarFrame || 'below-header'
    root.dataset.sidebarSize = settings.sidebarSize || 'normal'
    root.dataset.sidebarIndicator = settings.sidebarIndicator || 'soft-fill'
    root.dataset.sidebarSurface = settings.sidebarSurface || 'clean'
    if (settings.sidebarTheme === 'neutral') {
        SIDEBAR_STYLE_PROPS.forEach(p => root.style.removeProperty(p))
    } else if (meta.sidebarFrom) {
        const darkText = !meta.isSidebarDark
        root.style.setProperty('--sidebar-bg', meta.sidebarFrom)
        root.style.setProperty('--sidebar-bg-image', `linear-gradient(180deg, ${meta.sidebarFrom} 0%, ${meta.sidebarTo || meta.sidebarFrom} 100%)`)
        root.style.setProperty('--sidebar-border', darkText ? 'rgba(15, 23, 42, 0.12)' : 'rgba(255, 255, 255, 0.14)')
        root.style.setProperty('--sidebar-text', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--sidebar-text-muted', darkText ? 'rgba(15, 23, 42, 0.72)' : 'rgba(255, 255, 255, 0.78)')
        root.style.setProperty('--sidebar-hover-bg', darkText ? 'rgba(15, 23, 42, 0.08)' : 'rgba(255, 255, 255, 0.12)')
        root.style.setProperty('--sidebar-active-bg', darkText ? 'rgba(15, 23, 42, 0.14)' : 'rgba(255, 255, 255, 0.22)')
        root.style.setProperty('--sidebar-active-text', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--sidebar-active-border', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--sidebar-solid-bg', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--sidebar-solid-text', darkText ? '#ffffff' : meta.sidebarFrom)
        root.style.setProperty('--sidebar-section-label', darkText ? 'rgba(15, 23, 42, 0.58)' : 'rgba(255, 255, 255, 0.6)')
        root.style.setProperty('--sidebar-badge-bg', darkText ? 'rgba(15, 23, 42, 0.14)' : 'rgba(255, 255, 255, 0.24)')
        root.style.setProperty('--sidebar-badge-text', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--sidebar-child-border', darkText ? 'rgba(15, 23, 42, 0.16)' : 'rgba(255, 255, 255, 0.22)')
    }

    // 3. Header / Topbar Theme
    root.dataset.headerTheme = settings.headerTheme || 'neutral'
    if (settings.headerTheme === 'colored' && meta.headerColoredHex) {
        const darkText = !meta.isHeaderDark
        root.style.setProperty('--header-bg', meta.headerColoredHex)
        root.style.setProperty('--header-border', darkText ? 'rgba(15, 23, 42, 0.12)' : 'rgba(255, 255, 255, 0.16)')
        root.style.setProperty('--header-text', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--header-text-muted', darkText ? 'rgba(15, 23, 42, 0.72)' : 'rgba(255, 255, 255, 0.8)')
        root.style.setProperty('--header-btn-hover', darkText ? 'rgba(15, 23, 42, 0.08)' : 'rgba(255, 255, 255, 0.14)')
        root.style.setProperty('--header-input-bg', darkText ? 'rgba(15, 23, 42, 0.06)' : 'rgba(255, 255, 255, 0.14)')
        root.style.setProperty('--header-input-border', darkText ? 'rgba(15, 23, 42, 0.18)' : 'rgba(255, 255, 255, 0.24)')
        root.style.setProperty('--header-input-text', darkText ? '#0f172a' : '#ffffff')
        root.style.setProperty('--header-input-placeholder', darkText ? 'rgba(15, 23, 42, 0.55)' : 'rgba(255, 255, 255, 0.72)')
    } else {
        HEADER_STYLE_PROPS.forEach(p => root.style.removeProperty(p))
    }

    // 4. Border Radius, Card Style & Login Layout
    root.dataset.radius = settings.borderRadius || 'default'
    root.dataset.cardStyle = settings.cardStyle || 'shadow'
    root.dataset.loginLayout = settings.loginLayout || 'split-left'

    window.dispatchEvent(new CustomEvent('appearanceChanged', { detail: { settings, meta } }))
    return meta
}

export function applyThemeColor(color) {
    const current = loadAppearance()
    const updated = { ...current, primaryColor: color, preset: 'kustom' }
    saveAppearance(updated)
    return applyAppearance(updated)
}

export function resetAppearance() {
    const fresh = { ...DEFAULT_APPEARANCE }
    saveAppearance(fresh)
    applyAppearance(fresh)
    return fresh
}

function addThemeTransitions() {
    const root = document.documentElement
    root.style.setProperty('--theme-transition', 'background-color 0.2s ease, border-color 0.2s ease, color 0.15s ease')
}

export function initializeTheme() {
    addThemeTransitions()
    const current = loadAppearance()
    applyAppearance(current)
}
