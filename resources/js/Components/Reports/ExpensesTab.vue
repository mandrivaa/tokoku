<script setup>
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { Plus } from '@lucide/vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    expenses: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const categoryModalOpen = ref(false);
const expenseForm = reactive({
    category_id: '',
    description: '',
    amount: '',
    expense_date: new Date().toISOString().slice(0, 10),
    reference: '',
});
const categoryForm = reactive({ name: '', type: 'operational', is_active: true });

const submitExpense = () => router.post(route('expenses.store'), { ...expenseForm }, {
    preserveScroll: true,
    onSuccess: () => {
        modalOpen.value = false;
        Object.assign(expenseForm, {
            category_id: '', description: '', amount: '',
            expense_date: new Date().toISOString().slice(0, 10), reference: '',
        });
    },
});
const submitCategory = () => router.post(route('expense-categories.store'), { ...categoryForm }, {
    preserveScroll: true,
    onSuccess: () => {
        categoryModalOpen.value = false;
        Object.assign(categoryForm, { name: '', type: 'operational', is_active: true });
    },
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
                <h3 class="h5 fw-bold mb-1">Riwayat Pengeluaran</h3>
                <div class="text-soft">Semua pengeluaran toko</div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn-tokoku secondary" @click="categoryModalOpen = true">Kelola Kategori</button>
                <button type="button" class="btn-tokoku primary" @click="modalOpen = true"><Plus :size="18" :stroke-width="1.8" /> Tambah Pengeluaran</button>
            </div>
        </div>
        <div v-if="props.expenses.length" class="table-wrap">
            <table class="table align-middle">
                <thead><tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Referensi</th><th>Jumlah</th></tr></thead>
                <tbody>
                    <tr v-for="expense in props.expenses" :key="expense.id">
                        <td>{{ formatDate(expense.expense_date) }}</td>
                        <td>{{ expense.category ? expense.category.name : '-' }}</td>
                        <td>{{ expense.description }}</td>
                        <td>{{ expense.reference || '-' }}</td>
                        <td class="money">{{ money(expense.amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="empty-state">Belum ada data pengeluaran.</div>
    </section>

    <div v-if="modalOpen" class="modal-backdrop d-block" @click.self="modalOpen = false">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" @submit.prevent="submitExpense">
                <div class="modal-header"><h5 class="modal-title">Tambah Pengeluaran</h5><button type="button" class="btn-close" aria-label="Tutup" @click="modalOpen = false"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><FormLabel for-id="report-expense-category">Kategori</FormLabel><select id="report-expense-category" v-model="expenseForm.category_id" class="form-select" required><option value="">Pilih kategori</option><option v-for="category in props.categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></div>
                    <div class="mb-3"><FormLabel for-id="report-expense-description">Deskripsi</FormLabel><input id="report-expense-description" v-model="expenseForm.description" class="form-control" required /></div>
                    <div class="mb-3"><FormLabel for-id="report-expense-amount">Jumlah</FormLabel><input id="report-expense-amount" v-model.number="expenseForm.amount" type="number" min="0" step="1000" class="form-control" required /></div>
                    <div class="mb-3"><FormLabel for-id="report-expense-date">Tanggal</FormLabel><input id="report-expense-date" v-model="expenseForm.expense_date" type="date" class="form-control" required /></div>
                    <div><FormLabel for-id="report-expense-reference">Referensi</FormLabel><input id="report-expense-reference" v-model="expenseForm.reference" class="form-control" /></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn-tokoku secondary" @click="modalOpen = false">Batal</button><button type="submit" class="btn-tokoku primary">Simpan Pengeluaran</button></div>
            </form>
        </div>
    </div>

    <div v-if="categoryModalOpen" class="modal-backdrop d-block" @click.self="categoryModalOpen = false">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" @submit.prevent="submitCategory">
                <div class="modal-header"><h5 class="modal-title">Tambah Kategori Pengeluaran</h5><button type="button" class="btn-close" aria-label="Tutup" @click="categoryModalOpen = false"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><FormLabel for-id="report-expense-category-name">Nama Kategori</FormLabel><input id="report-expense-category-name" v-model="categoryForm.name" class="form-control" required /></div>
                    <div><FormLabel for-id="report-expense-category-type">Tipe</FormLabel><select id="report-expense-category-type" v-model="categoryForm.type" class="form-select"><option value="operational">Operasional</option><option value="marketing">Marketing</option><option value="other">Lainnya</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn-tokoku secondary" @click="categoryModalOpen = false">Batal</button><button type="submit" class="btn-tokoku primary">Simpan Kategori</button></div>
            </form>
        </div>
    </div>
</template>
