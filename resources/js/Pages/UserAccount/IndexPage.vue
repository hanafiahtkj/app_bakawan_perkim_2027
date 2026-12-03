<script setup>
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Tabs from '@js/Components/Common/Tabs.vue'
import ProfileTab from '@js/Pages/UserAccount/Tabs/ProfileTab.vue'
import PasswordTab from '@js/Pages/UserAccount/Tabs/PasswordTab.vue'
import TwoFactorTab from '@js/Pages/UserAccount/Tabs/TwoFactorTab.vue'
import DevicesTab from '@js/Pages/UserAccount/Tabs/DevicesTab.vue'
import AccountTab from '@js/Pages/UserAccount/Tabs/AccountTab.vue'

defineOptions({
    layout: Default,
})

const props = defineProps({
    user: { type: Object, required: true },
    fotoUrl: { type: String, default: null },
    kecamatan: { type: Array, default: () => [] },
    kelurahan: { type: Array, default: () => [] },
    qrCodeSvg: { type: String, default: null },
    recoveryCodes: { type: Array, default: () => [] },
    profileEnabled: { type: Boolean, default: false },
    twoFactorEnabled: { type: Boolean, default: false },
    passwordEnabled: { type: Boolean, default: false },
    sessions: { type: Object },
    deactivateEnabled: { type: Boolean, default: false },
    deleteEnabled: { type: Boolean, default: false },
})

const showTwoFactorSection = false
const showAccountTab = false

const activeTab = ref(0)
const tabs = showAccountTab ? ['Profil', 'Keamanan', 'Akun'] : ['Profil', 'Keamanan']
</script>

<template>
    <Head title="Pengaturan Akun" />

    <div class="mx-auto max-w-7xl">
        <PageHeader
            title="Pengaturan Akun"
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Akun' },
            ]" />

        <div class="card overflow-hidden">
            <div class="border-b border-(--card-border) bg-(--color-surface-muted) px-4 sm:px-6">
                <Tabs v-model="activeTab" :tabs="tabs" />
            </div>
            <div class="px-4 py-5 sm:px-6">
                <!-- Profil -->
                <ProfileTab
                    v-if="activeTab === 0"
                    :user="user"
                    :foto-url="fotoUrl"
                    :kecamatan="kecamatan"
                    :kelurahan="kelurahan"
                    :profile-enabled="profileEnabled" />

                <!-- Keamanan: kata sandi + 2FA (tersembunyi) + perangkat -->
                <div v-else-if="activeTab === 1" class="space-y-8">
                    <PasswordTab :password-enabled="passwordEnabled" />

                    <div v-if="showTwoFactorSection" class="border-t border-(--card-border) pt-8">
                        <TwoFactorTab
                            :user="user"
                            :qr-code-svg="qrCodeSvg"
                            :recovery-codes="recoveryCodes"
                            :two-factor-enabled="twoFactorEnabled" />
                    </div>

                    <div class="border-t border-(--card-border) pt-8">
                        <DevicesTab :user="user" :sessions="sessions" />
                    </div>
                </div>

                <!-- Akun: nonaktifkan + hapus (tersembunyi) -->
                <AccountTab
                    v-else-if="showAccountTab && activeTab === 2"
                    :deactivate-enabled="deactivateEnabled"
                    :delete-enabled="deleteEnabled" />
            </div>
        </div>
    </div>
</template>
