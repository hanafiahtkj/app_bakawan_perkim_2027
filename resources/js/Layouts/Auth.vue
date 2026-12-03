<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import Logo from '@js/Components/Common/Logo.vue'
import AuthBackground from '@js/Components/Auth/AuthBackground.vue'
import AuthBrandingContent from '@js/Components/Auth/AuthBrandingContent.vue'
import FlashMessage from '@js/Components/Notifications/FlashMessage.vue'
import { useAppearance } from '@js/Composables/useAppearance'

const page = usePage()
const personalisation = page.props.personalisation || {}

const { appearance, primaryGradientFrom, primaryGradientTo, institutionName } = useAppearance()

const appName = computed(
    () =>
        personalisation.app_name ??
        page.props.settings?.appName ??
        'BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni'
)

const showBrandingPanel = computed(() => page.props.settings?.authBrandingPanel !== false)

const activeLayout = computed(() => {
    const candidate = appearance.value?.loginLayout || 'split-left'
    if (!showBrandingPanel.value && (candidate === 'split-left' || candidate === 'split-right')) {
        return 'minimal-clean'
    }
    return candidate
})

const currentYear = new Date().getFullYear()
</script>

<template>
    <div class="relative min-h-screen">
        <FlashMessage />

        <!-- 1 & 2. Split Kiri / Split Kanan -->
        <div
            v-if="activeLayout === 'split-left' || activeLayout === 'split-right'"
            class="flex min-h-screen bg-(--color-bg) [--auth-card-bg:var(--color-bg)]">
            <aside
                v-if="showBrandingPanel"
                class="relative hidden shrink-0 flex-col md:flex md:w-[420px] lg:w-[480px]"
                :class="activeLayout === 'split-right' ? 'md:order-2' : 'md:order-1'"
                aria-hidden="true">
                <AuthBackground />
                <AuthBrandingContent
                    variant="full"
                    :show-features="appearance.loginShowFeatures"
                    :institution="institutionName" />
            </aside>

            <div
                class="flex flex-1 flex-col"
                :class="activeLayout === 'split-right' ? 'md:order-1' : 'md:order-2'">
                <main class="flex flex-1 flex-col items-center justify-center px-4 py-8 sm:px-6">
                    <Logo class="mb-7" :class="showBrandingPanel ? 'md:hidden' : ''" />
                    <div class="w-full max-w-sm">
                        <slot />
                    </div>
                </main>

                <footer class="px-6 py-3">
                    <p class="text-center text-xs text-(--color-text-muted)">
                        © {{ currentYear }} {{ appName }} · {{ institutionName }} ·
                        <Link :href="route('terms')" class="hover:text-(--color-text)">
                            Ketentuan Layanan
                        </Link>
                    </p>
                </footer>
            </div>
        </div>

        <!-- 3. Kartu Terpusat di Atas Latar Penuh -->
        <div
            v-else-if="activeLayout === 'centered-card'"
            class="relative flex min-h-screen flex-col justify-between overflow-x-hidden">
            <AuthBackground />

            <main class="relative z-10 flex flex-1 flex-col items-center justify-center px-4 py-10">
                <div
                    class="w-full max-w-md border border-(--card-border) bg-(--color-surface) p-6 [--auth-card-bg:var(--color-surface)] sm:p-8"
                    :class="appearance.cardStyle === 'flat' ? 'shadow-none' : 'shadow-2xl'"
                    :style="{ borderRadius: 'var(--card-radius, 12px)' }">
                    <div
                        class="mb-5 flex items-center justify-between gap-3 border-b border-(--card-border) pb-4">
                        <Logo />
                        <span
                            class="hidden rounded-full bg-(--color-surface-muted) px-2.5 py-1 text-[11px] font-medium text-(--color-text-muted) sm:inline-flex">
                            {{ institutionName }}
                        </span>
                    </div>

                    <slot />
                </div>
            </main>

            <footer class="relative z-10 px-6 py-4">
                <p class="text-center text-xs text-white/85 drop-shadow-xs">
                    © {{ currentYear }} {{ appName }} · {{ institutionName }} ·
                    <Link
                        :href="route('terms')"
                        class="underline-offset-2 hover:text-white hover:underline">
                        Ketentuan Layanan
                    </Link>
                </p>
            </footer>
        </div>

        <!-- 4. Kartu Ganda Mengambang (Wide Two-Column Floating Card) -->
        <div
            v-else-if="activeLayout === 'floating-wide'"
            class="relative flex min-h-screen flex-col justify-between overflow-x-hidden">
            <AuthBackground />
            <div
                class="pointer-events-none absolute inset-0 bg-slate-950/20 backdrop-blur-[1px]"
                aria-hidden="true" />

            <main class="relative z-10 flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
                <div
                    class="grid w-full max-w-4xl overflow-hidden border border-(--card-border) bg-(--color-surface) [--auth-card-bg:var(--color-surface)] md:grid-cols-12"
                    :class="appearance.cardStyle === 'flat' ? 'shadow-none' : 'shadow-2xl'"
                    :style="{ borderRadius: 'var(--card-radius, 12px)' }">
                    <aside
                        v-if="showBrandingPanel"
                        class="relative hidden flex-col overflow-hidden md:col-span-5 md:flex"
                        aria-hidden="true">
                        <AuthBackground />
                        <AuthBrandingContent
                            variant="compact"
                            :show-features="appearance.loginShowFeatures"
                            :institution="institutionName" />
                    </aside>

                    <div
                        class="flex flex-col justify-center p-6 sm:p-8 lg:p-10"
                        :class="showBrandingPanel ? 'md:col-span-7' : 'md:col-span-12'">
                        <Logo class="mb-6 md:hidden" />
                        <div class="mx-auto w-full max-w-sm">
                            <slot />
                        </div>
                    </div>
                </div>
            </main>

            <footer class="relative z-10 px-6 py-4">
                <p class="text-center text-xs text-white/85 drop-shadow-xs">
                    © {{ currentYear }} {{ appName }} · {{ institutionName }} ·
                    <Link
                        :href="route('terms')"
                        class="underline-offset-2 hover:text-white hover:underline">
                        Ketentuan Layanan
                    </Link>
                </p>
            </footer>
        </div>

        <!-- 5. Minimalis Bersih -->
        <div
            v-else
            class="flex min-h-screen flex-col justify-between bg-(--color-bg) [--auth-card-bg:var(--color-surface)]">
            <div
                class="h-1.5 w-full shrink-0"
                :style="{
                    background: `linear-gradient(90deg, ${primaryGradientFrom}, ${primaryGradientTo})`,
                }" />

            <main class="flex flex-1 flex-col items-center justify-center px-4 py-10">
                <Logo class="mb-6" />

                <div
                    class="w-full max-w-md border border-(--card-border) bg-(--color-surface) p-6 sm:p-8"
                    :class="appearance.cardStyle === 'flat' ? 'shadow-none' : 'shadow-sm'"
                    :style="{ borderRadius: 'var(--card-radius, 8px)' }">
                    <slot />
                </div>
            </main>

            <footer class="px-6 py-4">
                <p class="text-center text-xs text-(--color-text-muted)">
                    © {{ currentYear }} {{ appName }} · {{ institutionName }} ·
                    <Link :href="route('terms')" class="hover:text-(--color-text)">
                        Ketentuan Layanan
                    </Link>
                </p>
            </footer>
        </div>
    </div>
</template>
