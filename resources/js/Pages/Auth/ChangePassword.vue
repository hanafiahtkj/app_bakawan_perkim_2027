<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import Auth from '@js/Layouts/Auth.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'

defineOptions({
    layout: Auth,
})

defineProps({
    user: Object,
})

const form = useForm({
    password: '',
    password_confirmation: '',
})

const submit = () => {
    form.post(route('user.password.change.update'), {
        preserveScroll: true,
    })
}

const logout = () => {
    router.post(route('logout'))
}
</script>

<template>
    <Head title="Ganti Kata Sandi" />

    <div class="w-full" role="main">
        <header>
            <h1 class="text-2xl font-bold text-(--color-text)">Perbarui Kata Sandi</h1>
            <p class="mt-1 text-sm text-(--color-text-muted)">
                Demi keamanan akun BAKAWAN RTLH, silakan ganti kata sandi Anda terlebih dahulu.
            </p>
        </header>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <ul
                class="rounded-lg border border-(--color-border) bg-(--color-surface-muted) px-4 py-3 text-xs leading-relaxed text-(--color-text-muted)"
                aria-label="Ketentuan kata sandi">
                <li>Minimal 8 karakter</li>
                <li>Mengandung huruf besar &amp; huruf kecil, angka, dan simbol</li>
            </ul>

            <FormInput
                id="password"
                v-model="form.password"
                label="Kata Sandi Baru"
                type="password"
                required
                autocomplete="new-password"
                :error="form.errors.password" />

            <FormInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Konfirmasi Kata Sandi Baru"
                type="password"
                required
                autocomplete="new-password"
                :error="form.errors.password_confirmation" />

            <button
                type="submit"
                class="btn btn-primary w-full"
                :disabled="form.processing"
                :aria-busy="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Kata Sandi' }}
            </button>

            <button
                type="button"
                class="btn btn-secondary w-full text-xs"
                @click="logout">
                Keluar / Ganti Akun
            </button>
        </form>
    </div>
</template>
