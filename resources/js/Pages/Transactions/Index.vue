<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import JsBarcode from 'jsbarcode';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    transactions: {
        type: Array,
        default: () => [],
    },
});

const selectedTransaction = ref(null);
const search = ref('');
const pageSize = 7;
const currentPage = ref(1);

const filteredTransactions = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) return props.transactions;

    return props.transactions.filter((transaction) => {
        const customer = transaction.customer
            ? transaction.customer.nama_pelanggan
            : 'Umum';

        const products = (transaction.details || [])
            .map(detail => detail.nama_produk)
            .join(' ');

        return [
            String(transaction.id_transaksi),
            customer,
            products,
        ].some(value => String(value).toLowerCase().includes(term));
    });
});

watch(search, () => {
    currentPage.value = 1;
});

const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredTransactions.value.length / pageSize))
);

const paginatedTransactions = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredTransactions.value.slice(start, start + pageSize);
});

const changePage = (page) => {
    currentPage.value = Math.min(
        Math.max(1, page),
        totalPages.value
    );
};

const pageNumbers = computed(() =>
    Array.from({ length: totalPages.value }, (_, index) => index + 1)
);

const summary = computed(() => {
    const paidTransactions = props.transactions.filter((transaction) => transaction.payment_status === 'paid');
    const totalRevenue = paidTransactions.reduce(
        (sum, transaction) =>
            sum + Number(transaction.total_belanja || 0),
        0
    );

    return {
        totalRevenue,
        totalOrders: paidTransactions.length,
        averageOrder: paidTransactions.length
            ? totalRevenue / paidTransactions.length
            : 0,
    };
});

const money = (value = 0) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));

const formatDate = (value) => {
    if (!value) return '-';

    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const receiptItems = computed(() => {
    if (!selectedTransaction.value?.details) return [];

    return selectedTransaction.value.details.map(detail => ({
        id: detail.id_detail,
        name: detail.nama_produk,
        qty: Number(detail.jumlah || 0),
        price: Number(detail.harga || 0),
        total: Number(detail.harga || 0) * Number(detail.jumlah || 0),
    }));
});

const receiptSubtotal = computed(() =>
    receiptItems.value.reduce((sum, item) => sum + item.total, 0)
);

const receiptDiscount = computed(() =>
    Number(selectedTransaction.value?.diskon || 0)
);

const receiptMemberDiscount = computed(() =>
    Number(selectedTransaction.value?.membership_discount || 0)
);

const transactionBarcode = computed(() => {
    const transactionId = selectedTransaction.value?.id_transaksi;
    return transactionId ? `TRX-${String(transactionId).padStart(8, '0')}` : '';
});

const renderReceiptBarcode = (element) => {
    if (!element || !transactionBarcode.value) return;

    JsBarcode(element, transactionBarcode.value, {
        format: 'CODE128',
        width: 1.2,
        height: 44,
        displayValue: true,
        fontSize: 12,
        margin: 0,
        lineColor: '#000000',
        background: '#ffffff',
    });
};

const openReceipt = (transaction) => {
    if (transaction.payment_status !== 'paid') {
        window.location.assign(route('payments.show', transaction.id_transaksi));
        return;
    }

    selectedTransaction.value = transaction;
};

const closeReceipt = () => {
    selectedTransaction.value = null;
};

</script>

<template>
    <Head title="Transaksi TOKOKU" />

    <AuthenticatedLayout>
        <div class="transaction-page">

            <div class="page-heading mb-4 no-print">
                <div>
                    <span class="heading-label">TOKOKU MANAGEMENT</span>
                    <h2>Transaksi</h2>
                    <p>Kelola dan pantau seluruh transaksi penjualan toko.</p>
                </div>
            </div>

            <!-- NOTA -->
            <div
                v-if="selectedTransaction"
                class="receipt-preview card-shell mb-4"
            >
                <div class="receipt-toolbar no-print">
                    <div>
                        <h3>Nota Transaksi</h3>
                        <p>
                            Nomor transaksi
                            #{{ selectedTransaction.id_transaksi }}
                        </p>
                    </div>

                    <div class="receipt-actions">
                        <button
                            type="button"
                            class="btn-tokoku secondary"
                            @click="closeReceipt"
                        >
                            Tutup
                        </button>

                        <a
                            class="btn-tokoku primary text-decoration-none"
                            :href="route('transactions.receipt', selectedTransaction.id_transaksi)"
                            target="_blank"
                            rel="noopener"
                        >
                            <i class="bi bi-printer"></i>
                            Cetak Nota
                        </a>
                    </div>
                </div>

                <div id="receipt" class="receipt-print">
                    <div class="receipt-header">
                        <div class="receipt-logo">
                            <i class="bi bi-shop"></i>
                        </div>

                        <h2>TOKOKU</h2>
                        <p>Mandriva Rosyid Ibrahim</p>
                        <p>XII RPL 2</p>
                    </div>

                    <div class="receipt-divider"></div>

                    <div class="receipt-information">
                        <div>
                            <span>No. Invoice</span>
                            <strong>{{ selectedTransaction.invoice_number || `#${selectedTransaction.id_transaksi}` }}</strong>
                        </div>

                        <div>
                            <span>Tanggal</span>
                            <strong>{{ formatDate(selectedTransaction.tanggal) }}</strong>
                        </div>

                        <div>
                            <span>Pelanggan</span>
                            <strong>
                                {{
                                    selectedTransaction.customer
                                        ? selectedTransaction.customer.nama_pelanggan
                                        : 'Umum'
                                }}
                            </strong>
                        </div>
                    </div>

                    <div class="receipt-divider"></div>

                    <div class="receipt-products">
                        <div
                            v-for="item in receiptItems"
                            :key="item.id"
                            class="receipt-item"
                        >
                            <div class="item-name">{{ item.name }}</div>

                            <div class="item-detail">
                                <span>{{ item.qty }} x {{ money(item.price) }}</span>
                                <strong>{{ money(item.total) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="receipt-divider"></div>

                    <div class="receipt-tax">
                        <span>Subtotal</span>
                        <strong>{{ money(receiptSubtotal) }}</strong>
                    </div>
                    <div class="receipt-tax">
                        <span>Diskon</span>
                        <strong>-{{ money(receiptDiscount) }}</strong>
                    </div>
                    <div v-if="receiptMemberDiscount > 0" class="receipt-tax receipt-member-note">
                        <span>Termasuk diskon member</span>
                        <strong>{{ money(receiptMemberDiscount) }}</strong>
                    </div>
                    <div class="receipt-total">
                        <span>TOTAL BAYAR</span>
                        <strong>{{ money(selectedTransaction.total_belanja) }}</strong>
                    </div>

                    <div v-if="selectedTransaction.member_number" class="receipt-member-summary">
                        <div>Member: <strong>{{ selectedTransaction.member_number }}</strong></div>
                        <div v-if="selectedTransaction.points_earned > 0">Poin transaksi: <strong>+{{ selectedTransaction.points_earned }}</strong></div>
                        <div v-if="selectedTransaction.membership_points_balance_after !== null && selectedTransaction.membership_points_balance_after !== undefined">
                            Saldo poin setelah transaksi: <strong>{{ selectedTransaction.membership_points_balance_after }}</strong>
                        </div>
                    </div>

                    <div class="receipt-divider"></div>

                    <div class="receipt-barcode-wrap">
                        <svg
                            :ref="renderReceiptBarcode"
                            class="receipt-barcode"
                            role="img"
                            :aria-label="`Barcode transaksi ${transactionBarcode}`"
                        ></svg>
                        <small>Barcode transaksi {{ transactionBarcode }}</small>
                    </div>

                    <div class="receipt-footer">
                        <strong>Terima kasih telah berbelanja!</strong>
                        <p>Semoga hari Anda menyenangkan.</p>
                        <small>
                            Barang yang sudah dibeli tidak dapat ditukar
                            atau dikembalikan.
                        </small>
                    </div>
                </div>
            </div>

            <!-- SUMMARY -->
            <div class="row g-4 mb-4 no-print">
                <div class="col-12 col-md-4">
                    <div class="summary-panel">
                        <div class="summary-icon">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <div class="summary-label">Total Order</div>
                        <div class="summary-value">{{ summary.totalOrders }}</div>
                        <div class="summary-foot">Semua transaksi</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="summary-panel">
                        <div class="summary-icon">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div class="summary-label">Pendapatan</div>
                        <div class="summary-value">{{ money(summary.totalRevenue) }}</div>
                        <div class="summary-foot">Keseluruhan penjualan</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="summary-panel">
                        <div class="summary-icon">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <div class="summary-label">Rata-rata</div>
                        <div class="summary-value">{{ money(summary.averageOrder) }}</div>
                        <div class="summary-foot">Per transaksi</div>
                    </div>
                </div>
            </div>

            <!-- TABEL TRANSAKSI -->
            <div class="section-card no-print">
                <div class="section-head">
                    <div>
                        <h3>Riwayat Transaksi</h3>
                        <p>Semua penjualan dan order TOKOKU</p>
                    </div>

                    <div class="transaction-count">
                        {{ filteredTransactions.length }} transaksi
                    </div>
                </div>

                <div class="search-box mb-3">
                    <i class="bi bi-search"></i>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari ID, pelanggan, atau produk..."
                    />
                </div>

                <div v-if="filteredTransactions.length" class="table-wrap">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Produk</th>
                                <th>Total</th>
                                <th>Status pembayaran</th>
                                <th class="text-center">Nota</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="transaction in paginatedTransactions"
                                :key="transaction.id_transaksi"
                            >
                                <td class="transaction-id">
                                    #{{ transaction.id_transaksi }}
                                </td>

                                <td>{{ formatDate(transaction.tanggal) }}</td>

                                <td>
                                    {{
                                        transaction.customer
                                            ? transaction.customer.nama_pelanggan
                                            : 'Umum'
                                    }}
                                </td>

                                <td>
                                    <div
                                        v-for="detail in transaction.details || []"
                                        :key="detail.id_detail"
                                        class="product-detail"
                                    >
                                        {{ detail.nama_produk }}
                                        <span>x{{ detail.jumlah }}</span>
                                    </div>
                                </td>

                                <td class="money">
                                    {{ money(transaction.total_belanja) }}
                                </td>

                                <td>
                                    <span class="transaction-payment-status" :class="`status-${transaction.payment_status}`">
                                        {{
                                            {
                                                pending: 'Menunggu pembayaran',
                                                pending_verification: 'Menunggu verifikasi',
                                                paid: 'Lunas',
                                                rejected: 'Ditolak',
                                                cancelled: 'Dibatalkan',
                                            }[transaction.payment_status] || transaction.payment_status
                                        }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="btn-tokoku small"
                                        :class="transaction.payment_status === 'paid' ? 'primary' : 'secondary'"
                                        @click="openReceipt(transaction)"
                                    >
                                        <i class="bi bi-receipt"></i>
                                        {{ transaction.payment_status === 'paid' ? 'Nota' : 'Status' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>Transaksi tidak ditemukan</h4>
                    <p>Coba gunakan kata kunci pencarian lainnya.</p>
                </div>

                <div
                    v-if="filteredTransactions.length"
                    class="pagination-modern"
                >
                    <button
                        type="button"
                        class="page-btn"
                        :disabled="currentPage === 1"
                        @click="changePage(currentPage - 1)"
                    >
                        Sebelumnya
                    </button>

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

                    <button
                        type="button"
                        class="page-btn"
                        :disabled="currentPage === totalPages"
                        @click="changePage(currentPage + 1)"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
@import '@/../css/transaksi.css';
</style>

<style scoped>
.transaction-payment-status {
    display: inline-flex;
    padding: 5px 8px;
    border-radius: 999px;
    background: #e2e8f0;
    font-size: .72rem;
    font-weight: 700;
    white-space: nowrap;
}
.transaction-payment-status.status-paid { color:#15803d; background:#dcfce7; }
.transaction-payment-status.status-pending { color:#0369a1; background:#e0f2fe; }
.transaction-payment-status.status-pending_verification { color:#a16207; background:#fef3c7; }
.transaction-payment-status.status-rejected,.transaction-payment-status.status-cancelled { color:#b42318; background:#fee2e2; }
</style>
