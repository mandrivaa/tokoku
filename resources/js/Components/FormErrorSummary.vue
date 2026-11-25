<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';

const page = usePage();
const errors = computed(() =>
    Object.entries(page.props.errors ?? {}).filter(([, message]) => Boolean(message)),
);

const fieldLabel = (field) => {
    const labels = {
        name: 'Nama',
        email: 'Alamat email',
        phone: 'Nomor telepon',
        password: 'Kata sandi',
        password_confirmation: 'Konfirmasi kata sandi',
        role: 'Role',
        is_active: 'Status akun',
        category_id: 'Kategori',
        sku: 'SKU',
        price: 'Harga jual',
        cost_price: 'Harga modal',
        stock: 'Stok',
        quantity: 'Jumlah',
        customer_id: 'Pelanggan',
        supplier_id: 'Supplier',
        invoice_number: 'Nomor faktur',
        purchase_date: 'Tanggal pembelian',
        payment: 'Pembayaran',
        amount: 'Jumlah',
        expense_date: 'Tanggal pengeluaran',
        type: 'Tipe',
        value: 'Nilai',
        min_purchase: 'Minimal pembelian',
        start_date: 'Tanggal mulai',
        end_date: 'Tanggal akhir',
        adjustment_type: 'Jenis penyesuaian',
        reason: 'Alasan',
        reference: 'Referensi',
        profile_photo: 'Foto profil',
        nama_pelanggan: 'Nama pelanggan',
        kota: 'Kota',
    };

    const itemField = field.match(/^items\.(\d+)\.(.+)$/);
    if (itemField) {
        const label = labels[itemField[2]] ?? itemField[2].replace(/_/g, ' ');
        return `Item ${Number(itemField[1]) + 1} - ${label}`;
    }

    return labels[field] ?? field.replace(/_/g, ' ');
};
</script>

<template>
    <div v-if="errors.length" class="alert alert-danger form-error-summary" role="alert">
        <div class="fw-semibold mb-1">
            <TriangleAlert :size="17" :stroke-width="1.8" class="me-1" aria-hidden="true" />
            Periksa kembali isian berikut:
        </div>
        <ul class="mb-0 ps-4">
            <li v-for="[field, message] in errors" :key="field">
                {{ fieldLabel(field) }}: {{ message }}
            </li>
        </ul>
    </div>
</template>
