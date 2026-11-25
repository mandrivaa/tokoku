<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    Award,
    Check,
    Gift,
    Plus,
    Search,
    Settings2,
    TicketPercent,
    UsersRound,
    X,
} from '@lucide/vue';

const props = defineProps({
    members: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({ search: '', status: 'all', period: 'all' }) },
    summary: { type: Object, default: () => ({}) },
    growth: { type: Array, default: () => [] },
    rewards: { type: Array, default: () => [] },
    promotions: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({ spend_per_point: 10000, minimum_purchase: 10000, points_active: true }) },
});

const activeTab = ref('members');
const dialog = ref('');
const registrationMode = ref('existing');
const customerSearch = ref('');
const customerResults = ref([]);
const selectedCustomer = ref(null);
const searchError = ref('');
const editingRewardId = ref(null);
const editingPromotionId = ref(null);
let customerSearchTimer;
let filterTimer;
let skipCustomerSearchOnce = false;

const filters = useForm({
    search: props.filters.search,
    status: props.filters.status,
    period: props.filters.period,
});
const registration = useForm({
    customer_id: null,
    nama_pelanggan: '',
    phone: '',
    email: '',
    kota: '',
});
const rewardForm = useForm({
    name: '',
    description: '',
    points_cost: 100,
    stock: null,
    is_active: true,
});
const promotionForm = useForm({
    name: '',
    discount_type: 'percentage',
    discount_value: 10,
    minimum_purchase: 0,
    maximum_discount: null,
    starts_at: '',
    ends_at: '',
    is_active: false,
});
const settingsForm = useForm({
    spend_per_point: props.settings?.spend_per_point ?? 10000,
    minimum_purchase: props.settings?.minimum_purchase ?? 10000,
    points_active: Boolean(props.settings?.points_active ?? true),
});

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value || 0));
const money = (value = 0) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));

const growthMaximum = computed(() => Math.max(1, ...props.growth.map((item) => Number(item.count || 0))));

const applyFilters = () => filters.get(route('memberships.index'), {
    preserveScroll: true,
    preserveState: true,
});

watch(customerSearch, (term) => {
    window.clearTimeout(customerSearchTimer);
    searchError.value = '';
    if (skipCustomerSearchOnce) {
        skipCustomerSearchOnce = false;
        return;
    }

    if (term.trim().length < 2) {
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
            searchError.value = error.message || 'Pencarian pelanggan gagal.';
        }
    }, 250);
});

watch([() => filters.search, () => filters.status, () => filters.period], () => {
    window.clearTimeout(filterTimer);
    filterTimer = window.setTimeout(applyFilters, 250);
});

const closeDialog = () => {
    if (registration.processing || rewardForm.processing || promotionForm.processing) return;
    dialog.value = '';
    registration.clearErrors();
    rewardForm.clearErrors();
    promotionForm.clearErrors();
};

const openRegistration = () => {
    registration.reset();
    registration.clearErrors();
    selectedCustomer.value = null;
    customerSearch.value = '';
    customerResults.value = [];
    registrationMode.value = 'existing';
    dialog.value = 'registration';
};

const chooseCustomer = (customer) => {
    if (customer.membership) return;
    selectedCustomer.value = customer;
    registration.customer_id = customer.id_pelanggan;
    skipCustomerSearchOnce = true;
    customerSearch.value = `${customer.nama_pelanggan}${customer.phone ? ` · ${customer.phone}` : ''}`;
    customerResults.value = [];
};

const clearSelectedCustomer = () => {
    selectedCustomer.value = null;
    registration.customer_id = null;
};

const submitRegistration = () => registration.post(route('memberships.store'), {
    preserveScroll: true,
    onSuccess: () => {
        dialog.value = '';
        registration.reset();
    },
});

const openReward = (reward = null) => {
    editingRewardId.value = reward?.id ?? null;
    rewardForm.name = reward?.name ?? '';
    rewardForm.description = reward?.description ?? '';
    rewardForm.points_cost = reward?.points_cost ?? 100;
    rewardForm.stock = reward?.stock ?? null;
    rewardForm.is_active = reward?.is_active ?? true;
    rewardForm.clearErrors();
    dialog.value = 'reward';
};

const submitReward = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => { dialog.value = ''; },
    };

    if (editingRewardId.value) {
        rewardForm.put(route('memberships.rewards.update', { reward: editingRewardId.value }), options);
        return;
    }
    rewardForm.post(route('memberships.rewards.store'), options);
};

const openPromotion = (promotion = null) => {
    editingPromotionId.value = promotion?.id ?? null;
    promotionForm.name = promotion?.name ?? '';
    promotionForm.discount_type = promotion?.discount_type ?? 'percentage';
    promotionForm.discount_value = promotion?.discount_value ?? 10;
    promotionForm.minimum_purchase = promotion?.minimum_purchase ?? 0;
    promotionForm.maximum_discount = promotion?.maximum_discount ?? null;
    promotionForm.starts_at = promotion?.starts_at ? promotion.starts_at.slice(0, 16) : '';
    promotionForm.ends_at = promotion?.ends_at ? promotion.ends_at.slice(0, 16) : '';
    promotionForm.is_active = promotion?.is_active ?? false;
    promotionForm.clearErrors();
    dialog.value = 'promotion';
};

const submitPromotion = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => { dialog.value = ''; },
    };

    if (editingPromotionId.value) {
        promotionForm.put(route('memberships.promotions.update', { promotion: editingPromotionId.value }), options);
        return;
    }
    promotionForm.post(route('memberships.promotions.store'), options);
};

const saveSettings = () => settingsForm.put(route('memberships.settings.update'), { preserveScroll: true });

const toggleMember = (membership) => router.patch(route('memberships.status', { membership: membership.id }), {
    is_active: !membership.is_active,
}, { preserveScroll: true });

const paginationLabel = (label) => label
    .replace('&laquo;', '‹')
    .replace('&raquo;', '›')
    .replace('Previous', 'Sebelumnya')
    .replace('Next', 'Berikutnya');

onBeforeUnmount(() => {
    window.clearTimeout(customerSearchTimer);
    window.clearTimeout(filterTimer);
});
</script>

<template>
    <Head title="Membership & Loyalty" />
    <AuthenticatedLayout>
        <FormErrorSummary />

        <header class="section-card mb-4 membership-heading">
            <div>
                <span class="membership-eyebrow">CUSTOMER LOYALTY</span>
                <h2 class="h3 fw-bold mb-1">Membership & Loyalty</h2>
                <p class="text-soft mb-0">Kelola pelanggan member, poin, reward, dan promo toko.</p>
            </div>
            <button type="button" class="btn-tokoku primary" @click="openRegistration">
                <Plus :size="18" aria-hidden="true" /> Daftarkan Member
            </button>
        </header>

        <section class="row g-3 mb-4" aria-label="Ringkasan membership">
            <div class="col-6 col-xl-3">
                <article class="membership-stat-card">
                    <UsersRound :size="20" />
                    <span>Total Member</span>
                    <strong>{{ formatNumber(summary.members) }}</strong>
                </article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="membership-stat-card">
                    <Check :size="20" />
                    <span>Member Aktif</span>
                    <strong>{{ formatNumber(summary.active_members) }}</strong>
                </article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="membership-stat-card">
                    <Award :size="20" />
                    <span>Member Baru Bulan Ini</span>
                    <strong>{{ formatNumber(summary.new_this_month) }}</strong>
                </article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="membership-stat-card">
                    <Gift :size="20" />
                    <span>Poin Ditukar</span>
                    <strong>{{ formatNumber(summary.points_redeemed) }}</strong>
                </article>
            </div>
        </section>

        <section class="row g-3 mb-4">
            <div class="col-12 col-xl-6">
                <article class="section-card h-100">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Pertumbuhan Member</h3>
                            <div class="text-soft">Enam bulan terakhir</div>
                        </div>
                    </div>
                    <div class="membership-growth-chart" role="img" aria-label="Grafik pertumbuhan member">
                        <div v-for="item in growth" :key="item.label" class="membership-growth-column">
                            <strong>{{ formatNumber(item.count) }}</strong>
                            <div class="membership-growth-track">
                                <span :style="{ height: `${Math.max(4, Number(item.count || 0) / growthMaximum * 100)}%` }"></span>
                            </div>
                            <small>{{ item.label }}</small>
                        </div>
                    </div>
                </article>
            </div>
            <div class="col-12 col-xl-6">
                <article class="section-card h-100">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Penjualan Bulan Ini</h3>
                            <div class="text-soft">Member dibanding pelanggan reguler</div>
                        </div>
                    </div>
                    <div class="membership-sales-summary">
                        <div><span>Transaksi member</span><strong>{{ money(summary.member_sales) }}</strong></div>
                        <div><span>Pelanggan reguler</span><strong>{{ money(summary.regular_sales) }}</strong></div>
                        <div><span>Total poin diterbitkan</span><strong>{{ formatNumber(summary.points_issued) }} poin</strong></div>
                    </div>
                </article>
            </div>
        </section>

        <section class="section-card">
            <div class="membership-tabs" role="tablist" aria-label="Pengaturan membership">
                <button type="button" :class="{ active: activeTab === 'members' }" @click="activeTab = 'members'">
                    <UsersRound :size="17" /> Daftar Member
                </button>
                <button type="button" :class="{ active: activeTab === 'rewards' }" @click="activeTab = 'rewards'">
                    <Gift :size="17" /> Reward & Promo
                </button>
                <button type="button" :class="{ active: activeTab === 'settings' }" @click="activeTab = 'settings'">
                    <Settings2 :size="17" /> Aturan Poin
                </button>
            </div>

            <div v-if="activeTab === 'members'">
                <div class="section-head flex-wrap membership-list-heading">
                    <div>
                        <h3 class="h5 fw-bold mb-1">Daftar Member</h3>
                        <div class="text-soft">{{ formatNumber(members.total) }} member terdaftar</div>
                    </div>
                    <div class="membership-filters">
                        <div class="membership-search">
                            <Search :size="17" aria-hidden="true" />
                            <input v-model="filters.search" type="search" class="form-control" placeholder="Cari nama, telepon, atau nomor member" />
                        </div>
                        <select v-model="filters.status" class="form-select" aria-label="Filter status member">
                            <option value="all">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                        <select v-model="filters.period" class="form-select" aria-label="Filter periode pendaftaran">
                            <option value="all">Semua periode</option>
                            <option value="this_month">Bulan ini</option>
                            <option value="last_month">Bulan lalu</option>
                        </select>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table align-middle membership-table">
                        <thead>
                            <tr><th>Member</th><th>Telepon</th><th>Tanggal Daftar</th><th>Poin</th><th>Status</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="member in members.data" :key="member.id">
                                <td>
                                    <Link :href="route('memberships.show', { membership: member.id })" class="membership-name-link">
                                        <strong>{{ member.customer?.nama_pelanggan || 'Pelanggan' }}</strong>
                                        <small>{{ member.member_number }}</small>
                                    </Link>
                                </td>
                                <td>{{ member.customer?.phone || '-' }}</td>
                                <td>{{ new Date(`${member.joined_at}T00:00:00`).toLocaleDateString('id-ID') }}</td>
                                <td><strong>{{ formatNumber(Number(member.points_earned || 0) - Number(member.points_spent || 0)) }}</strong> poin</td>
                                <td><span class="badge rounded-pill" :class="member.is_active ? 'text-bg-success' : 'text-bg-secondary'">{{ member.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="text-end">
                                    <Link :href="route('memberships.show', { membership: member.id })" class="btn btn-sm btn-outline-primary me-1">Detail</Link>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="toggleMember(member)">{{ member.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </td>
                            </tr>
                            <tr v-if="!members.data?.length"><td colspan="6" class="text-center text-soft py-4">Belum ada data member.</td></tr>
                        </tbody>
                    </table>
                </div>
                <nav v-if="members.links?.length > 3" class="membership-pagination" aria-label="Halaman daftar member">
                    <Link v-for="(link, index) in members.links" :key="index" :href="link.url || '#'" :class="{ active: link.active, disabled: !link.url }">
                        {{ paginationLabel(link.label) }}
                    </Link>
                </nav>
            </div>

            <div v-else-if="activeTab === 'rewards'">
                <div class="membership-admin-grid">
                    <section>
                        <div class="section-head">
                            <div><h3 class="h5 fw-bold mb-1">Katalog Reward</h3><div class="text-soft">Tukar poin dengan hadiah</div></div>
                            <button type="button" class="btn-tokoku primary" @click="openReward()"><Plus :size="17" /> Tambah Reward</button>
                        </div>
                        <div class="membership-management-list">
                            <article v-for="reward in rewards" :key="reward.id" class="membership-management-item">
                                <div><strong>{{ reward.name }}</strong><small>{{ formatNumber(reward.points_cost) }} poin · Stok: {{ reward.stock ?? 'Tidak terbatas' }}</small></div>
                                <div class="d-flex align-items-center gap-2"><span class="badge rounded-pill" :class="reward.is_active ? 'text-bg-success' : 'text-bg-secondary'">{{ reward.is_active ? 'Aktif' : 'Nonaktif' }}</span><button type="button" class="btn btn-sm btn-outline-primary" @click="openReward(reward)">Edit</button></div>
                            </article>
                            <div v-if="!rewards.length" class="empty-state">Belum ada reward.</div>
                        </div>
                    </section>
                    <section>
                        <div class="section-head">
                            <div><h3 class="h5 fw-bold mb-1">Promo Member</h3><div class="text-soft">Diskon khusus member terverifikasi</div></div>
                            <button type="button" class="btn-tokoku primary" @click="openPromotion()"><Plus :size="17" /> Tambah Promo</button>
                        </div>
                        <div class="membership-management-list">
                            <article v-for="promotion in promotions" :key="promotion.id" class="membership-management-item">
                                <div><strong>{{ promotion.name }}</strong><small>{{ promotion.discount_type === 'percentage' ? `${promotion.discount_value}%` : money(promotion.discount_value) }} · Min. belanja {{ money(promotion.minimum_purchase) }}</small></div>
                                <div class="d-flex align-items-center gap-2"><span class="badge rounded-pill" :class="promotion.is_active ? 'text-bg-success' : 'text-bg-secondary'">{{ promotion.is_active ? 'Aktif' : 'Nonaktif' }}</span><button type="button" class="btn btn-sm btn-outline-primary" @click="openPromotion(promotion)">Edit</button></div>
                            </article>
                            <div v-if="!promotions.length" class="empty-state">Belum ada promo member.</div>
                        </div>
                    </section>
                </div>
            </div>

            <div v-else class="membership-settings-panel">
                <div class="membership-settings-copy">
                    <Award :size="30" />
                    <div><h3 class="h5 fw-bold mb-1">Aturan Perolehan Poin</h3><p class="text-soft">Poin dihitung dari nilai transaksi setelah diskon, bukan dari nilai sebelum potongan.</p></div>
                </div>
                <form class="row g-3" @submit.prevent="saveSettings">
                    <div class="col-12 col-md-6">
                        <FormLabel for-id="spend-per-point">Nilai belanja untuk 1 poin (Rp)</FormLabel>
                        <input id="spend-per-point" v-model.number="settingsForm.spend_per_point" type="number" min="1" class="form-control" />
                        <small v-if="settingsForm.errors.spend_per_point" class="text-danger">{{ settingsForm.errors.spend_per_point }}</small>
                    </div>
                    <div class="col-12 col-md-6">
                        <FormLabel for-id="minimum-purchase">Minimum transaksi untuk memperoleh poin (Rp)</FormLabel>
                        <input id="minimum-purchase" v-model.number="settingsForm.minimum_purchase" type="number" min="0" class="form-control" />
                        <small v-if="settingsForm.errors.minimum_purchase" class="text-danger">{{ settingsForm.errors.minimum_purchase }}</small>
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input v-model="settingsForm.points_active" class="form-check-input" type="checkbox" />
                            <span class="form-check-label">Aktifkan perolehan poin otomatis saat checkout</span>
                        </label>
                    </div>
                    <div class="col-12"><button class="btn-tokoku primary" type="submit" :disabled="settingsForm.processing">Simpan Aturan</button></div>
                </form>
            </div>
        </section>

        <div v-if="dialog" class="modal-backdrop d-block membership-modal-layer" @click.self="closeDialog">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form v-if="dialog === 'registration'" @submit.prevent="submitRegistration">
                        <div class="modal-header"><h5 class="modal-title">Daftarkan Member</h5><button type="button" class="btn-close" aria-label="Tutup" @click="closeDialog"></button></div>
                        <div class="modal-body">
                            <div class="membership-form-tabs">
                                <button type="button" :class="{ active: registrationMode === 'existing' }" @click="registrationMode = 'existing'; registration.reset(); registration.clearErrors()">Pelanggan yang ada</button>
                                <button type="button" :class="{ active: registrationMode === 'new' }" @click="registrationMode = 'new'; registration.reset(); registration.clearErrors(); selectedCustomer = null">Pelanggan baru</button>
                            </div>
                            <template v-if="registrationMode === 'existing'">
                                <FormLabel for-id="member-customer-search">Cari pelanggan berdasarkan nama, telepon, atau email</FormLabel>
                                <input id="member-customer-search" v-model="customerSearch" type="search" class="form-control" autocomplete="off" placeholder="Ketik minimal 2 karakter" @input="clearSelectedCustomer" />
                                <div v-if="searchError" class="text-danger small mt-2">{{ searchError }}</div>
                                <div v-if="customerResults.length" class="membership-customer-results">
                                    <button v-for="customer in customerResults" :key="customer.id_pelanggan" type="button" :disabled="Boolean(customer.membership)" @click="chooseCustomer(customer)">
                                        <span><strong>{{ customer.nama_pelanggan }}</strong><small>{{ customer.phone || customer.email || 'Tanpa kontak' }}</small></span>
                                        <small>{{ customer.membership ? 'Sudah menjadi member' : 'Pilih pelanggan' }}</small>
                                    </button>
                                </div>
                                <div v-if="selectedCustomer" class="membership-selected-customer"><Check :size="17" /> {{ selectedCustomer.nama_pelanggan }} dipilih</div>
                                <small v-if="registration.errors.customer_id" class="text-danger">{{ registration.errors.customer_id }}</small>
                            </template>
                            <template v-else>
                                <div class="row g-3">
                                    <div class="col-12"><FormLabel for-id="member-new-name">Nama pelanggan</FormLabel><input id="member-new-name" v-model="registration.nama_pelanggan" class="form-control" /><small v-if="registration.errors.nama_pelanggan" class="text-danger">{{ registration.errors.nama_pelanggan }}</small></div>
                                    <div class="col-12 col-md-6"><FormLabel for-id="member-new-phone">Nomor telepon</FormLabel><input id="member-new-phone" v-model="registration.phone" class="form-control" /><small v-if="registration.errors.phone" class="text-danger">{{ registration.errors.phone }}</small></div>
                                    <div class="col-12 col-md-6"><FormLabel for-id="member-new-email">Email (opsional)</FormLabel><input id="member-new-email" v-model="registration.email" type="email" class="form-control" /><small v-if="registration.errors.email" class="text-danger">{{ registration.errors.email }}</small></div>
                                    <div class="col-12"><FormLabel for-id="member-new-city">Kota (opsional)</FormLabel><input id="member-new-city" v-model="registration.kota" class="form-control" /></div>
                                </div>
                            </template>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn-tokoku secondary" @click="closeDialog">Batal</button><button type="submit" class="btn-tokoku primary" :disabled="registration.processing || (registrationMode === 'existing' && !selectedCustomer)">Daftarkan</button></div>
                    </form>

                    <form v-else-if="dialog === 'reward'" @submit.prevent="submitReward">
                        <div class="modal-header"><h5 class="modal-title">{{ editingRewardId ? 'Edit Reward' : 'Tambah Reward' }}</h5><button type="button" class="btn-close" aria-label="Tutup" @click="closeDialog"></button></div>
                        <div class="modal-body row g-3">
                            <div class="col-12"><FormLabel for-id="reward-name">Nama reward</FormLabel><input id="reward-name" v-model="rewardForm.name" class="form-control" /><small v-if="rewardForm.errors.name" class="text-danger">{{ rewardForm.errors.name }}</small></div>
                            <div class="col-12"><FormLabel for-id="reward-description">Deskripsi</FormLabel><textarea id="reward-description" v-model="rewardForm.description" class="form-control" rows="2"></textarea></div>
                            <div class="col-6"><FormLabel for-id="reward-cost">Biaya poin</FormLabel><input id="reward-cost" v-model.number="rewardForm.points_cost" type="number" min="1" class="form-control" /></div>
                            <div class="col-6"><FormLabel for-id="reward-stock">Stok (kosongkan untuk tanpa batas)</FormLabel><input id="reward-stock" v-model.number="rewardForm.stock" type="number" min="0" class="form-control" /></div>
                            <div class="col-12"><label class="form-check"><input v-model="rewardForm.is_active" class="form-check-input" type="checkbox" /><span class="form-check-label">Reward aktif</span></label></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn-tokoku secondary" @click="closeDialog">Batal</button><button type="submit" class="btn-tokoku primary" :disabled="rewardForm.processing">Simpan Reward</button></div>
                    </form>

                    <form v-else @submit.prevent="submitPromotion">
                        <div class="modal-header"><h5 class="modal-title">{{ editingPromotionId ? 'Edit Promo' : 'Tambah Promo Member' }}</h5><button type="button" class="btn-close" aria-label="Tutup" @click="closeDialog"></button></div>
                        <div class="modal-body row g-3">
                            <div class="col-12"><FormLabel for-id="promotion-name">Nama promo</FormLabel><input id="promotion-name" v-model="promotionForm.name" class="form-control" /><small v-if="promotionForm.errors.name" class="text-danger">{{ promotionForm.errors.name }}</small></div>
                            <div class="col-6"><FormLabel for-id="promotion-type">Jenis diskon</FormLabel><select id="promotion-type" v-model="promotionForm.discount_type" class="form-select"><option value="percentage">Persentase (%)</option><option value="fixed">Nominal (Rp)</option></select></div>
                            <div class="col-6"><FormLabel for-id="promotion-value">Nilai diskon</FormLabel><input id="promotion-value" v-model.number="promotionForm.discount_value" type="number" min="0.01" step="0.01" class="form-control" /></div>
                            <div class="col-6"><FormLabel for-id="promotion-minimum">Minimum belanja (Rp)</FormLabel><input id="promotion-minimum" v-model.number="promotionForm.minimum_purchase" type="number" min="0" class="form-control" /></div>
                            <div class="col-6"><FormLabel for-id="promotion-cap">Maksimum diskon (Rp, opsional)</FormLabel><input id="promotion-cap" v-model.number="promotionForm.maximum_discount" type="number" min="0" class="form-control" /></div>
                            <div class="col-6"><FormLabel for-id="promotion-start">Mulai</FormLabel><input id="promotion-start" v-model="promotionForm.starts_at" type="datetime-local" class="form-control" /></div>
                            <div class="col-6"><FormLabel for-id="promotion-end">Berakhir</FormLabel><input id="promotion-end" v-model="promotionForm.ends_at" type="datetime-local" class="form-control" /></div>
                            <div class="col-12"><label class="form-check"><input v-model="promotionForm.is_active" class="form-check-input" type="checkbox" /><span class="form-check-label">Promo aktif</span></label><small v-if="promotionForm.errors.ends_at" class="text-danger">{{ promotionForm.errors.ends_at }}</small></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn-tokoku secondary" @click="closeDialog">Batal</button><button type="submit" class="btn-tokoku primary" :disabled="promotionForm.processing">Simpan Promo</button></div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.membership-heading,.membership-settings-copy,.membership-admin-grid,.membership-list-heading,.membership-sales-summary,.membership-stat-card,.membership-management-item,.membership-filters,.membership-search,.membership-growth-chart,.membership-growth-column,.membership-customer-results button,.membership-selected-customer { display:flex; }
.membership-heading,.membership-list-heading { align-items:center; justify-content:space-between; gap:1rem; }
.membership-eyebrow { color:#64748b; font-size:.72rem; font-weight:800; letter-spacing:.12em; }
.membership-stat-card { min-height:128px; height:100%; flex-direction:column; justify-content:center; gap:.3rem; padding:1.2rem; border:1px solid #e8edf4; border-radius:16px; background:#fff; box-shadow:0 6px 20px #16324f08; }
.membership-stat-card svg { color:#315d9b; margin-bottom:.25rem; }
.membership-stat-card span,.membership-sales-summary span { color:#64748b; font-size:.84rem; }
.membership-stat-card strong { font-size:1.45rem; }
.membership-growth-chart { align-items:flex-end; justify-content:space-around; gap:.8rem; height:190px; padding:.5rem 1rem 0; }
.membership-growth-column { flex:1; height:100%; flex-direction:column; align-items:center; justify-content:flex-end; gap:.4rem; }
.membership-growth-column strong { font-size:.78rem; }
.membership-growth-track { display:flex; align-items:flex-end; justify-content:center; height:120px; width:min(38px,80%); background:#f1f5f9; border-radius:8px 8px 3px 3px; overflow:hidden; }
.membership-growth-track span { display:block; width:100%; min-height:4px; background:linear-gradient(180deg,#64a5ef,#315d9b); border-radius:8px 8px 0 0; }
.membership-growth-column small { color:#64748b; font-size:.75rem; }
.membership-sales-summary { flex-direction:column; gap:1rem; padding:.75rem .25rem; }
.membership-sales-summary div { display:flex; justify-content:space-between; gap:1rem; }
.membership-tabs { display:flex; gap:.4rem; overflow-x:auto; margin:-.5rem 0 1.25rem; border-bottom:1px solid #e8edf4; }
.membership-tabs button,.membership-form-tabs button { display:flex; align-items:center; gap:.5rem; border:0; border-bottom:2px solid transparent; padding:.8rem 1rem; color:#64748b; background:transparent; font-weight:700; white-space:nowrap; }
.membership-tabs button.active,.membership-form-tabs button.active { color:#315d9b; border-color:#315d9b; }
.membership-filters { align-items:center; gap:.6rem; }
.membership-search { align-items:center; gap:.5rem; min-width:250px; padding-left:.75rem; border:1px solid #dee5ee; border-radius:10px; }
.membership-search .form-control { border:0; box-shadow:none; }
.membership-table th { color:#64748b; font-size:.78rem; white-space:nowrap; }
.membership-name-link { display:flex; flex-direction:column; color:inherit; text-decoration:none; }
.membership-name-link:hover { color:#315d9b; }
.membership-name-link small,.membership-management-item small { color:#64748b; }
.membership-pagination { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:.3rem; margin-top:1rem; }
.membership-pagination a { padding:.4rem .65rem; border:1px solid #e2e8f0; border-radius:8px; color:#315d9b; text-decoration:none; }
.membership-pagination a.active { color:white; background:#315d9b; border-color:#315d9b; }
.membership-pagination a.disabled { color:#94a3b8; pointer-events:none; }
.membership-admin-grid { align-items:flex-start; gap:2rem; }
.membership-admin-grid>section { flex:1; min-width:0; }
.membership-management-list { display:flex; flex-direction:column; gap:.55rem; }
.membership-management-item { align-items:center; justify-content:space-between; gap:.8rem; padding:.8rem; border:1px solid #edf1f6; border-radius:11px; }
.membership-management-item>div:first-child { display:flex; flex-direction:column; gap:.2rem; }
.membership-settings-panel { max-width:860px; padding:.4rem; }
.membership-settings-copy { align-items:flex-start; gap:.8rem; margin-bottom:1.3rem; color:#315d9b; }
.membership-settings-copy p { margin:0; color:#64748b; }
.membership-modal-layer { z-index:1080; overflow-y:auto; }
.membership-form-tabs { display:flex; margin-bottom:1rem; border-bottom:1px solid #e8edf4; }
.membership-form-tabs button { padding:.55rem .8rem; }
.membership-customer-results { display:flex; flex-direction:column; margin-top:.4rem; max-height:220px; overflow:auto; border:1px solid #e2e8f0; border-radius:10px; }
.membership-customer-results button { justify-content:space-between; align-items:center; gap:.8rem; width:100%; padding:.7rem .8rem; border:0; border-bottom:1px solid #edf1f6; text-align:left; background:#fff; }
.membership-customer-results button:last-child { border-bottom:0; }
.membership-customer-results button:disabled { color:#94a3b8; background:#f8fafc; }
.membership-customer-results button span { display:flex; flex-direction:column; }
.membership-customer-results button small { color:#64748b; }
.membership-selected-customer { align-items:center; gap:.5rem; margin-top:.75rem; color:#15803d; font-weight:700; }
@media (max-width: 760px) {
    .membership-heading,.membership-list-heading { align-items:stretch; flex-direction:column; }
    .membership-filters,.membership-admin-grid { flex-direction:column; align-items:stretch; }
    .membership-search { min-width:0; }
}
</style>
