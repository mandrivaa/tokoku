<script setup>
import ProfileAvatar from '@/Components/ProfileAvatar.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useReducedMotion } from '@vueuse/motion';
import {
    ChartNoAxesCombined,
    CircleUserRound,
    Award,
    LayoutDashboard,
    LogOut,
    Menu,
    Package,
    QrCode,
    ReceiptText,
    ShoppingCart,
    ShieldCheck,
    Store,
    Truck,
    UserRoundCog,
    UsersRound,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const page = usePage();
const reducedMotion = useReducedMotion();
const user = computed(() => page.props.auth?.user ?? { name: 'Pengguna', role: 'cashier' });
const userRole = computed(() => user.value?.role ?? 'cashier');
const isAdmin = computed(() => userRole.value === 'admin');
const userName = computed(() => user.value?.name ?? 'Pengguna');
const userRoleLabel = computed(() => ({
    admin: 'Admin',
    cashier: 'Kasir',
    pelanggan: 'Pelanggan',
}[userRole.value] ?? userRole.value));
const userPhotoUrl = computed(() => user.value?.profile_photo_url ?? '');
const mobileNavOpen = ref(false);
const notification = ref(null);
let notificationTimer;

const mainItems = computed(() => {
    if (userRole.value === 'pelanggan') {
        return [{ label: 'POS', route: 'pos.index', icon: ShoppingCart }];
    }

    return [
        { label: 'Dashboard', route: 'dashboard', icon: LayoutDashboard },
        { label: 'POS', route: 'pos.index', icon: ShoppingCart },
        { label: 'Transaksi', route: 'transactions.index', icon: ReceiptText },
        { label: 'Pembayaran QRIS', route: 'payments.index', icon: QrCode },
        { label: 'Laporan', route: 'reports.index', icon: ChartNoAxesCombined },
    ];
});

const navGroups = computed(() => {
    const groups = [{ title: 'Navigasi Utama', items: mainItems.value }];

    if (isAdmin.value || userRole.value === 'cashier') {
        groups[0].items.push({ label: 'Pelanggan', route: 'customers.index', icon: UsersRound });
    }

    if (isAdmin.value) {
        groups.push({
            title: 'Master Data',
            items: [
                { label: 'Produk', route: 'products.index', icon: Package },
                { label: 'Kategori', route: 'categories.index', icon: LayoutDashboard },
                { label: 'Supplier', route: 'suppliers.index', icon: Truck },
            ],
        });
        groups.push({
            title: 'Administrasi',
            items: [
                { label: 'Kelola Pengguna', route: 'users.index', icon: UsersRound },
                { label: 'Membership', route: 'memberships.index', icon: Award },
            ],
        });
    }

    return groups;
});

watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        const message = success || error;
        if (!message) return;

        notification.value = { type: error ? 'danger' : 'success', message };
        window.clearTimeout(notificationTimer);
        notificationTimer = window.setTimeout(() => {
            notification.value = null;
        }, 4000);
    },
);

onBeforeUnmount(() => window.clearTimeout(notificationTimer));
</script>

<template>
    <div class="tokoku-shell">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <span class="brand-mark">
                        <Store :size="20" :stroke-width="1.8" aria-hidden="true" />
                    </span>
                    TOKO MANDRIVA
                </div>
                <button
                    type="button"
                    class="nav-toggle"
                    :aria-expanded="mobileNavOpen"
                    aria-controls="main-navigation"
                    :aria-label="mobileNavOpen ? 'Tutup navigasi' : 'Buka navigasi'"
                    @click="mobileNavOpen = !mobileNavOpen"
                >
                    <X v-if="mobileNavOpen" :size="19" aria-hidden="true" />
                    <Menu v-else :size="19" aria-hidden="true" />
                    <span>{{ mobileNavOpen ? 'Tutup menu' : 'Menu' }}</span>
                </button>
            </div>

            <nav id="main-navigation" class="side-nav" :class="{ 'is-open': mobileNavOpen }" aria-label="Navigasi utama">
                <template v-for="group in navGroups" :key="group.title">
                    <div v-if="group.items.length" class="nav-group">
                        <div class="nav-group-label">{{ group.title }}</div>
                        <Link
                            v-for="item in group.items"
                            :key="item.route"
                            :href="route(item.route)"
                            class="nav-item"
                            :class="{ active: route().current(item.route) }"
                            :aria-current="route().current(item.route) ? 'page' : undefined"
                            @click="mobileNavOpen = false"
                        >
                            <component :is="item.icon" :size="19" :stroke-width="1.8" aria-hidden="true" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </div>
                </template>
                <div class="nav-group">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="nav-item logout-nav-item"
                        @click="mobileNavOpen = false"
                    >
                        <LogOut :size="19" :stroke-width="1.8" aria-hidden="true" />
                        <span>Keluar</span>
                    </Link>
                </div>
            </nav>
        </aside>

        <main class="main-panel">
            <header class="topbar">
                <div class="page-title">
                    <h1 class="h3 fw-bold mb-0">TOKO MANDRIVA</h1>
                    <small>Modern Retail Operations</small>
                </div>
                <div class="topbar-actions">
                    <span class="badge-soft primary">
                        <ShieldCheck v-if="isAdmin" :size="16" :stroke-width="1.8" aria-hidden="true" />
                        <UserRoundCog v-else-if="userRole === 'cashier'" :size="16" :stroke-width="1.8" aria-hidden="true" />
                        <CircleUserRound v-else :size="16" :stroke-width="1.8" aria-hidden="true" />
                        {{ userRoleLabel }}
                    </span>
                    <Link :href="route('profile.edit')" class="topbar-profile" aria-label="Buka profil">
                        <ProfileAvatar :src="userPhotoUrl" :name="userName" size="navbar" />
                        <span class="topbar-profile-label">
                            <strong>{{ userName }}</strong>
                            <small>Profil</small>
                        </span>
                    </Link>
                </div>
            </header>

            <Transition name="toast-slide">
                <div
                    v-if="notification"
                    v-motion
                    :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: -8 }"
                    :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 200 } }"
                    class="app-toast"
                    :class="`alert-${notification.type}`"
                    role="status"
                    aria-live="polite"
                >
                    {{ notification.message }}
                    <button type="button" class="app-toast-close" aria-label="Tutup notifikasi" @click="notification = null">
                        <X :size="18" aria-hidden="true" />
                    </button>
                </div>
            </Transition>

            <Transition name="page-transition" mode="out-in">
                <div
                    v-motion
                    :key="page.url"
                    :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 5 }"
                    :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, transition: { duration: 180 } }"
                    class="page-content"
                >
                    <slot />
                </div>
            </Transition>
        </main>
    </div>
</template>
