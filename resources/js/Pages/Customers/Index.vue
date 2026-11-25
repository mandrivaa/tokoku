<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import { Pencil, Plus, Save, Trash2, X } from '@lucide/vue';

const props = defineProps({
    customers: Array,
    canManageCustomers: {
        type: Boolean,
        default: false,
    },
});

const search = ref('');
const pageSize = 7;
const currentPage = ref(1);
const form = reactive({ nama_pelanggan: '', kota: '' });
const editingId = ref(null);
const pendingDelete = ref(null);
const isDeleting = ref(false);

const reset = () => {
    editingId.value = null;
    form.nama_pelanggan = '';
    form.kota = '';
};

const submit = () => {
    const payload = { ...form };

    if (editingId.value) {
        router.put(route('customers.update', { customer: editingId.value }), payload);
        return;
    }

    router.post(route('customers.store'), payload);
};

const edit = (customer) => {
    editingId.value = customer.id_pelanggan;
    form.nama_pelanggan = customer.nama_pelanggan;
    form.kota = customer.kota;
};

const destroy = (customer) => {
    pendingDelete.value = customer;
};

const confirmDelete = () => {
    const customer = pendingDelete.value;
    if (!customer || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(route('customers.destroy', { customer: customer.id_pelanggan }), {
        onSuccess: () => {
            pendingDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const filteredCustomers = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.customers;
    }

    return props.customers.filter((customer) =>
        [customer.id_pelanggan, customer.nama_pelanggan, customer.kota].some((value) =>
            String(value).toLowerCase().includes(term),
        ),
    );
});

watch(search, () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredCustomers.value.length / pageSize)));
const paginatedCustomers = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredCustomers.value.slice(start, start + pageSize);
});
const changePage = (page) => {
    currentPage.value = Math.min(Math.max(1, page), totalPages.value);
};
const pageNumbers = computed(() => Array.from({ length: totalPages.value }, (_, index) => index + 1));
</script>

<template>
    <Head title="Pelanggan" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="row g-4 mb-4">
            <div class="col-12 col-md-6">
                <div class="summary-panel">
                    <div class="summary-label">Total Pelanggan</div>
                    <div class="summary-value">{{ props.customers.length }}</div>
                    <div class="summary-foot">Aktif terdaftar</div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="summary-panel">
                    <div class="summary-label">Wilayah</div>
                    <div class="summary-value">{{ new Set(props.customers.map((customer) => customer.kota)).size }}</div>
                    <div class="summary-foot">Kota berbeda</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div v-if="props.canManageCustomers" class="col-12 col-xl-4">
                <div class="section-card">
                    <div class="section-head mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">
                                <Pencil v-if="editingId" :size="19" :stroke-width="1.8" aria-hidden="true" />
                                <Plus v-else :size="19" :stroke-width="1.8" aria-hidden="true" />
                                {{ editingId ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}
                            </h3>
                            <div class="text-soft">Data pelanggan toko</div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="mb-3">
                            <FormLabel for-id="customer-name" icon="bi-person">Nama Pelanggan</FormLabel>
                            <input id="customer-name" v-model="form.nama_pelanggan" class="form-control" required />
                        </div>
                        <div class="mb-3">
                            <FormLabel for-id="customer-city" icon="bi-geo-alt">Kota</FormLabel>
                            <input id="customer-city" v-model="form.kota" class="form-control" required />
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-tokoku primary flex-grow-1">
                                <Save :size="18" :stroke-width="1.8" aria-hidden="true" />
                                {{ editingId ? 'Update Pelanggan' : 'Simpan Pelanggan' }}
                            </button>
                            <button type="button" class="btn-tokoku outline" v-if="editingId" @click="reset">
                                <X :size="18" :stroke-width="1.8" aria-hidden="true" />
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Daftar Pelanggan</h3>
                            <div class="text-soft">Riwayat pelanggan TOKO MANDRIVA</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <input v-model="search" class="form-control" placeholder="Cari pelanggan atau kota..." />
                    </div>

                    <div v-if="filteredCustomers.length" class="table-wrap">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Kota</th>
                                    <th v-if="props.canManageCustomers">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="customer in paginatedCustomers" :key="customer.id_pelanggan">
                                    <td>#{{ customer.id_pelanggan }}</td>
                                    <td>{{ customer.nama_pelanggan }}</td>
                                    <td>{{ customer.kota }}</td>
                                    <td v-if="props.canManageCustomers">
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" @click="edit(customer)" title="Edit pelanggan" aria-label="Edit pelanggan">
                                                <Pencil :size="17" :stroke-width="1.8" aria-hidden="true" />
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="destroy(customer)" title="Hapus pelanggan" aria-label="Hapus pelanggan">
                                                <Trash2 :size="17" :stroke-width="1.8" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="empty-state">Pelanggan yang sesuai pencarian tidak ditemukan.</div>

                    <div v-if="filteredCustomers.length" class="pagination-modern mt-3">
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
            item-type="pelanggan"
            :item-name="pendingDelete?.nama_pelanggan ?? ''"
            :processing="isDeleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
