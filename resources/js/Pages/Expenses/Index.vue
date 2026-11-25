<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import ExpensesTab from '@/Components/Reports/ExpensesTab.vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    expenses: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Pengeluaran" />
    <AuthenticatedLayout>
        <ExpensesTab :categories="props.categories" :expenses="props.expenses" />
    </AuthenticatedLayout>
</template>
