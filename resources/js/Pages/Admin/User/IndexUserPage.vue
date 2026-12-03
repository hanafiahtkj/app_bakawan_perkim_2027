<script setup>
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import axios from 'axios'
import DataTable from '@js/Components/Common/Datatable.vue'
import Default from '@js/Layouts/Default.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import { createColumnHelper } from '@tanstack/vue-table'
import { h, ref, watch } from 'vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import FormInput from '@js/Components/Forms/FormInput.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import FormCheckbox from '@js/Components/Forms/FormCheckbox.vue'

defineOptions({
    layout: Default,
})

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    roles: {
        type: Object,
        required: true,
    },
    kecamatan: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    deletedUsers: {
        type: [Object, Number],
        default: () => ({}),
    },
})

const columnHelper = createColumnHelper()
const loading = ref(false)
const pagination = ref({
    current_page: props.users.current_page,
    per_page: Number(props.users.per_page),
    total: props.users.total,
})

const filterKecamatan = ref(props.filters?.id_kecamatan ? String(props.filters.id_kecamatan) : '')
const filterRole = ref(props.filters?.role ? String(props.filters.role) : '')

const showDeleteModal = ref(false)
const userToDelete = ref(null)
const showCreateUserModal = ref(false)
const showImpersonateModal = ref(false)
const userToImpersonate = ref(null)

const kelurahanOptions = ref([])
const loadingKelurahan = ref(false)

const form = useForm({
    name: '',
    username: '',
    email: '',
    no_wa: '',
    pekerjaan: '',
    id_kecamatan: '',
    id_kelurahan: '',
    password: '',
    password_confirmation: '',
    role: '',
    force_password_change: true,
})

watch(
    () => form.id_kecamatan,
    async newDistrictId => {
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

const closeModal = () => {
    showDeleteModal.value = false
    userToDelete.value = null
    showCreateUserModal.value = false
    showImpersonateModal.value = false
    userToImpersonate.value = null
    form.reset()
}

const isSuperUser = user => {
    if (!user?.roles?.length) return false
    const role = user.roles[0]
    return role?.name?.toLowerCase() === 'superuser' || role?.slug?.toLowerCase() === 'superuser'
}

const canDeleteUser = user => {
    if (!user) return false
    if (isSuperUser(user)) return false
    return true
}

const handleEdit = user => {
    if (!user?.id) return
    router.visit(route('admin.user.edit', { id: user.id }))
}

const confirmImpersonate = user => {
    if (!user?.id) return
    if (isSuperUser(user)) return
    userToImpersonate.value = user
    showImpersonateModal.value = true
}

const handleImpersonate = () => {
    if (!userToImpersonate.value?.id) return
    router.post(route('admin.user.impersonate.start', { user: userToImpersonate.value.id }))
}

const confirmDeleteUser = user => {
    if (!canDeleteUser(user)) return
    userToDelete.value = user
    showDeleteModal.value = true
}

const deleteUser = () => {
    if (!userToDelete.value?.id) return
    if (!canDeleteUser(userToDelete.value)) return

    router.delete(route('admin.user.destroy', { id: userToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false
            userToDelete.value = null
        },
        onError: () => {
            showDeleteModal.value = false
            userToDelete.value = null
        },
    })
}

const openCreateModal = () => {
    showCreateUserModal.value = true
}

const createUser = () => {
    form.post(route('admin.user.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateUserModal.value = false
            form.reset()
        },
    })
}

const applyFilters = () => {
    loading.value = true
    router.get(
        route('admin.user.index'),
        {
            page: 1,
            per_page: Number(pagination.value.per_page),
            id_kecamatan: filterKecamatan.value || undefined,
            role: filterRole.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => (loading.value = false),
        }
    )
}

const columns = [
    columnHelper.accessor('name', {
        header: 'Pengguna',
        cell: info => {
            const user = info.row.original
            return h('div', { class: 'min-w-0' }, [
                h('div', { class: 'text-sm font-medium text-[var(--color-text)]' }, user.name || '-'),
                h(
                    'div',
                    { class: 'text-xs text-[var(--color-text-muted)]' },
                    [user.username ? `@${user.username}` : null, user.email].filter(Boolean).join(' · ') || '-'
                ),
            ])
        },
    }),
    columnHelper.accessor('role', {
        header: 'Peran',
        cell: info => {
            const roleName = info.row.original.roles?.[0]?.name || 'Tanpa peran'
            return h('span', { class: 'text-xs font-mono text-[var(--color-text-muted)]' }, roleName)
        },
    }),
    columnHelper.accessor('wilayah', {
        header: 'Wilayah',
        cell: info => {
            const u = info.row.original
            const text = [u.kecamatan_name, u.kelurahan_name].filter(Boolean).join(' / ')
            return h('span', { class: 'text-xs text-[var(--color-text-muted)]' }, text || '-')
        },
    }),
    columnHelper.accessor('status', {
        header: 'Status',
        cell: info => {
            const user = info.row.original
            const disabled = !!user.disable_account
            const locked = !!user.account_locked
            const mustReset = !!user.force_password_change

            if (disabled) {
                return h('span', { class: 'flex items-center gap-1.5 text-xs text-red-600 dark:text-red-400' }, [
                    h('span', { class: 'h-1.5 w-1.5 rounded-full bg-red-500' }),
                    'Nonaktif',
                ])
            }
            if (locked) {
                return h('span', { class: 'flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400' }, [
                    h('span', { class: 'h-1.5 w-1.5 rounded-full bg-amber-500' }),
                    'Terkunci',
                ])
            }
            if (mustReset) {
                return h('span', { class: 'flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400' }, [
                    h('span', { class: 'h-1.5 w-1.5 rounded-full bg-amber-500' }),
                    'Wajib Ganti Sandi',
                ])
            }
            return h('span', { class: 'flex items-center gap-1.5 text-xs text-green-600 dark:text-green-400' }, [
                h('span', { class: 'h-1.5 w-1.5 rounded-full bg-green-500' }),
                'Aktif',
            ])
        },
    }),
    columnHelper.accessor('created_at_formatted', {
        header: 'Dibuat',
        cell: info => h('span', { class: 'text-xs text-[var(--color-text-muted)]' }, info.getValue() || '-'),
    }),
    columnHelper.display({
        id: 'actions',
        header: '',
        cell: info => {
            const user = info.row.original
            if (!user?.id) return null

            const btnClass =
                'cursor-pointer rounded-md p-1.5 text-[var(--color-text-muted)] transition-colors hover:bg-[var(--color-surface-muted)] hover:text-[var(--color-text)]'
            const iconClass = 'h-3.5 w-3.5'
            const svgAttrs = {
                fill: 'none',
                stroke: 'currentColor',
                viewBox: '0 0 24 24',
                'stroke-width': '1.5',
                'aria-hidden': 'true',
            }

            const editBtn = h('button', { class: btnClass, onClick: () => handleEdit(user), title: 'Edit' }, [
                h('svg', { class: iconClass, ...svgAttrs }, [
                    h('path', {
                        'stroke-linecap': 'round',
                        'stroke-linejoin': 'round',
                        d: 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
                    }),
                ]),
            ])

            const impersonateBtn = !isSuperUser(user)
                ? h(
                      'button',
                      { class: btnClass, onClick: () => confirmImpersonate(user), title: 'Impersonate' },
                      [
                          h('svg', { class: iconClass, ...svgAttrs }, [
                              h('path', {
                                  'stroke-linecap': 'round',
                                  'stroke-linejoin': 'round',
                                  d: 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
                              }),
                          ]),
                      ]
                  )
                : null

            const deleteBtn = canDeleteUser(user)
                ? h(
                      'button',
                      {
                          class: btnClass + ' hover:text-red-600! dark:hover:text-red-400!',
                          onClick: () => confirmDeleteUser(user),
                          title: 'Hapus',
                      },
                      [
                          h('svg', { class: iconClass, ...svgAttrs }, [
                              h('path', {
                                  'stroke-linecap': 'round',
                                  'stroke-linejoin': 'round',
                                  d: 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
                              }),
                          ]),
                      ]
                  )
                : null

            return h('div', { class: 'flex items-center justify-end gap-0.5' }, [
                editBtn,
                impersonateBtn,
                deleteBtn,
            ].filter(Boolean))
        },
    }),
]

watch(
    pagination,
    newPagination => {
        loading.value = true
        router.get(
            route('admin.user.index'),
            {
                page: newPagination.current_page,
                per_page: Number(newPagination.per_page),
                id_kecamatan: filterKecamatan.value || undefined,
                role: filterRole.value || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => (loading.value = false),
            }
        )
    },
    { deep: true }
)
</script>

<template>
    <Head title="Manajemen Pengguna" />
    <div class="mx-auto max-w-7xl" aria-labelledby="users-management">
        <PageHeader
            title="Manajemen Pengguna"
            description="Kelola akun pengguna, peran, dan penugasan wilayah BAKAWAN RTLH"
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'Pengaturan', href: route('admin.setting.index') },
                { label: 'Manajemen Pengguna' },
            ]">
            <template #actions>
                <button class="btn btn-primary btn-sm" @click="openCreateModal">
                    Tambah Pengguna
                </button>
            </template>

            <template v-if="deletedUsers" #bottom>
                <div class="mt-3 flex items-center justify-between">
                    <span v-if="deletedUsers" class="text-xs">
                        {{ deletedUsers }} Pengguna Terhapus
                    </span>
                    <Link
                        v-if="deletedUsers"
                        :href="route('admin.user.deleted.index')"
                        class="btn btn-secondary btn-xs">
                        Lihat Pengguna Terhapus
                    </Link>
                </div>
            </template>
        </PageHeader>

        <div class="card space-y-4 p-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <FormSelect
                    v-model="filterKecamatan"
                    label="Filter Kecamatan"
                    placeholder="Semua Kecamatan"
                    :options="kecamatan"
                    option-label="name"
                    option-value="id"
                    @update:model-value="applyFilters" />
                <FormSelect
                    v-model="filterRole"
                    label="Filter Peran"
                    placeholder="Semua Peran"
                    :options="props.roles?.data || []"
                    option-label="name"
                    option-value="id"
                    @update:model-value="applyFilters" />
            </div>

            <DataTable
                :data="users.data"
                :columns="columns"
                :loading="loading"
                :pagination="pagination"
                :filters-enabled="false"
                empty-message="Belum ada pengguna"
                empty-description="Pengguna akan tampil di sini setelah ditambahkan"
                export-file-name="users"
                @update:pagination="pagination = $event" />
        </div>
    </div>

    <Modal :show="showDeleteModal" size="sm" @close="closeModal">
        <template #title>Hapus Pengguna</template>

        <template #default>
            <p class="text-sm text-(--color-text-muted)">
                Hapus <span class="font-medium text-(--color-text)">{{ userToDelete?.name }}</span> (@{{ userToDelete?.username }})? Data dapat dipulihkan sebelum masa retensi berakhir.
            </p>
        </template>

        <template #footer>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary btn-sm" @click="closeModal">Batal</button>
                <button type="button" class="btn btn-danger btn-sm" @click="deleteUser">Hapus</button>
            </div>
        </template>
    </Modal>

    <Modal :show="showCreateUserModal" size="lg" @close="closeModal">
        <template #title>Tambah Pengguna Baru</template>

        <template #default>
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormInput
                        v-model="form.name"
                        label="Nama Lengkap"
                        :error="form.errors.name"
                        name="name"
                        required />
                    <FormInput
                        v-model="form.username"
                        label="Username"
                        :error="form.errors.username"
                        name="username"
                        required />
                    <FormInput
                        v-model="form.email"
                        label="Email (Opsional)"
                        type="email"
                        :error="form.errors.email"
                        name="email" />
                    <FormInput
                        v-model="form.no_wa"
                        label="No. WhatsApp"
                        :error="form.errors.no_wa"
                        name="no_wa" />
                    <FormInput
                        v-model="form.pekerjaan"
                        label="Pekerjaan / Jabatan"
                        :error="form.errors.pekerjaan"
                        name="pekerjaan" />
                    <FormSelect
                        v-model="form.role"
                        :options="props.roles?.data || []"
                        option-label="name"
                        option-value="id"
                        name="role"
                        label="Peran (Role)"
                        :error="form.errors.role" />
                    <FormSelect
                        v-model="form.id_kecamatan"
                        label="Kecamatan"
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
                    <FormInput
                        id="password"
                        v-model="form.password"
                        label="Kata Sandi"
                        name="password"
                        type="password"
                        required
                        :error="form.errors.password"
                        autocomplete="new-password" />
                    <FormInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        label="Konfirmasi Kata Sandi"
                        name="password_confirmation"
                        type="password"
                        required
                        :error="form.errors.password_confirmation"
                        autocomplete="new-password" />
                </div>
                <FormCheckbox
                    v-model="form.force_password_change"
                    label="Wajibkan ganti kata sandi saat login pertama"
                    :error="form.errors.force_password_change" />
            </div>
        </template>

        <template #footer>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary btn-sm" @click="closeModal">
                    Batal
                </button>
                <button
                    type="button"
                    class="btn btn-primary btn-sm"
                    :disabled="form.processing"
                    @click="createUser">
                    {{ form.processing ? 'Menyimpan...' : 'Buat Pengguna' }}
                </button>
            </div>
        </template>
    </Modal>

    <Modal :show="showImpersonateModal" size="sm" @close="closeModal">
        <template #title>Impersonate Pengguna</template>

        <template #default>
            <p class="text-sm text-(--color-text-muted)">
                Anda akan masuk sebagai <span class="font-medium text-(--color-text)">{{ userToImpersonate?.name }}</span> (@{{ userToImpersonate?.username }}).
            </p>
        </template>

        <template #footer>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary btn-sm" @click="closeModal">Batal</button>
                <button type="button" class="btn btn-danger btn-sm" @click="handleImpersonate">Lanjutkan</button>
            </div>
        </template>
    </Modal>
</template>
