<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import { onMounted, ref } from 'vue';
import { ArrowLeft, Award, Gift, Printer, RotateCcw, UserRound } from '@lucide/vue';

const props = defineProps({
    membership: { type: Object, required: true },
    pointsBalance: { type: Number, default: 0 },
    totalPointsEarned: { type: Number, default: 0 },
    points: { type: Object, default: () => ({ data: [], links: [] }) },
    transactions: { type: Object, default: () => ({ data: [], links: [] }) },
    rewards: { type: Array, default: () => [] },
});

const qrCanvas = ref(null);
const qrError = ref('');
const redeemForm = useForm({ idempotency_key: '' });
const adjustment = useForm({ direction: 'in', points: 1, description: '' });
const redemptionKeys = new Map();

const money = (value = 0) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value || 0));
const dateLabel = (value) => value ? new Date(value).toLocaleDateString('id-ID', { dateStyle: 'medium' }) : '-';
const paginationLabel = (label) => label.replace('&laquo;', '‹').replace('&raquo;', '›').replace('Previous', 'Sebelumnya').replace('Next', 'Berikutnya');

const renderQr = async () => {
    if (!qrCanvas.value || !props.membership.qr_token) return;
    try {
        await QRCode.toCanvas(qrCanvas.value, props.membership.qr_token, {
            width: 184,
            margin: 1,
            errorCorrectionLevel: 'M',
            color: { dark: '#172b4d', light: '#ffffff' },
        });
    } catch (error) {
        qrError.value = `QR member tidak dapat dibuat: ${error.message}`;
    }
};

onMounted(renderQr);

const printCard = () => window.print();

const toggleActive = () => router.patch(route('memberships.status', { membership: props.membership.id }), {
    is_active: !props.membership.is_active,
}, { preserveScroll: true });

const redeem = (reward) => {
    if (!redemptionKeys.has(reward.id)) {
        redemptionKeys.set(reward.id, window.crypto.randomUUID());
    }
    redeemForm.idempotency_key = redemptionKeys.get(reward.id);
    redeemForm.post(route('memberships.redeem', {
        membership: props.membership.id,
        reward: reward.id,
    }), {
        preserveScroll: true,
        onSuccess: () => redemptionKeys.delete(reward.id),
    });
};

const adjustPoints = () => adjustment.post(route('memberships.points.adjust', {
    membership: props.membership.id,
}), {
    preserveScroll: true,
    onSuccess: () => adjustment.reset('points', 'description'),
});
</script>

<template>
    <Head :title="`Member ${membership.member_number}`" />
    <AuthenticatedLayout>
        <FormErrorSummary />

        <div class="membership-detail-heading no-print">
            <div>
                <Link :href="route('memberships.index')" class="membership-back-link"><ArrowLeft :size="17" /> Kembali ke Membership</Link>
                <h2 class="h3 fw-bold mt-3 mb-1">{{ membership.customer?.nama_pelanggan || 'Pelanggan' }}</h2>
                <div class="text-soft">{{ membership.member_number }} · Terdaftar {{ dateLabel(membership.joined_at) }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn-tokoku secondary" @click="toggleActive">{{ membership.is_active ? 'Nonaktifkan Member' : 'Aktifkan Member' }}</button>
                <button type="button" class="btn-tokoku primary" @click="printCard"><Printer :size="18" /> Cetak Kartu</button>
            </div>
        </div>

        <section class="row g-3 mb-4">
            <div class="col-12 col-lg-4">
                <article class="membership-card-print section-card">
                    <div class="membership-card-top"><span>TOKO MANDRIVA</span><Award :size="20" /></div>
                    <div class="membership-card-person"><UserRound :size="18" /> {{ membership.customer?.nama_pelanggan }}</div>
                    <div class="membership-card-number">{{ membership.member_number }}</div>
                    <div class="membership-card-qr"><canvas ref="qrCanvas"></canvas></div>
                    <div class="text-center small text-soft">Pindai untuk identifikasi member</div>
                    <div v-if="qrError" class="text-danger small">{{ qrError }}</div>
                    <span class="membership-card-status" :class="{ inactive: !membership.is_active }">{{ membership.is_active ? 'MEMBER AKTIF' : 'MEMBER NONAKTIF' }}</span>
                </article>
            </div>
            <div class="col-12 col-lg-8">
                <div class="row g-3 h-100">
                    <div class="col-6">
                        <article class="membership-detail-stat"><Award :size="22" /><span>Saldo Poin</span><strong>{{ formatNumber(pointsBalance) }}</strong></article>
                    </div>
                    <div class="col-6">
                        <article class="membership-detail-stat"><Gift :size="22" /><span>Poin Diperoleh</span><strong>{{ formatNumber(totalPointsEarned) }}</strong></article>
                    </div>
                    <div class="col-12">
                        <article class="section-card h-100 no-print">
                            <h3 class="h5 fw-bold mb-3">Informasi Pelanggan</h3>
                            <div class="row g-3">
                                <div class="col-sm-6"><small class="text-soft d-block">Nomor telepon</small><strong>{{ membership.customer?.phone || '-' }}</strong></div>
                                <div class="col-sm-6"><small class="text-soft d-block">Email</small><strong>{{ membership.customer?.email || '-' }}</strong></div>
                                <div class="col-sm-6"><small class="text-soft d-block">Kota</small><strong>{{ membership.customer?.kota || '-' }}</strong></div>
                                <div class="col-sm-6"><small class="text-soft d-block">Status member</small><strong>{{ membership.is_active ? 'Aktif' : 'Nonaktif' }}</strong></div>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3 mb-4 no-print">
            <div class="col-12 col-xl-7">
                <article class="section-card h-100">
                    <div class="section-head"><div><h3 class="h5 fw-bold mb-1">Tukar Reward</h3><div class="text-soft">Penukaran mengurangi saldo secara langsung dan tercatat di riwayat.</div></div></div>
                    <div v-if="rewards.length" class="membership-reward-grid">
                        <div v-for="reward in rewards" :key="reward.id" class="membership-reward-item">
                            <div><strong>{{ reward.name }}</strong><small>{{ formatNumber(reward.points_cost) }} poin · {{ reward.stock === null ? 'Stok tanpa batas' : `Stok ${reward.stock}` }}</small></div>
                            <button type="button" class="btn-tokoku secondary" :disabled="redeemForm.processing || !membership.is_active || pointsBalance < reward.points_cost || reward.stock === 0" @click="redeem(reward)">Tukar</button>
                        </div>
                    </div>
                    <div v-else class="empty-state">Belum ada reward aktif.</div>
                </article>
            </div>
            <div class="col-12 col-xl-5">
                <article class="section-card h-100">
                    <div class="section-head"><div><h3 class="h5 fw-bold mb-1">Penyesuaian Poin</h3><div class="text-soft">Catat koreksi poin dengan alasan yang jelas.</div></div></div>
                    <form class="row g-3" @submit.prevent="adjustPoints">
                        <div class="col-6"><FormLabel for-id="adjust-direction">Aksi</FormLabel><select id="adjust-direction" v-model="adjustment.direction" class="form-select"><option value="in">Tambah</option><option value="out">Kurangi</option></select></div>
                        <div class="col-6"><FormLabel for-id="adjust-points">Jumlah poin</FormLabel><input id="adjust-points" v-model.number="adjustment.points" type="number" min="1" class="form-control" /></div>
                        <div class="col-12"><FormLabel for-id="adjust-description">Alasan</FormLabel><input id="adjust-description" v-model="adjustment.description" class="form-control" /><small v-if="adjustment.errors.description" class="text-danger">{{ adjustment.errors.description }}</small><small v-if="adjustment.errors.points" class="text-danger">{{ adjustment.errors.points }}</small></div>
                        <div class="col-12"><button class="btn-tokoku primary" type="submit" :disabled="adjustment.processing"><RotateCcw :size="17" /> Simpan Penyesuaian</button></div>
                    </form>
                </article>
            </div>
        </section>

        <section class="row g-3 no-print">
            <div class="col-12 col-xl-6">
                <article class="section-card">
                    <div class="section-head"><div><h3 class="h5 fw-bold mb-1">Riwayat Poin</h3><div class="text-soft">{{ formatNumber(points.total) }} catatan</div></div></div>
                    <div class="table-wrap">
                        <table class="table align-middle membership-history-table">
                            <thead><tr><th>Tanggal</th><th>Aktivitas</th><th>Perubahan</th><th>Saldo</th></tr></thead>
                            <tbody>
                                <tr v-for="entry in points.data" :key="entry.id">
                                    <td>{{ dateLabel(entry.created_at) }}</td>
                                    <td>{{ entry.redemption?.reward?.name || entry.description || entry.entry_type }}</td>
                                    <td :class="entry.direction === 'in' ? 'text-success' : 'text-danger'">{{ entry.direction === 'in' ? '+' : '-' }}{{ formatNumber(entry.points) }}</td>
                                    <td>{{ formatNumber(entry.balance_after) }}</td>
                                </tr>
                                <tr v-if="!points.data?.length"><td colspan="4" class="text-center text-soft py-4">Belum ada riwayat poin.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <nav v-if="points.links?.length > 3" class="membership-pagination">
                        <Link v-for="(link, index) in points.links" :key="index" :href="link.url || '#'" :class="{ active: link.active, disabled: !link.url }">{{ paginationLabel(link.label) }}</Link>
                    </nav>
                </article>
            </div>
            <div class="col-12 col-xl-6">
                <article class="section-card">
                    <div class="section-head"><div><h3 class="h5 fw-bold mb-1">Riwayat Transaksi</h3><div class="text-soft">{{ formatNumber(transactions.total) }} transaksi</div></div></div>
                    <div class="table-wrap">
                        <table class="table align-middle membership-history-table">
                            <thead><tr><th>Tanggal</th><th>Invoice</th><th>Produk</th><th>Total</th></tr></thead>
                            <tbody>
                                <tr v-for="transaction in transactions.data" :key="transaction.id_transaksi">
                                    <td>{{ dateLabel(transaction.tanggal) }}</td>
                                    <td>{{ transaction.invoice_number || `#${transaction.id_transaksi}` }}</td>
                                    <td>{{ transaction.details?.length || 0 }} item</td>
                                    <td>{{ money(transaction.total_belanja) }}</td>
                                </tr>
                                <tr v-if="!transactions.data?.length"><td colspan="4" class="text-center text-soft py-4">Belum ada transaksi.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <nav v-if="transactions.links?.length > 3" class="membership-pagination">
                        <Link v-for="(link, index) in transactions.links" :key="index" :href="link.url || '#'" :class="{ active: link.active, disabled: !link.url }">{{ paginationLabel(link.label) }}</Link>
                    </nav>
                </article>
            </div>
        </section>
    </AuthenticatedLayout>
</template>

<style scoped>
.membership-detail-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.2rem; }
.membership-back-link { display:inline-flex; align-items:center; gap:.4rem; color:#315d9b; text-decoration:none; font-weight:700; }
.membership-card-print { display:flex; min-height:370px; height:100%; flex-direction:column; align-items:center; gap:.65rem; padding:1.25rem; overflow:hidden; background:linear-gradient(145deg,#fff,#f2f6fc); }
.membership-card-top { display:flex; width:100%; justify-content:space-between; color:#315d9b; font-size:.8rem; font-weight:900; letter-spacing:.12em; }
.membership-card-person { display:flex; align-items:center; gap:.4rem; margin-top:.4rem; font-size:1.15rem; font-weight:800; text-align:center; }
.membership-card-number { color:#64748b; font-weight:700; letter-spacing:.06em; }
.membership-card-qr { display:flex; align-items:center; justify-content:center; width:200px; height:200px; padding:.45rem; border:1px solid #e2e8f0; border-radius:12px; background:#fff; }
.membership-card-status { margin-top:.15rem; color:#15803d; font-size:.72rem; font-weight:900; letter-spacing:.1em; }
.membership-card-status.inactive { color:#b45309; }
.membership-detail-stat { display:flex; height:100%; min-height:105px; flex-direction:column; justify-content:center; gap:.2rem; padding:1rem; border:1px solid #e8edf4; border-radius:15px; background:#fff; }
.membership-detail-stat svg { color:#315d9b; }
.membership-detail-stat span { color:#64748b; font-size:.84rem; }
.membership-detail-stat strong { font-size:1.4rem; }
.membership-reward-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:.65rem; }
.membership-reward-item { display:flex; justify-content:space-between; align-items:center; gap:.7rem; padding:.75rem; border:1px solid #edf1f6; border-radius:11px; }
.membership-reward-item>div { display:flex; flex-direction:column; }
.membership-reward-item small { color:#64748b; }
.membership-history-table th { color:#64748b; font-size:.78rem; white-space:nowrap; }
.membership-pagination { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:.3rem; margin-top:1rem; }
.membership-pagination a { padding:.4rem .65rem; border:1px solid #e2e8f0; border-radius:8px; color:#315d9b; text-decoration:none; }
.membership-pagination a.active { color:white; background:#315d9b; border-color:#315d9b; }
.membership-pagination a.disabled { color:#94a3b8; pointer-events:none; }
@media print {
    @page { margin: 10mm; }
    .no-print, .membership-detail-stat, .membership-card-top svg { display:none !important; }
    .membership-detail-heading { display:none; }
    .membership-card-print { box-shadow:none; border:1px solid #cbd5e1; }
    .section-card { box-shadow:none !important; }
}
@media (max-width: 760px) {
    .membership-detail-heading { align-items:stretch; flex-direction:column; }
}
</style>
