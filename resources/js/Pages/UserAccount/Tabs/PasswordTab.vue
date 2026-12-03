<script setup>
import { useForm } from '@inertiajs/vue3'
import FormInput from '@js/Components/Forms/FormInput.vue'
import Alert from '@js/Components/Notifications/Alert.vue'

const props = defineProps({
    passwordEnabled: { type: Boolean, default: false },
})

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const submit = () => form.put('/user/password', { preserveScroll: true, onSuccess: () => form.reset() })
</script>

<template>
    <div class="max-w-md">
        <h2 class="text-base font-medium text-(--color-text)">Kata Sandi</h2>
        <p class="mt-1 text-sm text-(--color-text-muted)">
            Perbarui kata sandi Anda untuk menjaga keamanan akun
        </p>

        <Alert v-if="!passwordEnabled" type="info" class="mt-4">
            Perubahan kata sandi dinonaktifkan oleh administrator.
        </Alert>

        <form class="mt-4 space-y-4" @submit.prevent="submit">
            <FormInput
                v-model="form.current_password"
                label="Kata Sandi Saat Ini"
                type="password"
                autocomplete="current-password"
                :error="form.errors.current_password"
                required />
            <FormInput
                v-model="form.password"
                label="Kata Sandi Baru"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password"
                required />
            <FormInput
                v-model="form.password_confirmation"
                label="Konfirmasi Kata Sandi Baru"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password_confirmation"
                required />

            <div class="pt-2">
                <button type="submit" class="btn btn-primary btn-sm" :disabled="form.processing || !passwordEnabled">
                    {{ form.processing ? 'Memperbarui...' : 'Perbarui Kata Sandi' }}
                </button>
            </div>
        </form>
    </div>
</template>
