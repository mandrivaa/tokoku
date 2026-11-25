<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    filters: { type: Object, required: true },
    transactions: { type: Object, required: true },
    summary: { type: Object, required: true },
    cashierPerformance: { type: Array, default: () => [] },
    cashiers: { type: Array, default: () => [] },
    isAdmin: { type: Boolean, default: false },
});

const form = useForm({ ...props.filters });
const statusLabels = {
    pending: 'Menunggu pembayaran',
    pending_verification: 'Menunggu verifikasi',
    paid: 'Lunas',
    rejected: 'Ditolak',
    cancelled: 'Dibatalkan',
};
const cards = computed(() => [
    { key: 'paid_revenue', label: 'Pembayaran terverifikasi', value: money(props.summary.paid_revenue), tone: 'success' },
    { key: 'pending_verification', label: 'Menunggu verifikasi', value: count(props.summary.pending_verification), tone: 'warning' },
    { key: 'pending', label: 'Menunggu pembayaran', value: count(props.summary.pending), tone: 'info' },
    { key: 'paid', label: 'Transaksi lunas', value: count(props.summary.paid), tone: 'primary' },
]);

function money(value = 0) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
}

function count(value = 0) {
    return new Intl.NumberFormat('id-ID').format(Number(value || 0));
}

function dateLabel(value) {
    if (!value) return '-';
    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function applyFilters() {
    form.get(route('payments.index'), { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <Head title="Pembayaran QRIS" />

    <AuthenticatedLayout>
        <header class="section-card payment-heading mb-4">
            <div>
                <span class="payment-eyebrow">Pembayaran manual</span>
                <h2 class="h4 fw-bold mb-1">Dashboard Pembayaran QRIS</h2>
                <p class="text-soft mb-0">Bukti transfer tidak otomatis dianggap lunas. Cocokkan pembayaran di Livin’ Merchant sebelum konfirmasi.</p>
            </div>
        </header>

        <section class="row g-3 mb-4" aria-label="Ringkasan pembayaran">
            <div v-for="card in cards" :key="card.key" class="col-12 col-sm-6 col-xl-3">
                <article class="section-card payment-stat" :class="`payment-stat-${card.tone}`">
                    <span>{{ card.label }}</span>
                    <strong>{{ card.value }}</strong>
                </article>
            </div>
        </section>

        <section v-if="props.isAdmin" class="section-card mb-4">
            <div class="section-head">
                <div>
                    <h3 class="h5 fw-bold mb-1">Performa kasir</h3>
                    <div class="text-soft">Transaksi QRIS lunas dalam rentang tanggal terpilih.</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Kasir</th><th class="text-end">Transaksi lunas</th><th class="text-end">Pendapatan terverifikasi</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="cashier in props.cashierPerformance" :key="cashier.id">
                            <td>{{ cashier.name }}</td>
                            <td class="text-end">{{ count(cashier.paid_transactions) }}</td>
                            <td class="text-end fw-bold">{{ money(cashier.revenue) }}</td>
                        </tr>
                        <tr v-if="!props.cashierPerformance.length">
                            <td colspan="3" class="text-center text-soft py-4">Belum ada transaksi QRIS lunas pada periode ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="section-card mb-4">
            <form class="row g-3 align-items-end" @submit.prevent="applyFilters">
                <div class="col-6 col-lg-2">
                    <FormLabel for-id="payment-start">Dari tanggal</FormLabel>
                    <input id="payment-start" v-model="form.start_date" class="form-control" type="date" required />
                </div>
                <div class="col-6 col-lg-2">
                    <FormLabel for-id="payment-end">Sampai tanggal</FormLabel>
                    <input id="payment-end" v-model="form.end_date" class="form-control" type="date" required />
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <FormLabel for-id="payment-status">Status</FormLabel>
                    <select id="payment-status" v-model="form.status" class="form-select">
                        <option value="">Semua status</option>
                        <option v-for="(label, value) in statusLabels" :key="value" :value="value">{{ label }}</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <FormLabel for-id="payment-search">Invoice / pelanggan</FormLabel>
                    <input id="payment-search" v-model="form.search" class="form-control" type="search" placeholder="Cari transaksi..." />
                </div>
                <div v-if="props.isAdmin" class="col-12 col-sm-6 col-lg-2">
                    <FormLabel for-id="payment-cashier">Kasir</FormLabel>
                    <select id="payment-cashier" v-model="form.cashier_id" class="form-select">
                        <option value="">Semua kasir</option>
                        <option v-for="cashier in props.cashiers" :key="cashier.id" :value="cashier.id">{{ cashier.name }}</option>
                    </select>
                </div>
                <div class="col-12 col-lg-1 d-grid">
                    <button class="btn-tokoku primary" type="submit" :disabled="form.processing">Filter</button>
                </div>
            </form>
        </section>

        <section class="section-card">
            <div class="section-head">
                <div>
                    <h3 class="h5 fw-bold mb-1">Riwayat transaksi QRIS</h3>
                    <div class="text-soft">{{ count(props.transactions.total || 0) }} transaksi pada filter ini</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle payment-table mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Invoice</th>
                            <th>Pelanggan</th>
                            <th>Kasir</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th class="text-center">Bukti</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="transaction in props.transactions.data" :key="transaction.id_transaksi">
                            <td>{{ dateLabel(transaction.tanggal) }}</td>
                            <td class="fw-semibold text-primary">{{ transaction.invoice_number }}</td>
                            <td>{{ transaction.customer }}</td>
                            <td>{{ transaction.cashier }}</td>
                            <td class="text-end fw-bold">{{ money(transaction.total_belanja) }}</td>
                            <td>
                                <span class="payment-status" :class="`status-${transaction.payment_status}`">
                                    {{ statusLabels[transaction.payment_status] || transaction.payment_status }}
                                </span>
                            </td>
                            <td class="text-center">{{ transaction.payment_proof_path ? 'Ada' : 'Belum ada' }}</td>
                            <td class="text-end">
                                <Link :href="route('payments.show', transaction.id_transaksi)" class="btn-tokoku secondary btn-sm">
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!props.transactions.data?.length">
                            <td colspan="8" class="text-center text-soft py-5">Tidak ada transaksi QRIS pada filter ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="props.transactions.links?.length > 3" class="payment-pagination" aria-label="Halaman transaksi">
                <Link
                    v-for="(link, index) in props.transactions.links"
                    :key="`${index}-${link.label}`"
                    :href="link.url || '#'"
                    class="payment-page-link"
                    :class="{ active: link.active, disabled: !link.url }"
                    :aria-disabled="!link.url"
                >
                    {{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}
                </Link>
            </nav>
        </section>
    </AuthenticatedLayout>
</template>

<style scoped>
.payment-heading { display:flex; align-items:center; justify-content:space-between; }
.payment-eyebrow { color:var(--tokoku-primary); font-size:.72rem; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
.payment-stat { display:flex; min-height:110px; flex-direction:column; justify-content:space-between; gap:12px; }
.payment-stat span { color:var(--tokoku-text-soft); font-size:.85rem; }
.payment-stat strong { color:var(--tokoku-text); font-size:1.35rem; overflow-wrap:anywhere; }
.payment-stat-success { border-left:4px solid #16a34a; }
.payment-stat-warning { border-left:4px solid #d97706; }
.payment-stat-info { border-left:4px solid #0284c7; }
.payment-stat-primary { border-left:4px solid #3156cc; }
.payment-table { min-width:850px; }
.payment-table thead th { color:#64748b; font-size:.78rem; white-space:nowrap; }
.payment-status { display:inline-flex; padding:5px 9px; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; }
.status-pending { color:#0369a1; background:#e0f2fe; }
.status-pending_verification { color:#a16207; background:#fef3c7; }
.status-paid { color:#15803d; background:#dcfce7; }
.status-rejected,.status-cancelled { color:#b42318; background:#fee2e2; }
.payment-pagination { display:flex; flex-wrap:wrap; justify-content:center; gap:6px; padding-top:18px; }
.payment-page-link { display:inline-flex; min-width:36px; min-height:36px; align-items:center; justify-content:center; padding:0 10px; border:1px solid var(--tokoku-border); border-radius:9px; color:var(--tokoku-text); text-decoration:none; }
.payment-page-link.active { border-color:var(--tokoku-primary); color:#fff; background:var(--tokoku-primary); }
.payment-page-link.disabled { opacity:.45; pointer-events:none; }
</style>
