<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router } from '@inertiajs/vue3';
import JsBarcode from 'jsbarcode';
import { computed, nextTick, reactive, ref, watch } from 'vue';

const props = defineProps({
    products: Array,
    categories: Array,
});

const search = ref('');
const categoryFilter = ref('all');
const stockFilter = ref('all');
const pageSize = 6;
const currentPage = ref(1);
const imageFile = ref(null);
const imagePreview = ref('');
const pendingDelete = ref(null);
const isDeleting = ref(false);
const barcodePreview = ref(null);
const skuManuallyEdited = ref(false);
const skuGenerated = ref(false);

const form = reactive({
    category_id: '',
    sku: '',
    barcode: '',
    name: '',
    description: '',
    price: '',
    cost_price: '',
    stock: 0,
});

const editingId = ref(null);

const resetForm = () => {
    editingId.value = null;
    skuManuallyEdited.value = false;
    skuGenerated.value = false;
    form.category_id = '';
    form.sku = '';
    form.barcode = '';
    form.name = '';
    form.description = '';
    form.price = '';
    form.cost_price = '';
    form.stock = 0;
    imageFile.value = null;
    imagePreview.value = '';
};

const editItem = (product) => {
    editingId.value = product.id;
    skuManuallyEdited.value = true;
    skuGenerated.value = true;
    form.category_id = product.category_id ?? '';
    form.sku = product.sku;
    form.barcode = product.barcode ?? '';
    form.name = product.name;
    form.description = product.description ?? '';
    form.price = product.price;
    form.cost_price = product.cost_price ?? '';
    form.stock = product.stock;
    imagePreview.value = product.image_url || '';
    imageFile.value = null;
};

const onImageChange = (event) => {
    const file = event.target.files && event.target.files[0];

    imageFile.value = file || null;
    imagePreview.value = file ? URL.createObjectURL(file) : '';
};

const onSkuInput = () => {
    skuManuallyEdited.value = true;
};

const generateSku = (name) => {
    const prefix = String(name)
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, 12) || 'BRG';
    const suffix = Date.now().toString(36).toUpperCase().slice(-6);

    form.sku = `${prefix}-${suffix}`;
    skuGenerated.value = true;
};

const generateBarcode = () => {
    const base = 8996001600269;
    const used = new Set(
        props.products
            .map((product) => Number(product.barcode))
            .filter((barcode) => Number.isFinite(barcode))
    );

    let number = base;
    while (used.has(number)) number += 1;
    form.barcode = String(number);
};

watch(() => form.name, (name) => {
    if (editingId.value || !name.trim()) return;

    if (!skuManuallyEdited.value && !skuGenerated.value) {
        generateSku(name);
    }

    if (!form.barcode) {
        generateBarcode();
    }
});

const submit = () => {
    const formData = new FormData();

    Object.entries(form).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            formData.append(key, value);
        }
    });

    if (imageFile.value) {
        formData.append('image', imageFile.value);
    }

    if (editingId.value) {
        // Laravel membutuhkan PUT untuk update. Karena FormData dapat berisi file,
        // gunakan POST dengan method spoofing melalui field _method.
        formData.append('_method', 'PUT');

        router.post(route('products.update', { product: editingId.value }), formData, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                resetForm();
            },
        });
        return;
    }

    router.post(route('products.store'), formData, {
        forceFormData: true,
    });
};

const destroy = (product) => {
    if (!product || !product.id) {
        return;
    }

    pendingDelete.value = product;
};

const confirmDelete = () => {
    const product = pendingDelete.value;
    if (!product || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(route('products.destroy', { product: product.id }), {
        onSuccess: () => {
            pendingDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const filteredProducts = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.products.filter((product) => {
        const categoryName = product.category?.name ?? '';
        const matchesSearch = !term || [product.sku, product.barcode, product.name, categoryName].some((value) =>
            String(value).toLowerCase().includes(term),
        );
        const matchesCategory =
            categoryFilter.value === 'all' ||
            String(product.category_id ?? '') === String(categoryFilter.value);
        const stock = Number(product.stock || 0);
        const matchesStock =
            stockFilter.value === 'all' ||
            (stockFilter.value === 'available' && stock > 5) ||
            (stockFilter.value === 'low' && stock > 0 && stock <= 5) ||
            (stockFilter.value === 'empty' && stock === 0);

        return matchesSearch && matchesCategory && matchesStock;
    });
});

watch([search, categoryFilter, stockFilter], () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredProducts.value.length / pageSize)));
const paginatedProducts = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredProducts.value.slice(start, start + pageSize);
});
const changePage = (page) => {
    currentPage.value = Math.min(Math.max(1, page), totalPages.value);
};
const pageNumbers = computed(() => Array.from({ length: totalPages.value }, (_, index) => index + 1));

const resetFilters = () => {
    search.value = '';
    categoryFilter.value = 'all';
    stockFilter.value = 'all';
};

const lowStockCount = computed(() => props.products.filter((product) => Number(product.stock) <= 5).length);
const totalStock = computed(() => props.products.reduce((sum, product) => sum + Number(product.stock || 0), 0));

const renderBarcode = (element, value) => {
    if (!element || !value) return;

    JsBarcode(element, String(value), {
        format: 'CODE128',
        width: 1.5,
        height: 45,
        displayValue: true,
        fontSize: 12,
        margin: 0,
    });
};

const openBarcodePreview = (product) => {
    barcodePreview.value = product;
};

const closeBarcodePreview = () => {
    barcodePreview.value = null;
};

const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

const printBarcode = async () => {
    if (!barcodePreview.value) return;

    await nextTick();
    const barcodeElement = document.querySelector('#barcode-preview-svg');
    const barcodeMarkup = barcodeElement ? barcodeElement.outerHTML : '';
    const printWindow = window.open('', '_blank', 'width=420,height=300');

    if (!printWindow) {
        alert('Pop-up dicetak diblokir browser. Izinkan pop-up untuk mencetak label.');
        return;
    }

    printWindow.document.write(`<!doctype html>
        <html>
            <head>
                <meta charset="utf-8">
                <title>Barcode ${escapeHtml(barcodePreview.value.barcode)}</title>
                <style>
                    @page { size: 50mm 30mm; margin: 2mm; }
                    body { margin: 0; font-family: Arial, sans-serif; text-align: center; }
                    .label { width: 46mm; margin: 0 auto; }
                    .name { margin-bottom: 1mm; font-size: 10px; font-weight: bold; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
                    svg { width: 44mm; height: 18mm; }
                    .price { margin-top: 1mm; font-size: 11px; font-weight: bold; }
                </style>
            </head>
            <body>
                <div class="label">
                    <div class="name">${escapeHtml(barcodePreview.value.name)}</div>
                    ${barcodeMarkup}
                    <div class="price">${money(barcodePreview.value.price)}</div>
                </div>
                <script>window.onload = () => { window.print(); window.close(); }<\\/script>
            </body>
        </html>`);
    printWindow.document.close();
};

const money = (value = 0) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
</script>

<template>
    <Head title="Produk" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="row g-4 mb-4">
            <div class="col-12 col-md-4">
                <div class="summary-panel">
                    <div class="summary-label">Total Produk</div>
                    <div class="summary-value">{{ props.products.length }}</div>
                    <div class="summary-foot">Barang aktif di katalog</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="summary-panel">
                    <div class="summary-label">Total Stok</div>
                    <div class="summary-value">{{ totalStock }}</div>
                    <div class="summary-foot">Keseluruhan inventory</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="summary-panel warning">
                    <div class="summary-label">Stok Rendah</div>
                    <div class="summary-value">{{ lowStockCount }}</div>
                    <div class="summary-foot">Perlu restock</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-xl-4">
                <div class="section-card">
                    <div class="section-head mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">{{ editingId ? 'Edit Produk' : 'Tambah Produk' }}</h3>
                            <div class="text-soft">Kelola stok dan harga</div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="mb-3">
                            <FormLabel for-id="product-category" icon="bi-collection">Kategori</FormLabel>
                            <select id="product-category" v-model="form.category_id" class="form-select">
                                <option value="">Pilih kategori</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">
                                    {{ category.name }}
                                </option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <FormLabel for-id="product-sku" icon="bi-upc-scan">SKU</FormLabel>
                            <input
                                id="product-sku"
                                v-model="form.sku"
                                class="form-control"
                                placeholder="Dibuat otomatis saat nama diisi"
                                required
                                @input="onSkuInput"
                            />
                            <small class="text-soft d-block mt-1">
                                Barcode akan dibuat otomatis dari SKU.
                            </small>
                        </div>
                        <div class="mb-3">
                            <FormLabel for-id="product-barcode" icon="bi-upc">Barcode Angka</FormLabel>
                            <input
                                id="product-barcode"
                                v-model="form.barcode"
                                type="text"
                                inputmode="numeric"
                                minlength="13"
                                maxlength="13"
                                pattern="[0-9]{13}"
                                class="form-control"
                                placeholder="8996001600269"
                                required
                            />
                            <small class="text-soft d-block mt-1">Gunakan tepat 13 angka.</small>
                        </div>
                        <div class="mb-3">
                            <FormLabel for-id="product-name" icon="bi-box-seam">Nama Produk</FormLabel>
                            <input id="product-name" v-model="form.name" class="form-control" placeholder="Nama produk" required />
                        </div>
                        <div class="mb-3">
                            <FormLabel for-id="product-description" icon="bi-card-text">Deskripsi</FormLabel>
                            <textarea id="product-description" v-model="form.description" class="form-control" rows="3" placeholder="Catatan produk"></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <FormLabel for-id="product-price" icon="bi-cash-coin">Harga Jual</FormLabel>
                                <input id="product-price" v-model="form.price" type="number" min="0" class="form-control" required />
                            </div>
                            <div class="col-6">
                                <FormLabel for-id="product-cost-price" icon="bi-wallet2">Harga Modal</FormLabel>
                                <input id="product-cost-price" v-model="form.cost_price" type="number" min="0" class="form-control" />
                            </div>
                        </div>
                        <div class="mt-3">
                            <FormLabel for-id="product-stock" icon="bi-boxes">Stok</FormLabel>
                            <input id="product-stock" v-model="form.stock" type="number" min="0" class="form-control" required />
                        </div>

                        <div class="mt-3">
                            <FormLabel for-id="product-image" icon="bi-image">Gambar Produk</FormLabel>
                            <input id="product-image" type="file" accept="image/*" class="form-control" @change="onImageChange" />
                            <div v-if="imagePreview" class="product-image-preview mt-3">
                                <img :src="imagePreview" alt="Preview produk" />
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn-tokoku primary flex-grow-1">{{ editingId ? 'Update Produk' : 'Simpan Produk' }}</button>
                            <button type="button" class="btn-tokoku outline" @click="resetForm" v-if="editingId">Batal</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Daftar Produk</h3>
                            <div class="text-soft">Inventaris toko</div>
                        </div>
                    </div>

                    <div class="product-catalog-toolbar">
                        <div class="product-filter-controls">
                            <label class="product-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <span class="visually-hidden">Cari produk</span>
                                <input v-model="search" type="search" placeholder="Cari nama, SKU, atau kategori..." />
                            </label>
                            <select v-model="categoryFilter" class="form-select" aria-label="Filter kategori">
                                <option value="all">Semua kategori</option>
                                <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                                    {{ category.name }}
                                </option>
                            </select>
                            <select v-model="stockFilter" class="form-select" aria-label="Filter stok">
                                <option value="all">Semua stok</option>
                                <option value="available">Stok aman</option>
                                <option value="low">Stok menipis</option>
                                <option value="empty">Stok habis</option>
                            </select>
                        </div>
                        <div class="product-result-count">
                            <span>{{ filteredProducts.length }} produk ditemukan</span>
                            <button
                                v-if="search || categoryFilter !== 'all' || stockFilter !== 'all'"
                                type="button"
                                class="product-reset-filters"
                                @click="resetFilters"
                            >
                                Reset filter
                            </button>
                        </div>
                    </div>

                    <div v-if="filteredProducts.length" class="product-catalog-grid">
                        <article v-for="product in paginatedProducts" :key="product.id" class="catalog-product-card">
                            <div class="catalog-product-image">
                                <img v-if="product.image_url" :src="product.image_url" :alt="product.name" />
                                <div v-else class="catalog-product-placeholder">
                                    <i class="bi bi-image" aria-hidden="true"></i>
                                    <span>Gambar belum tersedia</span>
                                </div>
                                <span
                                    class="catalog-stock-badge"
                                    :class="Number(product.stock) === 0 ? 'empty' : Number(product.stock) <= 5 ? 'low' : 'available'"
                                >
                                    {{ Number(product.stock) === 0 ? 'Stok habis' : Number(product.stock) <= 5 ? 'Stok menipis' : 'Stok aman' }}
                                </span>
                            </div>

                            <div class="catalog-product-content">
                                <div class="catalog-product-heading">
                                    <div class="catalog-product-title">
                                        <span class="catalog-product-sku">{{ product.sku }}</span>
                                        <h4>{{ product.name }}</h4>
                                    </div>
                                    <span class="catalog-product-category">
                                        {{ product.category?.name || 'Tanpa kategori' }}
                                    </span>
                                </div>

                                <div class="catalog-product-barcode">
                                    <svg
                                        :ref="(element) => renderBarcode(element, product.barcode)"
                                        :aria-label="`Barcode ${product.name}`"
                                    ></svg>
                                </div>

                                <p class="catalog-product-description">
                                    {{ product.description || 'Belum ada deskripsi produk.' }}
                                </p>

                                <div class="catalog-product-details">
                                    <div>
                                        <span>Harga jual</span>
                                        <strong class="money">{{ money(product.price) }}</strong>
                                    </div>
                                    <div class="catalog-product-stock">
                                        <span>Stok saat ini</span>
                                        <strong>{{ product.stock }} pcs</strong>
                                    </div>
                                </div>

                                <div class="catalog-product-actions">
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="editItem(product)">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="openBarcodePreview(product)">
                                        <i class="bi bi-upc-scan" aria-hidden="true"></i>
                                        Barcode
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="destroy(product)">
                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                    <div v-else class="empty-state product-empty-state">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <div>Produk tidak ditemukan</div>
                        <small class="text-soft">Coba ubah kata kunci atau filter yang digunakan.</small>
                        <button
                            v-if="search || categoryFilter !== 'all' || stockFilter !== 'all'"
                            type="button"
                            class="btn-tokoku outline mt-3"
                            @click="resetFilters"
                        >
                            Reset filter
                        </button>
                    </div>

                    <div v-if="filteredProducts.length" class="pagination-modern mt-3">
                        <button type="button" class="page-btn" :disabled="currentPage === 1" @click="changePage(currentPage - 1)">Sebelumnya</button>
                        <button
                            v-for="page in pageNumbers"
                            :key="page"
                            type="button"
                            class="page-btn"
                            :class="{ active: currentPage === page }"
                            @click="changePage(page)"
                        >
                            {{ page }}
                        </button>
                        <button type="button" class="page-btn" :disabled="currentPage === totalPages" @click="changePage(currentPage + 1)">Berikutnya</button>
                    </div>
                </div>
            </div>
        </div>
        <div v-if="barcodePreview" class="barcode-preview-backdrop" @click.self="closeBarcodePreview">
            <div class="barcode-preview-modal" role="dialog" aria-modal="true" aria-labelledby="barcode-preview-title">
                <div class="barcode-preview-head">
                    <div>
                        <h3 id="barcode-preview-title" class="h5 fw-bold mb-1">Cetak Barcode</h3>
                        <div class="text-soft">{{ barcodePreview.name }}</div>
                    </div>
                    <button type="button" class="btn-close" aria-label="Tutup" @click="closeBarcodePreview"></button>
                </div>
                <div class="barcode-label-preview">
                    <strong>{{ barcodePreview.name }}</strong>
                    <svg
                        id="barcode-preview-svg"
                        :ref="(element) => renderBarcode(element, barcodePreview?.barcode)"
                        aria-label="Barcode produk"
                    ></svg>
                    <span>{{ money(barcodePreview.price) }}</span>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn-tokoku primary flex-grow-1" @click="printBarcode">
                        <i class="bi bi-printer" aria-hidden="true"></i>
                        Cetak Label
                    </button>
                    <button type="button" class="btn-tokoku outline" @click="closeBarcodePreview">Tutup</button>
                </div>
            </div>
        </div>
        <DeleteConfirmationModal
            :show="Boolean(pendingDelete)"
            item-type="produk"
            :item-name="pendingDelete?.name ?? ''"
            :processing="isDeleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
