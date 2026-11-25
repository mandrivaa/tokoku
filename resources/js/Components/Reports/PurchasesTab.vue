<script setup>
import FormLabel from '@/Components/FormLabel.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Plus, Trash2 } from '@lucide/vue';

const props = defineProps({
    purchases: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const form = useForm({
    supplier_id: '',
    invoice_number: '',
    purchase_date: new Date().toISOString().slice(0, 10),
    notes: '',
    items: [{ product_id: '', quantity: 1, cost_price: '' }],
});

const totalCost = computed(() => form.items.reduce(
    (sum, item) => sum + Number(item.quantity || 0) * Number(item.cost_price || 0),
    0,
));

const openModal = () => {
    form.reset();
    form.purchase_date = new Date().toISOString().slice(0, 10);
    form.items = [{ product_id: '', quantity: 1, cost_price: '' }];
    modalOpen.value = true;
};

const addItem = () => form.items.push({ product_id: '', quantity: 1, cost_price: '' });
const removeItem = (index) => {
    if (form.items.length > 1) form.items.splice(index, 1);
    else form.items = [{ product_id: '', quantity: 1, cost_price: '' }];
};
const submit = () => form.post(route('purchases.store'), {
    preserveScroll: true,
    onSuccess: () => { modalOpen.value = false; form.reset(); },
});

const money = (value = 0) => new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
}).format(Number(value || 0));
const formatDate = (value) => new Date(value).toLocaleDateString('id-ID', {
    day: '2-digit', month: 'short', year: 'numeric',
});
</script>

<template>
    <FormErrorSummary />
    <section class="section-card">
        <div class="section-head">
            <div>
                <h3 class="h5 fw-bold mb-1">Riwayat Pembelian</h3>
                <div class="text-soft">Stok masuk dan pembelian supplier</div>
            </div>
            <button type="button" class="btn-tokoku primary" @click="openModal">
                <Plus :size="18" :stroke-width="1.8" /> Tambah Pembelian
            </button>
        </div>
        <div v-if="props.purchases.length" class="table-wrap">
            <table class="table align-middle">
                <thead><tr><th>Faktur</th><th>Supplier</th><th>Tanggal</th><th>Item</th><th>Total</th></tr></thead>
                <tbody>
                    <tr v-for="purchase in props.purchases" :key="purchase.id">
                        <td>{{ purchase.invoice_number }}</td>
                        <td>{{ purchase.supplier ? purchase.supplier.name : 'Umum' }}</td>
                        <td>{{ formatDate(purchase.purchase_date) }}</td>
                        <td><div v-for="detail in purchase.details" :key="detail.id" class="small text-soft">{{ detail.product_name }} x {{ detail.quantity }}</div></td>
                        <td class="money">{{ money(purchase.total_cost) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="empty-state">Belum ada pembelian stok yang dicatat.</div>
    </section>

    <div v-if="modalOpen" class="modal-backdrop d-block" @click.self="modalOpen = false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form class="modal-content" @submit.prevent="submit">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pembelian</h5>
                    <button type="button" class="btn-close" aria-label="Tutup" @click="modalOpen = false"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <FormLabel for-id="report-purchase-supplier">Supplier</FormLabel>
                            <select id="report-purchase-supplier" v-model="form.supplier_id" class="form-select"><option value="">Pilih supplier</option><option v-for="supplier in props.suppliers" :key="supplier.id" :value="supplier.id">{{ supplier.name }}</option></select>
                        </div>
                        <div class="col-md-6">
                            <FormLabel for-id="report-purchase-invoice">Nomor Faktur</FormLabel>
                            <input id="report-purchase-invoice" v-model="form.invoice_number" class="form-control" required />
                        </div>
                        <div class="col-md-6">
                            <FormLabel for-id="report-purchase-date">Tanggal</FormLabel>
                            <input id="report-purchase-date" v-model="form.purchase_date" type="date" class="form-control" required />
                        </div>
                        <div class="col-12">
                            <FormLabel for-id="report-purchase-notes">Catatan</FormLabel>
                            <textarea id="report-purchase-notes" v-model="form.notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
                        <h6 class="mb-0 fw-bold">Produk</h6>
                        <button type="button" class="btn-tokoku small secondary" @click="addItem"><Plus :size="16" /> Tambah Item</button>
                    </div>
                    <div v-for="(item, index) in form.items" :key="index" class="border rounded-4 p-3 mb-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>Item {{ index + 1 }}</strong>
                            <button type="button" class="btn-tokoku small danger" aria-label="Hapus item" @click="removeItem(index)"><Trash2 :size="16" /></button>
                        </div>
                        <div class="mb-2">
                            <FormLabel :for-id="`report-purchase-product-${index}`">Produk</FormLabel>
                            <select :id="`report-purchase-product-${index}`" v-model="item.product_id" class="form-select" required><option value="">Pilih produk</option><option v-for="product in props.products" :key="product.id" :value="product.id">{{ product.name }}</option></select>
                        </div>
                        <div class="row g-2">
                            <div class="col-5"><FormLabel :for-id="`report-purchase-quantity-${index}`">Qty</FormLabel><input :id="`report-purchase-quantity-${index}`" v-model.number="item.quantity" type="number" min="1" class="form-control" required /></div>
                            <div class="col-7"><FormLabel :for-id="`report-purchase-price-${index}`">Harga Beli</FormLabel><input :id="`report-purchase-price-${index}`" v-model.number="item.cost_price" type="number" min="0" class="form-control" required /></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between fw-bold"><span>Total Pembelian</span><span>{{ money(totalCost) }}</span></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-tokoku secondary" @click="modalOpen = false">Batal</button>
                    <button type="submit" class="btn-tokoku primary" :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Simpan Pembelian' }}</button>
                </div>
            </form>
        </div>
    </div>
</template>
