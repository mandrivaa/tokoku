<script setup>
import {
    ArrowLeftRight,
    Banknote,
    Barcode,
    Boxes,
    CalendarCheck,
    CalendarDays,
    CircleDollarSign,
    FileText,
    Hash,
    Image,
    LockKeyhole,
    Mail,
    MapPin,
    MessageSquareText,
    Package,
    Percent,
    ReceiptText,
    ScanBarcode,
    ShieldCheck,
    ShoppingCart,
    SlidersHorizontal,
    Tag,
    Ticket,
    Truck,
    UserRound,
    Wallet,
} from '@lucide/vue';

const icons = {
    'bi-arrow-left-right': ArrowLeftRight,
    'bi-box-seam': Package,
    'bi-boxes': Boxes,
    'bi-calendar-check': CalendarCheck,
    'bi-calendar-event': CalendarDays,
    'bi-cash-coin': CircleDollarSign,
    'bi-card-text': FileText,
    'bi-cart-check': ShoppingCart,
    'bi-geo-alt': MapPin,
    'bi-image': Image,
    'bi-lock': LockKeyhole,
    'bi-shield-lock': ShieldCheck,
    'bi-mail': Mail,
    'bi-envelope': Mail,
    'bi-person': UserRound,
    'bi-percent': Percent,
    'bi-receipt': ReceiptText,
    'bi-sliders': SlidersHorizontal,
    'bi-tag': Tag,
    'bi-ticket-perforated': Ticket,
    'bi-truck': Truck,
    'bi-upc': Barcode,
    'bi-upc-scan': ScanBarcode,
    'bi-123': Hash,
    'bi-cash-stack': Banknote,
    'bi-wallet2': Wallet,
    'bi-chat-left-text': MessageSquareText,
};

defineProps({
    forId: {
        type: String,
        default: undefined,
    },
    icon: {
        type: String,
        default: 'bi-card-text',
    },
});
</script>

<template>
    <label :for="forId" class="form-label form-label-with-icon">
        <component :is="icons[icon] ?? FileText" :size="17" :stroke-width="1.8" aria-hidden="true" />
        <span><slot /></span>
    </label>
</template>
