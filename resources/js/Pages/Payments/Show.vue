<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    transaction: { type: Object, required: true },
    permissions: { type: Object, required: true },
});

const proofForm = useForm({ proof: null });
const confirmForm = useForm({ verified: false });
const rejectForm = useForm({ reason: '' });
const cancelForm = useForm({ reason: '' });
const selectedFile = ref(null);
const localError = ref('');
const showRejectForm = ref(false);
const showCancelForm = ref(false);
let previewUrl = null;

const statusLabels = {
    pending: 'Menunggu pembayaran',
    pending_verification: 'Menunggu verifikasi',
    paid: 'Lunas',
    rejected: 'Ditolak',
    cancelled: 'Dibatalkan',
};
const eventLabels = {
    checkout: 'Transaksi dibuat',
    proof_uploaded: 'Bukti pembayaran diunggah',
    payment_confirmed: 'Pembayaran dikonfirmasi',
    payment_rejected: 'Pembayaran ditolak',
    transaction_cancelled: 'Transaksi dibatalkan',
    refund_processed: 'Pengembalian dana diproses',
};

function money(value = 0) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
}

function dateTime(value) {
    if (!value) return '-';
    return new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}

function chooseProof(event) {
    const file = event.target.files?.[0] || null;
    localError.value = '';
    selectedFile.value = null;
    proofForm.proof = null;
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;

    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        localError.value = 'Pilih gambar JPG, PNG, atau WebP.';
        event.target.value = '';
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        localError.value = 'Ukuran bukti maksimal 2 MB.';
        event.target.value = '';
        return;
    }

    selectedFile.value = file;
    proofForm.proof = file;
    previewUrl = URL.createObjectURL(file);
}

function uploadProof() {
    if (!proofForm.proof) {
        localError.value = 'Pilih bukti pembayaran terlebih dahulu.';
        return;
    }
    proofForm.post(route('payments.proof.upload', props.transaction.id_transaksi), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            proofForm.reset();
            selectedFile.value = null;
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        },
    });
}

function confirmPayment() {
    confirmForm.post(route('payments.confirm', props.transaction.id_transaksi), {
        preserveScroll: true,
        onSuccess: () => confirmForm.reset(),
    });
}

function rejectPayment() {
    rejectForm.post(route('payments.reject', props.transaction.id_transaksi), {
        preserveScroll: true,
        onSuccess: () => {
            rejectForm.reset();
            showRejectForm.value = false;
        },
    });
}

function cancelTransaction() {
    cancelForm.post(route('payments.cancel', props.transaction.id_transaksi), {
        preserveScroll: true,
        onSuccess: () => {
            cancelForm.reset();
            showCancelForm.value = false;
        },
    });
}

onBeforeUnmount(() => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
});
</script>

<template>
    <Head :title="`Pembayaran ${props.transaction.invoice_number}`" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="payment-detail-back mb-3">
            <Link
                :href="props.permissions.isPelanggan ? route('pos.index') : route('payments.index')"
                class="text-decoration-none"
            >
                ← {{ props.permissions.isPelanggan ? 'Kembali ke POS' : 'Kembali ke pembayaran' }}
            </Link>
        </div>

        <div class="row g-4">
            <div class="col-12 col-xl-7">
                <section class="section-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <span class="payment-eyebrow">Invoice</span>
                            <h2 class="h4 fw-bold mb-1">{{ props.transaction.invoice_number }}</h2>
                            <div class="text-soft">{{ props.transaction.customer }} · {{ props.transaction.cashier }}</div>
                        </div>
                        <span class="payment-status" :class="`status-${props.transaction.payment_status}`">
                            {{ statusLabels[props.transaction.payment_status] || props.transaction.payment_status }}
                        </span>
                    </div>
                    <hr />
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-soft">Total transaksi</span>
                        <strong class="payment-total">{{ money(props.transaction.total_belanja) }}</strong>
                    </div>
                    <div v-for="(item, index) in props.transaction.items" :key="index" class="payment-line">
                        <span>{{ item.name }} × {{ item.quantity }}</span>
                        <strong>{{ money(item.price * item.quantity) }}</strong>
                    </div>
                    <div v-if="props.transaction.rejection_reason" class="alert alert-danger mt-3 mb-0">
                        <strong>Alasan penolakan:</strong> {{ props.transaction.rejection_reason }}
                    </div>
                    <div v-if="props.transaction.payment_status === 'paid'" class="alert alert-success mt-3 mb-0">
                        Pembayaran diverifikasi oleh {{ props.transaction.confirmed_by || 'admin/kasir' }} pada {{ dateTime(props.transaction.confirmed_at) }}.
                    </div>
                </section>

                <section class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Riwayat pembayaran</h3>
                            <div class="text-soft">Setiap perubahan status tercatat untuk audit.</div>
                        </div>
                    </div>
                    <ol v-if="props.transaction.events.length" class="payment-timeline">
                        <li v-for="event in props.transaction.events" :key="event.id">
                            <div class="payment-event-title">{{ eventLabels[event.event_type] || event.event_type }}</div>
                            <small>{{ dateTime(event.created_at) }} · {{ event.actor }}</small>
                            <p v-if="event.reason" class="mb-1">{{ event.reason }}</p>
                            <a v-if="event.proof_url" :href="event.proof_url" target="_blank" rel="noopener">Lihat bukti terlampir</a>
                            <span v-if="event.previous_status || event.new_status" class="d-block text-soft small">
                                {{ statusLabels[event.previous_status] || '—' }} → {{ statusLabels[event.new_status] || '—' }}
                            </span>
                        </li>
                    </ol>
                    <p v-else class="text-soft mb-0">Belum ada aktivitas pembayaran.</p>
                </section>
            </div>

            <div class="col-12 col-xl-5">
                <section v-if="!['paid', 'cancelled', 'rejected'].includes(props.transaction.payment_status)" class="section-card mb-4">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Bayar dengan QRIS</h3>
                            <div class="text-soft">Pindai QRIS statis resmi, lalu unggah bukti pembayaran.</div>
                        </div>
                    </div>
                    <div class="qris-checkout-panel">
                        <img src="/images/qris-toko-mandriva.png" alt="QRIS statis resmi toko" />
                        <strong>{{ money(props.transaction.total_belanja) }}</strong>
                        <small class="text-soft">Pastikan nominal pembayaran sesuai total transaksi.</small>
                    </div>

                    <div v-if="props.permissions.canUploadProof" class="mt-4">
                        <FormLabel for-id="payment-proof">Bukti pembayaran (JPG, PNG, WebP · maks. 2 MB)</FormLabel>
                        <input id="payment-proof" class="form-control" type="file" accept="image/jpeg,image/png,image/webp" @change="chooseProof" />
                        <small v-if="localError" class="d-block text-danger mt-2">{{ localError }}</small>
                        <small v-if="proofForm.errors.proof" class="d-block text-danger mt-2">{{ proofForm.errors.proof }}</small>
                        <img v-if="previewUrl" :src="previewUrl" alt="Pratinjau bukti pembayaran" class="proof-preview mt-3" />
                        <button class="btn-tokoku primary w-100 mt-3" type="button" :disabled="proofForm.processing" @click="uploadProof">
                            {{ proofForm.processing ? 'Mengunggah...' : 'Unggah bukti pembayaran' }}
                        </button>
                    </div>
                    <div v-else-if="props.transaction.payment_status === 'pending_verification'" class="alert alert-warning mt-3 mb-0">
                        Bukti sudah dikirim. Menunggu pemeriksaan manual admin atau kasir.
                    </div>

                    <div v-if="props.transaction.payment_proof_url" class="mt-3">
                        <a :href="props.transaction.payment_proof_url" target="_blank" rel="noopener">Lihat bukti terbaru</a>
                    </div>
                </section>

                <section v-if="props.permissions.canConfirm || props.permissions.canReject || props.permissions.canCancel || props.permissions.canRefund" class="section-card mb-4">
                    <h3 class="h5 fw-bold mb-2">Tindakan petugas</h3>
                    <p v-if="props.permissions.canConfirm" class="text-soft">
                        Periksa kecocokan transaksi pada Livin’ Merchant. Unggahan gambar saja bukan konfirmasi pembayaran.
                    </p>
                    <div v-if="props.permissions.canConfirm" class="form-check mb-3">
                        <input id="payment-verified" v-model="confirmForm.verified" class="form-check-input" type="checkbox" />
                        <label class="form-check-label" for="payment-verified">Saya telah memverifikasi pembayaran di Livin’ Merchant.</label>
                    </div>
                    <small v-if="confirmForm.errors.verified" class="d-block text-danger mb-2">{{ confirmForm.errors.verified }}</small>
                    <button
                        v-if="props.permissions.canConfirm"
                        class="btn-tokoku primary w-100 mb-2"
                        type="button"
                        :disabled="confirmForm.processing || !confirmForm.verified"
                        @click="confirmPayment"
                    >
                        Konfirmasi pembayaran lunas
                    </button>
                    <button v-if="props.permissions.canReject" class="btn-tokoku danger w-100 mb-2" type="button" @click="showRejectForm = true">
                        Tolak bukti pembayaran
                    </button>
                    <button v-if="props.permissions.canCancel" class="btn-tokoku secondary w-100" type="button" @click="showCancelForm = true">
                        Batalkan transaksi
                    </button>
                    <div v-if="props.permissions.canRefund" class="mt-3">
                        <p class="small text-danger">Pastikan pengembalian dana sudah dilakukan secara manual sebelum membatalkan transaksi lunas.</p>
                        <button class="btn-tokoku danger w-100" type="button" @click="showCancelForm = true">
                            Tandai pengembalian dana / batalkan
                        </button>
                    </div>
                </section>

                <section v-if="props.transaction.payment_status === 'paid'" class="section-card">
                    <h3 class="h5 fw-bold">Nota transaksi</h3>
                    <p class="text-soft">Nota hanya tersedia setelah pembayaran berstatus lunas.</p>
                    <a class="btn-tokoku primary w-100" :href="route('transactions.receipt', props.transaction.id_transaksi)" target="_blank" rel="noopener">
                        Buka / cetak nota
                    </a>
                </section>
            </div>
        </div>

        <div v-if="showRejectForm" class="payment-modal-backdrop" @click.self="showRejectForm = false">
            <section class="payment-modal section-card" role="dialog" aria-modal="true" aria-labelledby="reject-title">
                <h3 id="reject-title" class="h5 fw-bold">Tolak bukti pembayaran</h3>
                <p class="text-soft">Stok transaksi akan dikembalikan setelah bukti ditolak.</p>
                <FormLabel for-id="reject-reason">Alasan penolakan</FormLabel>
                <textarea id="reject-reason" v-model="rejectForm.reason" class="form-control" rows="3" maxlength="1000" required></textarea>
                <small v-if="rejectForm.errors.reason" class="text-danger">{{ rejectForm.errors.reason }}</small>
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button class="btn-tokoku secondary" type="button" @click="showRejectForm = false">Kembali</button>
                    <button class="btn-tokoku danger" type="button" :disabled="rejectForm.processing" @click="rejectPayment">Tolak dan kembalikan stok</button>
                </div>
            </section>
        </div>

        <div v-if="showCancelForm" class="payment-modal-backdrop" @click.self="showCancelForm = false">
            <section class="payment-modal section-card" role="dialog" aria-modal="true" aria-labelledby="cancel-title">
                <h3 id="cancel-title" class="h5 fw-bold">
                    {{ props.transaction.payment_status === 'paid' ? 'Proses pengembalian dana' : 'Batalkan transaksi' }}
                </h3>
                <p class="text-soft">Stok transaksi akan dikembalikan. Pembatalan transaksi lunas juga membalik poin yang didapat.</p>
                <FormLabel for-id="cancel-reason">Alasan</FormLabel>
                <textarea id="cancel-reason" v-model="cancelForm.reason" class="form-control" rows="3" maxlength="1000" required></textarea>
                <small v-if="cancelForm.errors.reason" class="text-danger">{{ cancelForm.errors.reason }}</small>
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button class="btn-tokoku secondary" type="button" @click="showCancelForm = false">Kembali</button>
                    <button class="btn-tokoku danger" type="button" :disabled="cancelForm.processing" @click="cancelTransaction">Konfirmasi pembatalan</button>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.payment-eyebrow { color:var(--tokoku-primary); font-size:.72rem; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
.payment-total { font-size:1.2rem; }
.payment-line { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-top:1px solid #edf1f6; font-size:.9rem; }
.payment-status { display:inline-flex; padding:5px 9px; border-radius:999px; font-size:.72rem; font-weight:700; }
.status-pending { color:#0369a1; background:#e0f2fe; }
.status-pending_verification { color:#a16207; background:#fef3c7; }
.status-paid { color:#15803d; background:#dcfce7; }
.status-rejected,.status-cancelled { color:#b42318; background:#fee2e2; }
.qris-checkout-panel { display:flex; align-items:center; flex-direction:column; gap:10px; padding:18px; border:1px solid #e6ebf2; border-radius:14px; background:#f9fbfe; text-align:center; }
.qris-checkout-panel img { width:min(100%, 310px); height:auto; object-fit:contain; }
.qris-checkout-panel strong { font-size:1.2rem; }
.proof-preview { display:block; max-width:100%; max-height:320px; border:1px solid #e2e8f0; border-radius:12px; }
.payment-timeline { margin:0; padding-left:1.2rem; }
.payment-timeline li { padding:0 0 16px 5px; }
.payment-timeline li:last-child { padding-bottom:0; }
.payment-event-title { font-weight:700; }
.payment-timeline small { display:block; margin:3px 0 5px; color:var(--tokoku-text-soft); }
.payment-modal-backdrop { position:fixed; z-index:1080; inset:0; display:grid; padding:18px; place-items:center; background:rgba(15,23,42,.55); }
.payment-modal { width:min(100%, 520px); }
@media (prefers-reduced-motion: reduce) { *,*::before,*::after { scroll-behavior:auto !important; } }
</style>
