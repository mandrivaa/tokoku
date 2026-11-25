<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useReducedMotion } from '@vueuse/motion';
import {
    Award,
    Banknote,
    ChartNoAxesCombined,
    FileText,
    Package,
    Printer,
    RefreshCw,
    Search,
    ShoppingBag,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps({
    filters: { type: Object, required: true },
    periodLabel: { type: String, default: '' },
    summary: {
        type: Object,
        default: () => ({
            total_revenue: 0,
            total_transactions: 0,
            total_products: 0,
            total_discount: 0,
            total_customers: 0,
        }),
    },
    transactions: {
        type: Object,
        default: () => ({ data: [], links: [], from: 0, to: 0, total: 0 }),
    },
    cashiers: { type: Array, default: () => [] },
    companyName: { type: String, default: 'TOKO MANDRIVA' },
});

const page = usePage();
const reducedMotion = useReducedMotion();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const form = useForm({
    period: props.filters.period,
    date: props.filters.date,
    month: props.filters.month,
    year: props.filters.year,
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
    customer: props.filters.customer,
    invoice: props.filters.invoice,
    product: props.filters.product,
    payment_status: props.filters.payment_status,
    cashier_id: props.filters.cashier_id,
});

const query = computed(() => ({
    period: props.filters.period,
    date: props.filters.date,
    month: props.filters.month,
    year: props.filters.year,
    start_date: props.filters.period === 'custom' ? props.filters.start_date : undefined,
    end_date: props.filters.period === 'custom' ? props.filters.end_date : undefined,
    customer: props.filters.customer || undefined,
    invoice: props.filters.invoice || undefined,
    product: props.filters.product || undefined,
    payment_status: props.filters.payment_status || undefined,
    cashier_id: isAdmin.value ? (props.filters.cashier_id || undefined) : undefined,
}));

const pdfUrl = computed(() => route('reports.pdf', query.value));
const printUrl = computed(() => route('reports.print', query.value));

const cards = computed(() => [
    { label: 'Total Pendapatan', value: money(props.summary.total_revenue), icon: Banknote, tone: 'success' },
    { label: 'Total Transaksi', value: count(props.summary.total_transactions), icon: ShoppingBag, tone: 'primary' },
    { label: 'Produk Terjual', value: count(props.summary.total_products), icon: Package, tone: 'warning' },
    { label: 'Total Diskon', value: money(props.summary.total_discount), icon: ChartNoAxesCombined, tone: 'danger' },
    { label: 'Pelanggan Bertransaksi', value: count(props.summary.total_customers), icon: UsersRound, tone: 'info' },
    { label: 'Penjualan Member', value: money(props.summary.membership_sales), icon: Award, tone: 'primary' },
    { label: 'Diskon Member', value: money(props.summary.membership_discounts), icon: ChartNoAxesCombined, tone: 'warning' },
    { label: 'Poin Member', value: count(props.summary.points_earned), icon: UsersRound, tone: 'success' },
]);

const money = (value = 0) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));

const count = (value = 0) => new Intl.NumberFormat('id-ID').format(Number(value || 0));

const dateLabel = (value) => {
    if (!value) return '-';
    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const applyFilters = () => {
    form.get(route('reports.index'), {
        preserveScroll: true,
        preserveState: true,
    });
};

const paginationLabel = (label) => {
    if (label.includes('Previous')) return '‹ Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya ›';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <Head title="Laporan Penjualan" />

    <AuthenticatedLayout>
        <FormErrorSummary />

        <header
            v-motion
            :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 8 }"
            :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 220 } }"
            class="report-heading section-card mb-4"
        >
            <div>
                <span class="report-eyebrow">{{ props.companyName }}</span>
                <h2>Laporan Penjualan</h2>
                <p>{{ props.periodLabel }} <span v-if="!isAdmin">· Transaksi saya</span></p>
            </div>
            <div class="report-export-actions">
                <a :href="pdfUrl" class="btn-tokoku secondary">
                    <FileText :size="18" :stroke-width="1.8" aria-hidden="true" />
                    Export PDF
                </a>
                <a :href="printUrl" target="_blank" rel="noopener" class="btn-tokoku primary">
                    <Printer :size="18" :stroke-width="1.8" aria-hidden="true" />
                    Print
                </a>
            </div>
        </header>

        <section class="row g-3 mb-4" aria-label="Ringkasan laporan">
            <div v-for="(card, index) in cards" :key="card.label" class="col-12 col-sm-6 col-xl-3">
                <article
                    v-motion
                    :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 10 }"
                    :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 220, delay: index * 45 } }"
                    class="report-stat-card"
                    :class="`tone-${card.tone}`"
                >
                    <div class="report-stat-icon">
                        <component :is="card.icon" :size="20" :stroke-width="1.8" aria-hidden="true" />
                    </div>
                    <div class="report-stat-label">{{ card.label }}</div>
                    <div class="report-stat-value">{{ card.value }}</div>
                </article>
            </div>
        </section>

        <section class="section-card mb-4">
            <div class="section-head">
                <div>
                    <h3 class="h5 fw-bold mb-1">Filter Laporan</h3>
                    <div class="text-soft">Periode, transaksi, pelanggan, dan pembayaran</div>
                </div>
            </div>

            <form class="row g-3 align-items-end" @submit.prevent="applyFilters">
                <div class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-period" icon="bi-calendar-event">Periode</FormLabel>
                    <select id="report-period" v-model="form.period" class="form-select">
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                        <option value="custom">Rentang tanggal</option>
                    </select>
                </div>

                <div v-if="form.period === 'daily' || form.period === 'weekly'" class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-date">Tanggal acuan</FormLabel>
                    <input id="report-date" v-model="form.date" type="date" class="form-control" />
                </div>
                <template v-else-if="form.period === 'monthly'">
                    <div class="col-6 col-xl-2">
                        <FormLabel for-id="report-month">Bulan</FormLabel>
                        <select id="report-month" v-model="form.month" class="form-select">
                            <option v-for="month in 12" :key="month" :value="month">{{ new Date(2000, month - 1).toLocaleDateString('id-ID', { month: 'long' }) }}</option>
                        </select>
                    </div>
                    <div class="col-6 col-xl-2">
                        <FormLabel for-id="report-year">Tahun</FormLabel>
                        <input id="report-year" v-model.number="form.year" type="number" min="2000" max="2100" class="form-control" />
                    </div>
                </template>
                <div v-else-if="form.period === 'yearly'" class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-year">Tahun</FormLabel>
                    <input id="report-year" v-model.number="form.year" type="number" min="2000" max="2100" class="form-control" />
                </div>
                <template v-else>
                    <div class="col-6 col-xl-2">
                        <FormLabel for-id="report-start">Tanggal mulai</FormLabel>
                        <input id="report-start" v-model="form.start_date" type="date" class="form-control" required />
                    </div>
                    <div class="col-6 col-xl-2">
                        <FormLabel for-id="report-end">Tanggal akhir</FormLabel>
                        <input id="report-end" v-model="form.end_date" type="date" class="form-control" required />
                    </div>
                </template>

                <div class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-customer">Pelanggan</FormLabel>
                    <input id="report-customer" v-model="form.customer" type="search" class="form-control" placeholder="Cari nama pelanggan" />
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-invoice">No. Invoice</FormLabel>
                    <input id="report-invoice" v-model="form.invoice" type="search" class="form-control" placeholder="Cari invoice" />
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-product">Nama Produk</FormLabel>
                    <input id="report-product" v-model="form.product" type="search" class="form-control" placeholder="Cari produk" />
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-payment-status">Status Pembayaran</FormLabel>
                    <select id="report-payment-status" v-model="form.payment_status" class="form-select">
                        <option value="">Semua status</option>
                        <option value="pending">Menunggu pembayaran</option>
                        <option value="pending_verification">Menunggu verifikasi</option>
                        <option value="paid">Lunas</option>
                        <option value="rejected">Ditolak</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div v-if="isAdmin" class="col-12 col-sm-6 col-xl-3">
                    <FormLabel for-id="report-cashier">Kasir</FormLabel>
                    <select id="report-cashier" v-model="form.cashier_id" class="form-select">
                        <option value="">Semua kasir</option>
                        <option v-for="cashier in props.cashiers" :key="cashier.id" :value="cashier.id">{{ cashier.name }}</option>
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 justify-content-end">
                    <Link :href="route('reports.index')" class="btn-tokoku secondary">
                        <RefreshCw :size="17" :stroke-width="1.8" aria-hidden="true" />
                        Reset Filter
                    </Link>
                    <button type="submit" class="btn-tokoku primary" :disabled="form.processing">
                        <Search :size="17" :stroke-width="1.8" aria-hidden="true" />
                        {{ form.processing ? 'Memuat...' : 'Terapkan Filter' }}
                    </button>
                </div>
            </form>
        </section>

        <section class="section-card report-table-card">
            <div class="section-head flex-wrap">
                <div>
                    <h3 class="h5 fw-bold mb-1">Transaksi</h3>
                    <div class="text-soft">
                        Menampilkan {{ props.transactions.from || 0 }}–{{ props.transactions.to || 0 }}
                        dari {{ count(props.transactions.total || 0) }} invoice
                    </div>
                </div>
            </div>

            <div v-if="props.transactions.data?.length" class="report-table-wrap">
                <table class="table align-middle report-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>No. Invoice</th>
                            <th>Produk</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Diskon</th>
                            <th class="text-end">Total</th>
                            <th>Metode Pembayaran</th>
                            <th>Status</th>
                            <th>Kasir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(transaction, index) in props.transactions.data" :key="transaction.id_transaksi">
                            <td>{{ (props.transactions.from || 1) + index }}</td>
                            <td>{{ dateLabel(transaction.tanggal) }}</td>
                            <td class="fw-semibold">{{ transaction.nama_pelanggan }}</td>
                            <td class="invoice-cell">{{ transaction.invoice_number }}</td>
                            <td>
                                <div v-for="(product, productIndex) in transaction.products" :key="`${transaction.id_transaksi}-${productIndex}`" class="report-product-line">
                                    <span>{{ product.nama_produk }} × {{ product.jumlah }}</span>
                                </div>
                                <span v-if="!transaction.products.length" class="text-soft">—</span>
                            </td>
                            <td class="text-end">{{ count(transaction.total_qty) }}</td>
                            <td class="text-end">
                                <div v-for="(product, productIndex) in transaction.products" :key="`${transaction.id_transaksi}-price-${productIndex}`">{{ money(product.harga) }}</div>
                                <span v-if="!transaction.products.length">—</span>
                            </td>
                            <td class="text-end text-danger">{{ money(transaction.diskon) }}</td>
                            <td class="text-end fw-bold">{{ money(transaction.total_belanja) }}</td>
                            <td>
                                <span class="payment-badge" :class="transaction.payment_method === 'qris' ? 'qris' : 'cash'">
                                    {{ transaction.payment_method_label }}
                                </span>
                            </td>
                            <td>
                                <span class="report-status-badge" :class="`status-${transaction.payment_status}`">
                                    {{ {
                                        pending: 'Menunggu bayar',
                                        pending_verification: 'Menunggu verifikasi',
                                        paid: 'Lunas',
                                        rejected: 'Ditolak',
                                        cancelled: 'Dibatalkan',
                                    }[transaction.payment_status] || transaction.payment_status }}
                                </span>
                            </td>
                            <td>{{ transaction.kasir }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5">Total seluruh hasil filter</th>
                            <th class="text-end">{{ count(props.summary.total_products) }}</th>
                            <th></th>
                            <th class="text-end">{{ money(props.summary.total_discount) }}</th>
                            <th class="text-end">{{ money(props.summary.total_revenue) }}</th>
                            <th colspan="3"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div v-else class="report-empty-state">
                <div class="report-empty-icon"><Search :size="24" :stroke-width="1.7" /></div>
                <h4>Tidak ada transaksi</h4>
                <p>Ubah rentang tanggal atau filter pencarian untuk melihat hasil lainnya.</p>
            </div>

            <nav v-if="props.transactions.links?.length > 3" class="report-pagination" aria-label="Pagination transaksi">
                <Link
                    v-for="(link, index) in props.transactions.links"
                    :key="`${index}-${link.label}`"
                    :href="link.url || '#'"
                    class="report-page-link"
                    :class="{ active: link.active, disabled: !link.url }"
                    :aria-disabled="!link.url"
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ paginationLabel(link.label) }}
                </Link>
            </nav>
        </section>
    </AuthenticatedLayout>
</template>

<style scoped>
.report-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.report-eyebrow {
    color: var(--tokoku-primary);
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
}

.report-heading h2 {
    margin: 4px 0;
    color: var(--tokoku-text);
    font-size: 1.45rem;
    font-weight: 800;
}

.report-heading p {
    margin: 0;
    color: var(--tokoku-text-soft);
}

.report-export-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.report-export-actions .btn-tokoku {
    text-decoration: none;
}

.report-stat-card {
    height: 100%;
    min-height: 132px;
    padding: 18px;
    border: 1px solid var(--tokoku-border);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 8px 24px rgba(37, 47, 64, .045);
    transition: transform 160ms ease, box-shadow 160ms ease;
}

.report-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37, 47, 64, .09);
}

.report-stat-icon {
    display: grid;
    width: 38px;
    height: 38px;
    margin-bottom: 12px;
    place-items: center;
    border-radius: 12px;
}

.tone-success .report-stat-icon { color: #15803d; background: #dcfce7; }
.tone-primary .report-stat-icon { color: #3156cc; background: #e8edff; }
.tone-warning .report-stat-icon { color: #b45309; background: #fff2d6; }
.tone-danger .report-stat-icon { color: #b42318; background: #fee4e2; }
.tone-info .report-stat-icon { color: #0369a1; background: #e0f2fe; }

.report-stat-label {
    color: var(--tokoku-text-soft);
    font-size: .8rem;
    font-weight: 600;
}

.report-stat-value {
    margin-top: 4px;
    color: var(--tokoku-text);
    font-size: 1.25rem;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.report-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.report-table {
    min-width: 1280px;
    margin-bottom: 0;
}

.report-table thead th {
    padding: 13px 10px;
    background: #f5f7fc;
    color: #556176;
    font-size: .75rem;
    white-space: nowrap;
}

.report-table tbody td {
    padding: 12px 10px;
    font-size: .82rem;
    vertical-align: top;
}

.report-table tfoot th {
    padding: 14px 10px;
    border-top: 2px solid #dfe5f0;
    background: #f7f8fc;
    font-size: .82rem;
}

.invoice-cell {
    color: #3156cc;
    font-weight: 700;
    white-space: nowrap;
}

.report-product-line {
    min-width: 120px;
    margin-bottom: 4px;
}

.payment-badge {
    display: inline-flex;
    padding: 5px 9px;
    border-radius: 999px;
    font-size: .73rem;
    font-weight: 700;
    white-space: nowrap;
}

.payment-badge.cash { color: #166534; background: #dcfce7; }
.payment-badge.qris { color: #1d4ed8; background: #dbeafe; }
.report-status-badge { display:inline-flex; padding:5px 8px; border-radius:999px; background:#e2e8f0; font-size:.7rem; font-weight:700; white-space:nowrap; }
.report-status-badge.status-paid { color:#15803d; background:#dcfce7; }
.report-status-badge.status-pending_verification { color:#a16207; background:#fef3c7; }
.report-status-badge.status-pending { color:#0369a1; background:#e0f2fe; }
.report-status-badge.status-rejected,.report-status-badge.status-cancelled { color:#b42318; background:#fee2e2; }

.report-empty-state {
    display: grid;
    min-height: 240px;
    padding: 30px;
    justify-items: center;
    align-content: center;
    text-align: center;
}

.report-empty-icon {
    display: grid;
    width: 48px;
    height: 48px;
    margin-bottom: 12px;
    place-items: center;
    border-radius: 16px;
    background: #eef2ff;
    color: #425bd1;
}

.report-empty-state h4 {
    margin: 0 0 4px;
    font-size: 1rem;
    font-weight: 800;
}

.report-empty-state p {
    margin: 0;
    color: var(--tokoku-text-soft);
}

.report-pagination {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 6px;
    padding-top: 20px;
}

.report-page-link {
    display: inline-flex;
    min-width: 38px;
    min-height: 38px;
    padding: 0 11px;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--tokoku-border);
    border-radius: 10px;
    color: var(--tokoku-text);
    background: #fff;
    font-size: .82rem;
    text-decoration: none;
    transition: color 140ms ease, background 140ms ease, transform 140ms ease;
}

.report-page-link:hover:not(.disabled) {
    transform: translateY(-1px);
    border-color: var(--tokoku-primary);
    color: var(--tokoku-primary);
}

.report-page-link.active {
    border-color: var(--tokoku-primary);
    background: var(--tokoku-primary);
    color: #fff;
}

.report-page-link.disabled {
    opacity: .45;
    pointer-events: none;
}

@media (max-width: 767.98px) {
    .report-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .report-export-actions {
        width: 100%;
    }

    .report-export-actions .btn-tokoku {
        flex: 1;
        justify-content: center;
    }
}

@media (prefers-reduced-motion: reduce) {
    .report-stat-card,
    .report-page-link {
        transition: none;
    }
}
</style>
