<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import Default from '@js/Layouts/Default.vue'
import Switch from '@js/Components/Forms/Switch.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'

defineOptions({
    layout: Default,
})

const props = defineProps({
    systemSettings: { type: Object, required: true, default: () => ({}) },
    twoFactorEnabled: { type: Boolean, default: false },
})

const form = useForm({
    password_expiry: Boolean(props.systemSettings?.password_expiry ?? false),
    passwordless_login: Boolean(props.systemSettings?.passwordless_login ?? true),
    two_factor_authentication: Boolean(props.systemSettings?.two_factor_authentication ?? false),
    rtlh_baseline_offset: Number(props.systemSettings?.rtlh_baseline_offset ?? 0),
    rtlh_baseline_label: props.systemSettings?.rtlh_baseline_label ?? '',
})

const save = () => {
    form.post(route('admin.setting.update'), { preserveScroll: true })
}

const toggle = field => {
    form[field] = !form[field]
    save()
}
</script>

<template>
    <Head title="Security settings" />

    <div class="mx-auto max-w-7xl" aria-labelledby="security-settings">
        <PageHeader
            title="Security settings"
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'System Settings', href: route('admin.setting.index') },
                { label: 'Security' },
            ]" />

        <div class="max-w-2xl space-y-4">
            <div class="card px-5 py-4" :class="{ 'opacity-50 pointer-events-none': form.processing }">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-base font-medium text-(--color-text)">Password expiration</p>
                        <p class="mt-0.5 text-sm text-(--color-text-muted)">Require password change every 90 days</p>
                    </div>
                    <Switch :model-value="form.password_expiry" @update:model-value="toggle('password_expiry')" aria-label="Toggle password expiration" />
                </div>
            </div>

            <div class="card px-5 py-4" :class="{ 'opacity-50 pointer-events-none': form.processing }">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-base font-medium text-(--color-text)">Two-factor authentication</p>
                        <p class="mt-0.5 text-sm text-(--color-text-muted)">
                            {{ twoFactorEnabled ? 'Require 2FA for all users' : 'Enable in Fortify config first' }}
                        </p>
                    </div>
                    <Switch :model-value="form.two_factor_authentication" :disabled="!twoFactorEnabled" @update:model-value="toggle('two_factor_authentication')" aria-label="Toggle two-factor authentication" />
                </div>
            </div>

            <div class="card px-5 py-4" :class="{ 'opacity-50 pointer-events-none': form.processing }">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-base font-medium text-(--color-text)">Passwordless login</p>
                        <p class="mt-0.5 text-sm text-(--color-text-muted)">Allow magic link sign-in without password</p>
                    </div>
                    <Switch :model-value="form.passwordless_login" @update:model-value="toggle('passwordless_login')" aria-label="Toggle passwordless login" />
                </div>
            </div>

            <form class="card space-y-4 px-5 py-5" @submit.prevent="save">
                <div>
                    <h2 class="text-base font-semibold text-(--color-text)">
                        Statistik Baseline RTLH Beranda
                    </h2>
                    <p class="mt-1 text-sm text-(--color-text-muted)">
                        Baseline historis opsional (misalnya 3470 dari SK backlog lama) ditambahkan secara transparan
                        ke kartu Total Kasus RTLH pada beranda portal publik dan dicatat pada Audit Aktivitas.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="rtlh_baseline_offset" class="form-label">
                            Jumlah Baseline Historis
                        </label>
                        <input
                            id="rtlh_baseline_offset"
                            v-model.number="form.rtlh_baseline_offset"
                            type="number"
                            min="0"
                            max="1000000"
                            class="form-input font-mono text-sm" />
                        <p v-if="form.errors.rtlh_baseline_offset" class="mt-1 text-xs text-red-600">
                            {{ form.errors.rtlh_baseline_offset }}
                        </p>
                    </div>

                    <div>
                        <label for="rtlh_baseline_label" class="form-label">
                            Keterangan Baseline
                        </label>
                        <input
                            id="rtlh_baseline_label"
                            v-model="form.rtlh_baseline_label"
                            type="text"
                            maxlength="150"
                            placeholder="Baseline historis SK RTLH"
                            class="form-input text-sm" />
                        <p v-if="form.errors.rtlh_baseline_label" class="mt-1 text-xs text-red-600">
                            {{ form.errors.rtlh_baseline_label }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button
                        type="submit"
                        class="btn-primary px-4 py-2 text-xs"
                        :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Baseline' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
