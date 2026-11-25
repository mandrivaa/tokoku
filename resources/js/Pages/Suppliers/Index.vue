<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    suppliers: Array,
});

const search = ref('');
const pageSize = 6;
const currentPage = ref(1);
const pendingDelete = ref(null);
const isDeleting = ref(false);

const form = reactive({
    name: '',
    phone: '',
    email: '',
    address: '',
    is_active: true,
});

const editingId = ref(null);

const resetForm = () => {
    editingId.value = null;
    form.name = '';
    form.phone = '';
    form.email = '';
    form.address = '';
    form.is_active = true;
};

const editItem = (supplier) => {
    editingId.value = supplier.id;
    form.name = supplier.name;
    form.phone = supplier.phone ?? '';
    form.email = supplier.email ?? '';
    form.address = supplier.address ?? '';
    form.is_active = supplier.is_active ?? true;
};

const submit = () => {
    if (editingId.value) {
        router.put(route('suppliers.update', { supplier: editingId.value }), { ...form });
        return;
    }

    router.post(route('suppliers.store'), { ...form });
};

const destroy = (supplier) => {
    pendingDelete.value = supplier;
};

const confirmDelete = () => {
    const supplier = pendingDelete.value;
    if (!supplier || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(route('suppliers.destroy', { supplier: supplier.id }), {
        onSuccess: () => {
            pendingDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const filteredSuppliers = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.suppliers;
    }

    return props.suppliers.filter((supplier) =>
        [supplier.name, supplier.phone, supplier.email, supplier.address].some((value) =>
            String(value ?? '').toLowerCase().includes(term),
        ),
    );
});

watch(search, () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredSuppliers.value.length / pageSize)));
const paginatedSuppliers = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredSuppliers.value.slice(start, start + pageSize);
});
const changePage = (page) => {
    currentPage.value = Math.min(Math.max(1, page), totalPages.value);
};
const pageNumbers = computed(() => Array.from({ length: totalPages.value }, (_, index) => index + 1));
const activeSuppliers = computed(() => props.suppliers.filter((supplier) => supplier.is_active).length);
</script>

<template>
    <Head title="Supplier" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="row g-4 mb-4">
            <div class="col-12 col-md-6">
                <div class="summary-panel">
                    <div class="summary-label">Total Supplier</div>
                    <div class="summary-value">{{ props.suppliers.length }}</div>
                    <div class="summary-foot">Mitra aktif dan cadangan</div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="summary-panel">
                    <div class="summary-label">Supplier Aktif</div>
                    <div class="summary-value">{{ activeSuppliers }}</div>
                    <div class="summary-foot">Mitra yang siap dikirim</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-xl-4">
                <div class="section-card">
                    <div class="section-head mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">{{ editingId ? 'Edit Supplier' : 'Tambah Supplier' }}</h3>
                            <div class="text-soft">Data pemasok utama</div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="mb-3">
                            <FormLabel for-id="supplier-name" icon="bi-truck">Nama Supplier</FormLabel>
                            <input id="supplier-name" v-model="form.name" class="form-control" required />
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <FormLabel for-id="supplier-phone" icon="bi-telephone">Telepon</FormLabel>
                                <input id="supplier-phone" v-model="form.phone" class="form-control" />
                            </div>
                            <div class="col-6">
                                <FormLabel for-id="supplier-email" icon="bi-envelope">Email</FormLabel>
                                <input id="supplier-email" v-model="form.email" class="form-control" type="email" />
                            </div>
                        </div>
                        <div class="mt-3">
                            <FormLabel for-id="supplier-address" icon="bi-geo-alt">Alamat</FormLabel>
                            <textarea id="supplier-address" v-model="form.address" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-check mt-3">
                            <input v-model="form.is_active" class="form-check-input" type="checkbox" id="supplier-active" />
                            <label class="form-check-label form-label-with-icon" for="supplier-active">
                                <i class="bi bi-check2-square" aria-hidden="true"></i>
                                Aktif
                            </label>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn-tokoku primary flex-grow-1">{{ editingId ? 'Update' : 'Simpan' }}</button>
                            <button v-if="editingId" type="button" class="btn-tokoku outline" @click="resetForm">Batal</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Daftar Supplier</h3>
                            <div class="text-soft">Pemasok dan mitra pembelian</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <input v-model="search" class="form-control" placeholder="Cari nama, kontak, telepon, atau email..." />
                    </div>

                    <div v-if="filteredSuppliers.length" class="table-wrap">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Telepon</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="supplier in paginatedSuppliers" :key="supplier.id">
                                    <td>
                                        <div class="fw-bold">{{ supplier.name }}</div>
                                        <small class="text-soft">{{ supplier.address || 'Alamat belum diisi' }}</small>
                                    </td>
                                    <td>{{ supplier.phone || '-' }}</td>
                                    <td>{{ supplier.email || '-' }}</td>
                                    <td>
                                        <span class="badge-soft" :class="supplier.is_active ? 'success' : 'warning'">
                                            {{ supplier.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" @click="editItem(supplier)" title="Edit supplier" aria-label="Edit supplier">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="destroy(supplier)" title="Hapus supplier" aria-label="Hapus supplier">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="empty-state">Supplier yang sesuai pencarian tidak ditemukan.</div>

                    <div v-if="filteredSuppliers.length" class="pagination-modern mt-3">
                        <button type="button" class="page-btn" :disabled="currentPage === 1" @click="changePage(currentPage - 1)">Sebelumnya</button>
                        <button
                            v-for="page in pageNumbers"
                            :key="page"
                            type="button"
                            class="page-btn"
                            :class="{ active: currentPage === page }"
                            @click="changePage(page)"
                        >
                            {{ page }}
                        </button>
                        <button type="button" class="page-btn" :disabled="currentPage === totalPages" @click="changePage(currentPage + 1)">Berikutnya</button>
                    </div>
                </div>
            </div>
        </div>
        <DeleteConfirmationModal
            :show="Boolean(pendingDelete)"
            item-type="supplier"
            :item-name="pendingDelete?.name ?? ''"
            :processing="isDeleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
