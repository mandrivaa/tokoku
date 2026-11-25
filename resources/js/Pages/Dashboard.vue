<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useReducedMotion } from '@vueuse/motion';
import { Award, Gift, Package, ReceiptText, TrendingUp, UsersRound, Warehouse } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted } from 'vue';

const reducedMotion = useReducedMotion();
const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            products: 0,
            customers: 0,
            transactions: 0,
            today_transactions: 0,
            today_sales: 0,
            monthly_sales: 0,
            revenue: 0,
            stock: 0,
            low_stock_products: 0,
            average_order_value: 0,
        }),
    },
    recentTransactions: {
        type: Array,
        default: () => [],
    },
    weeklySales: {
        type: Array,
        default: () => [],
    },
    membershipStats: {
        type: Object,
        default: null,
    },
});

const money = (value = 0) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));

const formatDate = (value) => {
    if (!value) return '-';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';

    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const hasTransactions = computed(() => (props.recentTransactions || []).length > 0);

const chartBounds = { width: 720, height: 260, left: 70, right: 20, top: 20, bottom: 46 };
const chartWidth = chartBounds.width - chartBounds.left - chartBounds.right;
const chartHeight = chartBounds.height - chartBounds.top - chartBounds.bottom;
const chartBottom = chartBounds.height - chartBounds.bottom;

const weeklyTotal = computed(() =>
    props.weeklySales.reduce((sum, day) => sum + Number(day.total || 0), 0),
);
const weeklyTransactionCount = computed(() =>
    props.weeklySales.reduce((sum, day) => sum + Number(day.transactions || 0), 0),
);
const chartMaximum = computed(() =>
    Math.max(1, ...props.weeklySales.map((day) => Number(day.total || 0))),
);
const chartGridLines = computed(() =>
    Array.from({ length: 5 }, (_, index) => ({
        y: chartBounds.top + (chartHeight * index) / 4,
        value: chartMaximum.value * (4 - index) / 4,
    })),
);
const chartPoints = computed(() =>
    props.weeklySales.map((day, index) => {
        const date = new Date(`${day.date}T00:00:00`);
        const total = Number(day.total || 0);

        return {
            date: day.date,
            total,
            x: chartBounds.left + (chartWidth * index) / Math.max(props.weeklySales.length - 1, 1),
            y: chartBounds.top + (1 - total / chartMaximum.value) * chartHeight,
            label: date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric' }),
        };
    }),
);
const chartLinePath = computed(() =>
    chartPoints.value
        .map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`)
        .join(' '),
);
const chartAreaPath = computed(() => {
    if (!chartPoints.value.length) return '';

    const first = chartPoints.value[0];
    const last = chartPoints.value[chartPoints.value.length - 1];
    const lines = chartPoints.value
        .map((point) => `L ${point.x} ${point.y}`)
        .join(' ');

    return `M ${first.x} ${chartBottom} ${lines} L ${last.x} ${chartBottom} Z`;
});
const compactMoney = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(Number(value || 0));

let refreshTimer;

onMounted(() => {
    refreshTimer = window.setInterval(() => {
        router.reload({
            only: ['stats', 'weeklySales', 'membershipStats'],
            preserveScroll: true,
            preserveState: true,
        });
    }, 30_000);
});

onBeforeUnmount(() => {
    window.clearInterval(refreshTimer);
});

</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="dashboard-page">
            <!-- Kartu statistik utama -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        v-motion
                        :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 8 }"
                        :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 220, delay: 20 } }"
                        class="metric-card dashboard-stat-card"
                    >
                        <div class="metric-label">Total Produk</div>
                        <div class="metric-value">{{ props.stats.products }}</div>
                        <div class="metric-trend success">
                            <Package :size="17" :stroke-width="1.8" aria-hidden="true" />
                            Siap dijual
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        v-motion
                        :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 8 }"
                        :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 220, delay: 60 } }"
                        class="metric-card dashboard-stat-card"
                    >
                        <div class="metric-label">Total Stok</div>
                        <div class="metric-value">{{ props.stats.stock }}</div>
                        <div class="metric-trend primary">
                            <Warehouse :size="17" :stroke-width="1.8" aria-hidden="true" />
                            {{ props.stats.low_stock_products }} stok rendah
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        v-motion
                        :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 8 }"
                        :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 220, delay: 100 } }"
                        class="metric-card dashboard-stat-card"
                    >
                        <div class="metric-label">Transaksi Hari Ini</div>
                        <div class="metric-value">{{ props.stats.today_transactions }}</div>
                        <div class="metric-trend warning">
                            <ReceiptText :size="17" :stroke-width="1.8" aria-hidden="true" />
                            {{ money(props.stats.average_order_value) }} rata-rata
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        v-motion
                        :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 8 }"
                        :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 220, delay: 140 } }"
                        class="metric-card dashboard-stat-card"
                    >
                        <div class="metric-label">Pendapatan Hari Ini</div>
                        <div class="metric-value">{{ money(props.stats.today_sales) }}</div>
                        <div class="metric-trend success">
                            <TrendingUp :size="17" :stroke-width="1.8" aria-hidden="true" />
                            {{ money(props.stats.monthly_sales) }} bulan ini
                        </div>
                    </div>
                </div>
            </div>

            <section v-if="membershipStats" class="section-card dashboard-membership-panel mb-3">
                <div class="section-head">
                    <div>
                        <h3 class="h5 fw-bold mb-1">Membership & Loyalty</h3>
                        <div class="text-soft">Performa pelanggan setia bulan ini</div>
                    </div>
                    <Link :href="route('memberships.index')" class="btn-tokoku secondary">Kelola Membership</Link>
                </div>
                <div class="dashboard-membership-grid">
                    <div><UsersRound :size="18" /><span>Member aktif</span><strong>{{ membershipStats.active_members }}</strong></div>
                    <div><Award :size="18" /><span>Member baru bulan ini</span><strong>{{ membershipStats.new_this_month }}</strong></div>
                    <div><TrendingUp :size="18" /><span>Penjualan member</span><strong>{{ money(membershipStats.member_sales) }}</strong></div>
                    <div><Gift :size="18" /><span>Poin diterbitkan / ditukar</span><strong>{{ membershipStats.points_issued }} / {{ membershipStats.points_redeemed }}</strong></div>
                </div>
            </section>

            <section class="section-card dashboard-weekly-sales mb-3" aria-labelledby="weekly-sales-title">
                <div class="section-head">
                    <div>
                        <h3 id="weekly-sales-title" class="h5 fw-bold mb-1">Penjualan 7 Hari Terakhir</h3>
                        <div class="text-soft">Ringkasan penjualan harian</div>
                    </div>
                    <span class="dashboard-live-badge">
                        <span class="dashboard-live-dot"></span>
                        Diperbarui otomatis
                    </span>
                </div>

                <div class="weekly-sales-summary">
                    <div>
                        <span class="text-soft">Total penjualan</span>
                        <strong>{{ money(weeklyTotal) }}</strong>
                    </div>
                    <div>
                        <span class="text-soft">Transaksi</span>
                        <strong>{{ weeklyTransactionCount }}</strong>
                    </div>
                </div>

                <div class="weekly-sales-chart-wrap">
                    <svg
                        class="weekly-sales-chart"
                        :viewBox="`0 0 ${chartBounds.width} ${chartBounds.height}`"
                        role="img"
                        aria-labelledby="weekly-chart-title weekly-chart-description"
                    >
                        <title id="weekly-chart-title">Grafik penjualan tujuh hari terakhir</title>
                        <desc id="weekly-chart-description">Grafik garis jumlah penjualan per hari selama tujuh hari terakhir.</desc>
                        <defs>
                            <linearGradient id="weekly-sales-gradient" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="#3b5bdb" stop-opacity="0.22" />
                                <stop offset="100%" stop-color="#3b5bdb" stop-opacity="0.01" />
                            </linearGradient>
                        </defs>

                        <g v-for="line in chartGridLines" :key="line.y">
                            <line
                                :x1="chartBounds.left"
                                :x2="chartBounds.width - chartBounds.right"
                                :y1="line.y"
                                :y2="line.y"
                                class="weekly-chart-grid"
                            />
                            <text
                                :x="chartBounds.left - 10"
                                :y="line.y + 4"
                                class="weekly-chart-axis-label"
                                text-anchor="end"
                            >
                                {{ compactMoney(line.value) }}
                            </text>
                        </g>

                        <path :d="chartAreaPath" class="weekly-chart-area" />
                        <path :d="chartLinePath" class="weekly-chart-line" />

                        <g v-for="point in chartPoints" :key="point.date">
                            <circle :cx="point.x" :cy="point.y" r="5" class="weekly-chart-point">
                                <title>{{ point.label }}: {{ money(point.total) }}</title>
                            </circle>
                            <text
                                :x="point.x"
                                :y="chartBottom + 25"
                                class="weekly-chart-date-label"
                                text-anchor="middle"
                            >
                                {{ point.label }}
                            </text>
                        </g>
                    </svg>
                </div>
            </section>

            <!-- Ringkasan tambahan -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="summary-panel dashboard-summary-card">
                        <div class="summary-label">Pelanggan</div>
                        <div class="summary-value">{{ props.stats.customers }}</div>
                        <div class="summary-foot">Aktif terdaftar</div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="summary-panel dashboard-summary-card">
                        <div class="summary-label">Total Pendapatan</div>
                        <div class="summary-value">{{ money(props.stats.revenue) }}</div>
                        <div class="summary-foot">
                            {{ props.stats.transactions }} transaksi keseluruhan
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="summary-panel warning dashboard-summary-card">
                        <div class="summary-label">Stok Rendah</div>
                        <div class="summary-value">{{ props.stats.low_stock_products }}</div>
                        <div class="summary-foot">Butuh restock segera</div>
                    </div>
                </div>
            </div>

            <!-- Aktivitas dan ringkasan -->
            <div class="row g-3 dashboard-bottom-row">
                <div class="col-12 col-xl-8">
                    <div class="section-card dashboard-activity-card">
                        <div class="section-head">
                            <div>
                                <h3 class="h5 fw-bold mb-1">Aktivitas Penjualan</h3>
                                <div class="text-soft">Ringkasan transaksi terbaru</div>
                            </div>
                        </div>

                        <div v-if="hasTransactions" class="table-wrap">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Pelanggan</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="trx in props.recentTransactions"
                                        :key="trx.id_transaksi"
                                    >
                                        <td>#{{ trx.id_transaksi }}</td>
                                        <td>
                                            {{ trx.customer ? trx.customer.nama_pelanggan : 'Umum' }}
                                        </td>
                                        <td>{{ formatDate(trx.tanggal) }}</td>
                                        <td class="money">{{ money(trx.total_belanja) }}</td>
                                        <td>
                                            <span
                                                class="badge-soft"
                                                :class="{
                                                    success: trx.payment_status === 'paid',
                                                    warning: ['pending', 'pending_verification'].includes(trx.payment_status),
                                                    danger: ['rejected', 'cancelled'].includes(trx.payment_status),
                                                }"
                                            >
                                                {{
                                                    {
                                                        pending: 'Menunggu pembayaran',
                                                        pending_verification: 'Menunggu verifikasi',
                                                        paid: 'Lunas',
                                                        rejected: 'Ditolak',
                                                        cancelled: 'Dibatalkan',
                                                    }[trx.payment_status] || trx.payment_status
                                                }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-else class="empty-state compact">
                            Belum ada transaksi.
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-4">
                    <div class="section-card dashboard-overview-card">
                        <div class="section-head">
                            <div>
                                <h3 class="h5 fw-bold mb-1">Ringkasan</h3>
                                <div class="text-soft">Kinerja TOKO MANDRIVA secara keseluruhan</div>
                            </div>
                        </div>

                        <div class="dashboard-overview-item">
                            <div class="metric-label">Penjualan Bulanan</div>
                            <div class="metric-value">{{ money(props.stats.monthly_sales) }}</div>
                            <div class="stat-mini">
                                <span>Transaksi hari ini</span>
                                <span class="fw-bold">{{ props.stats.today_transactions }}</span>
                            </div>
                        </div>

                        <div class="dashboard-overview-item">
                            <div class="metric-label">Status Inventory</div>
                            <div
                                class="metric-value"
                                :class="Number(props.stats.low_stock_products) === 0 ? 'text-success' : 'text-warning'"
                            >
                                {{ Number(props.stats.low_stock_products) === 0 ? 'Stabil' : 'Perhatian' }}
                            </div>
                            <div class="stat-mini">
                                <span>Produk stok rendah</span>
                                <span class="fw-bold">{{ props.stats.low_stock_products }}</span>
                            </div>
                        </div>

                        <div class="dashboard-overview-item">
                            <div class="metric-label">Total Transaksi</div>
                            <div class="metric-value">{{ props.stats.transactions }}</div>
                            <div class="stat-mini">
                                <span>Seluruh transaksi</span>
                                <span class="fw-bold">{{ props.stats.transactions }}</span>
                            </div>
                        </div>

                        <div class="dashboard-overview-item">
                            <div class="metric-label">Rata-rata Pembelian</div>
                            <div class="metric-value">{{ money(props.stats.average_order_value) }}</div>
                            <div class="stat-mini">
                                <span>Per transaksi hari ini</span>
                                <span class="fw-bold">{{ props.stats.today_transactions }} transaksi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-page {
    width: 100%;
    min-width: 0;
}

.dashboard-stat-card,
.dashboard-summary-card {
    height: 100%;
    min-height: 112px;
}

.dashboard-bottom-row {
    align-items: stretch;
}

.dashboard-activity-card,
.dashboard-overview-card {
    height: 100%;
    min-height: 0;
}

.dashboard-overview-card {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-self: stretch;
}

/*
 * Override .metric-card { height: 100% } dari app.css.
 * Jika tidak dioverride, kartu ringkasan di dalam section-card
 * ikut setinggi parent dan menyebabkan konten meluber.
 */
.dashboard-overview-item {
    flex: 0 0 auto;
    width: 100%;
    min-width: 0;
    height: auto;
    min-height: 96px;
    padding: 15px 18px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    border-radius: 16px;
    background: linear-gradient(135deg, #ffffff 0%, #f7faff 100%);
}

.dashboard-overview-item .metric-value {
    margin-top: 8px;
    font-size: clamp(1.25rem, 1.8vw, 1.8rem);
    overflow-wrap: anywhere;
}

.dashboard-overview-item .stat-mini {
    margin-top: 10px;
}

.dashboard-activity-card .table-wrap {
    max-width: 100%;
}

.dashboard-weekly-sales {
    min-width: 0;
}

.dashboard-membership-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.dashboard-membership-grid > div {
    display: grid;
    grid-template-columns: 24px minmax(0, 1fr);
    gap: 5px 8px;
    align-items: center;
    padding: 14px;
    border: 1px solid #e8edf4;
    border-radius: 12px;
}

.dashboard-membership-grid svg {
    grid-row: span 2;
    color: #315d9b;
}

.dashboard-membership-grid span {
    color: #64748b;
    font-size: .78rem;
}

.dashboard-membership-grid strong {
    overflow-wrap: anywhere;
}

.dashboard-live-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 11px;
    border-radius: 999px;
    background: rgba(31, 157, 104, 0.1);
    color: #1f9d68;
    font-size: 0.75rem;
    font-weight: 700;
    white-space: nowrap;
}

.dashboard-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
    box-shadow: 0 0 0 4px rgba(31, 157, 104, 0.12);
}

.weekly-sales-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 24px;
    margin-bottom: 12px;
}

.weekly-sales-summary > div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.weekly-sales-summary strong {
    font-size: 1.1rem;
    overflow-wrap: anywhere;
}

.weekly-sales-chart-wrap {
    width: 100%;
    overflow-x: auto;
    overscroll-behavior-x: contain;
}

.weekly-sales-chart {
    display: block;
    width: 100%;
    min-width: 540px;
    height: 260px;
}

.weekly-chart-grid {
    stroke: rgba(15, 23, 42, 0.08);
    stroke-dasharray: 4 5;
}

.weekly-chart-axis-label,
.weekly-chart-date-label {
    fill: #6b7280;
    font-size: 11px;
}

.weekly-chart-area {
    fill: url(#weekly-sales-gradient);
}

.weekly-chart-line {
    fill: none;
    stroke: #3b5bdb;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-width: 3;
}

.weekly-chart-point {
    fill: #fff;
    stroke: #3b5bdb;
    stroke-width: 3;
}

@media (max-width: 1199.98px) {
    .dashboard-overview-card,
    .dashboard-activity-card {
        height: auto;
    }
}

@media (max-width: 575.98px) {
    .dashboard-membership-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .dashboard-overview-card,
    .dashboard-activity-card {
        padding: 16px;
    }

    .dashboard-weekly-sales .section-head {
        flex-direction: column;
        align-items: flex-start;
    }

    .dashboard-overview-item {
        padding: 15px;
    }
}
</style>
