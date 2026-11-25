<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const props = defineProps({
    promotions: Array,
});

const form = reactive({
    name: '',
    code: '',
    description: '',
    type: 'percentage',
    value: 0,
    min_purchase: 0,
    is_active: true,
    start_date: '',
    end_date: '',
});

const editingId = ref(null);
const pendingDelete = ref(null);
const isDeleting = ref(false);

const resetForm = () => {
    editingId.value = null;
    form.name = '';
    form.code = '';
    form.description = '';
    form.type = 'percentage';
    form.value = 0;
    form.min_purchase = 0;
    form.is_active = true;
    form.start_date = '';
    form.end_date = '';
};

const editItem = (promotion) => {
    editingId.value = promotion.id;
    form.name = promotion.name;
    form.code = promotion.code;
    form.description = promotion.description ?? '';
    form.type = promotion.type;
    form.value = promotion.value;
    form.min_purchase = promotion.min_purchase ?? 0;
    form.is_active = promotion.is_active ?? true;
    form.start_date = promotion.start_date ?? '';
    form.end_date = promotion.end_date ?? '';
};

const submit = () => {
    if (editingId.value) {
        router.put(route('promotions.update', { promotion: editingId.value }), { ...form });
        return;
    }

    router.post(route('promotions.store'), { ...form });
};

const destroy = (promotion) => {
    pendingDelete.value = promotion;
};

const confirmDelete = () => {
    const promotion = pendingDelete.value;
    if (!promotion || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(route('promotions.destroy', { promotion: promotion.id }), {
        onSuccess: () => {
            pendingDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const money = (value = 0) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
</script>

<template>
    <Head title="Promo" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="row g-4">
            <div class="col-12 col-xl-4">
                <div class="section-card">
                    <div class="section-head mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">{{ editingId ? 'Edit Promo' : 'Tambah Promo' }}</h3>
                            <div class="text-soft">Kelola kupon dan potongan penjualan</div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="mb-3">
                            <FormLabel for-id="promotion-name" icon="bi-ticket-perforated">Nama Promo</FormLabel>
                            <input id="promotion-name" v-model="form.name" class="form-control" required />
                        </div>

                        <div class="mb-3">
                            <FormLabel for-id="promotion-code" icon="bi-tag">Kode Promo</FormLabel>
                            <input id="promotion-code" v-model="form.code" class="form-control" placeholder="FLASH50" required />
                        </div>

                        <div class="mb-3">
                            <FormLabel for-id="promotion-description" icon="bi-card-text">Deskripsi</FormLabel>
                            <textarea id="promotion-description" v-model="form.description" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-6">
                                <FormLabel for-id="promotion-type" icon="bi-sliders">Tipe</FormLabel>
                                <select id="promotion-type" v-model="form.type" class="form-select">
                                    <option value="percentage">Persentase</option>
                                    <option value="fixed">Nominal Tetap</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <FormLabel for-id="promotion-value" icon="bi-percent">Nilai</FormLabel>
                                <input id="promotion-value" v-model.number="form.value" type="number" min="0" step="0.01" class="form-control" required />
                            </div>
                        </div>

                        <div class="mt-3">
                            <FormLabel for-id="promotion-min-purchase" icon="bi-cart-check">Minimal Pembelian</FormLabel>
                            <input id="promotion-min-purchase" v-model.number="form.min_purchase" type="number" min="0" step="1000" class="form-control" />
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-6">
                                <FormLabel for-id="promotion-start-date" icon="bi-calendar-event">Mulai</FormLabel>
                                <input id="promotion-start-date" v-model="form.start_date" type="date" class="form-control" />
                            </div>
                            <div class="col-6">
                                <FormLabel for-id="promotion-end-date" icon="bi-calendar-check">Selesai</FormLabel>
                                <input id="promotion-end-date" v-model="form.end_date" type="date" class="form-control" />
                            </div>
                        </div>

                        <div class="form-check mt-3">
                            <input v-model="form.is_active" class="form-check-input" type="checkbox" id="promo-active" />
                            <label class="form-check-label form-label-with-icon" for="promo-active">
                                <i class="bi bi-check2-square" aria-hidden="true"></i>
                                Aktif
                            </label>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn-tokoku primary flex-grow-1">{{ editingId ? 'Update Promo' : 'Simpan Promo' }}</button>
                            <button v-if="editingId" type="button" class="btn-tokoku outline" @click="resetForm">Batal</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Daftar Promo</h3>
                            <div class="text-soft">Campaign diskon aktif dan terjadwal</div>
                        </div>
                    </div>

                    <div v-if="promotions.length" class="table-wrap">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Kode</th>
                                    <th>Nilai</th>
                                    <th>Minimal</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="promotion in promotions" :key="promotion.id">
                                    <td>
                                        <div class="fw-bold">{{ promotion.name }}</div>
                                        <small class="text-soft">{{ promotion.description || '-' }}</small>
                                    </td>
                                    <td class="fw-semibold">{{ promotion.code }}</td>
                                    <td>{{ promotion.type === 'percentage' ? `${promotion.value}%` : money(promotion.value) }}</td>
                                    <td>{{ money(promotion.min_purchase) }}</td>
                                    <td>
                                        <span class="badge-soft" :class="promotion.is_active ? 'success' : 'warning'">
                                            {{ promotion.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" @click="editItem(promotion)" title="Edit promo" aria-label="Edit promo">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="destroy(promotion)" title="Hapus promo" aria-label="Hapus promo">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="empty-state">Belum ada promo yang dibuat.</div>
                </div>
            </div>
        </div>
        <DeleteConfirmationModal
            :show="Boolean(pendingDelete)"
            item-type="promo"
            :item-name="pendingDelete?.name ?? ''"
            :processing="isDeleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
