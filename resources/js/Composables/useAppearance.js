import { computed, onMounted, onUnmounted, ref } from 'vue'
import {
    applyAppearance,
    computeAppearanceMeta,
    DEFAULT_APPEARANCE,
    loadAppearance,
    QUICK_PRESETS,
    resetAppearance as resetStoredAppearance,
    saveAppearance,
} from '@js/utils/themeInit'

const state = ref(loadAppearance())
const metaState = ref(computeAppearanceMeta(state.value))

const syncFromStorage = () => {
    state.value = loadAppearance()
    metaState.value = computeAppearanceMeta(state.value)
}

if (typeof window !== 'undefined') {
    window.addEventListener('appearanceChanged', event => {
        if (event?.detail?.settings) {
            state.value = { ...DEFAULT_APPEARANCE, ...event.detail.settings }
        }
        if (event?.detail?.meta) {
            metaState.value = event.detail.meta
        }
    })
}

export function useAppearance() {
    const refreshMeta = () => {
        metaState.value = computeAppearanceMeta(state.value)
    }

    let darkObserver = null

    onMounted(() => {
        refreshMeta()
        darkObserver = new MutationObserver(mutations => {
            if (mutations.some(m => m.attributeName === 'class')) {
                refreshMeta()
            }
        })
        darkObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
        window.addEventListener('storage', syncFromStorage)
    })

    onUnmounted(() => {
        darkObserver?.disconnect()
        window.removeEventListener('storage', syncFromStorage)
    })

    const updateAppearance = partial => {
        const next = { ...state.value, ...partial }
        if (!('preset' in partial)) {
            next.preset = 'kustom'
        }
        state.value = next
        saveAppearance(next)
        metaState.value = applyAppearance(next)
    }

    const applyPreset = presetId => {
        const found = QUICK_PRESETS.find(p => p.id === presetId)
        if (!found) return
        const next = { ...state.value, ...found.config, preset: found.id }
        state.value = next
        saveAppearance(next)
        metaState.value = applyAppearance(next)
    }

    const resetAppearance = () => {
        const fresh = resetStoredAppearance()
        state.value = fresh
        metaState.value = computeAppearanceMeta(fresh)
    }

    return {
        appearance: state,
        appearanceMeta: metaState,
        primaryHex: computed(() => metaState.value?.palette?.primary || '#2563eb'),
        primaryHoverHex: computed(() => metaState.value?.palette?.hover || '#1d4ed8'),
        primaryGradientFrom: computed(() => metaState.value?.palette?.gradientFrom || '#2563eb'),
        primaryGradientTo: computed(() => metaState.value?.palette?.gradientTo || '#3b82f6'),
        isSidebarDark: computed(() => Boolean(metaState.value?.isSidebarDark)),
        isHeaderDark: computed(() => Boolean(metaState.value?.isHeaderDark)),
        institutionName: computed(() => {
            const val = state.value?.loginInstitution?.trim()
            if (!val || val === 'Dinas PERKIM Kota Banjarmasin') return 'DPRKP Kota Banjarmasin'
            return val
        }),
        updateAppearance,
        applyPreset,
        resetAppearance,
    }
}
