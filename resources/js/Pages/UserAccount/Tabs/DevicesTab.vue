<script setup>
import { useForm } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import Alert from '@js/Components/Notifications/Alert.vue'

const props = defineProps({
    user: { type: Object, required: true },
    sessions: { type: Object },
})

const formattedSessions = computed(() => {
    if (!Array.isArray(props.sessions)) return []
    return props.sessions.map(s => ({
        id: s.id,
        device: s.agent?.device || 'Tidak Diketahui',
        browser: s.agent?.browser || 'Tidak Diketahui',
        platform: s.agent?.platform || '',
        lastActive: s.lastActive || '',
        isCurrent: s.isCurrent || false,
    }))
})

const logoutModal = ref(false)
const logoutAllModal = ref(false)
const selectedSession = ref(null)
const passwordForm = useForm({ password: '' })
const logoutForm = useForm({})

const confirmLogout = session => { selectedSession.value = session; logoutModal.value = true }
const confirmLogoutAll = () => { passwordForm.reset(); logoutAllModal.value = true }

const logoutSession = () => {
    logoutForm.delete(route('user.session.destroy', { sessionId: selectedSession.value.id }), {
        preserveScroll: true,
        onSuccess: () => { logoutModal.value = false; selectedSession.value = null },
    })
}

const logoutAllSessions = () => {
    passwordForm.post(route('user.session.logout'), {
        preserveScroll: true,
        onSuccess: () => { logoutAllModal.value = false; passwordForm.reset() },
    })
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-medium text-(--color-text)">Sesi Aktif</h2>
                <p class="mt-1 text-sm text-(--color-text-muted)">
                    {{ formattedSessions.length }} sesi aktif di perangkat Anda
                </p>
            </div>
            <button
                v-if="formattedSessions.length > 1"
                type="button"
                class="shrink-0 text-sm text-red-600 hover:text-red-700 dark:text-red-400"
                @click="confirmLogoutAll">
                Keluar dari perangkat lain
            </button>
        </div>

        <div v-if="formattedSessions.length" class="divide-y divide-(--card-border) rounded-lg border border-(--card-border)">
            <div v-for="s in formattedSessions" :key="s.id" class="flex items-center justify-between gap-4 px-4 py-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium text-(--color-text)">{{ s.browser }} · {{ s.platform }}</span>
                        <span v-if="s.isCurrent" class="flex items-center gap-1 text-[10px] text-green-600 dark:text-green-400">
                            <span class="h-1 w-1 rounded-full bg-green-500"></span>Perangkat ini
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-(--color-text-muted)">{{ s.lastActive }}</p>
                </div>
                <button
                    v-if="!s.isCurrent"
                    type="button"
                    class="shrink-0 text-sm text-red-600 hover:text-red-700 dark:text-red-400"
                    @click="confirmLogout(s)">
                    Keluar
                </button>
            </div>
        </div>

        <p v-else class="py-6 text-center text-sm text-(--color-text-muted)">Tidak ada sesi aktif</p>
    </div>

    <Modal :show="logoutModal" @close="logoutModal = false" size="sm">
        <template #title>Akhiri Sesi</template>
        <template #default>
            <p class="text-sm text-(--color-text-muted)">
                Akhiri sesi pada <span class="font-medium text-(--color-text)">{{ selectedSession?.browser }} · {{ selectedSession?.platform }}</span>?
            </p>
        </template>
        <template #footer>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-sm btn-secondary" @click="logoutModal = false">Batal</button>
                <button type="button" class="btn btn-sm btn-danger" :disabled="logoutForm.processing" @click="logoutSession">
                    {{ logoutForm.processing ? 'Mengakhiri...' : 'Keluar' }}
                </button>
            </div>
        </template>
    </Modal>

    <Modal :show="logoutAllModal" @close="logoutAllModal = false" size="sm">
        <template #title>Keluar dari Semua Sesi Lain</template>
        <template #default>
            <div class="space-y-4">
                <p class="text-sm text-(--color-text-muted)">Masukkan kata sandi Anda untuk keluar dari semua sesi browser lainnya.</p>
                <FormInput v-model="passwordForm.password" label="Kata Sandi" type="password" :error="passwordForm.errors.password" required autocomplete="current-password" />
            </div>
        </template>
        <template #footer>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-sm btn-secondary" @click="logoutAllModal = false">Batal</button>
                <button type="button" class="btn btn-sm btn-danger" :disabled="passwordForm.processing" @click="logoutAllSessions">
                    {{ passwordForm.processing ? 'Mengakhiri...' : 'Keluar Semua' }}
                </button>
            </div>
        </template>
    </Modal>
</template>
