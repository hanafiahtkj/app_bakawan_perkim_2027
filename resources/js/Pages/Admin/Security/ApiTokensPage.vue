<script setup>
import { ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Alert from '@js/Components/Notifications/Alert.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import {
    KeyIcon,
    ClipboardDocumentIcon,
    CheckIcon,
    TrashIcon,
    ShieldCheckIcon,
} from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    tokens: { type: Array, required: true },
    newToken: { type: Object, default: null },
    legacyStatus: { type: Object, required: true },
    endpoints: { type: Array, required: true },
})

const copied = ref(false)

const form = useForm({
    name: '',
    abilities: ['gis:read', 'rtlh:read'],
    expires_in_days: '90',
})

const scopeOptions = [
    {
        value: 'gis:read',
        label: 'gis:read',
        description: 'Akses endpoint GeoJSON & rekap realisasi WebGIS (/api/geojson/*, /api/rtlhRealisasi).',
    },
    {
        value: 'rtlh:read',
        label: 'rtlh:read',
        description: 'Akses endpoint ringkasan, daftar, realisasi RTLH & recent-activity.',
    },
]

const submitToken = () => {
    form.post(route('admin.api-tokens.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name')
        },
    })
}

const revokeToken = id => {
    router.delete(route('admin.api-tokens.destroy', id), {
        preserveScroll: true,
    })
}

const copyToken = async value => {
    if (!value || typeof navigator === 'undefined' || !navigator.clipboard) return
    await navigator.clipboard.writeText(value)
    copied.value = true
    setTimeout(() => {
        copied.value = false
    }, 2500)
}
</script>

<template>
    <Head title="Token API Eksternal" />

    <div class="mx-auto max-w-7xl space-y-6">
        <PageHeader
            title="Token API Eksternal"
            description="Kelola Bearer Token Sanctum ber-scope untuk integrasi aplikasi eksternal dan pantau status transisi token legacy."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Pengaturan Sistem', href: route('admin.setting.index') },
                { label: 'Token API Eksternal' },
            ]" />

        <Alert
            v-if="newToken?.token"
            type="success"
            :title="`Token baru '${newToken.name}' berhasil dibuat`"
            :dismissible="false">
            <div class="mt-2 space-y-2">
                <p class="text-xs">
                    Salin token berikut sekarang. Demi keamanan, token penuh tidak dapat dilihat kembali setelah halaman ini ditutup.
                </p>
                <div class="flex flex-wrap items-center gap-2 rounded-lg border border-emerald-300 bg-white/80 p-2.5 font-mono text-xs text-slate-900 dark:border-emerald-700 dark:bg-slate-900 dark:text-slate-100">
                    <span class="min-w-0 flex-1 break-all">{{ newToken.token }}</span>
                    <button
                        type="button"
                        class="btn btn-xs btn-primary inline-flex items-center gap-1"
                        @click="copyToken(newToken.token)">
                        <CheckIcon v-if="copied" class="h-3.5 w-3.5" />
                        <ClipboardDocumentIcon v-else class="h-3.5 w-3.5" />
                        {{ copied ? 'Tersalin' : 'Salin Token' }}
                    </button>
                </div>
            </div>
        </Alert>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Form Buat Token Baru -->
            <section class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs lg:col-span-2">
                <div class="mb-4 flex items-center gap-2">
                    <KeyIcon class="h-5 w-5 text-(--primary-color)" />
                    <h2 class="text-base font-semibold text-(--color-text)">Buat Token Sanctum Baru</h2>
                </div>

                <form class="space-y-4" @submit.prevent="submitToken">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormInput
                            v-model="form.name"
                            label="Nama Integrasi / Client"
                            placeholder="Contoh: Portal GIS Kota Banjarmasin"
                            :error="form.errors.name"
                            required />

                        <FormInput
                            v-model="form.expires_in_days"
                            type="number"
                            min="1"
                            max="365"
                            label="Masa Berlaku (Hari, opsional)"
                            placeholder="90"
                            :error="form.errors.expires_in_days" />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-(--color-text)">Scope Izin Token</label>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <label
                                v-for="scope in scopeOptions"
                                :key="scope.value"
                                class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-(--card-border) p-3 hover:bg-(--color-surface-muted)">
                                <input
                                    v-model="form.abilities"
                                    type="checkbox"
                                    :value="scope.value"
                                    class="mt-0.5 rounded border-gray-300 text-(--primary-color)" />
                                <div>
                                    <p class="font-mono text-xs font-semibold text-(--color-text)">{{ scope.label }}</p>
                                    <p class="mt-0.5 text-xs text-(--color-text-muted)">{{ scope.description }}</p>
                                </div>
                            </label>
                        </div>
                        <p v-if="form.errors.abilities" class="mt-1 text-xs text-red-600">
                            {{ form.errors.abilities }}
                        </p>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="form.processing">
                            {{ form.processing ? 'Membuat Token...' : 'Terbitkan Token API' }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- Status Transisi Legacy -->
            <section class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
                <div class="mb-3 flex items-center gap-2">
                    <ShieldCheckIcon class="h-5 w-5 text-emerald-600" />
                    <h2 class="text-base font-semibold text-(--color-text)">Status Keamanan & Transisi</h2>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between border-b border-(--card-border) pb-2">
                        <dt class="text-(--color-text-muted)">Transisi Token Legacy</dt>
                        <dd>
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                :class="
                                    legacyStatus.allow_legacy_tokens
                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200'
                                        : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200'
                                ">
                                {{ legacyStatus.allow_legacy_tokens ? 'Aktif (Transisi)' : 'Dimatikan' }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-(--card-border) pb-2">
                        <dt class="text-(--color-text-muted)">Token GIS (.env)</dt>
                        <dd class="text-xs font-medium text-(--color-text)">
                            {{ legacyStatus.legacy_gis_configured ? 'Terkonfigurasi' : 'Kosong' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-(--card-border) pb-2">
                        <dt class="text-(--color-text-muted)">Token RTLH (.env)</dt>
                        <dd class="text-xs font-medium text-(--color-text)">
                            {{ legacyStatus.legacy_rtlh_configured ? 'Terkonfigurasi' : 'Kosong' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-(--color-text-muted)">Rate Limit API</dt>
                        <dd class="font-mono text-xs font-semibold text-(--color-text)">
                            {{ legacyStatus.rate_limit_per_minute }} req/menit
                        </dd>
                    </div>
                </dl>

                <p class="mt-4 text-xs text-(--color-text-muted)">
                    Setelah seluruh client eksternal bermigrasi ke token Sanctum, set
                    <code class="rounded bg-(--color-surface-muted) px-1 py-0.5">ALLOW_LEGACY_API_TOKENS=false</code>
                    pada berkas <code class="rounded bg-(--color-surface-muted) px-1 py-0.5">.env</code>.
                </p>
            </section>
        </div>

        <!-- Daftar Token Aktif -->
        <section class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
            <h2 class="mb-4 text-base font-semibold text-(--color-text)">Daftar Token Sanctum Aktif</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold tracking-wider text-(--color-text-muted) uppercase">
                            <th class="py-2 pr-4">Nama Client</th>
                            <th class="py-2 pr-4">Scope</th>
                            <th class="py-2 pr-4">Pembuat</th>
                            <th class="py-2 pr-4">Terakhir Dipakai</th>
                            <th class="py-2 pr-4">Kedaluwarsa</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-if="tokens.length === 0">
                            <td colspan="6" class="py-6 text-center text-xs text-(--color-text-muted)">
                                Belum ada token Sanctum yang diterbitkan.
                            </td>
                        </tr>
                        <tr v-for="token in tokens" :key="token.id">
                            <td class="py-3 pr-4 font-medium text-(--color-text)">{{ token.name }}</td>
                            <td class="py-3 pr-4">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="ability in token.abilities"
                                        :key="ability"
                                        class="rounded bg-(--color-surface-muted) px-2 py-0.5 font-mono text-xs text-(--color-text)">
                                        {{ ability }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 pr-4 text-xs text-(--color-text-muted)">
                                {{ token.owner_name }} (@{{ token.owner_username }})
                            </td>
                            <td class="py-3 pr-4 text-xs text-(--color-text-muted)">
                                {{ token.last_used_at || 'Belum pernah' }}
                            </td>
                            <td class="py-3 pr-4 text-xs">
                                <span :class="token.is_expired ? 'font-semibold text-red-600' : 'text-(--color-text-muted)'">
                                    {{ token.expires_at || 'Tanpa batas' }}
                                </span>
                            </td>
                            <td class="py-3 text-right">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30"
                                    @click="revokeToken(token.id)">
                                    <TrashIcon class="h-4 w-4" />
                                    Cabut
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Referensi 7 Endpoint API -->
        <section class="rounded-xl border border-(--card-border) bg-(--color-surface) p-5 shadow-xs">
            <h2 class="mb-4 text-base font-semibold text-(--color-text)">Kontrak 7 Endpoint API Eksternal</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-(--card-border) text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold tracking-wider text-(--color-text-muted) uppercase">
                            <th class="py-2 pr-4">Method</th>
                            <th class="py-2 pr-4">Endpoint</th>
                            <th class="py-2 pr-4">Scope Wajib</th>
                            <th class="py-2">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--card-border)">
                        <tr v-for="endpoint in endpoints" :key="endpoint.path">
                            <td class="py-2.5 pr-4">
                                <span class="rounded bg-emerald-100 px-2 py-0.5 font-mono text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200">
                                    {{ endpoint.method }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-4 font-mono text-xs text-(--color-text)">{{ endpoint.path }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs text-(--primary-color)">{{ endpoint.scope }}</td>
                            <td class="py-2.5 text-xs text-(--color-text-muted)">{{ endpoint.description }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
