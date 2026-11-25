<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import PurchasesTab from '@/Components/Reports/PurchasesTab.vue';

const props = defineProps({
    purchases: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Pembelian" />
    <AuthenticatedLayout>
        <PurchasesTab
            :purchases="props.purchases"
            :suppliers="props.suppliers"
            :products="props.products"
        />
    </AuthenticatedLayout>
</template>
