<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

const logoUrl = computed(() => {
    const path = page.props.personalisation?.app_logo
    return path ? (path.startsWith('/storage/') ? path : `/storage/${path}`) : null
})

const darkLogoUrl = computed(() => {
    const path = page.props.personalisation?.app_logo_dark
    return path ? (path.startsWith('/storage/') ? path : `/storage/${path}`) : null
})

const fullAppName = computed(
    () =>
        page.props.personalisation?.app_name ??
        page.props.settings?.appName ??
        'BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni'
)

const shortAppName = computed(() => fullAppName.value.split(/\s+[-—]\s+/)[0]?.trim() || 'BAKAWAN RTLH')

const props = defineProps({
    size: {
        type: String,
        default: null,
    },
    maxSize: {
        type: String,
        default: '8rem',
    },
    lightText: {
        type: Boolean,
        default: false,
    },
    compact: {
        type: Boolean,
        default: false,
    },
})

const hasError = ref(false)
const hasDarkError = ref(false)
const legacyLogoError = ref(false)
const isDark = ref(false)
let observer = null

const logoStyles = computed(() => ({
    width: props.size || 'auto',
    height: 'auto',
    maxWidth: props.maxSize,
    maxHeight: props.maxSize,
}))

const uploadedLogo = computed(() => {
    if ((isDark.value || props.lightText) && darkLogoUrl.value && !hasDarkError.value) return darkLogoUrl.value
    if (logoUrl.value && !hasError.value) return logoUrl.value
    return null
})

const legacyLogoSrc = computed(() =>
    isDark.value || props.lightText ? '/images/bakawan-logo-dark.png' : '/images/bakawan-logo-light.png'
)

function handleError() {
    if (isDark.value && darkLogoUrl.value) hasDarkError.value = true
    else hasError.value = true
}

function handleLegacyError() {
    legacyLogoError.value = true
}

function checkDarkMode() {
    isDark.value = document.documentElement.classList.contains('dark')
}

onMounted(() => {
    checkDarkMode()
    observer = new MutationObserver(checkDarkMode)
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
})

onUnmounted(() => {
    observer?.disconnect()
})
</script>

<template>
    <figure class="m-0 flex items-center gap-2.5 p-0" :title="fullAppName">
        <img
            v-if="uploadedLogo"
            :src="uploadedLogo"
            :alt="fullAppName"
            :style="logoStyles"
            class="object-contain"
            @error="handleError" />

        <div v-else class="flex items-center gap-2.5 select-none">
            <img
                v-if="!legacyLogoError"
                :src="legacyLogoSrc"
                :alt="fullAppName"
                class="h-9 w-9 shrink-0 rounded-lg object-contain sm:h-10 sm:w-10"
                :class="!(isDark || lightText) ? 'bg-white p-0.5 shadow-xs ring-1 ring-blue-100' : ''"
                @error="handleLegacyError" />
            <div
                v-else
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white shadow-sm"
                :class="lightText ? 'border border-white/25' : ''"
                style="background: linear-gradient(135deg, var(--primary-gradient-from), var(--primary-gradient-to))">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-2.5 3.6-5.5 6.8-5.5 10.2a5.5 5.5 0 0011 0C17.5 9.8 14.5 6.6 12 3z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 14a2.5 2.5 0 005 0" />
                </svg>
            </div>
            <div v-if="!compact" class="min-w-0 leading-tight">
                <span
                    class="block truncate text-sm font-bold tracking-tight sm:text-base"
                    :class="lightText ? 'text-white' : 'text-(--color-text)'">
                    {{ shortAppName }}
                </span>
            </div>
        </div>
    </figure>
</template>
