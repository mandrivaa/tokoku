<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useReducedMotion } from '@vueuse/motion';
import { Expand, Image, PlusCircle, QrCode, X } from '@lucide/vue';

const props = defineProps({
    products: Array,
    customers: Array,
    membershipPromotions: { type: Array, default: () => [] },
});

const page = usePage();
const reducedMotion = useReducedMotion();
const isPelanggan = computed(() => page.props.auth?.user?.role === 'pelanggan');
const customerName = computed(() => page.props.auth?.user?.name || 'Pelanggan');
const selectedCustomer = ref(null);
const customerSearch = ref('');
const customerResults = ref([]);
const customerSearchError = ref('');
const discount = ref(0);
const cart = ref([]);
const scanCode = ref('');
const scanStatus = ref('');
const qrisExpanded = ref(false);
let customerSearchTimer;
let skipCustomerSearchOnce = false;

watch(customerSearch, (term) => {
    window.clearTimeout(customerSearchTimer);
    customerSearchError.value = '';
    if (skipCustomerSearchOnce) {
        skipCustomerSearchOnce = false;
        return;
    }

    if (isPelanggan.value || term.trim().length < 2) {
        customerResults.value = [];
        return;
    }

    customerSearchTimer = window.setTimeout(async () => {
        try {
            const response = await fetch(`${route('memberships.customer-search')}?term=${encodeURIComponent(term.trim())}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Pencarian pelanggan gagal.');
            const result = await response.json();
            customerResults.value = result.customers || [];
        } catch (error) {
            customerSearchError.value = error.message || 'Pencarian pelanggan gagal.';
        }
    }, 250);
});

const chooseCustomer = (customer) => {
    selectedCustomer.value = customer;
    skipCustomerSearchOnce = true;
    customerSearch.value = `${customer.nama_pelanggan}${customer.membership?.member_number ? ` · ${customer.membership.member_number}` : ''}`;
    customerResults.value = [];
};

const clearSelectedCustomer = () => {
    selectedCustomer.value = null;
};

const clearCustomer = () => {
    selectedCustomer.value = null;
    customerSearch.value = '';
    customerResults.value = [];
};

const addItem = (product) => {
    const index = cart.value.findIndex((item) => item.id === product.id);

    if (index >= 0) {
        cart.value[index].quantity += 1;
        return;
    }

    cart.value.push({
        id: product.id,
        name: product.name,
        price: Number(product.price),
        image_url: product.image_url || '',
        quantity: 1,
    });
};

const updateQuantity = (productId, change) => {
    const item = cart.value.find((entry) => entry.id === productId);
    if (!item) return;

    item.quantity = Math.max(0, item.quantity + change);
    if (item.quantity === 0) {
        cart.value = cart.value.filter((entry) => entry.id !== productId);
    }
};

const scanBarcode = () => {
    const code = scanCode.value.trim().toLowerCase();
    if (!code) return;

    const product = props.products.find((item) =>
        String(item.barcode).trim().toLowerCase() === code
    );

    if (!product) {
        scanStatus.value = `Barcode/SKU "${scanCode.value.trim()}" tidak ditemukan.`;
        scanCode.value = '';
        return;
    }

    if (Number(product.stock) <= 0) {
        scanStatus.value = `Stok ${product.name} sudah habis.`;
        scanCode.value = '';
        return;
    }

    addItem(product);
    scanStatus.value = `${product.name} ditambahkan.`;
    scanCode.value = '';
};

const subtotal = computed(() =>
    cart.value.reduce((sum, item) => sum + item.price * item.quantity, 0),
);

const memberDiscountDetails = computed(() => {
    const membership = selectedCustomer.value?.membership;
    if (!membership?.is_active || subtotal.value <= 0) return { amount: 0, promotion: null };

    return props.membershipPromotions.reduce((best, promotion) => {
        if (subtotal.value < Number(promotion.minimum_purchase || 0)) return best;

        let amount = promotion.discount_type === 'percentage'
            ? subtotal.value * Number(promotion.discount_value || 0) / 100
            : Number(promotion.discount_value || 0);

        if (promotion.maximum_discount !== null) {
            amount = Math.min(amount, Number(promotion.maximum_discount));
        }

        amount = Math.min(subtotal.value, Math.max(0, Math.round(amount)));
        return amount > best.amount ? { amount, promotion } : best;
    }, { amount: 0, promotion: null });
});

const memberDiscount = computed(() => memberDiscountDetails.value.amount);

const total = computed(() =>
    Math.max(0, subtotal.value - Number(discount.value || 0) - memberDiscount.value)
);

watch(subtotal, (newSubtotal) => {
    if (Number(discount.value || 0) > Math.max(0, newSubtotal - memberDiscount.value)) {
        discount.value = Math.max(0, newSubtotal - memberDiscount.value);
    }
});

watch(memberDiscount, (newDiscount) => {
    if (Number(discount.value || 0) > Math.max(0, subtotal.value - newDiscount)) {
        discount.value = Math.max(0, subtotal.value - newDiscount);
    }
});

const submit = () => {
    if (!cart.value.length) {
        alert('Belum ada produk dalam keranjang.');
        return;
    }

    router.post(route('pos.store'), {
        customer_id: selectedCustomer.value?.id_pelanggan || null,
        diskon: Number(discount.value || 0),
        items: cart.value.map((item) => ({
            id: item.id,
            quantity: item.quantity,
        })),
    });
};

onBeforeUnmount(() => window.clearTimeout(customerSearchTimer));

const money = (value = 0) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
</script>

<template>
    <Head :title="isPelanggan ? 'Belanja' : 'POS'" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="pos-grid">
            <div class="section-card">
                <div class="section-head">
                    <div>
                        <h3 class="h5 fw-bold mb-1">Produk</h3>
                        <div class="text-soft">{{ isPelanggan ? 'Pilih produk untuk dibeli' : 'Pilih item untuk diproses' }}</div>
                    </div>
                </div>

                <div v-if="!isPelanggan" class="mb-3">
                    <FormLabel for-id="pos-barcode" icon="bi-upc-scan">Scan Barcode / SKU</FormLabel>
                    <input
                        id="pos-barcode"
                        v-model="scanCode"
                        type="text"
                        class="form-control"
                        placeholder="Arahkan scanner lalu tekan Enter..."
                        autocomplete="off"
                        @keydown.enter.prevent="scanBarcode"
                    />
                    <small v-if="scanStatus" class="text-soft d-block mt-2">{{ scanStatus }}</small>
                </div>

                <div class="row g-3">
                    <div v-for="product in products" :key="product.id" class="col-12 col-md-6">
                        <div class="product-card">
                            <div class="pos-product-head">
                                <div class="pos-product-thumb" v-if="product.image_url">
                                    <img :src="product.image_url" :alt="product.name" />
                                </div>
                                <div class="pos-product-thumb placeholder" v-else>
                                    <Image :size="18" :stroke-width="1.8" aria-hidden="true" />
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-bold">{{ product.name }}</div>
                                    <small v-if="!isPelanggan" class="text-soft">{{ product.barcode }}</small>
                                </div>
                                <span class="badge-soft success">{{ product.stock }} stok</span>
                            </div>
                            <div class="money">{{ money(product.price) }}</div>
                            <button class="btn-tokoku primary" @click="addItem(product)">
                                <PlusCircle :size="18" :stroke-width="1.8" aria-hidden="true" />
                                Tambah
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-card">
                <div class="section-head">
                    <div>
                        <h3 class="h5 fw-bold mb-1">{{ isPelanggan ? 'Keranjang Belanja' : 'Checkout' }}</h3>
                        <div class="text-soft">{{ isPelanggan ? 'Periksa pilihan sebelum melanjutkan pembayaran' : 'Transaksi kasir' }}</div>
                    </div>
                </div>

                <div class="mb-3">
                    <FormLabel for-id="pos-customer" icon="bi-person">{{ isPelanggan ? 'Akun pembeli' : 'Pelanggan' }}</FormLabel>
                    <template v-if="!isPelanggan">
                        <div class="position-relative">
                            <input
                                id="pos-customer"
                                v-model="customerSearch"
                                type="search"
                                class="form-control"
                                autocomplete="off"
                                placeholder="Cari nama, telepon, atau nomor member..."
                                aria-describedby="pos-customer-help"
                                @input="clearSelectedCustomer"
                            />
                            <div v-if="customerResults.length" class="pos-customer-results">
                                <button
                                    v-for="customer in customerResults"
                                    :key="customer.id_pelanggan"
                                    type="button"
                                    @click="chooseCustomer(customer)"
                                >
                                    <span>
                                        <strong>{{ customer.nama_pelanggan }}</strong>
                                        <small>{{ customer.phone || customer.email || 'Tanpa kontak' }}</small>
                                    </span>
                                    <span v-if="customer.membership" class="pos-member-result">
                                        {{ customer.membership.member_number }} · {{ customer.membership.is_active ? `${customer.membership.points_balance} poin` : 'Nonaktif' }}
                                    </span>
                                </button>
                            </div>
                        </div>
                        <small id="pos-customer-help" class="text-soft d-block mt-1">Kosongkan untuk transaksi walk-in. Cari minimal 2 karakter.</small>
                        <small v-if="customerSearchError" class="text-danger d-block mt-1">{{ customerSearchError }}</small>
                        <div v-if="selectedCustomer" class="pos-selected-customer">
                            <div>
                                <strong>{{ selectedCustomer.nama_pelanggan }}</strong>
                                <small v-if="selectedCustomer.membership?.is_active">
                                    Member {{ selectedCustomer.membership.member_number }} · {{ selectedCustomer.membership.points_balance }} poin
                                </small>
                                <small v-else-if="selectedCustomer.membership">Membership nonaktif</small>
                                <small v-else>Pelanggan reguler</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" @click="clearCustomer">Hapus</button>
                        </div>
                    </template>
                    <div v-else class="form-control bg-light">{{ customerName }}</div>
                </div>

                <div v-if="cart.length">
                    <TransitionGroup name="cart-list" tag="div">
                        <div
                            v-for="item in cart"
                            :key="item.id"
                            v-motion
                            :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 6 }"
                            :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 160 } }"
                            class="cart-item"
                        >
                            <div class="d-flex align-items-center gap-3">
                                <div class="cart-product-thumb" v-if="item.image_url">
                                    <img :src="item.image_url" :alt="item.name" />
                                </div>
                                <div class="cart-product-thumb placeholder" v-else>
                                    <Image :size="18" :stroke-width="1.8" aria-hidden="true" />
                                </div>
                                <div>
                                    <div class="fw-bold">{{ item.name }}</div>
                                    <small class="text-soft">{{ money(item.price) }} / item</small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button class="btn btn-sm btn-outline-secondary" @click="updateQuantity(item.id, -1)">-</button>
                                <span class="fw-bold">{{ item.quantity }}</span>
                                <button class="btn btn-sm btn-outline-secondary" @click="updateQuantity(item.id, 1)">+</button>
                            </div>
                        </div>
                    </TransitionGroup>
                </div>
                <div v-else class="empty-state">Keranjang masih kosong.</div>

                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-soft">Subtotal</span>
                        <span class="money">{{ money(subtotal) }}</span>
                    </div>

                    <div v-if="!isPelanggan" class="mb-3">
                        <FormLabel for-id="pos-discount">Diskon</FormLabel>
                        <input
                            id="pos-discount"
                            v-model.number="discount"
                            type="number"
                            min="0"
                            :max="Math.max(0, subtotal - memberDiscount)"
                            step="1000"
                            class="form-control"
                            aria-describedby="pos-discount-help"
                        />
                        <small id="pos-discount-help" class="text-soft">Masukkan diskon manual. Diskon member dihitung otomatis.</small>
                    </div>
                    <div v-if="!isPelanggan && discount > 0" class="d-flex justify-content-between mb-2">
                        <span class="text-soft">Potongan diskon</span>
                        <span class="money text-danger">-{{ money(discount) }}</span>
                    </div>
                    <div v-if="memberDiscount > 0" class="d-flex justify-content-between mb-2">
                        <span class="text-soft">{{ memberDiscountDetails.promotion?.name || 'Diskon member' }}</span>
                        <span class="money text-danger">-{{ money(memberDiscount) }}</span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-soft">Total</span>
                        <strong class="money">{{ money(total) }}</strong>
                    </div>

                    <div class="mb-3">
                        <FormLabel for-id="pos-payment" icon="bi-qr-code">Metode Pembayaran</FormLabel>
                        <div class="payment-method-option active">
                            <QrCode :size="19" :stroke-width="1.8" aria-hidden="true" />
                            <span>QRIS</span>
                        </div>
                    </div>

                    <div class="qris-payment-panel">
                        <img src="/images/qris-toko-mandriva.png" alt="QRIS TOKO MAINAN DRIVUNDA" />
                        <div class="qris-payment-info">
                            <strong>QRIS Statis Resmi</strong>
                            <span>Total: {{ money(total) }}</span>
                            <button
                                type="button"
                                class="btn-tokoku secondary"
                                @click="qrisExpanded = true"
                            >
                                <Expand :size="18" :stroke-width="1.8" aria-hidden="true" />
                                {{ isPelanggan ? 'Perbesar QRIS' : 'Perbesar untuk Pelanggan' }}
                            </button>
                            <small class="text-soft">Pembayaran belum dianggap lunas sampai diverifikasi oleh admin atau kasir.</small>
                        </div>
                    </div>

                    <button type="button" class="btn-tokoku primary w-100" @click="submit">
                        {{ isPelanggan ? 'Lanjutkan ke Pembayaran QRIS' : 'Buat Transaksi QRIS' }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-if="qrisExpanded" class="qris-fullscreen" @click.self="qrisExpanded = false">
        <button type="button" class="qris-fullscreen-close" aria-label="Tutup QRIS" @click="qrisExpanded = false">
            <X :size="20" :stroke-width="1.8" aria-hidden="true" />
        </button>
        <div class="qris-fullscreen-content">
            <strong>QRIS Statis Resmi</strong>
            <span>Total: {{ money(total) }}</span>
            <img src="/images/qris-toko-mandriva.png" alt="QRIS untuk dipindai pelanggan" />
            <button type="button" class="btn-tokoku secondary" @click="qrisExpanded = false">
                Tutup
            </button>
        </div>
    </div>
</template>

<style scoped>
.pos-customer-results { position:absolute; z-index:20; top:100%; left:0; right:0; max-height:240px; overflow:auto; border:1px solid #dfe6ef; border-radius:10px; background:#fff; box-shadow:0 12px 28px #172b4d1a; }
.pos-customer-results button { display:flex; width:100%; align-items:center; justify-content:space-between; gap:.75rem; padding:.7rem .8rem; border:0; border-bottom:1px solid #edf1f6; background:#fff; text-align:left; }
.pos-customer-results button:last-child { border-bottom:0; }
.pos-customer-results button:hover { background:#f7f9fc; }
.pos-customer-results button span:first-child { display:flex; flex-direction:column; }
.pos-customer-results small,.pos-member-result { color:#64748b; font-size:.78rem; }
.pos-selected-customer { display:flex; justify-content:space-between; align-items:center; gap:.8rem; margin-top:.65rem; padding:.65rem .75rem; border:1px solid #e4ebf3; border-radius:10px; background:#f9fbfd; }
.pos-selected-customer>div { display:flex; flex-direction:column; }
.pos-selected-customer small { color:#64748b; }
</style>
