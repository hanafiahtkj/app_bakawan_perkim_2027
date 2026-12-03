<script setup>
import { computed, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import FormRadioGroup from '@js/Components/Forms/FormRadioGroup.vue'
import Alert from '@js/Components/Notifications/Alert.vue'

const page = usePage()
const authUser = computed(() => page.props.auth.user)
const avatarUrl = computed(() => authUser.value?.avatar)
const gravatarUrl = computed(() => authUser.value?.gravatar)

const props = defineProps({
    user: { type: Object, required: true },
    fotoUrl: { type: String, default: null },
    kecamatan: { type: Array, default: () => [] },
    kelurahan: { type: Array, default: () => [] },
    profileEnabled: { type: Boolean, default: false },
})

const kelurahanOptions = ref([...(props.kelurahan || [])])
const loadingKelurahan = ref(false)

const form = useForm({
    name: props.user.name || '',
    username: props.user.username || '',
    email: props.user.email || '',
    no_wa: props.user.no_wa || '',
    pekerjaan: props.user.pekerjaan || '',
    id_kecamatan: props.user.id_kecamatan ? String(props.user.id_kecamatan) : '',
    id_kelurahan: props.user.id_kelurahan ? String(props.user.id_kelurahan) : '',
    location: props.user.location || '',
    image_type: props.user.profile_image_type || 'avatar',
})

const photoForm = useForm({
    foto: null,
})

watch(
    () => form.id_kecamatan,
    async (newDistrictId, oldDistrictId) => {
        if (newDistrictId === oldDistrictId) return
        form.id_kelurahan = ''
        if (!newDistrictId) {
            kelurahanOptions.value = []
            return
        }
        loadingKelurahan.value = true
        try {
            const response = await axios.get(route('wilayah.kelurahan', newDistrictId))
            kelurahanOptions.value = response.data || []
        } catch {
            kelurahanOptions.value = []
        } finally {
            loadingKelurahan.value = false
        }
    }
)

const submit = () => form.put('/user/profile-information', { preserveScroll: true })

const handlePhotoChange = event => {
    const file = event.target.files?.[0]
    if (!file) return
    photoForm.foto = file
    photoForm.post(route('user.photo.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            photoForm.reset()
        },
    })
}

const removePhoto = () => {
    router.delete(route('user.photo.destroy'), {
        preserveScroll: true,
    })
}

const avatarTypes = computed(() => {
    const base = {
        avatar: { label: 'Inisial Avatar', value: 'avatar' },
        gravatar: { label: 'Gravatar', value: 'gravatar' },
    }
    if (props.fotoUrl) {
        base.foto = { label: 'Foto Profil', value: 'foto' }
    }
    return base
})

const currentAvatarUrl = computed(() => {
    if (form.image_type === 'foto' && props.fotoUrl) return props.fotoUrl
    if (form.image_type === 'gravatar') return gravatarUrl.value
    return avatarUrl.value
})
</script>

<template>
    <div class="max-w-3xl space-y-6">
        <Alert v-if="!profileEnabled" type="info">
            Pembaruan profil dinonaktifkan oleh administrator.
        </Alert>

        <!-- Foto Profil -->
        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-(--card-border) p-4">
            <img
                :src="fotoUrl || currentAvatarUrl"
                :alt="authUser?.name"
                class="h-16 w-16 rounded-full border border-(--card-border) object-cover" />
            <div class="min-w-0 flex-1 space-y-1.5">
                <p class="text-sm font-medium text-(--color-text)">Foto Profil</p>
                <p class="text-xs text-(--color-text-muted)">
                    JPG, PNG, atau WEBP maksimal 2 MB. Gambar diproses ulang untuk keamanan.
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <label class="btn btn-secondary btn-xs cursor-pointer">
                        <span>{{ photoForm.processing ? 'Mengunggah...' : 'Unggah Foto' }}</span>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            :disabled="photoForm.processing"
                            @change="handlePhotoChange" />
                    </label>
                    <button
                        v-if="fotoUrl"
                        type="button"
                        class="btn btn-xs text-red-600 hover:bg-red-50 dark:text-red-400"
                        @click="removePhoto">
                        Hapus Foto
                    </button>
                </div>
                <p v-if="photoForm.errors.foto" class="text-xs text-red-600">
                    {{ photoForm.errors.foto }}
                </p>
            </div>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <FormInput
                    v-model="form.name"
                    label="Nama Lengkap"
                    :error="form.errors.name"
                    required />
                <FormInput
                    v-model="form.username"
                    label="Username"
                    :error="form.errors.username"
                    required />
                <FormInput
                    v-model="form.email"
                    label="Email (Opsional)"
                    type="email"
                    :error="form.errors.email" />
                <FormInput
                    v-model="form.no_wa"
                    label="No. WhatsApp"
                    :error="form.errors.no_wa" />
                <FormInput
                    v-model="form.pekerjaan"
                    label="Pekerjaan / Jabatan"
                    :error="form.errors.pekerjaan" />
                <FormInput
                    v-model="form.location"
                    label="Alamat / Lokasi"
                    :error="form.errors.location" />
                <FormSelect
                    v-model="form.id_kecamatan"
                    label="Kecamatan (Banjarmasin)"
                    placeholder="Pilih kecamatan"
                    :options="kecamatan"
                    option-label="name"
                    option-value="id"
                    :error="form.errors.id_kecamatan" />
                <FormSelect
                    v-model="form.id_kelurahan"
                    label="Kelurahan"
                    placeholder="Pilih kelurahan"
                    :options="kelurahanOptions"
                    option-label="name"
                    option-value="id"
                    :loading="loadingKelurahan"
                    :disabled="!form.id_kecamatan"
                    :error="form.errors.id_kelurahan" />
            </div>

            <div class="flex items-center gap-4 pt-1">
                <img :src="currentAvatarUrl" :alt="authUser?.name" class="h-10 w-10 rounded-full object-cover" />
                <FormRadioGroup v-model="form.image_type" label="Tampilan Avatar" :options="avatarTypes" />
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    class="btn btn-primary btn-sm"
                    :disabled="form.processing || !profileEnabled">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                </button>
            </div>
        </form>
    </div>
</template>
