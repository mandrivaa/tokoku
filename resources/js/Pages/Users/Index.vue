<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import Modal from '@/Components/Modal.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CircleUserRound,
    Pencil,
    Plus,
    Save,
    Search,
    ShieldCheck,
    UserRoundCheck,
    UserRoundCog,
    UserRoundX,
    UsersRound,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    users: { type: Array, default: () => [] },
    summary: {
        type: Object,
        default: () => ({ admin: 0, cashier: 0, pelanggan: 0, inactive: 0 }),
    },
    currentUserId: { type: Number, required: true },
});

const roles = [
    { value: 'admin', label: 'Admin' },
    { value: 'cashier', label: 'Kasir' },
    { value: 'pelanggan', label: 'Pelanggan' },
];
const search = ref('');
const roleFilter = ref('');
const currentPage = ref(1);
const pageSize = 10;
const selectedUserId = ref(null);
const isModalOpen = ref(false);
const form = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'cashier',
    is_active: true,
    password: '',
    password_confirmation: '',
});

const selectedUser = computed(() => props.users.find((user) => user.id === selectedUserId.value));
const isEditing = computed(() => selectedUserId.value !== null);
const isCurrentUser = computed(() => selectedUserId.value === props.currentUserId);
const availableRoles = computed(() => (
    isEditing.value && selectedUser.value?.role === 'admin'
        ? roles
        : roles.filter((role) => role.value !== 'admin')
));

const filteredUsers = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.users.filter((user) => {
        const matchesRole = !roleFilter.value || user.role === roleFilter.value;
        const matchesSearch = !term || [
            user.name,
            user.email,
            user.phone,
            user.id,
        ].some((value) => String(value ?? '').toLowerCase().includes(term));

        return matchesRole && matchesSearch;
    });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredUsers.value.length / pageSize)));
const paginatedUsers = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredUsers.value.slice(start, start + pageSize);
});
const pageNumbers = computed(() => Array.from({ length: totalPages.value }, (_, index) => index + 1));

watch([search, roleFilter], () => {
    currentPage.value = 1;
});

const openCreate = () => {
    selectedUserId.value = null;
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
};

const openEdit = (user) => {
    selectedUserId.value = user.id;
    form.name = user.name;
    form.email = user.email;
    form.phone = user.phone ?? '';
    form.role = user.role;
    form.is_active = user.is_active;
    form.password = '';
    form.password_confirmation = '';
    form.clearErrors();
    isModalOpen.value = true;
};

const closeModal = () => {
    if (form.processing) return;
    isModalOpen.value = false;
    selectedUserId.value = null;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
            selectedUserId.value = null;
            form.reset();
        },
    };

    if (isEditing.value) {
        form.put(route('users.update', { user: selectedUserId.value }), options);
        return;
    }

    form.post(route('users.store'), options);
};

const toggleActive = (user) => {
    if (user.id === props.currentUserId && user.is_active) return;

    router.put(route('users.update-role', { user: user.id }), {
        is_active: !user.is_active,
    }, {
        preserveScroll: true,
    });
};

const roleLabel = (role) => roles.find((item) => item.value === role)?.label ?? role;
</script>

<template>
    <Head title="Kelola Pengguna" />

    <AuthenticatedLayout>
        <FormErrorSummary />

        <div class="section-card mb-4">
            <div class="section-head flex-wrap">
                <div>
                    <h2 class="h4 fw-bold mb-1">Kelola Pengguna</h2>
                    <div class="text-soft">Kelola akun yang ada. Admin baru dibuat melalui perintah Artisan.</div>
                </div>
                <button type="button" class="btn-tokoku primary" @click="openCreate">
                    <Plus :size="18" :stroke-width="1.8" aria-hidden="true" />
                    Tambah Pengguna
                </button>
            </div>

            <div class="row g-3">
                <div class="col-6 col-xl-3">
                    <div class="user-summary-card">
                        <div class="user-summary-icon admin"><ShieldCheck :size="19" aria-hidden="true" /></div>
                        <div class="user-summary-label">Admin</div>
                        <div class="user-summary-value">{{ props.summary.admin }}</div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="user-summary-card">
                        <div class="user-summary-icon cashier"><UserRoundCog :size="19" aria-hidden="true" /></div>
                        <div class="user-summary-label">Kasir</div>
                        <div class="user-summary-value">{{ props.summary.cashier }}</div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="user-summary-card">
                        <div class="user-summary-icon customer"><CircleUserRound :size="19" aria-hidden="true" /></div>
                        <div class="user-summary-label">Pelanggan</div>
                        <div class="user-summary-value">{{ props.summary.pelanggan }}</div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="user-summary-card">
                        <div class="user-summary-icon inactive"><UserRoundX :size="19" aria-hidden="true" /></div>
                        <div class="user-summary-label">Nonaktif</div>
                        <div class="user-summary-value">{{ props.summary.inactive }}</div>
                    </div>
                </div>
            </div>
        </div>

        <section class="section-card">
            <div class="section-head flex-wrap">
                <div>
                    <h3 class="h5 fw-bold mb-1">Daftar Akun</h3>
                    <div class="text-soft">{{ filteredUsers.length }} akun ditemukan</div>
                </div>
                <div class="user-list-filters">
                    <div class="user-search">
                        <Search :size="17" aria-hidden="true" />
                        <input v-model="search" type="search" class="form-control" placeholder="Cari nama, email, telepon..." />
                    </div>
                    <select v-model="roleFilter" class="form-select" aria-label="Filter role pengguna">
                        <option value="">Semua role</option>
                        <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                    </select>
                </div>
            </div>

            <div v-if="paginatedUsers.length" class="table-wrap">
                <table class="table align-middle user-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in paginatedUsers" :key="user.id">
                            <td>
                                <div class="fw-semibold">{{ user.name }}</div>
                                <small class="text-soft">ID {{ user.id }}</small>
                            </td>
                            <td>{{ user.email }}</td>
                            <td>{{ user.phone || '—' }}</td>
                            <td>
                                <span class="badge-soft primary">
                                    <ShieldCheck v-if="user.role === 'admin'" :size="15" aria-hidden="true" />
                                    <UserRoundCog v-else-if="user.role === 'cashier'" :size="15" aria-hidden="true" />
                                    <CircleUserRound v-else :size="15" aria-hidden="true" />
                                    {{ roleLabel(user.role) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge-soft" :class="user.is_active ? 'success' : 'warning'">
                                    {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="openEdit(user)">
                                        <Pencil :size="16" aria-hidden="true" />
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        :class="user.is_active ? 'btn-outline-danger' : 'btn-outline-success'"
                                        :disabled="user.id === props.currentUserId && user.is_active"
                                        @click="toggleActive(user)"
                                    >
                                        <UserRoundX v-if="user.is_active" :size="16" aria-hidden="true" />
                                        <UserRoundCheck v-else :size="16" aria-hidden="true" />
                                        {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="user-empty-state">
                <UsersRound :size="28" aria-hidden="true" />
                <strong>Tidak ada akun yang cocok</strong>
                <span>Ubah pencarian atau filter role untuk melihat akun lain.</span>
            </div>

            <nav v-if="totalPages > 1" class="user-pagination" aria-label="Halaman daftar pengguna">
                <button
                    v-for="page in pageNumbers"
                    :key="page"
                    type="button"
                    class="user-page-button"
                    :class="{ active: currentPage === page }"
                    :aria-current="currentPage === page ? 'page' : undefined"
                    @click="currentPage = page"
                >
                    {{ page }}
                </button>
            </nav>

            <p class="user-audit-note">
                Akun dinonaktifkan, bukan dihapus, agar riwayat transaksi dan audit tetap utuh.
            </p>
        </section>

        <Modal :show="isModalOpen" max-width="lg" :closeable="!form.processing" @close="closeModal">
            <div class="p-4 p-md-5">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                    <div>
                        <h2 id="user-modal-title" class="h4 fw-bold mb-1">
                            {{ isEditing ? 'Edit Akun' : 'Tambah Pengguna' }}
                        </h2>
                        <p class="text-soft mb-0">
                            {{ isEditing ? 'Perbarui identitas, role, atau status akun.' : 'Buat akun kasir atau pelanggan.' }}
                        </p>
                    </div>
                    <button type="button" class="btn btn-light btn-sm" aria-label="Tutup" :disabled="form.processing" @click="closeModal">
                        <X :size="18" aria-hidden="true" />
                    </button>
                </div>

                <FormErrorSummary />

                <form aria-labelledby="user-modal-title" @submit.prevent="submit">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <FormLabel for-id="user-name" icon="bi-person">Nama Lengkap</FormLabel>
                            <input id="user-name" v-model="form.name" class="form-control" autocomplete="name" required />
                        </div>
                        <div class="col-12 col-md-6">
                            <FormLabel for-id="user-email" icon="bi-envelope">Email Login</FormLabel>
                            <input id="user-email" v-model="form.email" type="email" class="form-control" autocomplete="email" required />
                        </div>
                        <div class="col-12 col-md-6">
                            <FormLabel for-id="user-phone" icon="bi-telephone">Nomor Telepon</FormLabel>
                            <input id="user-phone" v-model="form.phone" type="tel" class="form-control" autocomplete="tel" />
                        </div>
                        <div class="col-12 col-md-6">
                            <FormLabel for-id="user-role" icon="bi-shield-lock">Role</FormLabel>
                            <select id="user-role" v-model="form.role" class="form-select" :disabled="isCurrentUser" required>
                                <option v-for="role in availableRoles" :key="role.value" :value="role.value">{{ role.label }}</option>
                            </select>
                        </div>
                        <div v-if="isEditing" class="col-12">
                            <label class="user-status-option">
                                <input v-model="form.is_active" type="checkbox" class="form-check-input" :disabled="isCurrentUser" />
                                <span>
                                    <strong>Akun aktif</strong>
                                    <small>Pengguna dapat masuk selama status ini aktif.</small>
                                </span>
                            </label>
                        </div>
                        <div class="col-12 col-md-6">
                            <FormLabel for-id="user-password" icon="bi-lock">
                                {{ isEditing ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi' }}
                            </FormLabel>
                            <input
                                id="user-password"
                                v-model="form.password"
                                type="password"
                                class="form-control"
                                :autocomplete="isEditing ? 'new-password' : 'new-password'"
                                :required="!isEditing"
                                minlength="8"
                                :placeholder="isEditing ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter'"
                            />
                        </div>
                        <div class="col-12 col-md-6">
                            <FormLabel for-id="user-password-confirmation" icon="bi-lock">Konfirmasi Kata Sandi</FormLabel>
                            <input
                                id="user-password-confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                class="form-control"
                                autocomplete="new-password"
                                :required="!isEditing || Boolean(form.password)"
                            />
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn-tokoku secondary" :disabled="form.processing" @click="closeModal">Batal</button>
                        <button type="submit" class="btn-tokoku primary" :disabled="form.processing">
                            <Save :size="17" aria-hidden="true" />
                            {{ form.processing ? 'Menyimpan...' : (isEditing ? 'Simpan Perubahan' : 'Buat Akun') }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.user-summary-card {
    min-height: 120px;
    padding: 16px;
    border: 1px solid var(--tokoku-border);
    border-radius: 16px;
    background: #fff;
}

.user-summary-icon {
    display: grid;
    width: 36px;
    height: 36px;
    margin-bottom: 10px;
    place-items: center;
    border-radius: 11px;
}

.user-summary-icon.admin { color: #3156cc; background: #e8edff; }
.user-summary-icon.cashier { color: #087f5b; background: #dff7ed; }
.user-summary-icon.customer { color: #0369a1; background: #e0f2fe; }
.user-summary-icon.inactive { color: #b45309; background: #fff2d6; }

.user-summary-label {
    color: var(--tokoku-text-soft);
    font-size: .82rem;
}

.user-summary-value {
    color: var(--tokoku-text);
    font-size: 1.35rem;
    font-weight: 800;
}

.user-list-filters {
    display: flex;
    min-width: min(100%, 480px);
    gap: 8px;
}

.user-search {
    position: relative;
    flex: 1;
}

.user-search > svg {
    position: absolute;
    top: 50%;
    left: 12px;
    color: var(--tokoku-text-soft);
    transform: translateY(-50%);
}

.user-search .form-control {
    padding-left: 38px;
}

.user-list-filters > .form-select {
    max-width: 150px;
}

.user-table {
    min-width: 850px;
}

.user-empty-state {
    display: grid;
    min-height: 210px;
    justify-items: center;
    align-content: center;
    gap: 8px;
    color: var(--tokoku-text-soft);
    text-align: center;
}

.user-empty-state strong {
    color: var(--tokoku-text);
}

.user-pagination {
    display: flex;
    justify-content: center;
    gap: 6px;
    margin-top: 16px;
}

.user-page-button {
    width: 36px;
    height: 36px;
    border: 1px solid var(--tokoku-border);
    border-radius: 10px;
    background: #fff;
    color: var(--tokoku-text);
}

.user-page-button.active {
    border-color: var(--tokoku-primary);
    background: var(--tokoku-primary);
    color: #fff;
}

.user-audit-note {
    margin: 18px 0 0;
    color: var(--tokoku-text-soft);
    font-size: .8rem;
}

.user-status-option {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px;
    border: 1px solid var(--tokoku-border);
    border-radius: 12px;
    cursor: pointer;
}

.user-status-option span {
    display: grid;
    gap: 2px;
}

.user-status-option small {
    color: var(--tokoku-text-soft);
}

@media (max-width: 575.98px) {
    .user-list-filters {
        min-width: 100%;
        flex-direction: column;
    }

    .user-list-filters > .form-select {
        max-width: none;
    }
}
</style>
