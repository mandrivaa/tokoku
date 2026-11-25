<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    products: Array,
    adjustments: Array,
});

const form = reactive({
    product_id: '',
    adjustment_type: 'in',
    quantity: 1,
    reason: '',
    reference: '',
});

const submit = () => {
    router.post(route('stock-adjustments.store'), { ...form });
};

const formatDate = (value) =>
    new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
</script>

<template>
    <Head title="Stok Opname" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="row g-4">
            <div class="col-12 col-xl-4">
                <div class="section-card">
                    <div class="section-head mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Penyesuaian Stok</h3>
                            <div class="text-soft">Catat stok masuk / keluar manual</div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="mb-3">
                            <FormLabel for-id="adjustment-product" icon="bi-box-seam">Produk</FormLabel>
                            <select id="adjustment-product" v-model="form.product_id" class="form-select" required>
                                <option value="">Pilih produk</option>
                                <option v-for="product in products" :key="product.id" :value="product.id">
                                    {{ product.name }} (Stok: {{ product.stock }})
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <FormLabel for-id="adjustment-type" icon="bi-arrow-left-right">Jenis Penyesuaian</FormLabel>
                            <select id="adjustment-type" v-model="form.adjustment_type" class="form-select" required>
                                <option value="in">Stok Masuk</option>
                                <option value="out">Stok Keluar</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <FormLabel for-id="adjustment-quantity" icon="bi-123">Jumlah</FormLabel>
                            <input id="adjustment-quantity" v-model.number="form.quantity" type="number" min="1" class="form-control" required />
                        </div>

                        <div class="mb-3">
                            <FormLabel for-id="adjustment-reason" icon="bi-chat-left-text">Alasan</FormLabel>
                            <input id="adjustment-reason" v-model="form.reason" class="form-control" placeholder="Contoh: opname bulanan, rusak, retur" required />
                        </div>

                        <div class="mb-3">
                            <FormLabel for-id="adjustment-reference" icon="bi-receipt">Referensi</FormLabel>
                            <input id="adjustment-reference" v-model="form.reference" class="form-control" placeholder="No. dokumen / catatan" />
                        </div>

                        <button type="submit" class="btn-tokoku primary w-100">Simpan Penyesuaian</button>
                    </form>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Riwayat Penyesuaian</h3>
                            <div class="text-soft">Catatan perubahan stok</div>
                        </div>
                    </div>

                    <div v-if="adjustments.length" class="table-wrap">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Jenis</th>
                                    <th>Jumlah</th>
                                    <th>Alasan</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="adjustment in adjustments" :key="adjustment.id">
                                    <td>{{ adjustment.product ? adjustment.product.name : '-' }}</td>
                                    <td>
                                        <span class="badge-soft" :class="adjustment.adjustment_type === 'in' ? 'success' : 'warning'">
                                            {{ adjustment.adjustment_type === 'in' ? 'Masuk' : 'Keluar' }}
                                        </span>
                                    </td>
                                    <td>{{ adjustment.quantity }}</td>
                                    <td>{{ adjustment.reason }}</td>
                                    <td>{{ formatDate(adjustment.created_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="empty-state">Belum ada penyesuaian stok yang tercatat.</div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
