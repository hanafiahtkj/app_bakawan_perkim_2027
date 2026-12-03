<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Head, Link, usePage, useForm } from '@inertiajs/vue3'
import Modal from '@js/Components/Notifications/Modal.vue'
import Socialite from '@js/Components/Auth/Socialite.vue'
import Alert from '@js/Components/Notifications/Alert.vue'
import FlashMessage from '@js/Components/Notifications/FlashMessage.vue'
import { useAppearance } from '@js/Composables/useAppearance'
import {
    ArrowLeftIcon,
    ShieldCheckIcon,
    UserIcon,
    LockClosedIcon,
    EyeIcon,
    EyeSlashIcon,
    ArrowRightEndOnRectangleIcon,
} from '@heroicons/vue/24/outline'

const { institutionName } = useAppearance()

const props = defineProps({
    status: {
        type: String,
        default: null,
    },
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    canRegister: {
        type: Boolean,
        default: false,
    },
    providersConfig: {
        type: Object,
        required: false,
    },
    demo: {
        type: Object,
        default: () => ({
            enabled: false,
            username: '',
            password: '',
        }),
    },
})

const page = usePage()
const { settings: { passwordlessLogin = false } = {} } = page.props

const fullAppName = computed(
    () =>
        page.props.personalisation?.app_name ??
        page.props.settings?.appName ??
        'BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni'
)

const brandTitle = computed(() => fullAppName.value.split(/\s+[-—]\s+/)[0]?.trim() || 'BAKAWAN RTLH')

const brandSubtitle = computed(() => {
    const parts = fullAppName.value.split(/\s+[-—]\s+/)
    return parts.slice(1).join(' - ').trim() || 'Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni'
})

const logoError = ref(false)
const logoSrc = computed(() => {
    const rawPath = page.props.personalisation?.app_logo_dark || page.props.personalisation?.app_logo
    if (rawPath && !logoError.value) {
        return rawPath.startsWith('/storage/') || rawPath.startsWith('/') ? rawPath : `/storage/${rawPath}`
    }
    return '/images/bakawan-logo-dark.png'
})

const showPassword = ref(false)

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

onMounted(() => {
    if (props.demo.enabled) {
        form.email = props.demo.username
        form.password = props.demo.password
    }
})

watch(
    () => props.demo,
    newDemo => {
        if (newDemo && newDemo.enabled) {
            form.email = newDemo.username
            form.password = newDemo.password
        }
    },
    { deep: true }
)

const smLogin = (() => {
    const providersConfig = props.providersConfig
    if (!providersConfig?.providers || providersConfig.providers.length === 0) {
        return false
    }
    return true
})()

const showMagicLinkModal = ref(false)
const magicLinkForm = useForm({
    email: '',
})

const submit = () => {
    form.post(route('login'))
}

const sendMagicLink = () => {
    magicLinkForm.post(route('magic.login'), {
        onFinish: () => {
            if (!magicLinkForm.hasErrors) {
                showMagicLinkModal.value = false
            }
        },
    })
}
</script>

<template>
    <Head title="Masuk" />

    <div
        class="relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-gradient-to-br from-[#091428] via-[#0e2040] to-[#0a162b] px-3 pt-16 pb-8 sm:px-4 sm:py-10">
        <FlashMessage />

        <!-- Ambient Radial Glows -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-32 -left-24 h-80 w-80 rounded-full bg-blue-500/15 blur-3xl sm:h-[28rem] sm:w-[28rem]" />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -right-24 -bottom-32 h-80 w-80 rounded-full bg-sky-400/10 blur-3xl sm:h-[26rem] sm:w-[26rem]" />

        <!-- Tombol Kembali ke Beranda -->
        <Link
            :href="route('home')"
            class="fixed top-3.5 left-3.5 z-20 inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-medium text-white/90 backdrop-blur-md transition hover:bg-white/20 hover:text-white sm:top-5 sm:left-6">
            <ArrowLeftIcon class="h-3.5 w-3.5" />
            Kembali ke Beranda
        </Link>

        <!-- Kartu Login Terpusat -->
        <main
            class="relative z-10 w-full max-w-[390px] overflow-hidden rounded-2xl border border-white/15 bg-white shadow-2xl shadow-black/40 dark:bg-slate-900">
            <!-- Header Kartu -->
            <header class="bg-gradient-to-b from-[#0f254a] to-[#163466] px-6 py-6 text-center sm:py-7">
                <Link :href="route('home')" class="inline-block focus:outline-none">
                    <img
                        v-if="!logoError"
                        :src="logoSrc"
                        :alt="fullAppName"
                        class="mx-auto h-14 w-14 object-contain drop-shadow-sm"
                        @error="logoError = true" />
                    <div
                        v-else
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-white/20 bg-blue-700/60 text-white shadow-sm">
                        <ShieldCheckIcon class="h-7 w-7" />
                    </div>
                </Link>

                <h1 class="mt-3 text-xl font-extrabold tracking-tight text-white">
                    {{ brandTitle }}
                </h1>
                <p class="mx-auto mt-1 max-w-[300px] text-xs leading-snug text-blue-100/80">
                    {{ brandSubtitle }}
                </p>

                <span
                    class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-amber-400/30 bg-amber-500/15 px-3 py-1 text-[11px] font-semibold text-amber-300">
                    <ShieldCheckIcon class="h-3.5 w-3.5" />
                    Panel Masuk Petugas
                </span>
            </header>

            <!-- Body Form -->
            <div class="px-6 py-6 sm:px-7">
                <Alert v-if="status" type="info" class="mb-4">
                    {{ status }}
                </Alert>

                <form class="space-y-4" @submit.prevent="submit">
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Username atau Email
                            <span class="text-red-500">*</span>
                        </label>
                        <div class="group relative">
                            <UserIcon
                                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-blue-600" />
                            <input
                                id="email"
                                v-model="form.email"
                                name="email"
                                type="text"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan username atau email Anda"
                                class="min-h-[46px] w-full rounded-xl border bg-slate-50/80 py-2.5 pr-3.5 pl-10 text-base text-slate-900 placeholder-slate-400 transition outline-none focus:bg-white focus:ring-2 focus:ring-blue-600/20 dark:bg-slate-800/80 dark:text-white dark:placeholder-slate-400 dark:focus:bg-slate-800 sm:text-sm"
                                :class="
                                    form.errors.email
                                        ? 'border-red-400 focus:border-red-500'
                                        : 'border-slate-200 focus:border-blue-600 dark:border-slate-700'
                                " />
                        </div>
                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-600 dark:text-red-400">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="password"
                            class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Kata Sandi
                            <span class="text-red-500">*</span>
                        </label>
                        <div class="group relative">
                            <LockClosedIcon
                                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-blue-600" />
                            <input
                                id="password"
                                v-model="form.password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi Anda"
                                class="min-h-[46px] w-full rounded-xl border bg-slate-50/80 py-2.5 pr-11 pl-10 text-base text-slate-900 placeholder-slate-400 transition outline-none focus:bg-white focus:ring-2 focus:ring-blue-600/20 dark:bg-slate-800/80 dark:text-white dark:placeholder-slate-400 dark:focus:bg-slate-800 sm:text-sm"
                                :class="
                                    form.errors.password
                                        ? 'border-red-400 focus:border-red-500'
                                        : 'border-slate-200 focus:border-blue-600 dark:border-slate-700'
                                " />
                            <button
                                type="button"
                                class="absolute top-1/2 right-2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-200/70 hover:text-slate-600 dark:hover:bg-slate-700 dark:hover:text-slate-200"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                @click="showPassword = !showPassword">
                                <EyeSlashIcon v-if="showPassword" class="h-4 w-4" />
                                <EyeIcon v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-xs text-red-600 dark:text-red-400">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <label
                            for="remember-me"
                            class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600 select-none dark:text-slate-300">
                            <input
                                id="remember-me"
                                v-model="form.remember"
                                name="remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600/30" />
                            Ingat saya di perangkat ini
                        </label>
                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-xs font-medium text-blue-700 hover:underline dark:text-blue-400">
                            Lupa sandi?
                        </Link>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        :aria-busy="form.processing"
                        class="mt-1 inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-[#12284e] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-900 focus:ring-2 focus:ring-blue-600/30 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60">
                        <ArrowRightEndOnRectangleIcon class="h-4 w-4" />
                        {{ form.processing ? 'Sedang masuk...' : 'Masuk ke Akun' }}
                    </button>
                </form>

                <template v-if="smLogin || passwordlessLogin">
                    <div role="separator" class="relative my-5 flex items-center justify-center">
                        <hr class="w-full border-t border-slate-200 dark:border-slate-700" />
                        <span
                            class="absolute bg-white px-3 text-[11px] text-slate-400 dark:bg-slate-900 dark:text-slate-500">
                            atau masuk dengan
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <Socialite v-if="smLogin" :providers-config="providersConfig" />

                        <button
                            v-if="passwordlessLogin"
                            type="button"
                            class="inline-flex min-h-[42px] w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            @click="showMagicLinkModal = true">
                            Tautan Masuk Tanpa Sandi
                        </button>
                    </div>
                </template>
            </div>

            <!-- Footer Kartu -->
            <footer
                class="border-t border-slate-100 bg-slate-50/70 px-6 py-4 text-center dark:border-slate-800 dark:bg-slate-900/90">
                <div class="flex items-center justify-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <Link :href="route('public.panduan')" class="transition hover:text-blue-700 dark:hover:text-blue-400">
                        Panduan
                    </Link>
                    <span>·</span>
                    <Link
                        :href="route('public.syarat-ketentuan.alias')"
                        class="transition hover:text-blue-700 dark:hover:text-blue-400">
                        Syarat &amp; Ketentuan
                    </Link>
                </div>
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                    Pemerintah Kota Banjarmasin • {{ institutionName }}
                </p>
            </footer>
        </main>
    </div>

    <Modal
        v-if="passwordlessLogin"
        :show="showMagicLinkModal"
        size="sm"
        aria-labelledby="modal-title"
        @close="showMagicLinkModal = false">
        <template #title>
            <h2 id="modal-title">Masuk dengan Tautan Email</h2>
        </template>

        <template #default>
            <form class="space-y-4" @submit.prevent="sendMagicLink">
                <p class="text-sm text-(--color-text-muted)">
                    Masukkan alamat email Anda untuk menerima tautan masuk instan.
                </p>
                <div class="group relative">
                    <label
                        for="magic-link-email"
                        class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                        Alamat Email
                    </label>
                    <input
                        id="magic-link-email"
                        v-model="magicLinkForm.email"
                        name="magic-link-email"
                        type="email"
                        required
                        autocomplete="email"
                        class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-900 outline-none focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                    <p v-if="magicLinkForm.errors.email" class="mt-1 text-xs text-red-600 dark:text-red-400">
                        {{ magicLinkForm.errors.email }}
                    </p>
                </div>
            </form>
        </template>

        <template #footer>
            <div class="flex justify-end gap-3">
                <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    @click="showMagicLinkModal = false">
                    Batal
                </button>
                <button
                    :disabled="magicLinkForm.processing"
                    type="button"
                    class="btn btn-primary btn-sm"
                    :aria-busy="magicLinkForm.processing"
                    @click="sendMagicLink">
                    {{ magicLinkForm.processing ? 'Mengirim...' : 'Kirim Tautan' }}
                </button>
            </div>
        </template>
    </Modal>
</template>
