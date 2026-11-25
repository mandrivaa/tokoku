<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import FormErrorSummary from '@/Components/FormErrorSummary.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const props = defineProps({ categories: Array });

const form = reactive({
    name: '',
    description: '',
});

const editingId = ref(null);
const pendingDelete = ref(null);
const isDeleting = ref(false);

const resetForm = () => {
    editingId.value = null;
    form.name = '';
    form.description = '';
};

const editItem = (category) => {
    editingId.value = category.id;
    form.name = category.name;
    form.description = category.description ?? '';
};

const submit = () => {
    const data = { ...form };

    if (editingId.value) {
        router.put(route('categories.update', { category: editingId.value }), data);
        return;
    }

    router.post(route('categories.store'), data);
};

const destroy = (category) => {
    pendingDelete.value = category;
};

const confirmDelete = () => {
    const category = pendingDelete.value;
    if (!category || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(route('categories.destroy', { category: category.id }), {
        onSuccess: () => {
            pendingDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Kategori" />

    <AuthenticatedLayout>
        <FormErrorSummary />
        <div class="row g-4">
            <div class="col-12 col-xl-4">
                <div class="section-card">
                    <div class="section-head mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">{{ editingId ? 'Edit Kategori' : 'Tambah Kategori' }}</h3>
                            <div class="text-soft">Kelola grouping produk</div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="mb-3">
                            <FormLabel for-id="category-name" icon="bi-tag">Nama Kategori</FormLabel>
                            <input id="category-name" v-model="form.name" class="form-control" placeholder="Contoh: Elektronik" required />
                        </div>
                        <div class="mb-3">
                            <FormLabel for-id="category-description" icon="bi-card-text">Deskripsi</FormLabel>
                            <textarea id="category-description" v-model="form.description" class="form-control" rows="3" placeholder="Deskripsi kategori"></textarea>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn-tokoku primary flex-grow-1">
                                {{ editingId ? 'Update Kategori' : 'Simpan Kategori' }}
                            </button>
                            <button type="button" class="btn-tokoku outline" @click="resetForm" v-if="editingId">Batal</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="section-card">
                    <div class="section-head">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Daftar Kategori</h3>
                            <div class="text-soft">Grouping produk toko</div>
                        </div>
                    </div>

                    <div v-if="categories.length" class="table-wrap">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Slug</th>
                                    <th>Deskripsi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="category in categories" :key="category.id">
                                    <td>{{ category.name }}</td>
                                    <td><span class="badge-soft primary">{{ category.slug }}</span></td>
                                    <td>{{ category.description || '-' }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" @click="editItem(category)" title="Edit kategori" aria-label="Edit kategori">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="destroy(category)" title="Hapus kategori" aria-label="Hapus kategori">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="empty-state">Belum ada kategori yang tersedia.</div>
                </div>
            </div>
        </div>
        <DeleteConfirmationModal
            :show="Boolean(pendingDelete)"
            item-type="kategori"
            :item-name="pendingDelete?.name ?? ''"
            :processing="isDeleting"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
